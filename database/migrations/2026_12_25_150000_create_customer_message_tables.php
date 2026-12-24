<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Consent and opt-out for one phone number. The number itself is never stored here.
        Schema::create('message_contacts', function (Blueprint $table): void {
            $table->id();
            $table->char('phone_hash', 64)->unique();
            $table->string('token', 24)->unique();
            $table->string('locale', 5)->default('bn');
            $table->dateTime('consented_at')->nullable();
            $table->string('consent_source', 30)->nullable();
            $table->foreignId('consent_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('opted_out_at')->nullable();
            $table->timestamps();
        });

        // Delivery log: masked number, no message text.
        Schema::create('message_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_contact_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 40)->index();
            $table->string('channel', 20);
            $table->string('recipient', 24);
            $table->string('about', 60)->nullable();
            $table->char('dedupe_key', 64)->unique();
            $table->string('status', 20)->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error', 200)->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_deliveries');
        Schema::dropIfExists('message_contacts');
    }
};
