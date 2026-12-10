<?php

namespace App\Http\Controllers;

use App\Models\AssistantMessage;
use App\Services\AI\Gemini;
use App\Services\AI\GeminiException;
use Illuminate\Http\Request;

/**
 * Jay-Jay, the Gemini career assistant (port of the C# AssistantController). Gemini is called from the server only;
 * the API key never reaches the browser. History is kept per account; the last 10 turns are sent as context.
 */
class AssistantController extends Controller
{
    public const HISTORY_LIMIT = 500;
    private const CONTEXT_TURNS = 10;

    public function __construct(private Gemini $gemini) {}

    private function history()
    {
        return AssistantMessage::query()->where('user_id', $this->me()->id)->orderBy('id')->get(['role', 'text']);
    }

    private function consented(Request $request, $history): bool
    {
        return $request->session()->get('chat-consent') === '1' || $history->isNotEmpty();
    }

    public function index(Request $request)
    {
        $history = $this->history();

        return view('assistant.index', ['configured' => $this->gemini->configured(), 'messages' => $history, 'consent' => $this->consented($request, $history)]);
    }

    /** The conversation so far, for the floating cat chat window. */
    public function state(Request $request)
    {
        $history = $this->history();

        return response()->json(['configured' => $this->gemini->configured(), 'consent' => $this->consented($request, $history),
            'messages' => $history->map(fn ($t) => ['role' => $t->role, 'text' => $t->text])->values()]);
    }

    public function send(Request $request)
    {
        $message = trim((string) $request->input('message', ''));
        if (mb_strlen($message) < 1 || mb_strlen($message) > 2000 || (string) $request->input('consent') !== '1') {
            return response()->json(['error' => 'Check your message and consent before sending.'], 400);
        }
        if (! $this->gemini->configured()) {
            return response()->json(['code' => 'setup_needed', 'error_code' => 'setup_needed', 'error' => 'Gemini setup is needed.'], 503);
        }
        $history = $this->history();
        if ($history->count() >= self::HISTORY_LIMIT) {
            return response()->json(['code' => 'history_limit', 'error_code' => 'history_limit',
                'error' => 'This conversation has reached its limit. Your history is still available. Clear the conversation to begin again.'], 409);
        }
        // Bound the provider context to recent turns and the new question.
        $context = $history->slice(-self::CONTEXT_TURNS)->map(fn ($t) => ['role' => $t->role, 'text' => $t->text])->values()->all();
        $context[] = ['role' => 'user', 'text' => $message];
        try {
            $reply = $this->gemini->reply($context);
        } catch (GeminiException $e) {
            return response()->json(['code' => $e->codeName, 'error_code' => $e->codeName, 'error' => $e->getMessage()], 503);
        }
        $me = $this->me();
        AssistantMessage::insert([
            ['user_id' => $me->id, 'role' => 'user', 'text' => $message, 'created_at' => now()],
            ['user_id' => $me->id, 'role' => 'model', 'text' => $reply, 'created_at' => now()],
        ]);
        $request->session()->put('chat-consent', '1');

        return response()->json(['reply' => $reply]);
    }

    /** Deletes this account's chat history (C# could only reset it by signing out). */
    public function clear(Request $request)
    {
        AssistantMessage::query()->where('user_id', $this->me()->id)->delete();
        $request->session()->forget('chat-consent');

        return $request->expectsJson() ? response()->noContent() : redirect('/portal/assistant')->with('Success', 'Conversation cleared.');
    }
}
