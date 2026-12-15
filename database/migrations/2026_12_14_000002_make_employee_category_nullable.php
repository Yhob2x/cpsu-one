<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table) {
            // Accounts are now created from HRIS at first Google sign-in, and HRIS has no category.
            $table->string('employee_category', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->string('employee_category', 30)->nullable(false)->change();
        });
    }
};
