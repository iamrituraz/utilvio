<?php

namespace App\Livewire\Frontend;

use App\Models\SavedCalculation;
use App\Models\Tool;
use App\Services\Analytics\AnalyticsService;
use App\Services\Export\ExportService;
use App\Services\ToolRegistry\ToolRegistry;
use App\Services\UsageLimits\FairUseService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ToolRunner extends Component
{
    use WithFileUploads;

    public Tool $tool;

    public array $inputs = [];

    public array $files = [];

    public array $schema = [];

    public ?array $result = null;

    public ?string $errorMessage = null;

    public array $allowance = [];

    public ?string $saveNotice = null;

    public bool $isFavorited = false;

    public function mount(Tool $tool, ToolRegistry $registry, FairUseService $fairUse): void
    {
        $this->tool = $tool;

        if ($registry->has($tool->slug)) {
            $impl = $registry->resolve($tool->slug);
            $this->schema = $impl->getInputSchema();
            $this->inputs = $impl->getSchemaDefaults();
        }

        if (auth()->check()) {
            $this->isFavorited = auth()->user()->favoriteTools()->where('tool_id', $tool->id)->exists();

            $savedId = request()->query('saved');
            if (is_numeric($savedId)) {
                $saved = SavedCalculation::query()->where('tool_id', $tool->id)->find((int) $savedId);
                if ($saved && Gate::allows('view', $saved) && is_array($saved->input_data)) {
                    $this->inputs = array_merge($this->inputs, $saved->input_data);
                }
            }
        }

        $this->refreshAllowance($fairUse);
    }

    public function toggleFavorite(): void
    {
        if (! auth()->check()) {
            return;
        }

        $user = auth()->user();
        if ($this->isFavorited) {
            $user->favoriteTools()->detach($this->tool->id);
            $this->isFavorited = false;
        } else {
            $user->favoriteTools()->syncWithoutDetaching([$this->tool->id]);
            $this->isFavorited = true;
        }
    }

    public function execute(ToolRegistry $registry, FairUseService $fairUse, AnalyticsService $analytics): void
    {
        $this->errorMessage = null;
        $this->saveNotice = null;

        if (! $registry->has($this->tool->slug)) {
            $this->errorMessage = 'Tool processor is not registered.';

            return;
        }

        $identifier = $this->identifier();
        $this->allowance = $fairUse->checkAllowance($this->tool, auth()->user(), $identifier);

        if (! ($this->allowance['allowed'] ?? true)) {
            $resetInfo = $this->allowance['reset_human'] ? " Quota resets {$this->allowance['reset_human']}." : '';
            $reason = $this->allowance['reason'] ? " ({$this->allowance['reason']})" : '';
            $this->errorMessage = 'Fair-use limit reached for today.'.$resetInfo.$reason;

            return;
        }

        $impl = $registry->resolve($this->tool->slug);

        $payload = $this->inputs;
        foreach ($this->files as $fieldName => $uploaded) {
            if (is_array($uploaded)) {
                $payload[$fieldName] = array_values(array_filter(array_map(
                    fn ($f) => $f instanceof TemporaryUploadedFile ? $f->getRealPath() : null,
                    $uploaded
                )));
            } elseif ($uploaded instanceof TemporaryUploadedFile) {
                $payload[$fieldName] = $uploaded->getRealPath();
            }
        }

        try {
            $run = $impl->run($payload);
            $this->result = $run;
            $fairUse->consume($this->tool, $identifier, auth()->user(), session()->getId(), request()->ip());
            $this->refreshAllowance($fairUse);

            $analytics->recordToolExecution(
                $this->tool,
                auth()->id(),
                session()->getId(),
                $run['execution_time_ms'] ?? 0,
                'success'
            );

            if (! empty($run['formatted']['chart'])) {
                $this->dispatch('tool-chart-updated', chart: $run['formatted']['chart']);
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            $this->errorMessage = 'Unable to process inputs. Please verify your values and try again.';
        }
    }

    public function loadExample(ToolRegistry $registry): void
    {
        if (! $registry->has($this->tool->slug)) {
            return;
        }

        $impl = $registry->resolve($this->tool->slug);
        $meta = $impl->getMetadata();

        if (! empty($meta['example_input']) && is_array($meta['example_input'])) {
            $this->inputs = array_merge($impl->getSchemaDefaults(), $meta['example_input']);
        }
        $this->resetValidation();
        $this->errorMessage = null;
    }

    public function resetInputs(ToolRegistry $registry): void
    {
        if ($registry->has($this->tool->slug)) {
            $this->inputs = $registry->resolve($this->tool->slug)->getSchemaDefaults();
        }
        $this->result = null;
        $this->errorMessage = null;
        $this->saveNotice = null;
        $this->resetValidation();
    }

    public function exportJson(ExportService $exports, AnalyticsService $analytics): ?StreamedResponse
    {
        if (! $this->result) {
            return null;
        }

        $analytics->recordToolExport($this->tool, auth()->id(), session()->getId(), 'json');

        return $exports->downloadJson($this->tool->slug, $this->result['formatted'] ?? $this->result['data'] ?? []);
    }

    public function exportCsv(ExportService $exports, AnalyticsService $analytics): ?StreamedResponse
    {
        if (! $this->result) {
            return null;
        }

        $analytics->recordToolExport($this->tool, auth()->id(), session()->getId(), 'csv');

        $formatted = $this->result['formatted'] ?? [];
        $formatted['raw'] = $this->result['data'] ?? [];

        return $exports->downloadCsv($this->tool->slug, $formatted);
    }

    public function exportPdf(ExportService $exports, AnalyticsService $analytics): ?StreamedResponse
    {
        if (! $this->result) {
            return null;
        }

        $analytics->recordToolExport($this->tool, auth()->id(), session()->getId(), 'pdf');

        return $exports->downloadPdf(
            $this->tool->slug,
            $this->tool->name,
            $this->result['formatted'] ?? [],
            $this->inputs
        );
    }

    public function downloadArtifact(): ?StreamedResponse
    {
        $artifact = $this->result['formatted']['download_artifact'] ?? null;
        if (! $artifact || empty($artifact['base64']) || empty($artifact['filename'])) {
            return null;
        }

        $bytes = base64_decode($artifact['base64'], true);
        if ($bytes === false) {
            return null;
        }

        return response()->streamDownload(function () use ($bytes) {
            echo $bytes;
        }, $artifact['filename'], [
            'Content-Type' => $artifact['mime'] ?? 'application/octet-stream',
        ]);
    }

    public function saveCalculation(ToolRegistry $registry): void
    {
        if (! auth()->check() || ! $this->result) {
            return;
        }

        $impl = $registry->resolve($this->tool->slug);
        if ($impl->isSensitiveDeveloperTool()) {
            $this->saveNotice = 'Sensitive developer inputs are not persisted for your privacy.';

            return;
        }

        SavedCalculation::query()->create([
            'user_id' => auth()->id(),
            'tool_id' => $this->tool->id,
            'title' => $this->tool->name.' ('.now()->format('M d, H:i').')',
            'input_data' => $this->inputs,
            'result_data' => $this->result['formatted'] ?? $this->result['data'],
        ]);

        $this->saveNotice = 'Saved to your free dashboard!';
    }

    protected function refreshAllowance(FairUseService $fairUse): void
    {
        $this->allowance = $fairUse->checkAllowance($this->tool, auth()->user(), $this->identifier());
    }

    protected function identifier(): string
    {
        return auth()->id() ? 'user:'.auth()->id() : 'session:'.session()->getId();
    }

    public function render()
    {
        return view('livewire.frontend.tool-runner');
    }
}
