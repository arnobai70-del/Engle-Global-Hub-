<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_payments', function (Blueprint $table): void {
            $table->id();
            // Sent to the provider as our transaction number (SSLCommerz allows 30 characters).
            $table->string('reference', 30)->unique();
            $table->foreignId('invoice_id')->constrained('billing_documents')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gateway', 30);
            $table->string('mode', 10);
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('status', 20);
            $table->string('provider_payment_id', 191)->nullable();
            $table->string('provider_transaction_id', 100)->nullable();
            $table->foreignId('payment_record_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('channel', 60)->nullable();
            $table->string('note', 300)->nullable();
            $table->boolean('can_accept')->default(false);
            $table->dateTime('checked_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'mode', 'provider_transaction_id'], 'online_payments_provider_txn_unique');
            $table->index(['status', 'checked_at']);
        });

        Schema::table('billing_documents', function (Blueprint $table): void {
            $table->decimal('online_part_amount', 14, 2)->nullable();
        });

        Schema::table('payment_refunds', function (Blueprint $table): void {
            $table->string('provider_refund_id', 100)->nullable();
            $table->string('provider_note', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_refunds', function (Blueprint $table): void {
            $table->dropColumn(['provider_refund_id', 'provider_note']);
        });
        Schema::table('billing_documents', function (Blueprint $table): void {
            $table->dropColumn('online_part_amount');
        });
        Schema::dropIfExists('online_payments');
    }
};
