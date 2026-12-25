<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Drafts and earlier versions of the public pages edited in Admin › Website pages. */
    public function up(): void
    {
        Schema::create('page_revisions', function (Blueprint $table): void {
            $table->id();
            $table->string('page', 60);
            $table->string('status', 20);
            $table->json('payload');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['page', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_revisions');
    }
};
