<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_refund', function (Blueprint $table) {

            $table->bigIncrements('refund_id');

            $table->unsignedBigInteger('payment_id');

            $table->unsignedBigInteger('requested_by');

            $table->unsignedBigInteger('reviewed_by')
                ->nullable();

            $table->unsignedBigInteger('completed_by')
                ->nullable();

            $table->string('refund_number', 100)
                ->unique();

            $table->decimal('amount', 10, 2);

            $table->text('reason');

            $table->text('admin_note')
                ->nullable();

            $table->enum('status', [
                'requested',
                'approved',
                'rejected',
                'processing',
                'completed',
                'failed'
            ])->default('requested');

            $table->string('refund_method', 50)
                ->nullable();

            $table->string('refund_reference', 150)
                ->nullable()
                ->unique();

            $table->string('refund_receipt', 255)
                ->nullable();

            $table->timestamp('reviewed_at')
                ->nullable();

            $table->timestamp('completed_at')
                ->nullable();

            $table->timestamps();

            $table->foreign('payment_id')
                ->references('payment_id')
                ->on('tbl_payment')
                ->restrictOnDelete();

            $table->foreign('requested_by')
                ->references('user_id')
                ->on('tbl_user')
                ->restrictOnDelete();

            $table->foreign('reviewed_by')
                ->references('user_id')
                ->on('tbl_user')
                ->restrictOnDelete();

            $table->foreign('completed_by')
                ->references('user_id')
                ->on('tbl_user')
                ->restrictOnDelete();

            $table->index(['payment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_refund');
    }
};
