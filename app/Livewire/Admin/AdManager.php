<?php

namespace App\Livewire\Admin;

use App\Models\Advertisement;
use App\Services\Ads\AdService;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class AdManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public string $title = '';

    public string $placement = 'below_tool';

    public string $ad_code = '';

    public string $device_target = 'all';

    public ?string $start_date = null;

    public ?string $end_date = null;

    public string $status = 'active';

    public bool $showForm = false;

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $ad = Advertisement::query()->findOrFail($id);
        $this->editingId = $ad->id;
        $this->title = $ad->title;
        $this->placement = $ad->placement;
        $this->ad_code = $ad->ad_code;
        $this->device_target = $ad->device_target;
        $this->start_date = $ad->start_date?->format('Y-m-d\TH:i');
        $this->end_date = $ad->end_date?->format('Y-m-d\TH:i');
        $this->status = $ad->status;
        $this->showForm = true;
    }

    public function save(AnalyticsService $analytics): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'placement' => ['required', Rule::in(array_keys(AdService::PLACEMENTS))],
            'ad_code' => ['required', 'string', 'max:20000'],
            'device_target' => ['required', Rule::in(['all', 'desktop', 'mobile'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $payload = [
            'title' => $validated['title'],
            'placement' => $validated['placement'],
            'ad_code' => $validated['ad_code'],
            'device_target' => $validated['device_target'],
            'start_date' => $validated['start_date'] ?: null,
            'end_date' => $validated['end_date'] ?: null,
            'status' => $validated['status'],
        ];

        if ($this->editingId) {
            $ad = Advertisement::query()->findOrFail($this->editingId);
            $ad->update($payload);
            $analytics->recordAudit(auth()->id(), 'ad.updated', Advertisement::class, $ad->id, request());
            session()->flash('status', 'Advertisement updated.');
        } else {
            $ad = Advertisement::query()->create($payload);
            $analytics->recordAudit(auth()->id(), 'ad.created', Advertisement::class, $ad->id, request());
            session()->flash('status', 'Advertisement created.');
        }

        $this->resetForm();
    }

    public function toggleStatus(int $id): void
    {
        $ad = Advertisement::query()->findOrFail($id);
        $ad->update(['status' => $ad->status === 'active' ? 'inactive' : 'active']);
    }

    public function delete(int $id, AnalyticsService $analytics): void
    {
        Advertisement::query()->findOrFail($id)->delete();
        $analytics->recordAudit(auth()->id(), 'ad.deleted', Advertisement::class, $id, request());
        session()->flash('status', 'Advertisement deleted.');
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'title', 'ad_code', 'start_date', 'end_date']);
        $this->placement = 'below_tool';
        $this->device_target = 'all';
        $this->status = 'active';
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render()
    {
        $ads = Advertisement::query()
            ->withCount('clicks')
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.ad-manager', [
            'ads' => $ads,
            'placements' => AdService::PLACEMENTS,
        ]);
    }
}
