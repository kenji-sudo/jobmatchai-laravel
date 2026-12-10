<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Job_Seeker_Profiles: 1 user -> 0..1 profile (graduating student or alumni). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_seeker_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('seeker_type', 30); // graduating_student | alumni
            $table->string('full_name');
            $table->string('phone_number', 40)->nullable();
            $table->string('home_address')->nullable();
            $table->string('academic_program')->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->decimal('years_of_experience', 4, 1)->default(0);
            $table->text('qualifications_summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_seeker_profiles');
    }
};
