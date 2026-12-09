<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;
use Carbon\Carbon;

class UnixTimestampConverterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'unix-timestamp-converter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Unix Epoch Timestamp Converter',
            'short_description' => 'Convert between Unix timestamps (seconds or milliseconds) and ISO-8601, RFC-2822, UTC, IST, and US Eastern formats.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'clock',
            'is_popular' => true,
            'methodology' => 'Auto-detects 10-digit seconds vs 13-digit milliseconds or parses human ISO/date strings into UTC and regional timezones.',
            'example_input' => ['mode' => 'to_date', 'value' => '1767225600', 'timezone' => 'Asia/Kolkata'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'mode', 'label' => 'Conversion Direction', 'type' => 'select', 'options' => ['to_date' => 'Unix Epoch -> Human Date', 'to_epoch' => 'Date/Time String -> Unix Epoch'], 'default' => 'to_date', 'col' => 4],
            ['name' => 'value', 'label' => 'Timestamp or Date String', 'type' => 'text', 'default' => '1767225600', 'col' => 4, 'required' => true],
            ['name' => 'timezone', 'label' => 'Local Display Timezone', 'type' => 'select', 'options' => ['UTC' => 'UTC', 'Asia/Kolkata' => 'Asia/Kolkata (IST)', 'America/New_York' => 'America/New_York (ET)', 'Europe/London' => 'Europe/London (UK)'], 'default' => 'UTC', 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'mode' => ['required', 'in:to_date,to_epoch'],
            'value' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'timezone'],
        ];
    }

    public function execute(array $input): array
    {
        try {
            if ($input['mode'] === 'to_date') {
                $raw = trim($input['value']);
                if (! is_numeric($raw)) {
                    return ['valid' => false, 'error' => 'Enter a numeric Unix timestamp in seconds or milliseconds.'];
                }
                $num = (int) $raw;
                $seconds = abs($num) >= 100_000_000_000 ? intdiv($num, 1000) : $num;
                $dt = Carbon::createFromTimestamp($seconds, 'UTC');
            } else {
                $dt = Carbon::parse($input['value'], $input['timezone'])->utc();
            }

            $local = $dt->copy()->setTimezone($input['timezone']);

            return [
                'valid' => true,
                'epoch_s' => $dt->timestamp,
                'epoch_ms' => $dt->timestamp * 1000,
                'utc_iso' => $dt->toIso8601String(),
                'local_formatted' => $local->format('Y-m-d H:i:s T'),
                'relative' => $dt->diffForHumans(),
            ];
        } catch (\Throwable $e) {
            return ['valid' => false, 'error' => 'Could not parse timestamp or date string.'];
        }
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'Parse Error', 'accent' => 'danger']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Unix Seconds', 'value' => (string) $result['epoch_s'], 'accent' => 'primary'],
                ['label' => 'Unix Milliseconds', 'value' => (string) $result['epoch_ms'], 'accent' => 'body'],
                ['label' => 'Local Time', 'value' => $result['local_formatted'], 'accent' => 'success'],
                ['label' => 'Relative', 'value' => $result['relative'], 'accent' => 'body'],
            ],
            'table' => [
                'title' => 'Standard Formats',
                'headers' => ['Format', 'Value'],
                'rows' => [
                    ['ISO-8601 (UTC)', $result['utc_iso']],
                    ['Selected Timezone', $result['local_formatted']],
                    ['Unix Epoch (s)', (string) $result['epoch_s']],
                    ['Unix Epoch (ms)', (string) $result['epoch_ms']],
                ],
            ],
        ];
    }
}
