<?php

namespace App\Services;

use App\Models\ChatTopic;
use App\Models\Document;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AiInsightService
{
    public function summarizeDocument(Document $document): array
    {
        $document->loadMissing(['comments.user']);
        $comments = $document->comments->take(10)->map(fn ($comment) => sprintf(
            '%s: %s',
            $comment->user?->name ?: 'User',
            $comment->body
        ))->implode("\n");

        $preview = $this->documentTextPreview($document);

        if ($preview) {
            $prompt = "You are an enterprise document assistant.

Read the available document content and give a crisp, useful summary.

Rules:
- Do not explain file metadata, file size, version, folder, upload details, or technical storage details.
- Focus only on the actual document meaning.
- Keep it short, neat, and business-friendly.
- Maximum 6 bullet points.
- If action points are present, add a small 'Actions' section.
- If there are no clear actions, do not force an action section.

Document content:
{$preview}

Reviewer comments:
".($comments ?: 'No comments.')."

Output format:
Summary:
- ...

Actions:
- ...";
        } else {
            $prompt = "You are an enterprise document assistant.

The full document text is not readable directly. Use only the available comments and title context to give a short inferred summary.

Rules:
- Clearly mention that full document content was not available.
- Do not explain file metadata, file size, version, folder, upload details, or technical storage details.
- Keep it short and useful.
- Maximum 5 bullet points.

Document title:
{$document->title}

Reviewer comments:
".($comments ?: 'No comments.')."

Output format:
Summary:
- ...

Actions:
- ...";
        }

        return $this->complete($prompt);
    }

    public function summarizeChatTopic(ChatTopic $topic): array
    {
        $messages = $topic->messages()
            ->with('user')
            ->latest()
            ->take(80)
            ->get()
            ->reverse()
            ->map(fn ($message) => sprintf(
                '%s: %s',
                $message->user?->name ?: 'User',
                $message->body
            ))
            ->implode("\n");

        $prompt = "You are a project management assistant.

Summarize this chat history clearly and briefly.

Rules:
- Focus on what was discussed.
- Mention decisions, pending items, blockers, and next steps only if available.
- Do not write a long report.
- Maximum 8 bullet points.
- Use crisp project-management language.

Topic: {$topic->title}
Status: {$topic->status}

Chat history:
".($messages ?: 'No messages yet.')."

Output format:
Chat Summary:
- ...

Pending / Next Steps:
- ...";

        return $this->complete($prompt);
    }

    private function complete(string $prompt): array
    {
        $provider = strtolower((string) env('AI_PROVIDER', 'openai'));

        return match ($provider) {
            'gemini', 'google' => $this->gemini($prompt),
            default => $this->openAi($prompt),
        };
    }

    private function openAi(string $prompt): array
    {
        $key = env('OPENAI_API_KEY');

        if (! $key) {
            throw new RuntimeException('OPENAI_API_KEY is not configured.');
        }

        $model = env('OPENAI_MODEL', 'gpt-4o-mini');

        $response = Http::withToken($key)
            ->timeout(45)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an enterprise document and project assistant. Be crisp, practical, and specific.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
                'temperature' => 0.2,
            ]);

        if ($response->failed()) {
            throw new RuntimeException($response->json('error.message') ?: 'OpenAI request failed.');
        }

        return [
            'provider' => 'openai',
            'model' => $model,
            'summary' => trim((string) $response->json('choices.0.message.content')),
        ];
    }

    private function gemini(string $prompt): array
    {
        $key = env('GEMINI_API_KEY');

        if (! $key) {
            throw new RuntimeException('GEMINI_API_KEY is not configured.');
        }

        $model = env('GEMINI_MODEL', 'gemini-1.5-flash');

        $response = Http::timeout(45)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}", [
                'contents' => [[
                    'parts' => [[
                        'text' => "You are an enterprise document and project assistant. Be crisp, practical, and specific.\n\n".$prompt,
                    ]],
                ]],
                'generationConfig' => [
                    'temperature' => 0.2,
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException($response->json('error.message') ?: 'Gemini request failed.');
        }

        return [
            'provider' => 'gemini',
            'model' => $model,
            'summary' => trim((string) $response->json('candidates.0.content.parts.0.text')),
        ];
    }

    private function documentTextPreview(Document $document): string
    {
        if (! Storage::disk('public')->exists($document->path)) {
            return '';
        }

        $extension = strtolower(pathinfo($document->original_name ?: $document->path, PATHINFO_EXTENSION));

        $textTypes = [
            'txt',
            'md',
            'csv',
            'json',
            'log',
            'xml',
            'html',
        ];

        $isText = str_starts_with((string) $document->mime, 'text/')
            || in_array($extension, $textTypes, true);

        if (! $isText || (int) $document->size > 1024 * 1024) {
            return '';
        }

        return mb_substr(Storage::disk('public')->get($document->path), 0, 12000);
    }
}