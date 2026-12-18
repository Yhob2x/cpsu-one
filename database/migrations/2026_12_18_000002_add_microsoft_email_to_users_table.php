<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Microsoft 365 account each employee connected to Messages (Teams), set by their first Teams sign-in
 * (CPSU's Microsoft addresses differ from the HRIS email). Unique: one Microsoft account, one CPSU ONE account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('microsoft_email')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['microsoft_email']);
            $table->dropColumn('microsoft_email');
        });
    }
};
