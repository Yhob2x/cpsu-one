<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // oidc, saml and api were never implemented and already opened the plain URL, exactly like 'link'.
    public function up(): void
    {
        DB::table('systems')->whereIn('integration_method', ['oidc', 'saml', 'api'])->update(['integration_method' => 'link']);
    }

    public function down(): void
    {
        // Nothing to restore: the old values behaved the same as 'link'.
    }
};
