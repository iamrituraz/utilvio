<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;
use Carbon\Carbon;

class TimeZoneMeetingPlannerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'time-zone-meeting-planner';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Global Time Zone Meeting Planner',
            'short_description' => 'Convert a meeting time across global team timezones and highlight business-hour overlap (09:00–18:00).',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'globe-2',
            'methodology' => 'Converts the host meeting timestamp to New York, London, Berlin, Bengaluru (IST), Singapore, and Tokyo, flagging whether each city is in 09:00–18:00 core working hours.',
            'example_input' => ['host_datetime' => '2026-12-07 14:00', 'host_timezone' => 'UTC'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'host_datetime', 'label' => 'Meeting Date & Time (YYYY-MM-DD HH:MM)', 'type' => 'text', 'default' => '2026-12-07 14:00', 'col' => 6, 'required' => true],
            ['name' => 'host_timezone', 'label' => 'Host Timezone', 'type' => 'select', 'options' => ['UTC' => 'UTC', 'America/New_York' => 'New York (ET)', 'America/Los_Angeles' => 'San Francisco (PT)', 'Europe/London' => 'London (UK)', 'Asia/Kolkata' => 'India (IST)'], 'default' => 'UTC', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'host_datetime' => ['required', 'string', 'max:60'],
            'host_timezone' => ['required', 'timezone'],
        ];
    }

    public function execute(array $input): array
    {
        try {
            $base = Carbon::parse($input['host_datetime'], $input['host_timezone']);
        } catch (\Throwable) {
            return ['valid' => false, 'error' => 'Invalid date/time format. Use YYYY-MM-DD HH:MM.'];
        }

        $cities = [
            'San Francisco (PT)' => 'America/Los_Angeles',
            'New York (ET)' => 'America/New_York',
            'London (GMT/BST)' => 'Europe/London',
            'Berlin (CET)' => 'Europe/Berlin',
            'India (IST)' => 'Asia/Kolkata',
            'Singapore (SGT)' => 'Asia/Singapore',
            'Tokyo (JST)' => 'Asia/Tokyo',
        ];

        $rows = [];
        $inHours = 0;
        foreach ($cities as $label => $tz) {
            $dt = $base->copy()->setTimezone($tz);
            $hr = (int) $dt->format('G');
            $working = $hr >= 9 && $hr < 18;
            if ($working) {
                $inHours++;
            }
            $rows[] = [$label, $dt->format('D, M j, Y H:i'), $working ? 'Working Hours' : ($hr >= 7 && $hr < 21 ? 'Extended' : 'Night / Off-Hours')];
        }

        return ['valid' => true, 'in_working_hours' => $inHours, 'total_zones' => count($rows), 'rows' => $rows];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'Invalid Time', 'accent' => 'danger']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Cities in 9–6 Window', 'value' => $result['in_working_hours'].' / '.$result['total_zones'], 'accent' => 'primary'],
            ],
            'table' => [
                'title' => 'Global Team Timezone Matrix',
                'headers' => ['Region', 'Local Date & Time', 'Availability'],
                'rows' => $result['rows'],
            ],
        ];
    }
}
