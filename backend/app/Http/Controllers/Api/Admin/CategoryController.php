<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\VehicleCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => VehicleCategory::withCount('vehicles')->orderBy('CategoryID')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'CategoryName' => ['required', 'string', 'max:50', 'unique:VehicleCategories,CategoryName'],
        ]);

        // Pricing is configured per vehicle; keep DB columns initialized to 0.
        $data['DailyRate'] = 0;
        $data['DepositAmount'] = 0;

        $category = VehicleCategory::create($data);

        return response()->json(['data' => $category], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => VehicleCategory::findOrFail($id)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $category = VehicleCategory::findOrFail($id);

        $data = $request->validate([
            'CategoryName' => ['required', 'string', 'max:50', 'unique:VehicleCategories,CategoryName,' . $id . ',CategoryID'],
        ]);

        $category->update($data);

        return response()->json(['data' => $category->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $category = VehicleCategory::findOrFail($id);

        try {
            $category->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cannot delete this category because vehicles still belong to it.',
            ], 409);
        }

        return response()->json(['message' => 'Category deleted.']);
    }
}