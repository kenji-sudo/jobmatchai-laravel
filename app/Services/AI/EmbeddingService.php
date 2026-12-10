<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 384-dimension text embeddings. The "http" driver calls a sentence-transformers
 * server (all-MiniLM-L6-v2, as in the thesis). The "local" driver is a
 * deterministic hashed bag-of-words/bigram vector: it needs no model files and
 * rewards shared vocabulary, but it does not capture meaning like MiniLM does.
 */
class EmbeddingService
{
    public function __construct(private readonly SkillExtractor $skills) {}

    /** @return array{vector: list<float>, model: string} */
    public function embed(string $text): array
    {
        $text = $this->skills->canonicalize($text);

        if (config('jobmatch.embedding.driver') === 'http') {
            $vector = $this->remote($text);
            if ($vector !== null) {
                return ['vector' => $vector, 'model' => config('jobmatch.embedding.model')];
            }
        }

        return ['vector' => $this->local($text), 'model' => 'local-hashing-384'];
    }

    /** @param list<float>|null $a @param list<float>|null $b */
    public static function cosine(?array $a, ?array $b): float
    {
        if (! $a || ! $b || count($a) !== count($b)) {
            return 0.0;
        }
        $dot = $na = $nb = 0.0;
        foreach ($a as $i => $x) {
            $y = $b[$i];
            $dot += $x * $y;
            $na += $x * $x;
            $nb += $y * $y;
        }

        return ($na == 0.0 || $nb == 0.0) ? 0.0 : $dot / (sqrt($na) * sqrt($nb));
    }

    private function remote(string $text): ?array
    {
        try {
            $json = Http::timeout(config('jobmatch.embedding.timeout'))
                ->post(config('jobmatch.embedding.url'), ['inputs' => mb_substr($text, 0, 4000)])
                ->throw()->json();
            $vector = is_array($json[0] ?? null) ? $json[0] : $json;
            if (is_array($vector) && count($vector) === config('jobmatch.embedding.dimensions')) {
                return array_map('floatval', $vector);
            }
            Log::warning('Embedding server returned an unexpected shape; using local embeddings.');
        } catch (\Throwable $e) {
            Log::warning('Embedding server unavailable; using local embeddings.', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function local(string $text): array
    {
        $dims = config('jobmatch.embedding.dimensions');
        $vector = array_fill(0, $dims, 0.0);
        $tokens = preg_split('/[^\p{L}\p{N}+#.]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
        $tokens = array_values(array_filter(array_map(fn ($t) => trim($t, '.'), $tokens),
            fn ($t) => mb_strlen($t) > 1 && ! in_array($t, self::STOPWORDS, true)));

        $features = $tokens;
        for ($i = 0; $i < count($tokens) - 1; $i++) {
            $features[] = $tokens[$i].' '.$tokens[$i + 1];
        }

        foreach (array_count_values($features) as $feature => $count) {
            $hash = crc32((string) $feature);
            $sign = ($hash & 1) ? 1.0 : -1.0;
            $vector[($hash >> 1) % $dims] += $sign * (1 + log($count));
        }

        $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector)));

        return $norm > 0 ? array_map(fn ($v) => round($v / $norm, 6), $vector) : $vector;
    }

    private const STOPWORDS = ['the', 'and', 'for', 'with', 'you', 'our', 'are', 'will', 'from', 'this', 'that',
        'have', 'has', 'into', 'your', 'who', 'can', 'able', 'must', 'not', 'all', 'any', 'per', 'of', 'to', 'in',
        'on', 'at', 'an', 'or', 'as', 'is', 'be', 'by', 'we', 'it', 'a'];
}
