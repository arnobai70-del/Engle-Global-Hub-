<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The photo of a homepage service card. Empty means the built-in photo of the page it opens. */
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->string('photo_path', 255)->nullable()->after('icon');
            $table->string('photo_alt_en', 200)->nullable()->after('photo_path');
            $table->string('photo_alt_bn', 200)->nullable()->after('photo_alt_en');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn(['photo_path', 'photo_alt_en', 'photo_alt_bn']);
        });
    }
};
