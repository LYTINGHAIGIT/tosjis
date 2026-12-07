<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function locations(): JsonResponse
    {
        $locations = Location::withCount('vehicles')->orderBy('LocationID')->get();

        return response()->json(['data' => $locations]);
    }

    public function categories(): JsonResponse
    {
        $categories = VehicleCategory::withCount('vehicles')->orderBy('CategoryID')->get();

        return response()->json(['data' => $categories]);
    }

    public function vehicles(Request $request): JsonResponse
    {
        $query = Vehicle::with(['category', 'currentLocation']);

        if ($request->filled('category_id')) {
            $query->where('CategoryID', $request->integer('category_id'));
        }

        if ($request->filled('location_id')) {
            $query->where('CurrentLocationID', $request->integer('location_id'));
        }

        if ($request->filled('status')) {
            $query->where('Status', $request->string('status'));
        }

        if ($request->boolean('available_only')) {
            $query->where('Status', 'Available');
        }

        if ($request->filled('fuel_type')) {
            $query->where('FuelType', $request->string('fuel_type'));
        }

        if ($request->filled('transmission')) {
            $query->where('Transmission', $request->string('transmission'));
        }

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('Make', 'like', $term)
                    ->orWhere('Model', 'like', $term)
                    ->orWhere('LicensePlate', 'like', $term);
            });
        }

        $vehicles = $query->orderBy('VehicleID')->get();

        return response()->json(['data' => $vehicles]);
    }

    public function vehicleShow(int $id): JsonResponse
    {
        $vehicle = Vehicle::with(['category', 'currentLocation'])->findOrFail($id);

        $bookedDates = $vehicle->rentals()
            ->whereIn('RentalStatus', ['Reserved', 'Active'])
            ->get(['RentalID', 'PickupDate', 'ExpectedReturnDate', 'RentalStatus']);

        return response()->json([
            'data' => $vehicle,
            'booked_dates' => $bookedDates,
        ]);
    }
}