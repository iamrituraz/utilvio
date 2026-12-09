<?php

namespace App\Tools;

use App\Contracts\ToolInterface;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

abstract class AbstractTool implements ToolInterface
{
    abstract protected function rules(): array;

    protected function messages(): array
    {
        return [];
    }

    public function validate(array $input): array
    {
        return Validator::make($input, $this->rules(), $this->messages())->validate();
    }

    public function formatOutput(array $result): array
    {
        return $result;
    }

    /**
     * Execute full validation -> calculation -> formatting pipeline with timing.
     */
    public function run(array $input): array
    {
        $startedAt = microtime(true);
        $validated = $this->validate($input);
        $rawResult = $this->execute($validated);
        $formatted = $this->formatOutput($rawResult);
        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        return [
            'success' => true,
            'slug' => $this->getSlug(),
            'data' => $rawResult,
            'formatted' => $formatted,
            'execution_time_ms' => max(1, $durationMs),
        ];
    }

    public function getSchemaDefaults(): array
    {
        $defaults = [];
        foreach ($this->getInputSchema() as $field) {
            if (isset($field['name'])) {
                $defaults[$field['name']] = $field['default'] ?? null;
            }
        }

        return $defaults;
    }

    public function isSensitiveDeveloperTool(): bool
    {
        return (bool) ($this->getMetadata()['is_sensitive_dev_tool'] ?? false);
    }

    public function isResourceIntensive(): bool
    {
        return (bool) ($this->getMetadata()['is_resource_intensive'] ?? false);
    }

    public function safeRun(array $input): array
    {
        try {
            return $this->run($input);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return [
                'success' => false,
                'slug' => $this->getSlug(),
                'error' => 'Unable to process tool input. Please verify your values and try again.',
                'execution_time_ms' => 0,
            ];
        }
    }
}
