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

        // Track 72-hour booking suspension for quick cancellations
        DB::statement("IF COL_LENGTH('dbo.Customers', 'BookingSuspendedUntil') IS NULL ALTER TABLE dbo.Customers ADD BookingSuspendedUntil DATETIME2 NULL;");

        // Track booking timestamp, rule acceptance, ID type, and 4 checkout evidence photos
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'BookedAt') IS NULL ALTER TABLE dbo.Rentals ADD BookedAt DATETIME2 NULL CONSTRAINT DF_Rentals_BookedAt DEFAULT(SYSDATETIME());");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'AcceptedTerms') IS NULL ALTER TABLE dbo.Rentals ADD AcceptedTerms BIT NOT NULL CONSTRAINT DF_Rentals_AcceptedTerms DEFAULT(0);");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'IdDocumentType') IS NULL ALTER TABLE dbo.Rentals ADD IdDocumentType NVARCHAR(20) NULL;");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'CheckoutCarImage') IS NULL ALTER TABLE dbo.Rentals ADD CheckoutCarImage NVARCHAR(500) NULL;");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'CheckoutMileageImage') IS NULL ALTER TABLE dbo.Rentals ADD CheckoutMileageImage NVARCHAR(500) NULL;");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'CheckoutFuelImage') IS NULL ALTER TABLE dbo.Rentals ADD CheckoutFuelImage NVARCHAR(500) NULL;");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'CheckoutIdImage') IS NULL ALTER TABLE dbo.Rentals ADD CheckoutIdImage NVARCHAR(500) NULL;");

        // Replace existing RentalStatus CHECK constraint to also allow 'NoShow'
        DB::statement("
            DECLARE @sql NVARCHAR(MAX) = N'';
            SELECT @sql += N'ALTER TABLE dbo.Rentals DROP CONSTRAINT ' + QUOTENAME(cc.name) + N';'
            FROM sys.check_constraints cc
            JOIN sys.columns c ON cc.parent_object_id = c.object_id AND cc.parent_column_id = c.column_id
            WHERE cc.parent_object_id = OBJECT_ID('dbo.Rentals')
              AND c.name = 'RentalStatus';
            IF LEN(@sql) > 0 EXEC sp_executesql @sql;

            IF OBJECT_ID('dbo.CHK_Rentals_Status', 'C') IS NULL
            ALTER TABLE dbo.Rentals ADD CONSTRAINT CHK_Rentals_Status
                CHECK (RentalStatus IN ('Reserved', 'Active', 'Completed', 'Cancelled', 'NoShow'));
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("
            IF OBJECT_ID('dbo.CHK_Rentals_Status', 'C') IS NOT NULL
            ALTER TABLE dbo.Rentals DROP CONSTRAINT CHK_Rentals_Status;
        ");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'CheckoutIdImage') IS NOT NULL ALTER TABLE dbo.Rentals DROP COLUMN CheckoutIdImage;");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'CheckoutFuelImage') IS NOT NULL ALTER TABLE dbo.Rentals DROP COLUMN CheckoutFuelImage;");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'CheckoutMileageImage') IS NOT NULL ALTER TABLE dbo.Rentals DROP COLUMN CheckoutMileageImage;");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'CheckoutCarImage') IS NOT NULL ALTER TABLE dbo.Rentals DROP COLUMN CheckoutCarImage;");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'IdDocumentType') IS NOT NULL ALTER TABLE dbo.Rentals DROP COLUMN IdDocumentType;");
        DB::statement("
            IF OBJECT_ID('dbo.DF_Rentals_AcceptedTerms', 'D') IS NOT NULL
            ALTER TABLE dbo.Rentals DROP CONSTRAINT DF_Rentals_AcceptedTerms;
        ");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'AcceptedTerms') IS NOT NULL ALTER TABLE dbo.Rentals DROP COLUMN AcceptedTerms;");
        DB::statement("
            IF OBJECT_ID('dbo.DF_Rentals_BookedAt', 'D') IS NOT NULL
            ALTER TABLE dbo.Rentals DROP CONSTRAINT DF_Rentals_BookedAt;
        ");
        DB::statement("IF COL_LENGTH('dbo.Rentals', 'BookedAt') IS NOT NULL ALTER TABLE dbo.Rentals DROP COLUMN BookedAt;");
        DB::statement("IF COL_LENGTH('dbo.Customers', 'BookingSuspendedUntil') IS NOT NULL ALTER TABLE dbo.Customers DROP COLUMN BookingSuspendedUntil;");
    }
};
