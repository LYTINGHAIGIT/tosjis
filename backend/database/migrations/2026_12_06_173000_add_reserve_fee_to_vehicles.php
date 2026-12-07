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
            IF COL_LENGTH('dbo.Vehicles', 'ReserveFee') IS NULL
                ALTER TABLE dbo.Vehicles ADD ReserveFee DECIMAL(10, 2) NOT NULL CONSTRAINT DF_Vehicles_ReserveFee DEFAULT(0);
        ");

        DB::statement("
            UPDATE dbo.Vehicles
            SET ReserveFee = CASE
                WHEN DailyRate <= 40 THEN 10.00
                WHEN DailyRate <= 70 THEN 15.00
                WHEN DailyRate <= 100 THEN 20.00
                ELSE 30.00
            END
            WHERE ReserveFee = 0;
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("
            IF COL_LENGTH('dbo.Vehicles', 'ReserveFee') IS NOT NULL
            BEGIN
                IF OBJECT_ID('dbo.DF_Vehicles_ReserveFee', 'D') IS NOT NULL
                    ALTER TABLE dbo.Vehicles DROP CONSTRAINT DF_Vehicles_ReserveFee;
                ALTER TABLE dbo.Vehicles DROP COLUMN ReserveFee;
            END
        ");
    }
};
