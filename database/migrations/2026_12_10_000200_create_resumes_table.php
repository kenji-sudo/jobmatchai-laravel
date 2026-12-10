<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Resumes: one profile -> many versions. extracted_text (PDF/DOCX parser),
 * anonymized_text (PII masking), is_primary, 384-d embedding.
 * The embedding is stored as JSON so the app runs on SQLite/MySQL/PostgreSQL;
 * see README for switching to a pgvector VECTOR(384) column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_seeker_profile_id')->constrained()->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('storage_path');
            $table->string('mime_type', 120);
            $table->unsignedInteger('file_size');
            $table->longText('extracted_text')->nullable();
            $table->longText('anonymized_text')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->json('embedding')->nullable();
            $table->string('embedding_model', 80)->nullable();
            $table->string('processing_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resumes');
    }
};
