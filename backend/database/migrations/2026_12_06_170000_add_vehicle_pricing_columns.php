<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("
            IF COL_LENGTH('dbo.Vehicles', 'DailyRate') IS NULL
                ALTER TABLE dbo.Vehicles ADD DailyRate DECIMAL(10, 2) NOT NULL CONSTRAINT DF_Vehicles_DailyRate DEFAULT(0);
            IF COL_LENGTH('dbo.Vehicles', 'DepositAmount') IS NULL
                ALTER TABLE dbo.Vehicles ADD DepositAmount DECIMAL(10, 2) NOT NULL CONSTRAINT DF_Vehicles_DepositAmount DEFAULT(0);
        ");

        DB::statement("
            UPDATE v
            SET v.DailyRate = c.DailyRate,
                v.DepositAmount = c.DepositAmount
            FROM dbo.Vehicles v
            INNER JOIN dbo.VehicleCategories c ON v.CategoryID = c.CategoryID
            WHERE v.DailyRate = 0 AND v.DepositAmount = 0;
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("
            IF COL_LENGTH('dbo.Vehicles', 'DailyRate') IS NOT NULL
            BEGIN
                IF OBJECT_ID('dbo.DF_Vehicles_DailyRate', 'D') IS NOT NULL
                    ALTER TABLE dbo.Vehicles DROP CONSTRAINT DF_Vehicles_DailyRate;
                ALTER TABLE dbo.Vehicles DROP COLUMN DailyRate;
            END
            IF COL_LENGTH('dbo.Vehicles', 'DepositAmount') IS NOT NULL
            BEGIN
                IF OBJECT_ID('dbo.DF_Vehicles_DepositAmount', 'D') IS NOT NULL
                    ALTER TABLE dbo.Vehicles DROP CONSTRAINT DF_Vehicles_DepositAmount;
                ALTER TABLE dbo.Vehicles DROP COLUMN DepositAmount;
            END
        ");
    }
};
