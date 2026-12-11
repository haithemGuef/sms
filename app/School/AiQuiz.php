<?php

namespace App\School;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AiQuiz
{
    public static function questions(string $title, string $subject, string $className): array
    {
        $provider = trim((string) config('sms.ai_provider'));
        $key = trim((string) config('sms.ai_key'));
        if ($provider === '' || $key === '') {
            throw ValidationException::withMessages([
                'form' => 'The AI provider is not connected. Create the quiz manually.',
            ]);
        }

        $payload = [
            'model' => config('sms.ai_model') ?: 'gpt-4o-mini',
            'temperature' => 0.4,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => 'You write school quiz questions and return JSON only.'],
                ['role' => 'user', 'content' => self::prompt($title, $subject, $className)],
            ],
        ];

        $response = self::post($key, $payload);
        if ($response && $response->status() === 400) {
            unset($payload['response_format']);
            $response = self::post($key, $payload);
        }

        if (! $response) {
            throw ValidationException::withMessages([
                'form' => 'The AI call failed. Create the quiz manually. Nothing was stored.',
            ]);
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw ValidationException::withMessages([
                'form' => 'The AI provider rejected the API key. Nothing was stored.',
            ]);
        }

        if ($response->status() === 429) {
            $detail = strtolower((string) data_get($response->json(), 'error.message'));
            throw ValidationException::withMessages([
                'form' => str_contains($detail, 'credit')
                    ? 'The AI provider has no credits left. Add credits, then try again. Nothing was stored.'
                    : 'The AI provider is busy. Try again in a moment. Nothing was stored.',
            ]);
        }

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'form' => 'The AI call failed. Create the quiz manually. Nothing was stored.',
            ]);
        }

        $content = (string) data_get($response->json(), 'choices.0.message.content');
        $questions = self::parse($content);
        if ($questions === []) {
            throw ValidationException::withMessages([
                'form' => 'The AI call failed. Create the quiz manually. Nothing was stored.',
            ]);
        }

        return $questions;
    }

    private static function post(string $key, array $payload): ?Response
    {
        try {
            return Http::timeout(40)
                ->withToken($key)
                ->acceptJson()
                ->post(self::url(), $payload);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function url(): string
    {
        $url = rtrim((string) (config('sms.ai_url') ?: 'https://api.openai.com/v1/chat/completions'), '/');
        if (! str_ends_with($url, '/chat/completions')) {
            $url .= '/chat/completions';
        }

        return $url;
    }

    private static function prompt(string $title, string $subject, string $className): string
    {
        return 'Subject: '.$subject.'. Class: '.$className.'. Quiz title: '.$title.'. '
            .'Return JSON only in this shape: {"questions":[{"prompt":"...","option_a":"...","option_b":"...","correct":"a"}]}. '
            .'Write 4 questions that match the title and subject. Each question has exactly two different options. '
            .'correct is "a" or "b". Keep each option under 200 characters.';
    }

    private static function parse(string $content): array
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $content) ?? $content;
        $decoded = json_decode($content, true);
        $items = is_array($decoded) ? ($decoded['questions'] ?? null) : null;
        if (! is_array($items)) {
            return [];
        }

        $questions = [];
        foreach ($items as $item) {
            if (! is_array($item) || count($questions) >= 6) {
                continue;
            }
            $prompt = self::clip((string) ($item['prompt'] ?? ''), 1000);
            $optionA = self::clip((string) ($item['option_a'] ?? ''), 500);
            $optionB = self::clip((string) ($item['option_b'] ?? ''), 500);
            $correct = strtolower(trim((string) ($item['correct'] ?? '')));
            if ($correct === strtolower($optionA)) {
                $correct = 'a';
            }
            if ($correct === strtolower($optionB)) {
                $correct = 'b';
            }
            if ($prompt === '' || $optionA === '' || $optionB === '' || strcasecmp($optionA, $optionB) === 0 || ! in_array($correct, ['a', 'b'], true)) {
                continue;
            }
            $questions[] = [
                'prompt' => $prompt,
                'option_a' => $optionA,
                'option_b' => $optionB,
                'correct' => $correct,
            ];
        }

        return $questions;
    }

    private static function clip(string $value, int $limit): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return mb_strlen($value) > $limit ? mb_substr($value, 0, $limit) : $value;
    }
}
