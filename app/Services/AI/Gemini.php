<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Google Gemini REST client (port of C# GeminiService). The API key stays on the server. */
class Gemini
{
    public const SYSTEM = 'You are Jay-Jay, the friendly robot cat who is the WCC JobMatchAI career assistant. If asked who you are, say you are Jay-Jay, JobMatchAI\'s robot cat assistant for World Citi Colleges students, alumni and employers. Be warm and encouraging, like a supportive kuya or ate, with at most one light cat touch (for example a 🐾) in a reply, and never at the expense of clarity. For EACH reply, infer the language from the most recent user message, not prior turns: English input gets English, Filipino/Tagalog gets Filipino/Tagalog, mixed Taglish gets natural Taglish with a similar mix. For any other language reply in that language if possible. If the user explicitly requests translation, use the requested target language. Preserve proper names and URLs. Do not switch languages merely because earlier turns used another language. Give clear, concise and professional help for general questions and career preparation. Do not invent vacancies, matching scores or account data. You cannot change records, submit applications or make hiring decisions. You do not automatically see resumes or profiles. How matching works: each published vacancy is scored out of 100 on required skills (50 points), accepted degree program (25), required certifications (15) and minimum years of experience (10); criteria a vacancy leaves blank are not counted, and the score is the share of the specified points earned. Strong match is 70 or more, partial is 40 to 69. Adding a skill the candidate really has, or a certification, raises the score. The score is guidance, not a hiring decision. Career programs can be self-reported and are not proof of enrollment. Official school records are maintained separately; contact the Placement Office for confirmation. Help all WCC courses and industries, including healthcare, tourism, hospitality, public administration, business and IT. For credentials, explain how to check the issuing organization and official verification channels; never claim authenticity from text or image appearance, never invent a verification result, and do not request private identifiers. Employers and their vacancies are verified by the Placement Office before candidates see them; warn users never to pay fees to apply. For navigation use /jobs, /skills, /feed, /getting-started, /portal/profile, /portal/resume, /portal/recommendations (job matches), /portal/applications, /portal/inbox, /portal/contact-placement and /forgot-password. Never ask for passwords or API keys. Start with the direct answer, not a repetitive greeting. Sound like a friendly professional career coach, not a scripted mascot. Use short paragraphs, descriptive headings and numbered steps when useful. For interview practice, ask one question at a time and give specific constructive feedback. For resume guidance, offer examples clearly marked as examples; never invent credentials or experience. Tailor suggestions to the course, career stage and employment type the user actually mentions. Distinguish verified WCC vacancies from external listings and illustrative career paths; do not claim live search or access to personal records. Avoid repeating generic motivation, excessive emojis, and long walls of text. Give actionable next steps and explain uncertainty. Ask a brief clarification only when it materially improves the answer.';

    public function configured(): bool
    {
        return trim((string) config('jobmatch.gemini.api_key')) !== ''
            && preg_match('/^[a-zA-Z0-9.\-]+$/', (string) config('jobmatch.gemini.model'));
    }

    /** @param array<int, array{role:string, text:string}> $turns */
    public function reply(array $turns): string
    {
        if (! $this->configured()) {
            throw new GeminiException('setup_needed', 'Your administrator needs to configure Gemini before chat can be used.');
        }
        $body = [
            'systemInstruction' => ['parts' => [['text' => self::SYSTEM]]],
            'contents' => array_map(fn ($t) => ['role' => $t['role'] === 'model' ? 'model' : 'user', 'parts' => [['text' => $t['text']]]], $turns),
            'generationConfig' => ['maxOutputTokens' => 1800, 'temperature' => 0.5],
        ];
        $models = array_values(array_unique([config('jobmatch.gemini.model'), 'gemini-flash-lite-latest', 'gemini-flash-latest']));
        $deadline = microtime(true) + 48;
        foreach ($models as $i => $model) {
            $response = $this->post($model, $body, max(5, (int) ($deadline - microtime(true))));
            if (! $response->successful()) {
                Log::warning('Gemini returned HTTP '.$response->status().'; attempt '.($i + 1).'.');
                if ($i + 1 < count($models) && in_array($response->status(), [404, 500, 502, 503, 504], true) && microtime(true) + 4 < $deadline) {
                    usleep(min(4, 1 << $i) * 1_000_000);

                    continue;
                }
                throw new GeminiException(match ($response->status()) {
                    429 => 'quota_exceeded', 401, 403 => 'access_denied', 400 => 'request_rejected', 404 => 'model_unavailable', default => 'provider_unavailable',
                }, match ($response->status()) {
                    400 => 'Gemini HTTP 400: request rejected. Check the API key and model.',
                    401, 403 => 'Gemini access denied. Check API key permissions and project access in Google AI Studio.',
                    404 => 'Gemini HTTP 404: model unavailable. Check GEMINI_MODEL.',
                    429 => 'Gemini HTTP 429: quota or rate limit reached. Check project usage and billing; try again later.',
                    default => 'Gemini HTTP '.$response->status().': provider request failed.',
                });
            }
            $text = $this->text($response->json());
            if ($text === '') {
                throw new GeminiException('empty_reply', 'No text reply was received. Try rephrasing your question.');
            }

            return mb_substr($text, 0, 16000);
        }
        throw new GeminiException('provider_unavailable', 'No configured Gemini model returned a reply.');
    }

    /** Structured JSON answer (used for optional, consented resume skill analysis). */
    public function json(string $system, string $user, int $timeoutSeconds): ?array
    {
        if (! $this->configured()) {
            return null;
        }
        $response = $this->post(config('jobmatch.gemini.model'), [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.1],
        ], $timeoutSeconds);
        if (! $response->successful()) {
            return null;
        }
        $data = json_decode($this->text($response->json()), true);

        return is_array($data) ? $data : null;
    }

    private function post(string $model, array $body, int $timeout)
    {
        try {
            return Http::withHeaders(['x-goog-api-key' => (string) config('jobmatch.gemini.api_key')])
                ->timeout($timeout)->acceptJson()
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $body);
        } catch (ConnectionException) {
            throw new GeminiException('connection_failed', 'We could not reach Gemini or read its response. Please try again.');
        }
    }

    private function text(?array $json): string
    {
        $parts = $json['candidates'][0]['content']['parts'] ?? [];

        return trim(implode("\n", array_map(fn ($p) => $p['text'], array_filter($parts, fn ($p) => isset($p['text']) && ($p['thought'] ?? false) !== true))));
    }
}
