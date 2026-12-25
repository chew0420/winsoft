<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicates = DB::table('tbl_category')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if($hasDuplicates) {

            throw new \RuntimeException(
                'Duplicate category names exist. '
                .'Please review them before adding the unique index.'
            );

        }

        Schema::table(
            'tbl_category',
            function(Blueprint $table) {

                $table->unique(
                    'name',
                    'tbl_category_name_unique'
                );

            }
        );
    }

    public function down(): void
    {
        Schema::table(
            'tbl_category',
            function(Blueprint $table) {

                $table->dropUnique(
                    'tbl_category_name_unique'
                );

            }
        );
    }
};