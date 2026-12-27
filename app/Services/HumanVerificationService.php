<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use App\Exceptions\TeraboxException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class HumanVerificationService
{
    private const CHALLENGE_PREFIX = 'terabox:human:challenge:';

    private const PASS_PREFIX = 'terabox:human:pass:';

    /**
     * Issue a signed one-time human challenge.
     *
     * @return array{token: string, question: string, expires_in: int}
     */
    public function issueChallenge(): array
    {
        $a = random_int(3, 19);
        $b = random_int(2, 15);
        $useAdd = random_int(0, 1) === 1 || $a <= $b;

        if ($useAdd) {
            $question = "What is {$a} + {$b}?";
            $answer = (string) ($a + $b);
        } else {
            $question = "What is {$a} - {$b}?";
            $answer = (string) ($a - $b);
        }

        $id = Str::random(24);
        Cache::put(self::CHALLENGE_PREFIX.$id, hash('sha256', $answer), 600);
        $sig = hash_hmac('sha256', $id, (string) config('app.key'));

        return [
            'token' => "{$id}.{$sig}",
            'question' => $question,
            'expires_in' => 600,
        ];
    }

    /**
     * Verify a challenge response and mint a 30-minute pass token bound to the client IP.
     */
    public function verifyChallenge(string $token, string $answer, string $ip): string
    {
        if (! $this->consumeAndValidateChallenge($token, $answer)) {
            throw new TeraboxException('Human verification answer is incorrect or expired.', 403, null, 'human_verification_required');
        }

        return $this->mintPassToken($ip);
    }

    /**
     * Determine whether the incoming request is allowed past guest bot verification.
     */
    public function isVerifiedRequest(Request $request): bool
    {
        if (! config('terabox.require_guest_human_verify', true)) {
            return true;
        }

        // Logged-in users automatically bypass guest human verification
        if ($request->user() !== null) {
            return true;
        }

        // API-token / API-key authenticated requests bypass browser human verification
        if ($request->attributes->get('api_token') !== null) {
            return true;
        }

        $apiKey = $request->header('X-API-Key')
            ?: $request->bearerToken()
            ?: $request->query('api_key')
            ?: $request->query('key');
        if (is_string($apiKey) && trim($apiKey) !== '') {
            return true;
        }

        // Check reusable 30-minute pass token
        $pass = $request->input('human_pass') ?? $request->header('X-Human-Pass');
        if (is_string($pass) && trim($pass) !== '' && $this->isValidPassToken(trim($pass), (string) $request->ip())) {
            return true;
        }

        // Check inline one-time challenge token + answer
        $token = $request->input('human_token');
        $answer = $request->input('human_answer');
        if (is_string($token) && is_string($answer) && trim($token) !== '' && trim($answer) !== '') {
            return $this->consumeAndValidateChallenge(trim($token), trim($answer));
        }

        return false;
    }

    private function consumeAndValidateChallenge(string $token, string $answer): bool
    {
        if (! str_contains($token, '.')) {
            return false;
        }

        [$id, $sig] = explode('.', $token, 2);
        $expectedSig = hash_hmac('sha256', $id, (string) config('app.key'));
        if (! hash_equals($expectedSig, $sig)) {
            return false;
        }

        $storedHash = Cache::pull(self::CHALLENGE_PREFIX.$id);
        if (! is_string($storedHash) || $storedHash === '') {
            return false;
        }

        return hash_equals($storedHash, hash('sha256', trim($answer)));
    }

    private function mintPassToken(string $ip): string
    {
        $id = Str::random(24);
        Cache::put(self::PASS_PREFIX.$id, hash('sha256', $ip), 1800);
        $sig = hash_hmac('sha256', "{$id}|{$ip}", (string) config('app.key'));

        return "{$id}.{$sig}";
    }

    private function isValidPassToken(string $pass, string $ip): bool
    {
        if (! str_contains($pass, '.')) {
            return false;
        }

        [$id, $sig] = explode('.', $pass, 2);
        $expectedSig = hash_hmac('sha256', "{$id}|{$ip}", (string) config('app.key'));
        if (! hash_equals($expectedSig, $sig)) {
            return false;
        }

        $ipHash = Cache::get(self::PASS_PREFIX.$id);

        return is_string($ipHash) && hash_equals($ipHash, hash('sha256', $ip));
    }
}
