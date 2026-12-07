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

        DB::statement("IF COL_LENGTH('dbo.Customers', 'QuickCancelCount') IS NULL ALTER TABLE dbo.Customers ADD QuickCancelCount INT NOT NULL CONSTRAINT DF_Customers_QuickCancelCount DEFAULT(0);");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("
            IF OBJECT_ID('dbo.DF_Customers_QuickCancelCount', 'D') IS NOT NULL
            ALTER TABLE dbo.Customers DROP CONSTRAINT DF_Customers_QuickCancelCount;
        ");
        DB::statement("IF COL_LENGTH('dbo.Customers', 'QuickCancelCount') IS NOT NULL ALTER TABLE dbo.Customers DROP COLUMN QuickCancelCount;");
    }
};
