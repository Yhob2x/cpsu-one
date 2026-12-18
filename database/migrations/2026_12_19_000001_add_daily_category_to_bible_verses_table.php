<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The approved category a verse of the day qualified under (Encouragement, Hope, Peace …), set by
 * php artisan cpsu:bible-import. Null for verses that cannot be the verse of the day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bible_verses', function (Blueprint $table) {
            $table->string('daily_category', 32)->nullable()->after('is_daily_candidate');
        });
    }

    public function down(): void
    {
        Schema::table('bible_verses', function (Blueprint $table) {
            $table->dropColumn('daily_category');
        });
    }
};
