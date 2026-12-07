<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RentalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Rental::with([
            'customer',
            'vehicle.category',
            'pickupLocation',
            'dropoffLocation',
            'pickupEmployee',
            'returnEmployee',
            'payments',
        ]);

        if ($request->filled('status')) {
            $query->where('RentalStatus', $request->string('status'));
        }

        if ($request->filled('search')) {
            $rawTerm = trim((string) $request->input('search'));
            $term = '%' . $rawTerm . '%';
            $numericId = ctype_digit(ltrim($rawTerm, '#')) ? (int) ltrim($rawTerm, '#') : null;

            $query->where(function ($q) use ($term, $numericId) {
                $q->where('RentalNumber', 'like', $term)
                    ->orWhereHas('customer', function ($cq) use ($term) {
                        $cq->where('FirstName', 'like', $term)
                            ->orWhere('LastName', 'like', $term)
                            ->orWhere('Phone', 'like', $term);
                    })
                    ->orWhereHas('vehicle', function ($vq) use ($term) {
                        $vq->where('Make', 'like', $term)
                            ->orWhere('Model', 'like', $term)
                            ->orWhere('LicensePlate', 'like', $term);
                    });

                if ($numericId !== null) {
                    $q->orWhere('RentalID', $numericId);
                }
            });
        }

        return response()->json([
            'data' => $query->orderByDesc('RentalID')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'CustomerID' => ['required', 'integer', 'exists:Customers,CustomerID'],
            'VehicleID' => ['required', 'integer', 'exists:Vehicles,VehicleID'],
            'PickupLocationID' => ['required', 'integer', 'exists:Locations,LocationID'],
            'DropoffLocationID' => ['required', 'integer', 'exists:Locations,LocationID'],
            'PickupEmployeeID' => ['nullable', 'integer', 'exists:Employees,EmployeeID'],
            'PickupDate' => ['required', 'date'],
            'ExpectedReturnDate' => ['required', 'date', 'after:PickupDate'],
            'StartMileage' => ['nullable', 'integer', 'min:0'],
            'FuelLevelOut' => ['nullable', 'string', 'max:20'],
            'RentalStatus' => ['nullable', 'in:Reserved,Active'],
            'TotalAmount' => ['nullable', 'numeric', 'min:0'],
            'IdDocumentType' => ['nullable', 'required_if:RentalStatus,Active', 'in:National ID,Passport'],
            'car_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'car_images' => ['nullable', 'array', 'max:8'],
            'car_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'mileage_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'fuel_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'id_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'CollectDepositNow' => ['nullable', 'boolean'],
            'DepositAmount' => ['nullable', 'numeric', 'min:0'],
            'CollectRentalFeeNow' => ['nullable', 'boolean'],
            'RentalFeeAmount' => ['nullable', 'numeric', 'min:0'],
            'PaymentMethod' => ['nullable', 'string', 'max:30'],
        ]);

        $vehicle = Vehicle::with('category')->findOrFail($data['VehicleID']);
        $customer = Customer::findOrFail($data['CustomerID']);

        if ((int) $data['PickupLocationID'] !== (int) $vehicle->CurrentLocationID) {
            return response()->json([
                'message' => 'Pickup branch must match the vehicle\'s current branch.',
            ], 422);
        }

        if ((int) $data['DropoffLocationID'] !== (int) $data['PickupLocationID']) {
            return response()->json([
                'message' => 'Vehicles must be returned to the same pickup branch.',
            ], 422);
        }

        $status = $data['RentalStatus'] ?? 'Reserved';

        if (in_array($vehicle->Status, ['Maintenance', 'Retired'], true)) {
            return response()->json([
                'message' => "Cannot assign a vehicle that is in {$vehicle->Status}.",
            ], 422);
        }

        if ($status === 'Active' && $vehicle->Status !== 'Available') {
            return response()->json([
                'message' => "Cannot immediately dispatch: vehicle status is {$vehicle->Status}.",
            ], 422);
        }

        if (in_array($status, ['Reserved', 'Active'], true)) {
            if ($customer->IsBanned) {
                return response()->json([
                    'message' => 'Cannot create rental: this customer account is banned.',
                ], 422);
            }

            if (
                ! $customer->LicenseExpiryDate
                || Carbon::parse($customer->LicenseExpiryDate)->startOfDay()->lt(Carbon::parse($data['ExpectedReturnDate'])->startOfDay())
            ) {
                return response()->json([
                    'message' => "Customer's driver's license (" . ($customer->LicenseExpiryDate ?? 'N/A') . ") expires before the expected return date ({$data['ExpectedReturnDate']}). Update their license expiry first.",
                ], 422);
            }

            $customerOverlap = Rental::where('CustomerID', $customer->CustomerID)
                ->whereIn('RentalStatus', ['Reserved', 'Active'])
                ->overlapsDates($data['PickupDate'], $data['ExpectedReturnDate'])
                ->exists();

            if ($customerOverlap) {
                return response()->json([
                    'message' => 'This customer already has another reserved or active rental overlapping these dates.',
                ], 422);
            }

            $overlap = Rental::where('VehicleID', $vehicle->VehicleID)
                ->whereIn('RentalStatus', ['Reserved', 'Active'])
                ->overlapsDates($data['PickupDate'], $data['ExpectedReturnDate'])
                ->exists();

            if ($overlap) {
                return response()->json([
                    'message' => 'This vehicle already has a reserved or active rental overlapping these dates.',
                ], 422);
            }
        }

        $days = max(1, (int) Carbon::parse($data['PickupDate'])->diffInDays(Carbon::parse($data['ExpectedReturnDate'])));
        $startMileage = (int) ($data['StartMileage'] ?? $vehicle->CurrentMileage);

        $rentalPayload = [
            'CustomerID' => $data['CustomerID'],
            'VehicleID' => $data['VehicleID'],
            'PickupLocationID' => $data['PickupLocationID'],
            'DropoffLocationID' => $data['DropoffLocationID'],
            'PickupEmployeeID' => $data['PickupEmployeeID'] ?? ($status === 'Active' ? $request->user()->employee_id : null),
            'PickupDate' => $data['PickupDate'],
            'ExpectedReturnDate' => $data['ExpectedReturnDate'],
            'StartMileage' => $startMileage,
            'FuelLevelOut' => $data['FuelLevelOut'] ?? 'Full',
            'RentalStatus' => $status,
            'TotalAmount' => $data['TotalAmount'] ?? round($days * $vehicle->DailyRate, 2),
            'BookedAt' => now()->format('Y-m-d H:i:s'),
            'AcceptedTerms' => true,
        ];

        if ($status === 'Active') {
            $rentalPayload = array_merge(
                $rentalPayload,
                $this->storeCheckoutEvidence($request, $data['IdDocumentType'] ?? 'National ID')
            );
        }

        $collectDeposit = $request->boolean('CollectDepositNow');
        $collectRentalFee = $request->boolean('CollectRentalFeeNow');

        $rental = DB::transaction(function () use ($rentalPayload, $data, $vehicle, $status, $startMileage, $collectDeposit, $collectRentalFee) {
            $rental = Rental::create($rentalPayload);
            $method = $data['PaymentMethod'] ?? 'Cash';

            if ($collectRentalFee) {
                $this->recordPayment(
                    $rental,
                    'RentalFee',
                    isset($data['RentalFeeAmount']) ? (float) $data['RentalFeeAmount'] : null,
                    (float) $rentalPayload['TotalAmount'],
                    $method
                );
            }

            if ($status === 'Active') {
                $vehicle->update([
                    'Status' => 'Rented',
                    'CurrentMileage' => max((int) $vehicle->CurrentMileage, $startMileage),
                ]);

                if ($collectDeposit) {
                    $this->recordPayment(
                        $rental,
                        'Deposit',
                        isset($data['DepositAmount']) ? (float) $data['DepositAmount'] : null,
                        (float) ($vehicle->DepositAmount ?? 0),
                        $method
                    );
                }
            }

            return $rental;
        });

        return response()->json([
            'data' => $rental->load(['customer', 'vehicle.category', 'pickupLocation', 'dropoffLocation', 'pickupEmployee', 'payments']),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => Rental::with([
                'customer',
                'vehicle.category',
                'pickupLocation',
                'dropoffLocation',
                'pickupEmployee',
                'returnEmployee',
                'payments',
            ])->findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $rental = Rental::with('vehicle')->findOrFail($id);

        $data = $request->validate([
            'PickupLocationID' => ['sometimes', 'integer', 'exists:Locations,LocationID'],
            'DropoffLocationID' => ['sometimes', 'integer', 'exists:Locations,LocationID'],
            'PickupDate' => ['sometimes', 'date'],
            'ExpectedReturnDate' => ['sometimes', 'date'],
            'RentalStatus' => ['sometimes', 'in:Reserved,Active,Completed,Cancelled,NoShow'],
            'TotalAmount' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $pickupLoc = (int) ($data['PickupLocationID'] ?? $rental->PickupLocationID);
        $dropoffLoc = (int) ($data['DropoffLocationID'] ?? $rental->DropoffLocationID);
        $pickupDate = (string) ($data['PickupDate'] ?? $rental->PickupDate);
        $returnDate = (string) ($data['ExpectedReturnDate'] ?? $rental->ExpectedReturnDate);
        $status = (string) ($data['RentalStatus'] ?? $rental->RentalStatus);

        if ($returnDate <= $pickupDate) {
            return response()->json([
                'message' => 'Expected return date must be after the pickup date (return next morning).',
            ], 422);
        }

        if ($rental->vehicle && $pickupLoc !== (int) $rental->vehicle->CurrentLocationID) {
            return response()->json([
                'message' => 'Pickup branch must match the vehicle\'s current branch.',
            ], 422);
        }

        if ($dropoffLoc !== $pickupLoc) {
            return response()->json([
                'message' => 'Vehicles must be returned to the same pickup branch.',
            ], 422);
        }

        if (in_array($status, ['Reserved', 'Active'], true)) {
            $overlap = Rental::where('VehicleID', $rental->VehicleID)
                ->where('RentalID', '!=', $rental->RentalID)
                ->whereIn('RentalStatus', ['Reserved', 'Active'])
                ->overlapsDates($pickupDate, $returnDate)
                ->exists();

            if ($overlap) {
                return response()->json([
                    'message' => 'This vehicle already has a reserved or active rental overlapping these dates.',
                ], 422);
            }
        }

        DB::transaction(function () use ($rental, $data) {
            $rental->update($data);

            if ($rental->vehicle) {
                $hasActive = Rental::where('VehicleID', $rental->VehicleID)
                    ->where('RentalStatus', 'Active')
                    ->exists();
                if ($hasActive) {
                    $rental->vehicle->update(['Status' => 'Rented']);
                } elseif ($rental->vehicle->Status === 'Rented') {
                    $rental->vehicle->update(['Status' => 'Available']);
                }
            }
        });

        return response()->json([
            'data' => $rental->fresh()->load(['customer', 'vehicle.category', 'pickupLocation', 'dropoffLocation', 'payments']),
        ]);
    }

    public function checkout(Request $request, int $id): JsonResponse
    {
        $rental = Rental::with('vehicle')->findOrFail($id);

        if ($rental->RentalStatus !== 'Reserved') {
            return response()->json([
                'message' => 'Only Reserved rentals can be checked out.',
            ], 422);
        }

        if ($rental->vehicle->Status !== 'Available') {
            return response()->json([
                'message' => "Cannot check out: vehicle is currently {$rental->vehicle->Status}. Ensure any prior trip is returned first.",
            ], 422);
        }

        $data = $request->validate([
            'PickupEmployeeID' => ['nullable', 'integer', 'exists:Employees,EmployeeID'],
            'StartMileage' => ['required', 'integer', 'min:0'],
            'FuelLevelOut' => ['required', 'string', 'max:20'],
            'IdDocumentType' => ['required', 'in:National ID,Passport'],
            'car_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'car_images' => ['nullable', 'array', 'max:8'],
            'car_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'mileage_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'fuel_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'id_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'CollectDepositNow' => ['nullable', 'boolean'],
            'DepositAmount' => ['nullable', 'numeric', 'min:0'],
            'CollectRentalFeeNow' => ['nullable', 'boolean'],
            'RentalFeeAmount' => ['nullable', 'numeric', 'min:0'],
            'PaymentMethod' => ['nullable', 'string', 'max:30'],
        ]);

        $evidence = $this->storeCheckoutEvidence($request, $data['IdDocumentType']);
        $collectDeposit = $request->boolean('CollectDepositNow');
        $collectRentalFee = $request->boolean('CollectRentalFeeNow');

        DB::transaction(function () use ($request, $rental, $data, $evidence, $collectDeposit, $collectRentalFee) {
            $rental->update(array_merge([
                'PickupEmployeeID' => $data['PickupEmployeeID'] ?? $request->user()->employee_id,
                'StartMileage' => $data['StartMileage'],
                'FuelLevelOut' => $data['FuelLevelOut'],
                'RentalStatus' => 'Active',
            ], $evidence));

            $rental->vehicle->update([
                'Status' => 'Rented',
                'CurrentMileage' => max((int) $rental->vehicle->CurrentMileage, (int) $data['StartMileage']),
            ]);

            $method = $data['PaymentMethod'] ?? 'Cash';

            if ($collectRentalFee) {
                $this->recordPayment(
                    $rental,
                    'RentalFee',
                    isset($data['RentalFeeAmount']) ? (float) $data['RentalFeeAmount'] : null,
                    0.0,
                    $method
                );
            }

            if ($collectDeposit) {
                $this->recordPayment(
                    $rental,
                    'Deposit',
                    isset($data['DepositAmount']) ? (float) $data['DepositAmount'] : null,
                    (float) ($rental->vehicle->DepositAmount ?? 0),
                    $method
                );
            }
        });

        return response()->json([
            'message' => 'Vehicle checked out to customer with handover evidence.',
            'data' => $rental->fresh()->load(['customer', 'vehicle.category', 'pickupLocation', 'dropoffLocation', 'pickupEmployee', 'payments']),
        ]);
    }

    private function recordPayment(Rental $rental, string $type, ?float $overrideAmount, float $defaultAmount, string $method): void
    {
        $amount = $overrideAmount !== null ? round($overrideAmount, 2) : round($defaultAmount, 2);
        if ($amount > 0) {
            Payment::create([
                'RentalID' => $rental->RentalID,
                'PaymentDate' => now()->format('Y-m-d H:i:s'),
                'Amount' => $amount,
                'PaymentMethod' => $method,
                'TransactionType' => $type,
            ]);
        }
    }

    /**
     * Save exterior photos and handover inspection images to public storage.
     */
    private function storeCheckoutEvidence(Request $request, string $idDocumentType): array
    {
        $evidence = [
            'IdDocumentType' => $idDocumentType,
        ];

        $exteriorUrls = [];
        if ($request->hasFile('car_images')) {
            foreach ($request->file('car_images') as $file) {
                $path = $file->store('checkouts', 'public');
                $exteriorUrls[] = asset('storage/' . $path);
            }
        }
        if ($request->hasFile('car_image')) {
            $path = $request->file('car_image')->store('checkouts', 'public');
            $exteriorUrls[] = asset('storage/' . $path);
        }
        if (!empty($exteriorUrls)) {
            $evidence['CheckoutCarImages'] = $exteriorUrls;
            $evidence['CheckoutCarImage'] = $exteriorUrls[0];
        }

        $fileMap = [
            'mileage_image' => 'CheckoutMileageImage',
            'fuel_image' => 'CheckoutFuelImage',
            'id_image' => 'CheckoutIdImage',
        ];
        foreach ($fileMap as $input => $column) {
            if ($request->hasFile($input)) {
                $path = $request->file($input)->store('checkouts', 'public');
                $evidence[$column] = asset('storage/' . $path);
            }
        }

        return $evidence;
    }

    public function markNoShow(int $id): JsonResponse
    {
        $rental = Rental::findOrFail($id);

        if ($rental->RentalStatus !== 'Reserved') {
            return response()->json([
                'message' => 'Only Reserved rentals can be marked as No-Show.',
            ], 422);
        }

        $rental->update(['RentalStatus' => 'NoShow']);

        return response()->json([
            'message' => 'Rental marked as No-Show. 100% of rental fee retained per policy.',
            'data' => $rental->fresh()->load(['customer', 'vehicle.category', 'pickupLocation', 'dropoffLocation', 'payments']),
        ]);
    }

    public function returnVehicle(Request $request, int $id): JsonResponse
    {
        $rental = Rental::with('vehicle')->findOrFail($id);

        if ($rental->RentalStatus !== 'Active') {
            return response()->json([
                'message' => 'Only Active rentals can be returned.',
            ], 422);
        }

        $minMileage = $rental->StartMileage ?? 0;

        $data = $request->validate([
            'ReturnEmployeeID' => ['nullable', 'integer', 'exists:Employees,EmployeeID'],
            'ActualReturnDate' => ['required', 'date', 'after_or_equal:' . $rental->PickupDate],
            'EndMileage' => ['required', 'integer', 'min:' . $minMileage],
            'FuelLevelIn' => ['required', 'string', 'max:20'],
            'TotalAmount' => ['nullable', 'numeric', 'min:0'],
            'Condition' => ['nullable', 'in:Excellent,Good,Fair,Bad'],
            'FinalPaymentAmount' => ['nullable', 'numeric', 'min:0'],
            'RefundAmount' => ['nullable', 'numeric', 'min:0'],
            'ExtraFeeAmount' => ['nullable', 'numeric', 'min:0'],
            'ExtraFeeType' => ['nullable', 'in:DamageFee,LateFee'],
            'PaymentMethod' => ['nullable', 'string', 'max:30'],
        ]);

        DB::transaction(function () use ($request, $rental, $data) {
            $rental->update([
                'ReturnEmployeeID' => $data['ReturnEmployeeID'] ?? $request->user()->employee_id,
                'ActualReturnDate' => $data['ActualReturnDate'],
                'EndMileage' => $data['EndMileage'],
                'FuelLevelIn' => $data['FuelLevelIn'],
                'TotalAmount' => $data['TotalAmount'] ?? $rental->TotalAmount,
                'RentalStatus' => 'Completed',
            ]);

            $finalCondition = $data['Condition'] ?? $rental->vehicle->Condition;
            $hasOtherActive = Rental::where('VehicleID', $rental->VehicleID)
                ->where('RentalID', '!=', $rental->RentalID)
                ->where('RentalStatus', 'Active')
                ->exists();
            $nextStatus = $hasOtherActive
                ? 'Rented'
                : ($finalCondition === 'Bad' ? 'Maintenance' : 'Available');

            $rental->vehicle->update([
                'Status' => $nextStatus,
                'CurrentMileage' => $data['EndMileage'],
                'CurrentLocationID' => $rental->DropoffLocationID,
                'Condition' => $finalCondition,
            ]);

            $method = $data['PaymentMethod'] ?? 'Cash';
            $nowStr = now()->format('Y-m-d H:i:s');

            $finalPayment = round((float) ($data['FinalPaymentAmount'] ?? 0), 2);
            if ($finalPayment > 0) {
                Payment::create([
                    'RentalID' => $rental->RentalID,
                    'PaymentDate' => $nowStr,
                    'Amount' => $finalPayment,
                    'PaymentMethod' => $method,
                    'TransactionType' => 'RentalFee',
                ]);
            }

            $extraFee = round((float) ($data['ExtraFeeAmount'] ?? 0), 2);
            if ($extraFee > 0) {
                Payment::create([
                    'RentalID' => $rental->RentalID,
                    'PaymentDate' => $nowStr,
                    'Amount' => $extraFee,
                    'PaymentMethod' => $method,
                    'TransactionType' => $data['ExtraFeeType'] ?? 'DamageFee',
                ]);
            }

            $refundAmount = round((float) ($data['RefundAmount'] ?? 0), 2);
            if ($refundAmount > 0) {
                Payment::create([
                    'RentalID' => $rental->RentalID,
                    'PaymentDate' => $nowStr,
                    'Amount' => $refundAmount,
                    'PaymentMethod' => $method,
                    'TransactionType' => 'Refund',
                ]);
            }
        });

        return response()->json([
            'message' => 'Vehicle returned and rental completed.',
            'data' => $rental->fresh()->load(['customer', 'vehicle.category', 'pickupLocation', 'dropoffLocation', 'pickupEmployee', 'returnEmployee', 'payments']),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $rental = Rental::with('vehicle')->findOrFail($id);

        $evidenceUrls = array_filter(array_unique(array_merge(
            is_array($rental->CheckoutCarImages) ? $rental->CheckoutCarImages : [],
            [
                $rental->CheckoutCarImage,
                $rental->CheckoutMileageImage,
                $rental->CheckoutFuelImage,
                $rental->CheckoutIdImage,
            ]
        )));

        try {
            DB::transaction(function () use ($rental) {
                $vehicle = $rental->vehicle;
                $rental->payments()->delete();
                $rental->delete();

                if ($vehicle && $vehicle->Status === 'Rented') {
                    $hasOtherActive = Rental::where('VehicleID', $vehicle->VehicleID)
                        ->where('RentalStatus', 'Active')
                        ->exists();

                    if (! $hasOtherActive) {
                        $vehicle->update(['Status' => 'Available']);
                    }
                }
            });
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cannot delete this rental because related records still reference it.',
            ], 409);
        }

        foreach ($evidenceUrls as $url) {
            $path = parse_url((string) $url, PHP_URL_PATH) ?: '';
            if (str_contains($path, '/storage/checkouts/')) {
                $rel = ltrim(substr($path, strpos($path, '/storage/') + 9), '/');
                Storage::disk('public')->delete($rel);
            }
        }

        return response()->json(['message' => 'Rental deleted.']);
    }
}