<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('systems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('responsible_office_id')->nullable()->constrained('offices')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('url', 2048);
            $table->string('icon', 50)->nullable();
            $table->string('access_type', 20)->default('assigned'); // all_employees | assigned
            $table->string('status', 20)->default('active')->index(); // active | maintenance | retired
            $table->string('integration_method', 20)->default('link'); // link | oidc | saml | api
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('system_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['system_id', 'user_id']);
        });

        Schema::create('user_favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('system_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->primary(['user_id', 'system_id']);
        });

        Schema::create('user_recent_systems', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('system_id')->constrained()->cascadeOnDelete();
            $table->timestamp('last_accessed_at')->index();
            $table->unsignedInteger('access_count')->default(1);

            $table->primary(['user_id', 'system_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_recent_systems');
        Schema::dropIfExists('user_favorites');
        Schema::dropIfExists('system_access');
        Schema::dropIfExists('systems');
        Schema::dropIfExists('system_categories');
    }
};
