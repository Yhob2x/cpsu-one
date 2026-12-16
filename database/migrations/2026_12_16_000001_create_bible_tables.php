<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daily Bible verse: the KJV text stored locally (php artisan cpsu:bible-import), and one shared pick per
 * Asia/Manila date. No external service is called when the dashboard opens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bible_verses', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('book_order'); // 1 Genesis … 66 Revelation
            $table->string('book', 32);
            $table->unsignedSmallInteger('chapter');
            $table->unsignedSmallInteger('verse');
            $table->text('text');
            $table->boolean('is_daily_candidate')->default(false)->index();
            $table->unique(['book_order', 'chapter', 'verse']);
        });

        Schema::create('daily_verses', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique(); // unique: concurrent first requests of a day cannot pick two verses
            $table->foreignId('bible_verse_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_verses');
        Schema::dropIfExists('bible_verses');
    }
};
