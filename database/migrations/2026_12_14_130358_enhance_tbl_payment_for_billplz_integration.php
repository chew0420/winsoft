<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_payment', function (Blueprint $table) {

            $table->string('gateway', 50)
                ->nullable()
                ->after('payment_method');

            $table->string('gateway_bill_id', 100)
                ->nullable()
                ->unique()
                ->after('transaction_id');

            $table->text('payment_url')
                ->nullable();

            $table->timestamp('paid_at')
                ->nullable();

            $table->timestamp('expires_at')
                ->nullable();

            $table->timestamp('verified_at')
                ->nullable();

            $table->string('gateway_status', 50)
                ->nullable();

            $table->text('failure_reason')
                ->nullable();

            $table->string('gateway_environment', 20)
                ->nullable();

            $table->dateTime('payment_date')
                ->nullable()
                ->change();
        });

        DB::statement("
            ALTER TABLE tbl_payment
            MODIFY status ENUM(
                'pending',
                'completed',
                'failed',
                'refunded',
                'expired'
            ) NOT NULL DEFAULT 'pending'
        ");

        Schema::table('tbl_order', function (Blueprint $table) {

            $table->string('checkout_token', 100)
                ->nullable()
                ->unique();

            $table->timestamp('stock_reserved_at')
                ->nullable();

            $table->timestamp('stock_released_at')
                ->nullable();
        });
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Payment migration rollback requires a reviewed data migration.'
        );
    }
};