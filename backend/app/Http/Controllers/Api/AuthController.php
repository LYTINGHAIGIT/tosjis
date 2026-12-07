<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $claimable = Customer::doesntHave('user')
            ->where(function ($q) use ($request) {
                if ($request->filled('Email')) {
                    $q->where('Email', $request->input('Email'));
                }
                if ($request->filled('DriverLicenseNumber') && $request->filled('Phone')) {
                    $q->orWhere(function ($sub) use ($request) {
                        $sub->where('DriverLicenseNumber', $request->input('DriverLicenseNumber'))
                            ->where('Phone', $request->input('Phone'));
                    });
                }
            })
            ->first();
        $claimId = $claimable?->CustomerID;

        $data = $request->validate([
            'FirstName' => ['required', 'string', 'max:50'],
            'LastName' => ['required', 'string', 'max:50'],
            'Email' => ['required', 'email', 'max:100', 'unique:users,email', Rule::unique('Customers', 'Email')->ignore($claimId, 'CustomerID')],
            'Password' => ['required', 'string', 'min:6', 'confirmed'],
            'Phone' => ['required', 'string', 'max:20', Rule::unique('Customers', 'Phone')->ignore($claimId, 'CustomerID')],
            'DateOfBirth' => ['required', 'date', 'before_or_equal:' . now()->subYears(18)->toDateString()],
            'DriverLicenseNumber' => ['required', 'string', 'max:50', Rule::unique('Customers', 'DriverLicenseNumber')->ignore($claimId, 'CustomerID')],
            'LicenseExpiryDate' => ['required', 'date', 'after:today'],
            'Address' => ['required', 'string', 'max:200'],
            'City' => ['required', 'string', 'max:50'],
            'Country' => ['required', 'string', 'max:50'],
        ]);

        $user = DB::transaction(function () use ($data, $claimable) {
            $customerFields = [
                'FirstName' => $data['FirstName'],
                'LastName' => $data['LastName'],
                'Email' => $data['Email'],
                'Phone' => $data['Phone'],
                'DateOfBirth' => $data['DateOfBirth'],
                'DriverLicenseNumber' => $data['DriverLicenseNumber'],
                'LicenseExpiryDate' => $data['LicenseExpiryDate'],
                'Address' => $data['Address'],
                'City' => $data['City'],
                'Country' => $data['Country'],
            ];

            if ($claimable) {
                $claimable->update($customerFields);
                $customer = $claimable;
            } else {
                $customer = Customer::create($customerFields);
            }

            return User::create([
                'name' => $data['FirstName'] . ' ' . $data['LastName'],
                'email' => $data['Email'],
                'password' => Hash::make($data['Password']),
                'role' => 'customer',
                'customer_id' => $customer->CustomerID,
            ]);
        });

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load(['customer', 'employee.location']),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load(['customer', 'employee.location']),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->load(['customer', 'employee.location']),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Your current password is incorrect.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }
}