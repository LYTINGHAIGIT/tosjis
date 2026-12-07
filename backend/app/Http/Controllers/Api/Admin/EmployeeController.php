<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    private const USER_SELECT = 'user:id,name,email,role,employee_id';

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Employee::with(['location', self::USER_SELECT])->orderBy('EmployeeID')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $accountRole = $request->input('AccountRole', 'none');
        $wantsLogin = in_array($accountRole, ['staff', 'admin'], true);

        $emailRules = ['required', 'email', 'max:100', 'unique:Employees,Email'];
        if ($wantsLogin) {
            $emailRules[] = 'unique:users,email';
        }

        $data = $request->validate([
            'LocationID' => ['required', 'integer', 'exists:Locations,LocationID'],
            'FirstName' => ['required', 'string', 'max:50'],
            'LastName' => ['required', 'string', 'max:50'],
            'Email' => $emailRules,
            'Role' => ['required', 'string', 'max:50'],
            'HireDate' => ['required', 'date'],
            'AccountRole' => ['nullable', 'in:none,staff,admin'],
            'Password' => [$wantsLogin ? 'required' : 'nullable', 'string', 'min:6'],
        ]);

        $employee = DB::transaction(function () use ($data, $wantsLogin, $accountRole) {
            $employee = Employee::create([
                'LocationID' => $data['LocationID'],
                'FirstName' => $data['FirstName'],
                'LastName' => $data['LastName'],
                'Email' => $data['Email'],
                'Role' => $data['Role'],
                'HireDate' => $data['HireDate'],
            ]);

            if ($wantsLogin) {
                User::create([
                    'name' => $data['FirstName'] . ' ' . $data['LastName'],
                    'email' => $data['Email'],
                    'password' => Hash::make($data['Password']),
                    'role' => $accountRole,
                    'employee_id' => $employee->EmployeeID,
                ]);
            }

            return $employee;
        });

        return response()->json([
            'data' => $employee->load(['location', self::USER_SELECT]),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => Employee::with(['location', self::USER_SELECT])->findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $linkedUser = $employee->user;
        $accountRole = $request->input('AccountRole');

        if ($linkedUser && $linkedUser->id === $request->user()->id && $accountRole !== null && $accountRole !== 'admin') {
            return response()->json([
                'message' => 'You cannot remove or demote your own administrator account.',
            ], 422);
        }

        $wantsLogin = in_array($accountRole, ['staff', 'admin'], true);

        $emailRules = ['required', 'email', 'max:100', 'unique:Employees,Email,' . $id . ',EmployeeID'];
        if ($linkedUser || $wantsLogin) {
            $emailRules[] = Rule::unique('users', 'email')->ignore($linkedUser?->id);
        }

        $data = $request->validate([
            'LocationID' => ['required', 'integer', 'exists:Locations,LocationID'],
            'FirstName' => ['required', 'string', 'max:50'],
            'LastName' => ['required', 'string', 'max:50'],
            'Email' => $emailRules,
            'Role' => ['required', 'string', 'max:50'],
            'HireDate' => ['required', 'date'],
            'AccountRole' => ['nullable', 'in:none,staff,admin'],
            'Password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($wantsLogin && ! $linkedUser && empty($data['Password'])) {
            throw ValidationException::withMessages([
                'Password' => ['A password (at least 6 characters) is required when enabling login access.'],
            ]);
        }

        DB::transaction(function () use ($employee, $linkedUser, $data, $accountRole, $wantsLogin) {
            $employee->update([
                'LocationID' => $data['LocationID'],
                'FirstName' => $data['FirstName'],
                'LastName' => $data['LastName'],
                'Email' => $data['Email'],
                'Role' => $data['Role'],
                'HireDate' => $data['HireDate'],
            ]);

            $fullName = $data['FirstName'] . ' ' . $data['LastName'];

            if ($accountRole === 'none' && $linkedUser) {
                $linkedUser->tokens()->delete();
                $linkedUser->delete();
                return;
            }

            if ($wantsLogin) {
                if ($linkedUser) {
                    $userUpdates = [
                        'name' => $fullName,
                        'email' => $data['Email'],
                        'role' => $accountRole,
                    ];
                    if (! empty($data['Password'])) {
                        $userUpdates['password'] = Hash::make($data['Password']);
                    }
                    $linkedUser->update($userUpdates);
                } else {
                    User::create([
                        'name' => $fullName,
                        'email' => $data['Email'],
                        'password' => Hash::make($data['Password']),
                        'role' => $accountRole,
                        'employee_id' => $employee->EmployeeID,
                    ]);
                }
                return;
            }

            if ($linkedUser) {
                $linkedUser->update([
                    'name' => $fullName,
                    'email' => $data['Email'],
                ]);
            }
        });

        return response()->json([
            'data' => $employee->fresh()->load(['location', self::USER_SELECT]),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $linkedUser = $employee->user;

        if (
            ($linkedUser && $linkedUser->id === $request->user()->id)
            || ((int) $request->user()->employee_id === (int) $employee->EmployeeID)
        ) {
            return response()->json([
                'message' => 'You cannot delete your own signed-in administrator account.',
            ], 422);
        }

        $hasRentals = Rental::where('PickupEmployeeID', $employee->EmployeeID)
            ->orWhere('ReturnEmployeeID', $employee->EmployeeID)
            ->exists();

        if ($hasRentals) {
            return response()->json([
                'message' => 'Cannot delete this employee because rental records reference them.',
            ], 409);
        }

        try {
            DB::transaction(function () use ($employee, $linkedUser) {
                if ($linkedUser) {
                    $linkedUser->tokens()->delete();
                    $linkedUser->delete();
                }

                $employee->delete();
            });
        } catch (QueryException) {
            return response()->json([
                'message' => 'Cannot delete this employee because related records reference them.',
            ], 409);
        }

        return response()->json(['message' => 'Employee deleted.']);
    }
}
