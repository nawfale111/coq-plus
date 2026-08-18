<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_reference_price_positive CHECK (reference_price > 0)');
        DB::statement('ALTER TABLE product_price_histories ADD CONSTRAINT product_price_histories_reference_price_positive CHECK (reference_price > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE product_price_histories DROP CHECK product_price_histories_reference_price_positive');
        DB::statement('ALTER TABLE products DROP CHECK products_reference_price_positive');
    }
};
