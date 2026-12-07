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
            IF COL_LENGTH('dbo.Customers', 'IsBanned') IS NULL
                ALTER TABLE dbo.Customers ADD IsBanned BIT NOT NULL CONSTRAINT DF_Customers_IsBanned DEFAULT(0);
            IF COL_LENGTH('dbo.Customers', 'BanReason') IS NULL
                ALTER TABLE dbo.Customers ADD BanReason NVARCHAR(250) NULL;
            IF COL_LENGTH('dbo.Rentals', 'CheckoutCarImages') IS NULL
                ALTER TABLE dbo.Rentals ADD CheckoutCarImages NVARCHAR(MAX) NULL;
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("
            IF COL_LENGTH('dbo.Customers', 'IsBanned') IS NOT NULL
            BEGIN
                IF OBJECT_ID('dbo.DF_Customers_IsBanned', 'D') IS NOT NULL
                    ALTER TABLE dbo.Customers DROP CONSTRAINT DF_Customers_IsBanned;
                ALTER TABLE dbo.Customers DROP COLUMN IsBanned;
            END
            IF COL_LENGTH('dbo.Customers', 'BanReason') IS NOT NULL
                ALTER TABLE dbo.Customers DROP COLUMN BanReason;
            IF COL_LENGTH('dbo.Rentals', 'CheckoutCarImages') IS NOT NULL
                ALTER TABLE dbo.Rentals DROP COLUMN CheckoutCarImages;
        ");
    }
};
