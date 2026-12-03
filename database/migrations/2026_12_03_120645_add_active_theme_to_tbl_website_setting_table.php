<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_website_setting', function (Blueprint $table) {
            $table->string('active_theme', 50)->default('classic_tech')->after('favicon');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_website_setting', function (Blueprint $table) {
            $table->dropColumn('active_theme');
        });
    }
};