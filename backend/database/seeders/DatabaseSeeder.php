<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the initial branch and default administrator account if missing.
     */
    public function run(): void
    {
        $location = Location::firstOrCreate(
            ['BranchName' => 'Phnom Penh International Airport'],
            [
                'Address' => 'Russian Federation Blvd, Sen Sok',
                'City' => 'Phnom Penh',
                'Phone' => '+855 23 890 101',
            ]
        );

        $adminEmail = (string) env('ADMIN_DEFAULT_EMAIL', 'admin@carrental.com');
        $adminPassword = (string) env('ADMIN_DEFAULT_PASSWORD', 'admin123');

        $employee = Employee::firstOrCreate(
            ['Email' => $adminEmail],
            [
                'LocationID' => $location->LocationID,
                'FirstName' => 'Rithy',
                'LastName' => 'Meas',
                'Role' => 'Branch Manager',
                'HireDate' => now()->toDateString(),
            ]
        );

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Rithy Meas',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'employee_id' => $employee->EmployeeID,
            ]
        );
    }
}
