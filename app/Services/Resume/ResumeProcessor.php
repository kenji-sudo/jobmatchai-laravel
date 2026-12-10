<?php

namespace App\Services\Resume;

use App\Models\JobPosting;
use App\Models\Resume;
use App\Services\AI\EmbeddingService;
use App\Services\AI\PiiMasker;
use App\Services\AI\SkillExtractor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pipeline: extract text -> mask PII -> map skills to ontology -> embed.
 * Skills and embeddings are computed from the *masked* text (thesis Process 3.0).
 */
class ResumeProcessor
{
    public function __construct(
        private readonly ResumeTextExtractor $extractor,
        private readonly PiiMasker $masker,
        private readonly SkillExtractor $skills,
        private readonly EmbeddingService $embeddings,
    ) {}

    public function process(Resume $resume): Resume
    {
        $resume->loadMissing('profile');
        $path = Storage::disk(config('jobmatch.resume.disk'))->path($resume->storage_path);
        $extension = pathinfo($resume->original_filename, PATHINFO_EXTENSION);

        $text = $this->extractor->extract($path, $extension);
        $masked = $this->masker->mask($text, $resume->profile);
        $found = $this->skills->extract($masked);
        $embedding = $this->embeddings->embed($masked);

        DB::transaction(function () use ($resume, $text, $masked, $found, $embedding) {
            $resume->update([
                'extracted_text' => $text,
                'anonymized_text' => $masked,
                'embedding' => $embedding['vector'],
                'embedding_model' => $embedding['model'],
                'processing_error' => null,
            ]);

            $resume->skills()->sync(collect($found)->mapWithKeys(fn ($f, $id) => [$id => [
                // More mentions, or listing under Skills/Certifications, suggests higher proficiency.
                'proficiency_level' => min(5, 1 + $f['mentions'] + (in_array($f['source_section'], ['skills', 'certifications']) ? 1 : 0)),
                'source_section' => $f['source_section'],
            ]])->all());

            // Scores against this version are stale now.
            $resume->matchScores()->delete();
        });

        return $resume->refresh();
    }

    public function embedJob(JobPosting $job): void
    {
        $embedding = $this->embeddings->embed($job->matchingText());
        $job->forceFill(['embedding' => $embedding['vector'], 'embedding_model' => $embedding['model']])->saveQuietly();
        \App\Models\MatchScore::where('job_posting_id', $job->id)->delete();
    }
}
