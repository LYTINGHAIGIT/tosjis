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
            IF COL_LENGTH('dbo.Rentals', 'RentalNumber') IS NULL
                ALTER TABLE dbo.Rentals ADD RentalNumber NVARCHAR(30) NULL;
        ");

        DB::statement("
            UPDATE dbo.Rentals
            SET RentalNumber = CONCAT(
                'TJ-',
                COALESCE(YEAR(BookedAt), YEAR(PickupDate), YEAR(GETDATE())),
                '-',
                CASE WHEN RentalID < 10000 THEN RIGHT(CONCAT('0000', CAST(RentalID AS VARCHAR(20))), 4)
                     ELSE CAST(RentalID AS VARCHAR(20)) END
            )
            WHERE RentalNumber IS NULL;
        ");

        DB::statement("
            IF NOT EXISTS (
                SELECT 1 FROM sys.indexes
                WHERE name = 'UX_Rentals_RentalNumber'
                  AND object_id = OBJECT_ID('dbo.Rentals')
            )
                CREATE UNIQUE INDEX UX_Rentals_RentalNumber
                ON dbo.Rentals (RentalNumber)
                WHERE RentalNumber IS NOT NULL;
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("
            IF EXISTS (
                SELECT 1 FROM sys.indexes
                WHERE name = 'UX_Rentals_RentalNumber'
                  AND object_id = OBJECT_ID('dbo.Rentals')
            )
                DROP INDEX UX_Rentals_RentalNumber ON dbo.Rentals;
        ");

        DB::statement("
            IF COL_LENGTH('dbo.Rentals', 'RentalNumber') IS NOT NULL
                ALTER TABLE dbo.Rentals DROP COLUMN RentalNumber;
        ");
    }
};
