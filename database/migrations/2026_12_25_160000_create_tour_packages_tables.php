<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Prices are in BDT.
        Schema::create('tour_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 150);
            $table->string('title_bn', 150)->nullable();
            $table->string('slug', 170)->unique();
            $table->string('destination', 120)->index();
            $table->string('destination_bn', 120)->nullable();
            $table->unsignedSmallInteger('days');
            $table->unsignedSmallInteger('nights');
            $table->decimal('price_adult', 12, 2)->nullable();
            $table->decimal('price_child', 12, 2)->nullable();
            $table->string('cover_image_path')->nullable();
            $table->string('cover_image_alt', 200)->nullable();
            $table->string('summary', 500)->nullable();
            $table->string('summary_bn', 500)->nullable();
            $table->text('included')->nullable();
            $table->text('included_bn')->nullable();
            $table->text('not_included')->nullable();
            $table->text('not_included_bn')->nullable();
            $table->json('departure_dates')->nullable();
            $table->unsignedSmallInteger('seats')->nullable();
            $table->text('terms')->nullable();
            $table->text('terms_bn')->nullable();
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false)->index();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tour_package_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_package_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title', 150);
            $table->string('title_bn', 150)->nullable();
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->timestamps();
            $table->unique(['tour_package_id', 'position']);
        });

        Schema::create('tour_package_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_package_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt_text', 200);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // The package, its name and its prices as they were when the customer asked.
        Schema::table('service_enquiries', function (Blueprint $table): void {
            $table->foreignId('tour_package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('package_title', 150)->nullable();
            $table->decimal('package_price_adult', 12, 2)->nullable();
            $table->decimal('package_price_child', 12, 2)->nullable();
            $table->unsignedSmallInteger('package_adults')->nullable();
            $table->unsignedSmallInteger('package_children')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_enquiries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tour_package_id');
        });
        Schema::table('service_enquiries', function (Blueprint $table): void {
            $table->dropColumn(['package_title', 'package_price_adult', 'package_price_child', 'package_adults', 'package_children']);
        });
        Schema::dropIfExists('tour_package_images');
        Schema::dropIfExists('tour_package_days');
        Schema::dropIfExists('tour_packages');
    }
};
