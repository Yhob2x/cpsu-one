<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per browser/phone that turned on notifications (Web Push). The endpoint is the
        // push service address of that device; p256dh and auth encrypt what is sent to it.
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint', 500)->unique();
            $table->string('p256dh', 120);
            $table->string('auth', 40);
            $table->timestamps();
        });

        // HRIS announcements already pushed, so each is sent once (id 0 marks the first run's baseline).
        Schema::create('hris_announcement_pushes', function (Blueprint $table) {
            $table->unsignedBigInteger('announcement_id')->primary();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hris_announcement_pushes');
        Schema::dropIfExists('push_subscriptions');
    }
};
