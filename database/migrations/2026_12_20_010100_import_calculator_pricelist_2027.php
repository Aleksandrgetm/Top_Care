<?php

use App\Support\CalculatorImporter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Loads the 2027 partner price list (288 items) once. If the admin has
    // already filled the calculator, nothing is touched.
    public function up(): void
    {
        if (DB::table('calculator_categories')->exists()) {
            return;
        }

        CalculatorImporter::importFile(database_path('data/calculator_pricelist_2027.json'));
    }

    public function down(): void
    {
        // Data is removed together with the tables by the previous migration.
    }
};
