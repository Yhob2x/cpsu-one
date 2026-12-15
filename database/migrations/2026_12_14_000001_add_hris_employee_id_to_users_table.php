<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // HRIS permanent employee id (data.id from /v1/employees/check-email), set at first Google sign-in.
            $table->unsignedBigInteger('hris_employee_id')->nullable()->unique()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['hris_employee_id']);
            $table->dropColumn('hris_employee_id');
        });
    }
};
