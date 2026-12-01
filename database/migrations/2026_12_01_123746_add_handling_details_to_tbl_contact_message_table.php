<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_contact_message', function (Blueprint $table) {
            $table->foreignId('handled_by')->nullable()->constrained('tbl_user', 'user_id')->nullOnDelete();
            $table->text('staff_notes')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_contact_message', function (Blueprint $table) {
            $table->dropForeign(['handled_by']);
            $table->dropColumn([
                'handled_by',
                'staff_notes',
                'read_at',
                'resolved_at'
            ]);
        });
    }
};