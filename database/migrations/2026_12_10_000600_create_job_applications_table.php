<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Job_Applications: voluntary application, submitted resume version, interview unmasking audit. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_seeker_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('submitted')->index();
            $table->text('cover_note')->nullable();
            $table->boolean('is_identity_unmasked')->default(false);
            $table->timestamp('unmask_requested_at')->nullable();
            $table->timestamp('unmask_approved_at')->nullable();
            $table->timestamps();
            $table->unique(['job_seeker_profile_id', 'job_posting_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
