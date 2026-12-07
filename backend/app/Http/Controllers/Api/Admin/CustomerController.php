<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Customer::withCount([
            'rentals',
            'rentals as cancelled_rentals_count' => fn ($q) => $q->whereIn('RentalStatus', ['Cancelled', 'NoShow']),
        ]);

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('FirstName', 'like', $term)
                    ->orWhere('LastName', 'like', $term)
                    ->orWhere('Email', 'like', $term)
                    ->orWhere('Phone', 'like', $term)
                    ->orWhere('DriverLicenseNumber', 'like', $term);
            });
        }

        return response()->json([
            'data' => $query->orderByDesc('CustomerID')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'FirstName' => ['required', 'string', 'max:50'],
            'LastName' => ['required', 'string', 'max:50'],
            'Email' => ['nullable', 'email', 'max:100', 'unique:Customers,Email'],
            'Phone' => ['required', 'string', 'max:20', 'unique:Customers,Phone'],
            'DateOfBirth' => ['required', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],
            'DriverLicenseNumber' => ['required', 'string', 'max:50', 'unique:Customers,DriverLicenseNumber'],
            'LicenseExpiryDate' => ['required', 'date', 'after:today'],
            'Address' => ['nullable', 'string', 'max:200'],
            'City' => ['nullable', 'string', 'max:50'],
            'Country' => ['nullable', 'string', 'max:50'],
        ]);

        if (empty($data['Email'])) {
            $digits = preg_replace('/\D+/', '', (string) $data['Phone']) ?: 'guest';
            $data['Email'] = 'walkin.' . $digits . '.' . strtolower(Str::random(4)) . '@tosjis.local';
        }
        $data['Address'] = ! empty($data['Address']) ? $data['Address'] : 'Walk-In Counter';
        $data['City'] = ! empty($data['City']) ? $data['City'] : 'Phnom Penh';
        $data['Country'] = ! empty($data['Country']) ? $data['Country'] : 'Cambodia';

        return response()->json([
            'data' => $this->loadCustomerCounts(Customer::create($data)),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => Customer::with('rentals.vehicle')->findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $linkedUser = $customer->user;

        $data = $request->validate([
            'FirstName' => ['required', 'string', 'max:50'],
            'LastName' => ['required', 'string', 'max:50'],
            'Email' => [
                'required',
                'email',
                'max:100',
                'unique:Customers,Email,' . $id . ',CustomerID',
                Rule::unique('users', 'email')->ignore($linkedUser?->id),
            ],
            'Phone' => ['required', 'string', 'max:20', 'unique:Customers,Phone,' . $id . ',CustomerID'],
            'DateOfBirth' => ['required', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],
            'DriverLicenseNumber' => ['required', 'string', 'max:50', 'unique:Customers,DriverLicenseNumber,' . $id . ',CustomerID'],
            'LicenseExpiryDate' => ['required', 'date'],
            'Address' => ['required', 'string', 'max:200'],
            'City' => ['required', 'string', 'max:50'],
            'Country' => ['required', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($customer, $linkedUser, $data) {
            $customer->update($data);

            if ($linkedUser) {
                $linkedUser->update([
                    'name' => $data['FirstName'] . ' ' . $data['LastName'],
                    'email' => $data['Email'],
                ]);
            }
        });

        return response()->json([
            'data' => $this->loadCustomerCounts($customer->fresh()),
        ]);
    }

    public function unsuspend(int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $customer->update([
            'IsBanned' => false,
            'BanReason' => null,
            'BookingSuspendedUntil' => null,
            'QuickCancelCount' => 0,
        ]);

        return response()->json([
            'message' => 'Customer booking suspension lifted.',
            'data' => $this->loadCustomerCounts($customer->fresh()),
        ]);
    }

    public function unban(int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $customer->update([
            'IsBanned' => false,
            'BanReason' => null,
            'BookingSuspendedUntil' => null,
            'QuickCancelCount' => 0,
        ]);

        return response()->json([
            'message' => 'Customer 72-hour booking suspension lifted.',
            'data' => $this->loadCustomerCounts($customer->fresh()),
        ]);
    }

    private function loadCustomerCounts(Customer $customer): Customer
    {
        return $customer->loadCount([
            'rentals',
            'rentals as cancelled_rentals_count' => fn ($q) => $q->whereIn('RentalStatus', ['Cancelled', 'NoShow']),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);

        if ($customer->rentals()->exists()) {
            return response()->json([
                'message' => 'Cannot delete this customer because they have existing rental records.',
            ], 409);
        }

        try {
            DB::transaction(function () use ($customer) {
                $linkedUser = $customer->user;
                if ($linkedUser) {
                    $linkedUser->tokens()->delete();
                    $linkedUser->delete();
                }

                $customer->delete();
            });
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cannot delete this customer because related records reference them.',
            ], 409);
        }

        return response()->json(['message' => 'Customer deleted.']);
    }
}