<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HRIS is the only source of employee information. CPSU ONE no longer keeps campuses and offices:
 * announcement targeting, role scopes and service owner offices are removed, and an employee's
 * campus and office are kept only as the text HRIS last reported (display only).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Guarded so a run that stopped part-way (MySQL DDL is not transactional) can be resumed.
        if (Schema::hasColumn('employee_profiles', 'campus_id')) {
            Schema::table('employee_profiles', function (Blueprint $table) {
                $table->string('campus')->nullable()->after('employee_number');
                $table->string('office')->nullable()->after('campus');
            });

            // Keep what people see on their profile until their next sign-in refreshes it from HRIS.
            foreach (DB::table('employee_profiles')->get(['id', 'campus_id', 'office_id']) as $p) {
                DB::table('employee_profiles')->where('id', $p->id)->update([
                    'campus' => $p->campus_id ? DB::table('campuses')->where('id', $p->campus_id)->value('name') : null,
                    'office' => $p->office_id ? DB::table('offices')->where('id', $p->office_id)->value('name') : null,
                ]);
            }

            Schema::table('employee_profiles', function (Blueprint $table) {
                $table->dropConstrainedForeignId('office_id');
                $table->dropConstrainedForeignId('campus_id');
            });
        }
        if (Schema::hasColumn('user_roles', 'campus_id')) {
            Schema::table('user_roles', function (Blueprint $table) {
                $table->dropConstrainedForeignId('office_id');
                $table->dropConstrainedForeignId('campus_id');
            });
        }
        Schema::table('systems', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsible_office_id');
        });

        // The Campuses & Offices admin module is gone; so is its permission (role links cascade).
        DB::table('permissions')->where('slug', 'organization.manage')->delete();

        // Targeted announcements become university-wide.
        Schema::dropIfExists('announcement_targets');
        Schema::dropIfExists('offices');
        Schema::dropIfExists('campuses');
    }

    public function down(): void
    {
        Schema::create('campuses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('offices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['campus_id', 'code']);
        });
        Schema::create('announcement_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('office_id')->nullable()->constrained()->cascadeOnDelete();
        });
        Schema::table('systems', function (Blueprint $table) {
            $table->foreignId('responsible_office_id')->nullable()->constrained('offices')->nullOnDelete();
        });
        Schema::table('user_roles', function (Blueprint $table) {
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('office_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('office_id')->nullable()->constrained()->nullOnDelete();
            $table->dropColumn(['campus', 'office']);
        });
    }
};
