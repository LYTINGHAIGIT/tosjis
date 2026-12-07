<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Vehicle::with(['category', 'currentLocation']);

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('Make', 'like', $term)
                    ->orWhere('Model', 'like', $term)
                    ->orWhere('LicensePlate', 'like', $term)
                    ->orWhere('VIN', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            $query->where('Status', $request->string('status'));
        }

        return response()->json([
            'data' => $query->orderByDesc('VehicleID')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'CategoryID' => ['required', 'integer', 'exists:VehicleCategories,CategoryID'],
            'CurrentLocationID' => ['required', 'integer', 'exists:Locations,LocationID'],
            'VIN' => ['required', 'string', 'max:17', 'unique:Vehicles,VIN'],
            'LicensePlate' => ['required', 'string', 'max:20', 'unique:Vehicles,LicensePlate'],
            'Make' => ['required', 'string', 'max:50'],
            'Model' => ['required', 'string', 'max:50'],
            'ManufactureYear' => ['required', 'integer', 'min:1990', 'max:2035'],
            'CurrentMileage' => ['required', 'integer', 'min:0'],
            'FuelType' => ['required', 'string', 'max:20'],
            'Transmission' => ['required', 'string', 'max:20'],
            'Status' => ['required', 'in:Available,Rented,Maintenance,Retired'],
            'Condition' => ['required', 'in:Excellent,Good,Fair,Bad'],
            'ImageUrl' => ['nullable', 'string', 'max:500'],
            'Description' => ['nullable', 'string', 'max:500'],
            'DailyRate' => ['required', 'numeric', 'min:0'],
            'DepositAmount' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($data['Status'] === 'Rented') {
            return response()->json([
                'message' => 'New vehicles cannot be created as Rented. Create as Available and check out via Rentals & Dispatch.',
            ], 422);
        }

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('vehicles', 'public');
            $data['ImageUrl'] = asset('storage/' . $path);
        }
        unset($data['image']);

        $vehicle = Vehicle::create($data);

        return response()->json([
            'data' => $vehicle->load(['category', 'currentLocation']),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => Vehicle::with(['category', 'currentLocation'])->findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $vehicle = Vehicle::findOrFail($id);

        $data = $request->validate([
            'CategoryID' => ['sometimes', 'required', 'integer', 'exists:VehicleCategories,CategoryID'],
            'CurrentLocationID' => ['sometimes', 'required', 'integer', 'exists:Locations,LocationID'],
            'VIN' => ['sometimes', 'required', 'string', 'max:17', 'unique:Vehicles,VIN,' . $id . ',VehicleID'],
            'LicensePlate' => ['sometimes', 'required', 'string', 'max:20', 'unique:Vehicles,LicensePlate,' . $id . ',VehicleID'],
            'Make' => ['sometimes', 'required', 'string', 'max:50'],
            'Model' => ['sometimes', 'required', 'string', 'max:50'],
            'ManufactureYear' => ['sometimes', 'required', 'integer', 'min:1990', 'max:2035'],
            'CurrentMileage' => ['sometimes', 'required', 'integer', 'min:0'],
            'FuelType' => ['sometimes', 'required', 'string', 'max:20'],
            'Transmission' => ['sometimes', 'required', 'string', 'max:20'],
            'Status' => ['sometimes', 'required', 'in:Available,Rented,Maintenance,Retired'],
            'Condition' => ['sometimes', 'required', 'in:Excellent,Good,Fair,Bad'],
            'ImageUrl' => ['nullable', 'string', 'max:500'],
            'Description' => ['nullable', 'string', 'max:500'],
            'DailyRate' => ['sometimes', 'required', 'numeric', 'min:0'],
            'DepositAmount' => ['sometimes', 'required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $hasActiveRental = $vehicle->rentals()->where('RentalStatus', 'Active')->exists();
        $hasOpenRental = $vehicle->rentals()->whereIn('RentalStatus', ['Reserved', 'Active'])->exists();

        if (
            isset($data['CurrentLocationID'])
            && (int) $data['CurrentLocationID'] !== (int) $vehicle->CurrentLocationID
            && $hasOpenRental
        ) {
            return response()->json([
                'message' => 'Cannot move this vehicle to another branch while it has active or reserved rentals.',
            ], 422);
        }

        if (isset($data['Status']) && $data['Status'] !== 'Rented' && $hasActiveRental) {
            return response()->json([
                'message' => 'Cannot change vehicle status away from Rented while an active rental is in progress. Process the vehicle return first.',
            ], 422);
        }

        if (isset($data['Status']) && $data['Status'] === 'Rented' && ! $hasActiveRental) {
            return response()->json([
                'message' => 'Vehicle status becomes Rented automatically when a rental is checked out.',
            ], 422);
        }

        $oldImageUrl = $vehicle->ImageUrl;

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('vehicles', 'public');
            $data['ImageUrl'] = asset('storage/' . $path);
        }
        unset($data['image']);

        $vehicle->update($data);

        if ($oldImageUrl && $oldImageUrl !== $vehicle->ImageUrl) {
            $this->deleteStoredVehicleImage($oldImageUrl);
        }

        return response()->json([
            'data' => $vehicle->fresh()->load(['category', 'currentLocation']),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $vehicle = Vehicle::findOrFail($id);
        $oldImageUrl = $vehicle->ImageUrl;

        try {
            $vehicle->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cannot delete this vehicle because it has existing rentals.',
            ], 409);
        }

        $this->deleteStoredVehicleImage($oldImageUrl);

        return response()->json(['message' => 'Vehicle deleted.']);
    }

    private function deleteStoredVehicleImage(?string $url): void
    {
        if (! $url) {
            return;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '';
        if (str_contains($path, '/storage/vehicles/')) {
            $rel = ltrim(substr($path, strpos($path, '/storage/') + 9), '/');
            Storage::disk('public')->delete($rel);
        }
    }
}