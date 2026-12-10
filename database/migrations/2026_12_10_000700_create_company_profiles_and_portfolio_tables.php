<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Panel revisions (Dec 9, 2026):
 *  - company_profiles: set up immediately after an employer verifies their email; industry is a dropdown.
 *  - portfolio_items: student/alumni portfolio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('industry', 80);
            $table->text('description');
            $table->string('address');
            $table->string('website')->nullable();
            $table->string('contact_person', 120);
            $table->string('contact_number', 40);
            $table->boolean('managed_by_career_center')->default(false);
            $table->timestamps();
        });

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_seeker_profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('project_type', 40);
            $table->text('description');
            $table->string('url')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_items');
        Schema::dropIfExists('company_profiles');
    }
};
