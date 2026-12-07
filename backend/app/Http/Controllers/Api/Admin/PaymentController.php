<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Payment::with(['rental.customer', 'rental.vehicle'])
                ->orderByDesc('PaymentID')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'RentalID' => ['required', 'integer', 'exists:Rentals,RentalID'],
            'Amount' => ['required', 'numeric', 'gt:0'],
            'PaymentMethod' => ['required', 'string', 'max:30'],
            'TransactionType' => ['required', 'in:Deposit,RentalFee,LateFee,DamageFee,Refund'],
            'PaymentDate' => ['nullable', 'date'],
        ]);

        $data['PaymentDate'] = $data['PaymentDate'] ?? now()->format('Y-m-d H:i:s');

        $payment = Payment::create($data);

        return response()->json([
            'data' => $payment->load(['rental.customer', 'rental.vehicle']),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => Payment::with(['rental.customer', 'rental.vehicle'])->findOrFail($id),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        Payment::findOrFail($id)->delete();

        return response()->json(['message' => 'Payment deleted.']);
    }
}