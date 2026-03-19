<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Calls OpenAI to generate a financial roast from parsed bank transactions.
 */
class RoastService
{
    private const OPENAI_URL = 'https://api.openai.com/v1/chat/completions';
    private const MODEL = 'gpt-4o-mini';
    private const MAX_TRANSACTIONS = 200;
    private const TIMEOUT_SECONDS = 30;
    private const MAX_RETRIES = 2;

    private readonly string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.openai.key', '');
    }

    /**
     * Generate a roast from parsed transactions.
     *
     * @param  array<int, array{date: string, description: string, amount: float}>  $transactions
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    public function roast(array $transactions): array
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        // Limit to most recent N transactions to keep token count sane
        $transactions = array_slice($transactions, -self::MAX_TRANSACTIONS);

        // Sanitise: remove potential PII (account/sort codes) from descriptions
        $transactions = array_map([$this, 'sanitiseTransaction'], $transactions);

        $prompt = $this->buildPrompt($transactions);
        $response = $this->callOpenAI($prompt);

        return $this->parseResponse($response);
    }

    /**
     * Mask account numbers and sort codes from transaction descriptions.
     *
     * @param  array{date: string, description: string, amount: float}  $tx
     * @return array{date: string, description: string, amount: float}
     */
    private function sanitiseTransaction(array $tx): array
    {
        $desc = $tx['description'];

        // Mask UK sort codes (xx-xx-xx or xxxxxx)
        $desc = preg_replace('/\b\d{2}-\d{2}-\d{2}\b/', '[SORT-CODE]', (string) $desc);
        // Mask UK account numbers (8 digits)
        $desc = preg_replace('/\b\d{8}\b/', '[ACCOUNT]', (string) $desc);
        // Mask card numbers (partial or full)
        $desc = preg_replace('/\b\d{4}[\s-]?\d{4}[\s-]?\d{4}[\s-]?\d{0,4}\b/', '[CARD]', (string) $desc);

        $tx['description'] = $desc;

        return $tx;
    }

    /**
     * Build the transaction summary string for the prompt.
     */
    private function buildPrompt(array $transactions): string
    {
        $lines = [];
        foreach ($transactions as $tx) {
            $amount = number_format(abs((float) $tx['amount']), 2);
            $type = ((float) $tx['amount']) < 0 ? 'EXPENSE' : 'INCOME';
            $lines[] = "{$tx['date']} | {$type} | {$tx['description']} | {$amount}";
        }

        return implode("\n", $lines);
    }

    /**
     * Call OpenAI with retry logic.
     */
    private function callOpenAI(string $transactionData): string
    {
        $systemPrompt = <<<'PROMPT'
You are a savage-but-helpful financial advisor crossed with a stand-up comedian. 
You NEVER lie about the numbers — you analyse the ACTUAL transactions given.
You find the most embarrassing, ridiculous, and avoidable spending patterns.
Your roasts are specific to what you actually see — not generic.
You are witty, punchy, and genuinely helpful underneath the savagery.

Return ONLY valid JSON — no markdown, no explanation, no code fences. Pure JSON.

The JSON must have this exact structure:
{
  "grade": "C",
  "monthly_leak_total": 347,
  "currency_symbol": "£",
  "leaks": [
    {"category": "Subscriptions", "amount": 89, "roast_comment": "...", "icon": "📺"},
    {"category": "Coffee & Cafes", "amount": 127, "roast_comment": "...", "icon": "☕"},
    {"category": "Food Delivery", "amount": 94, "roast_comment": "...", "icon": "🚗"},
    {"category": "ATM & Bank Fees", "amount": 22, "roast_comment": "...", "icon": "🏧"},
    {"category": "Impulse Buys", "amount": 15, "roast_comment": "...", "icon": "🛒"}
  ],
  "main_roast": "...",
  "tips": ["...", "...", "..."]
}

Rules:
- grade: A (excellent) through F (financial disaster). Be honest — most people are C or D.
- monthly_leak_total: sum of the leak amounts. Calculate this from actual transactions.
- currency_symbol: detect from transaction amounts or default to £.
- leaks: exactly 5 categories. Find the REAL top 5 wasteful spending areas. Use specific numbers you can verify.
- roast_comment: make it SPECIFIC to what you see. "You spent £X on Y, Z times this month" beats generic.
- main_roast: 1-2 punchy sentences. Go for the jugular. Make it shareable.
- tips: 3 SPECIFIC, actionable tips based on what you actually see. Not generic advice.
PROMPT;

        $lastException = null;

        for ($attempt = 0; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                $response = Http::withToken($this->apiKey)
                    ->timeout(self::TIMEOUT_SECONDS)
                    ->post(self::OPENAI_URL, [
                        'model' => self::MODEL,
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => "Here are the bank transactions to roast:\n\n" . $transactionData],
                        ],
                        'response_format' => ['type' => 'json_object'],
                        'temperature' => 0.8,
                        'max_tokens' => 1500,
                    ]);

                if ($response->failed()) {
                    $error = $response->json('error.message', 'Unknown OpenAI error');
                    throw new RuntimeException("OpenAI API error: {$error}");
                }

                $content = $response->json('choices.0.message.content');

                if (! $content) {
                    throw new RuntimeException('Empty response from OpenAI.');
                }

                return $content;
            } catch (RuntimeException $e) {
                $lastException = $e;
                if ($attempt < self::MAX_RETRIES) {
                    sleep(1 * ($attempt + 1)); // exponential back-off
                }
            } catch (\Exception $e) {
                $lastException = new RuntimeException($e->getMessage(), 0, $e);
                if ($attempt < self::MAX_RETRIES) {
                    sleep(1 * ($attempt + 1));
                }
            }
        }

        throw $lastException ?? new RuntimeException('Failed to get response from OpenAI after retries.');
    }

    /**
     * Parse and validate the OpenAI JSON response.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    private function parseResponse(string $json): array
    {
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('OpenAI returned invalid JSON: ' . json_last_error_msg());
        }

        // Validate required fields
        $required = ['grade', 'monthly_leak_total', 'leaks', 'main_roast', 'tips'];
        foreach ($required as $field) {
            if (! isset($data[$field])) {
                throw new RuntimeException("OpenAI response missing required field: {$field}");
            }
        }

        // Ensure defaults for optional fields
        $data['currency_symbol'] ??= '£';

        // Sanitise leaks array
        if (! is_array($data['leaks'])) {
            $data['leaks'] = [];
        }

        $data['leaks'] = array_map(function ($leak) {
            return [
                'category' => (string) ($leak['category'] ?? 'Other'),
                'amount' => (float) ($leak['amount'] ?? 0),
                'roast_comment' => (string) ($leak['roast_comment'] ?? ''),
                'icon' => (string) ($leak['icon'] ?? '💸'),
            ];
        }, (array) $data['leaks']);

        // Sanitise tips
        $data['tips'] = array_values(array_filter(
            is_array($data['tips']) ? $data['tips'] : [],
            fn ($t) => is_string($t) && trim($t) !== ''
        ));

        return $data;
    }
}
