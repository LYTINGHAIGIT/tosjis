<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        // edit Rentals  NULL 
        DB::statement('ALTER TABLE dbo.Rentals ALTER COLUMN PickupEmployeeID INT NULL;');
        DB::statement('ALTER TABLE dbo.Rentals ALTER COLUMN ReturnEmployeeID INT NULL;');
        DB::statement('ALTER TABLE dbo.Rentals ALTER COLUMN ActualReturnDate DATE NULL;');
        DB::statement('ALTER TABLE dbo.Rentals ALTER COLUMN StartMileage INT NULL;');
        DB::statement('ALTER TABLE dbo.Rentals ALTER COLUMN EndMileage INT NULL;');
        DB::statement('ALTER TABLE dbo.Rentals ALTER COLUMN FuelLevelOut NVARCHAR(20) NULL;');
        DB::statement('ALTER TABLE dbo.Rentals ALTER COLUMN FuelLevelIn NVARCHAR(20) NULL;');

        // add ImageUrl  Description  Vehicles
        DB::statement("IF COL_LENGTH('dbo.Vehicles', 'ImageUrl') IS NULL ALTER TABLE dbo.Vehicles ADD ImageUrl NVARCHAR(500) NULL;");
        DB::statement("IF COL_LENGTH('dbo.Vehicles', 'Description') IS NULL ALTER TABLE dbo.Vehicles ADD Description NVARCHAR(500) NULL;");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("IF COL_LENGTH('dbo.Vehicles', 'ImageUrl') IS NOT NULL ALTER TABLE dbo.Vehicles DROP COLUMN ImageUrl;");
        DB::statement("IF COL_LENGTH('dbo.Vehicles', 'Description') IS NOT NULL ALTER TABLE dbo.Vehicles DROP COLUMN Description;");
    }
};