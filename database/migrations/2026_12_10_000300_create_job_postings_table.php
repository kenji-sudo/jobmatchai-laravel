<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Job_Postings: one employer user -> many postings, each with its own embedding. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_id')->constrained('users')->cascadeOnDelete();
            // Set when the Career Center encodes the vacancy on the employer's behalf.
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('employment_type', 20); // full_time | part_time | contract
            $table->decimal('min_experience_years', 4, 1)->default(0);
            $table->string('salary_benefits')->nullable();
            $table->string('location')->nullable();
            $table->json('target_programs')->nullable();
            $table->date('deadline')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | closed
            $table->json('embedding')->nullable();
            $table->string('embedding_model', 80)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
