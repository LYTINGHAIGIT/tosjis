<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function myRentals(Request $request): JsonResponse
    {
        $customerId = $request->user()->customer_id;

        if (! $customerId) {
            return response()->json(['data' => []]);
        }

        $rentals = Rental::with(['vehicle.category', 'pickupLocation', 'dropoffLocation', 'payments'])
            ->where('CustomerID', $customerId)
            ->orderByDesc('RentalID')
            ->get();

        return response()->json(['data' => $rentals]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->customer_id) {
            return response()->json([
                'message' => 'Only customer accounts can submit storefront bookings.',
            ], 422);
        }

        $customer = $user->customer;
        if ($customer?->IsBanned) {
            $reason = $customer->BanReason ? ' Reason: ' . $customer->BanReason : '';
            return response()->json([
                'message' => 'Your account has been permanently banned from booking due to policy violations.' . $reason,
            ], 422);
        }

        if ($customer?->BookingSuspendedUntil) {
            $suspendedUntil = Carbon::parse($customer->BookingSuspendedUntil);
            if ($suspendedUntil->isFuture()) {
                return response()->json([
                    'message' => 'Your online booking is suspended until ' . $suspendedUntil->format('Y-m-d H:i') . ' after exceeding 3 cancellations within 15 minutes.',
                ], 422);
            }
        }

        $data = $request->validate([
            'VehicleID' => ['required', 'integer', 'exists:Vehicles,VehicleID'],
            'PickupLocationID' => ['required', 'integer', 'exists:Locations,LocationID'],
            'DropoffLocationID' => ['required', 'integer', 'exists:Locations,LocationID'],
            'PickupDate' => ['required', 'date', 'after_or_equal:today'],
            'ExpectedReturnDate' => ['required', 'date', 'after:PickupDate'],
            'PaymentMethod' => ['nullable', 'string', 'max:30'],
            'AcceptedTerms' => ['required', 'accepted'],
        ]);

        if (
            ! $customer?->LicenseExpiryDate
            || Carbon::parse($customer->LicenseExpiryDate)->startOfDay()->lt(Carbon::parse($data['ExpectedReturnDate'])->startOfDay())
        ) {
            return response()->json([
                'message' => 'Your driver\'s license expires before the return date (' . ($customer?->LicenseExpiryDate ?? 'N/A') . '). Please update your license before booking.',
            ], 422);
        }

        $vehicle = Vehicle::with('category')->findOrFail($data['VehicleID']);

        if (in_array($vehicle->Status, ['Maintenance', 'Retired'], true)) {
            return response()->json([
                'message' => 'This vehicle is currently in maintenance or retired and cannot be booked.',
            ], 422);
        }

        if ((int) $data['PickupLocationID'] !== $vehicle->CurrentLocationID) {
            return response()->json([
                'message' => 'Pickup branch must match the vehicle\'s current branch.',
            ], 422);
        }

        if ((int) $data['DropoffLocationID'] !== (int) $data['PickupLocationID']) {
            return response()->json([
                'message' => 'Vehicles must be returned to the same pickup branch.',
            ], 422);
        }

        $openCount = Rental::where('CustomerID', $user->customer_id)
            ->whereIn('RentalStatus', ['Reserved', 'Active'])
            ->count();

        if ($openCount >= 2) {
            return response()->json([
                'message' => 'You can hold at most 2 active or reserved bookings at the same time.',
            ], 422);
        }

        $customerDateOverlap = Rental::where('CustomerID', $user->customer_id)
            ->whereIn('RentalStatus', ['Reserved', 'Active'])
            ->overlapsDates($data['PickupDate'], $data['ExpectedReturnDate'])
            ->exists();

        if ($customerDateOverlap) {
            return response()->json([
                'message' => 'You already have another reservation overlapping these dates.',
            ], 422);
        }

        $overlap = Rental::where('VehicleID', $vehicle->VehicleID)
            ->whereIn('RentalStatus', ['Reserved', 'Active'])
            ->overlapsDates($data['PickupDate'], $data['ExpectedReturnDate'])
            ->exists();

        if ($overlap) {
            return response()->json([
                'message' => 'This vehicle is already booked for the selected dates.',
            ], 422);
        }

        $days = max(1, (int) Carbon::parse($data['PickupDate'])->diffInDays(Carbon::parse($data['ExpectedReturnDate'])));
        $totalAmount = round($days * $vehicle->DailyRate, 2);

        $rental = DB::transaction(function () use ($user, $vehicle, $data, $totalAmount) {
            $rental = Rental::create([
                'CustomerID' => $user->customer_id,
                'VehicleID' => $vehicle->VehicleID,
                'PickupLocationID' => $data['PickupLocationID'],
                'DropoffLocationID' => $data['DropoffLocationID'],
                'PickupDate' => $data['PickupDate'],
                'ExpectedReturnDate' => $data['ExpectedReturnDate'],
                'StartMileage' => $vehicle->CurrentMileage,
                'FuelLevelOut' => 'Full',
                'RentalStatus' => 'Reserved',
                'TotalAmount' => $totalAmount,
                'BookedAt' => now()->format('Y-m-d H:i:s'),
                'AcceptedTerms' => true,
            ]);

            if ($totalAmount > 0) {
                Payment::create([
                    'RentalID' => $rental->RentalID,
                    'PaymentDate' => now()->format('Y-m-d H:i:s'),
                    'Amount' => $totalAmount,
                    'PaymentMethod' => $data['PaymentMethod'] ?? 'Credit Card',
                    'TransactionType' => 'RentalFee',
                ]);
            }

            return $rental;
        });

        return response()->json([
            'message' => "Rental {$rental->RentalNumber} created successfully.",
            'data' => $rental->load(['vehicle.category', 'pickupLocation', 'dropoffLocation', 'payments']),
        ], 201);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $rental = Rental::with(['customer', 'payments'])
            ->where('RentalID', $id)
            ->where('CustomerID', $request->user()->customer_id)
            ->firstOrFail();

        if ($rental->RentalStatus !== 'Reserved') {
            return response()->json([
                'message' => 'Only reserved bookings can be cancelled.',
            ], 422);
        }

        $result = DB::transaction(function () use ($rental) {
            $bookedAt = $rental->BookedAt ? Carbon::parse($rental->BookedAt) : now();
            $elapsedMinutes = $bookedAt->diffInSeconds(now(), false) / 60;

            $netPaid = max(
                0.0,
                (float) $rental->payments()->where('TransactionType', '!=', 'Refund')->sum('Amount')
                - (float) $rental->payments()->where('TransactionType', 'Refund')->sum('Amount')
            );

            $rental->update(['RentalStatus' => 'Cancelled']);

            $lastMethod = $rental->payments()->orderByDesc('PaymentID')->value('PaymentMethod') ?? 'Credit Card';

            if ($elapsedMinutes <= 15) {
                $refundAmount = round($netPaid, 2);
                if ($refundAmount > 0) {
                    Payment::create([
                        'RentalID' => $rental->RentalID,
                        'PaymentDate' => now()->format('Y-m-d H:i:s'),
                        'Amount' => $refundAmount,
                        'PaymentMethod' => $lastMethod,
                        'TransactionType' => 'Refund',
                    ]);
                }

                $newCount = ((int) ($rental->customer->QuickCancelCount ?? 0)) + 1;

                if ($newCount > 3) {
                    $suspendUntil = now()->addHours(72);
                    $rental->customer->update([
                        'BookingSuspendedUntil' => $suspendUntil->format('Y-m-d H:i:s'),
                        'QuickCancelCount' => 0,
                    ]);

                    return [
                        'message' => 'Cancelled within 15 minutes (exceeded 3 quick cancellations): 100% rental fee refunded. Online booking is suspended for 72 hours.',
                        'suspended_until' => $suspendUntil->format('Y-m-d H:i:s'),
                    ];
                }

                $rental->customer->update([
                    'QuickCancelCount' => $newCount,
                ]);

                return [
                    'message' => "Cancelled within 15 minutes: 100% rental fee refunded (quick cancel {$newCount}/3; more than 3 triggers a 72-hour booking suspension).",
                    'suspended_until' => null,
                ];
            }

            return [
                'message' => 'Cancelled after 15 minutes: 100% of the rental fee is retained per policy (no refund).',
                'suspended_until' => $rental->customer->BookingSuspendedUntil,
            ];
        });

        return response()->json([
            'message' => $result['message'],
            'suspended_until' => $result['suspended_until'],
            'data' => $rental->fresh()->load(['vehicle.category', 'pickupLocation', 'dropoffLocation', 'payments']),
        ]);
    }
}
