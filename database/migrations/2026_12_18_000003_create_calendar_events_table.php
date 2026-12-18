<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The CPSU calendar of activities shown on the dashboard (holidays, deadlines, exams, events). */
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 20); // App\Models\CalendarEvent::CATEGORIES
            $table->date('starts_on')->index();
            $table->date('ends_on')->nullable(); // null = one day
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
