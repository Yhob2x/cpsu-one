<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FaceID enrolment per account: when and how consent was given, and whether a face template exists in FaceID.
 * No pictures are stored. Withdrawal (delete) keeps the row with withdrawn_at, as a record of the consent history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('person_id', 80)->unique(); // FaceID person_id = the employee ID, e.g. EMP0463
            $table->timestamp('consented_at')->nullable();
            $table->string('consent_method', 60)->nullable();
            $table->timestamp('registered_at')->nullable(); // null = no template in FaceID
            $table->unsignedTinyInteger('samples')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_enrollments');
    }
};
