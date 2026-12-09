<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;

class PasswordEntropyEstimatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'password-entropy-estimator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Password Entropy & Strength Estimator',
            'short_description' => 'Estimate Shannon/charset password entropy bits, brute-force crack time, and character class coverage without logging passwords.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'key',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Entropy Bits = Length × log2(Character Pool Size). Never stores or logs tested passwords.',
            'example_input' => ['password' => 'Correct-Horse-Battery-99!'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'password', 'label' => 'Password / Passphrase to Test (never logged)', 'type' => 'text', 'default' => '', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['password' => ['required', 'string', 'max:256']];
    }

    public function execute(array $input): array
    {
        $pw = $input['password'];
        $len = mb_strlen($pw);
        $pool = 0;

        $hasLower = (bool) preg_match('/[a-z]/', $pw);
        $hasUpper = (bool) preg_match('/[A-Z]/', $pw);
        $hasDigit = (bool) preg_match('/[0-9]/', $pw);
        $hasSymbol = (bool) preg_match('/[^a-zA-Z0-9]/', $pw);

        if ($hasLower) {
            $pool += 26;
        }
        if ($hasUpper) {
            $pool += 26;
        }
        if ($hasDigit) {
            $pool += 10;
        }
        if ($hasSymbol) {
            $pool += 33;
        }

        $entropy = $pool > 0 ? $len * log($pool, 2) : 0.0;
        $strength = match (true) {
            $entropy >= 80 => 'Very Strong',
            $entropy >= 60 => 'Strong',
            $entropy >= 40 => 'Moderate',
            default => 'Weak',
        };

        // Assuming 10^10 guesses/sec offline GPU array
        $seconds = (2 ** min($entropy, 100)) / 1e10;
        $crackHuman = match (true) {
            $seconds < 60 => 'Under 1 minute',
            $seconds < 3600 => round($seconds / 60).' minutes',
            $seconds < 86400 => round($seconds / 3600).' hours',
            $seconds < 31536000 => round($seconds / 86400).' days',
            default => number_format($seconds / 31536000, 0).' years+',
        };

        return [
            'length' => $len,
            'pool_size' => $pool,
            'entropy_bits' => round($entropy, 1),
            'strength' => $strength,
            'crack_estimate' => $crackHuman,
            'classes' => compact('hasLower', 'hasUpper', 'hasDigit', 'hasSymbol'),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Entropy', 'value' => $result['entropy_bits'].' bits', 'accent' => $result['entropy_bits'] >= 60 ? 'success' : 'warning'],
                ['label' => 'Strength Rating', 'value' => $result['strength'], 'accent' => $result['entropy_bits'] >= 60 ? 'success' : 'danger'],
                ['label' => 'Offline Crack Estimate (10B/s)', 'value' => $result['crack_estimate'], 'accent' => 'primary'],
                ['label' => 'Length / Pool', 'value' => $result['length'].' chars / '.$result['pool_size'].' pool', 'accent' => 'body'],
            ],
            'notes' => ['Privacy Guarantee: Passwords tested here are processed in memory and never logged or stored.'],
        ];
    }
}
