<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('Locations')) {
            Schema::create('Locations', function (Blueprint $table) {
                $table->increments('LocationID');
                $table->string('BranchName', 100);
                $table->string('Address', 200);
                $table->string('City', 50);
                $table->string('Phone', 20);
            });
        }

        if (! Schema::hasTable('VehicleCategories')) {
            Schema::create('VehicleCategories', function (Blueprint $table) {
                $table->increments('CategoryID');
                $table->string('CategoryName', 50)->unique();
                $table->decimal('DailyRate', 10, 2)->default(0);
                $table->decimal('DepositAmount', 10, 2)->default(0);
            });
        }

        if (! Schema::hasTable('Vehicles')) {
            Schema::create('Vehicles', function (Blueprint $table) {
                $table->increments('VehicleID');
                $table->integer('CategoryID');
                $table->integer('CurrentLocationID');
                $table->string('VIN', 17)->unique();
                $table->string('LicensePlate', 20)->unique();
                $table->string('Make', 50);
                $table->string('Model', 50);
                $table->integer('ManufactureYear');
                $table->integer('CurrentMileage')->default(0);
                $table->string('FuelType', 20);
                $table->string('Transmission', 20);
                $table->string('Status', 20)->default('Available');
                $table->string('Condition', 20)->default('Good');
                $table->string('ImageUrl', 500)->nullable();
                $table->string('Description', 500)->nullable();
                $table->decimal('DailyRate', 10, 2)->default(0);
                $table->decimal('DepositAmount', 10, 2)->default(0);

                $table->foreign('CategoryID')->references('CategoryID')->on('VehicleCategories');
                $table->foreign('CurrentLocationID')->references('LocationID')->on('Locations');
            });
        }

        if (! Schema::hasTable('Customers')) {
            Schema::create('Customers', function (Blueprint $table) {
                $table->increments('CustomerID');
                $table->string('FirstName', 50);
                $table->string('LastName', 50);
                $table->string('Email', 100)->unique();
                $table->string('Phone', 20)->unique();
                $table->date('DateOfBirth');
                $table->string('DriverLicenseNumber', 50)->unique();
                $table->date('LicenseExpiryDate');
                $table->string('Address', 200);
                $table->string('City', 50);
                $table->string('Country', 50);
                $table->dateTime('BookingSuspendedUntil')->nullable();
                $table->integer('QuickCancelCount')->default(0);
                $table->boolean('IsBanned')->default(false);
                $table->string('BanReason', 250)->nullable();
            });
        }

        if (! Schema::hasTable('Employees')) {
            Schema::create('Employees', function (Blueprint $table) {
                $table->increments('EmployeeID');
                $table->integer('LocationID');
                $table->string('FirstName', 50);
                $table->string('LastName', 50);
                $table->string('Email', 100)->unique();
                $table->string('Role', 50);
                $table->date('HireDate');

                $table->foreign('LocationID')->references('LocationID')->on('Locations');
            });
        }

        if (! Schema::hasTable('Rentals')) {
            Schema::create('Rentals', function (Blueprint $table) {
                $table->increments('RentalID');
                $table->string('RentalNumber', 30)->nullable()->unique();
                $table->integer('CustomerID');
                $table->integer('VehicleID');
                $table->integer('PickupLocationID');
                $table->integer('DropoffLocationID');
                $table->integer('PickupEmployeeID')->nullable();
                $table->integer('ReturnEmployeeID')->nullable();
                $table->date('PickupDate');
                $table->date('ExpectedReturnDate');
                $table->date('ActualReturnDate')->nullable();
                $table->integer('StartMileage')->nullable();
                $table->integer('EndMileage')->nullable();
                $table->string('FuelLevelOut', 20)->nullable();
                $table->string('FuelLevelIn', 20)->nullable();
                $table->string('RentalStatus', 20)->default('Reserved');
                $table->decimal('TotalAmount', 10, 2)->default(0);
                $table->dateTime('BookedAt')->nullable();
                $table->boolean('AcceptedTerms')->default(false);
                $table->string('IdDocumentType', 20)->nullable();
                $table->string('CheckoutCarImage', 500)->nullable();
                $table->text('CheckoutCarImages')->nullable();
                $table->string('CheckoutMileageImage', 500)->nullable();
                $table->string('CheckoutFuelImage', 500)->nullable();
                $table->string('CheckoutIdImage', 500)->nullable();

                $table->foreign('CustomerID')->references('CustomerID')->on('Customers');
                $table->foreign('VehicleID')->references('VehicleID')->on('Vehicles');
                $table->foreign('PickupLocationID')->references('LocationID')->on('Locations');
                $table->foreign('DropoffLocationID')->references('LocationID')->on('Locations');
                $table->foreign('PickupEmployeeID')->references('EmployeeID')->on('Employees');
                $table->foreign('ReturnEmployeeID')->references('EmployeeID')->on('Employees');
            });
        }

        if (! Schema::hasTable('Payments')) {
            Schema::create('Payments', function (Blueprint $table) {
                $table->increments('PaymentID');
                $table->integer('RentalID');
                $table->dateTime('PaymentDate');
                $table->decimal('Amount', 10, 2);
                $table->string('PaymentMethod', 30);
                $table->string('TransactionType', 20);

                $table->foreign('RentalID')->references('RentalID')->on('Rentals');
            });
        }
    }

    public function down(): void
    {
        // Only drop tables if created by this migration on non-SQL Server environments.
        if (\Illuminate\Support\Facades\DB::getDriverName() === 'sqlsrv') {
            return;
        }

        Schema::dropIfExists('Payments');
        Schema::dropIfExists('Rentals');
        Schema::dropIfExists('Employees');
        Schema::dropIfExists('Customers');
        Schema::dropIfExists('Vehicles');
        Schema::dropIfExists('VehicleCategories');
        Schema::dropIfExists('Locations');
    }
};
