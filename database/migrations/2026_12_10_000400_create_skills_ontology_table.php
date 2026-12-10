<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Skills_Ontology plus the Resume_Skills and Job_Skills bridge tables. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skills_ontology', function (Blueprint $table) {
            $table->id();
            $table->string('canonical_name')->unique();
            $table->string('category', 20); // technical | soft | certification
            $table->json('aliases')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('resume_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills_ontology')->cascadeOnDelete();
            $table->unsignedTinyInteger('proficiency_level')->default(2); // 1-5
            $table->string('source_section', 40)->nullable();
            $table->timestamps();
            $table->unique(['resume_id', 'skill_id']);
        });

        Schema::create('job_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills_ontology')->cascadeOnDelete();
            $table->boolean('is_required')->default(true);
            $table->unsignedTinyInteger('priority_weight')->default(1); // 1-5
            $table->timestamps();
            $table->unique(['job_posting_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_skills');
        Schema::dropIfExists('resume_skills');
        Schema::dropIfExists('skills_ontology');
    }
};
