<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_service_request', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()
                ->after('service_location')
                ->constrained('tbl_store', 'store_id')
                ->restrictOnDelete();
        });

        $stores = DB::table('tbl_store')->get();

        foreach($stores as $store) {
            DB::table('tbl_service_request')
                ->where('service_option', 'walk-in')
                ->where('service_location', $store->store_name)
                ->whereNull('store_id')
                ->update(['store_id' => $store->store_id]);
        }
    }

    public function down(): void
    {
        Schema::table('tbl_service_request', function (Blueprint $table) {
            $table->dropForeign(['store_id']);
            $table->dropColumn('store_id');
        });
    }
};