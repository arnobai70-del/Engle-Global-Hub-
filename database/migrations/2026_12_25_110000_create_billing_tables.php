<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per series and year; locked while the next number is taken.
        Schema::create('document_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('series', 10);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['series', 'year']);
        });

        Schema::create('billing_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20);
            // An invoice gets its number when it is issued, so drafts leave no gaps.
            $table->string('number', 30)->nullable()->unique();
            $table->string('status', 20);
            $table->nullableMorphs('source');
            $table->foreignId('customer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 150);
            $table->string('customer_email', 254)->nullable();
            $table->string('customer_phone', 40)->nullable();
            $table->string('customer_address', 300)->nullable();
            $table->string('service', 40)->nullable();
            $table->string('locale', 5)->default('en');
            $table->char('currency', 3)->default('BDT');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('service_charge', 14, 2)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(0);
            $table->decimal('vat_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->date('issue_date')->nullable();
            $table->date('valid_until')->nullable();
            $table->date('due_date')->nullable();
            $table->text('terms')->nullable();
            $table->foreignId('quotation_id')->nullable()->constrained('billing_documents')->restrictOnDelete();
            $table->foreignId('replaces_id')->nullable()->constrained('billing_documents')->restrictOnDelete();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('issued_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['type', 'status', 'due_date']);
            $table->index('customer_email');
        });

        Schema::create('billing_document_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_document_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('description', 300);
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::table('payment_records', function (Blueprint $table): void {
            $table->foreignId('invoice_id')->nullable()->constrained('billing_documents')->restrictOnDelete();
        });

        Schema::create('money_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('payment_record_id')->unique()->constrained()->restrictOnDelete();
            $table->string('invoice_number', 30)->nullable();
            $table->string('customer_name', 150);
            $table->string('locale', 5)->default('en');
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->date('issued_on');
            $table->string('pdf_path', 255)->nullable();
            $table->foreignId('issued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('money_receipts');
        Schema::table('payment_records', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('invoice_id');
        });
        Schema::dropIfExists('billing_document_lines');
        Schema::dropIfExists('billing_documents');
        Schema::dropIfExists('document_sequences');
    }
};
