<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;
use Illuminate\Validation\ValidationException;

class NumberUnitConverterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'number-unit-converter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Number & Engineering Unit Converter',
            'short_description' => 'Convert accurately across data storage (MB/GB/TB vs MiB/GiB), length, weight, temperature, and speed units.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'sliders',
            'methodology' => 'Converts via canonical SI base units (meters, kilograms, bytes, m/s) and exact affine offsets for Celsius/Fahrenheit/Kelvin.',
            'example_input' => ['category' => 'data', 'value' => 10, 'from_unit' => 'gb'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'category', 'label' => 'Measurement Category', 'type' => 'select', 'options' => ['data' => 'Data Storage (Bytes/GB/GiB)', 'length' => 'Length (m/km/ft/mi)', 'weight' => 'Weight (g/kg/lb/oz)', 'temp' => 'Temperature (C/F/K)'], 'default' => 'data', 'col' => 4],
            ['name' => 'value', 'label' => 'Value', 'type' => 'number', 'default' => 1, 'step' => 'any', 'col' => 4, 'required' => true],
            ['name' => 'from_unit', 'label' => 'Source Unit (e.g. gb, gib, m, mi, kg, lb, c, f)', 'type' => 'text', 'default' => 'gb', 'col' => 4, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'category' => ['required', 'in:data,length,weight,temp'],
            'value' => ['required', 'numeric'],
            'from_unit' => ['required', 'string', 'max:20'],
        ];
    }

    public function execute(array $input): array
    {
        $val = (float) $input['value'];
        $u = strtolower(trim($input['from_unit']));

        if ($input['category'] === 'temp') {
            $c = match ($u) {
                'c', 'celsius' => $val,
                'f', 'fahrenheit' => ($val - 32) * 5 / 9,
                'k', 'kelvin' => $val - 273.15,
                default => throw ValidationException::withMessages([
                    'inputs.from_unit' => 'Unsupported temperature unit. Use c, f, or k.',
                ]),
            };

            return [
                'primary' => round($c, 4).' °C',
                'rows' => [
                    ['Celsius (°C)', round($c, 4)],
                    ['Fahrenheit (°F)', round(($c * 9 / 5) + 32, 4)],
                    ['Kelvin (K)', round($c + 273.15, 4)],
                ],
            ];
        }

        $factors = match ($input['category']) {
            'data' => ['b' => 1, 'kb' => 1e3, 'mb' => 1e6, 'gb' => 1e9, 'tb' => 1e12, 'kib' => 1024, 'mib' => 1024 ** 2, 'gib' => 1024 ** 3, 'tib' => 1024 ** 4],
            'length' => ['mm' => 0.001, 'cm' => 0.01, 'm' => 1, 'km' => 1000, 'in' => 0.0254, 'ft' => 0.3048, 'yd' => 0.9144, 'mi' => 1609.344],
            'weight' => ['g' => 0.001, 'kg' => 1, 'lb' => 0.45359237, 'oz' => 0.028349523125, 'ton' => 1000],
        };

        if (! array_key_exists($u, $factors)) {
            $supported = implode(', ', array_keys($factors));
            throw ValidationException::withMessages([
                'inputs.from_unit' => "Unsupported unit '{$u}' for {$input['category']}. Supported: {$supported}.",
            ]);
        }

        $baseFactor = $factors[$u];
        $base = $val * $baseFactor;

        $rows = [];
        foreach ($factors as $unitKey => $f) {
            $rows[] = [strtoupper($unitKey), rtrim(rtrim(number_format($base / $f, 6, '.', ','), '0'), '.')];
        }

        return ['primary' => $val.' '.strtoupper($u), 'rows' => $rows];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [['label' => 'Input', 'value' => $result['primary'], 'accent' => 'primary']],
            'table' => [
                'title' => 'Converted Equivalents',
                'headers' => ['Unit', 'Converted Value'],
                'rows' => $result['rows'],
            ],
        ];
    }
}
