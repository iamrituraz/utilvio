<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;
use Cron\CronExpression;
use DateTimeZone;

class CronTesterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'cron-tester';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Cron Expression & Schedule Tester',
            'short_description' => 'Validate 5-field cron schedules, explain field meanings, and preview upcoming execution timestamps in any timezone.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'clock',
            'is_popular' => true,
            'methodology' => 'Uses dragonmantank/cron-expression to validate standard POSIX 5-field cron syntax (minute, hour, day-of-month, month, day-of-week) and compute exact upcoming run timestamps.',
            'example_input' => [
                'expression' => '*/15 9-17 * * 1-5',
                'timezone' => 'UTC',
                'run_count' => 10,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'expression', 'label' => 'Cron Expression (5 fields)', 'type' => 'text', 'default' => '0 */6 * * *', 'col' => 5, 'required' => true, 'help' => 'Format: minute hour day month weekday'],
            ['name' => 'timezone', 'label' => 'Timezone', 'type' => 'select', 'options' => ['UTC' => 'UTC', 'Asia/Kolkata' => 'Asia/Kolkata (IST)', 'America/New_York' => 'America/New_York (ET)', 'Europe/London' => 'Europe/London (UK)'], 'default' => 'UTC', 'col' => 4],
            ['name' => 'run_count', 'label' => 'Upcoming Runs', 'type' => 'number', 'default' => 8, 'min' => 1, 'max' => 25, 'step' => 1, 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'expression' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'timezone'],
            'run_count' => ['required', 'integer', 'min:1', 'max:25'],
        ];
    }

    public function execute(array $input): array
    {
        $exprStr = trim($input['expression']);
        if (! CronExpression::isValidExpression($exprStr)) {
            return ['valid' => false, 'expression' => $exprStr, 'runs' => [], 'parts' => []];
        }

        $cron = new CronExpression($exprStr);
        $tz = new DateTimeZone($input['timezone']);
        $now = new \DateTimeImmutable('now', $tz);

        $runs = [];
        for ($i = 0; $i < (int) $input['run_count']; $i++) {
            $next = $cron->getNextRunDate($now, $i, false, $input['timezone']);
            $runs[] = [
                'run' => $i + 1,
                'datetime' => $next->format('Y-m-d H:i:s T'),
                'iso' => $next->format('c'),
            ];
        }

        $parts = preg_split('/\s+/', $exprStr) ?: [];

        return [
            'valid' => true,
            'expression' => $exprStr,
            'timezone' => $input['timezone'],
            'parts' => [
                'Minute' => $parts[0] ?? '*',
                'Hour' => $parts[1] ?? '*',
                'Day of Month' => $parts[2] ?? '*',
                'Month' => $parts[3] ?? '*',
                'Day of Week' => $parts[4] ?? '*',
            ],
            'runs' => $runs,
        ];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return [
                'summary' => [['label' => 'Cron Syntax', 'value' => 'Invalid Expression', 'accent' => 'danger']],
                'warnings' => ["'{$result['expression']}' is not a valid 5-field cron expression."],
            ];
        }

        return [
            'summary' => [
                ['label' => 'Cron Syntax', 'value' => 'Valid', 'accent' => 'success'],
                ['label' => 'Next Run', 'value' => $result['runs'][0]['datetime'] ?? 'N/A', 'accent' => 'primary'],
                ['label' => 'Timezone', 'value' => $result['timezone'], 'accent' => 'body'],
            ],
            'table' => [
                'title' => 'Next Scheduled Runs',
                'headers' => ['#', 'Scheduled Date & Time', 'ISO-8601'],
                'rows' => array_map(fn ($r) => [$r['run'], $r['datetime'], $r['iso']], $result['runs']),
            ],
            'notes' => [
                'Fields — Minute: '.$result['parts']['Minute'].', Hour: '.$result['parts']['Hour'].', Day: '.$result['parts']['Day of Month'].', Month: '.$result['parts']['Month'].', Weekday: '.$result['parts']['Day of Week'],
            ],
        ];
    }
}
