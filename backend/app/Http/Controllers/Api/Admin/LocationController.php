<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Location::withCount(['vehicles', 'employees'])->orderBy('LocationID')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'BranchName' => ['required', 'string', 'max:100'],
            'Address' => ['required', 'string', 'max:200'],
            'City' => ['required', 'string', 'max:50'],
            'Phone' => ['required', 'string', 'max:20'],
        ]);

        return response()->json(['data' => Location::create($data)], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => Location::findOrFail($id)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $location = Location::findOrFail($id);

        $data = $request->validate([
            'BranchName' => ['required', 'string', 'max:100'],
            'Address' => ['required', 'string', 'max:200'],
            'City' => ['required', 'string', 'max:50'],
            'Phone' => ['required', 'string', 'max:20'],
        ]);

        $location->update($data);

        return response()->json(['data' => $location->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $location = Location::findOrFail($id);

        try {
            $location->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cannot delete this branch because vehicles, employees, or rentals reference it.',
            ], 409);
        }

        return response()->json(['message' => 'Location deleted.']);
    }
}