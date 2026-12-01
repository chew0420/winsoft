<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_store', function (Blueprint $table) {
            $table->id('store_id');
            $table->string('store_name', 150);
            $table->enum('store_type', ['headquarters', 'branch'])->default('branch');
            $table->string('image')->nullable();
            $table->text('address');
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('postcode', 10);
            $table->string('phone_number', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->time('opening_time');
            $table->time('closing_time');
            $table->json('operating_days');
            $table->string('map_url', 500)->nullable();
            $table->boolean('accept_service_booking')->default(true);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        DB::table('tbl_store')->insert([
            [
                'store_name' => 'Winsoft Solution (HQ)',
                'store_type' => 'headquarters',
                'image' => 'img/editor_20260617_115308.jpeg',
                'address' => '17, Jalan Cempaka 1, Taman Bunga Cempaka Biru, 86400 Parit Raja, Batu Pahat, Johor',
                'city' => 'Parit Raja',
                'state' => 'Johor',
                'postcode' => '86400',
                'phone_number' => '07-1234 5678',
                'email' => null,
                'opening_time' => '09:15:00',
                'closing_time' => '18:45:00',
                'operating_days' => json_encode([1, 2, 3, 4, 5, 6]),
                'map_url' => 'https://maps.app.goo.gl/UW84SctYLr9TPNLX7',
                'accept_service_booking' => true,
                'status' => 'active',
                'display_order' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'store_name' => 'Winsoft Solution (BP)',
                'store_type' => 'branch',
                'image' => 'img/editor_20260617_115259.jpeg',
                'address' => '15, Jalan Kuning, Taman Bukit Pasir, 83000 Batu Pahat, Johor',
                'city' => 'Batu Pahat',
                'state' => 'Johor',
                'postcode' => '83000',
                'phone_number' => '018-666 9795',
                'email' => null,
                'opening_time' => '09:15:00',
                'closing_time' => '17:45:00',
                'operating_days' => json_encode([1, 2, 3, 4, 5, 6]),
                'map_url' => 'https://maps.app.goo.gl/njEqwBP5PbfDy24p6',
                'accept_service_booking' => true,
                'status' => 'active',
                'display_order' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_store');
    }
};