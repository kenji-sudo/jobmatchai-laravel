<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Match_Scores: pair-specific outputs only (no repeated embeddings). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->decimal('cosine_similarity', 6, 4);
            $table->decimal('rf_match_score', 5, 2); // 0-100 ranking score
            $table->string('model_version', 60);
            $table->json('shap_feature_weights');
            $table->text('missing_skills_summary')->nullable();
            $table->timestamps();
            $table->unique(['resume_id', 'job_posting_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_scores');
    }
};
