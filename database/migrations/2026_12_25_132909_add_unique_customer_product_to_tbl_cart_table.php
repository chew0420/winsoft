<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicates = DB::table('tbl_cart')
            ->select('user_id', 'product_id')
            ->groupBy('user_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if($hasDuplicates) {
            throw new \RuntimeException(
                'Duplicate cart items exist. Please review them first.'
            );
        }

        Schema::table('tbl_cart', function(Blueprint $table) {
            $table->unique(
                ['user_id', 'product_id'],
                'tbl_cart_user_product_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('tbl_cart', function(Blueprint $table) {
            $table->dropUnique(
                'tbl_cart_user_product_unique'
            );
        });
    }
};