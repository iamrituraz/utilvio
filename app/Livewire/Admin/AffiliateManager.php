<?php

namespace App\Livewire\Admin;

use App\Models\Affiliate;
use App\Models\Tool;
use App\Models\ToolAffiliate;
use App\Services\Affiliate\AffiliateService;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class AffiliateManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public string $company_name = '';

    public string $website = '';

    public string $affiliate_url = '';

    public string $commission_type = 'percentage';

    public string $commission_value = '10.00';

    public string $verified_revenue = '0.00';

    public int $verified_conversions = 0;

    public string $status = 'active';

    public bool $showForm = false;

    // Assignment form
    public int $assign_tool_id = 0;

    public int $assign_affiliate_id = 0;

    public string $assign_placement = 'below_result';

    public string $assign_label = '';

    public bool $assign_is_sponsored = false;

    public bool $assign_is_approved = true;

    public ?string $assign_start_date = null;

    public ?string $assign_end_date = null;

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $aff = Affiliate::query()->findOrFail($id);
        $this->editingId = $aff->id;
        $this->company_name = $aff->company_name;
        $this->website = (string) $aff->website;
        $this->affiliate_url = $aff->affiliate_url;
        $this->commission_type = $aff->commission_type;
        $this->commission_value = (string) $aff->commission_value;
        $this->verified_revenue = (string) $aff->verified_revenue;
        $this->verified_conversions = (int) $aff->verified_conversions;
        $this->status = $aff->status;
        $this->showForm = true;
    }

    public function save(AnalyticsService $analytics): void
    {
        $validated = $this->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'website' => ['nullable', 'url', 'max:255'],
            'affiliate_url' => ['required', 'url', 'max:500'],
            'commission_type' => ['required', Rule::in(['percentage', 'fixed', 'cpl'])],
            'commission_value' => ['required', 'numeric', 'min:0'],
            'verified_revenue' => ['required', 'numeric', 'min:0'],
            'verified_conversions' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($this->editingId) {
            $aff = Affiliate::query()->findOrFail($this->editingId);
            $aff->update($validated);
            $analytics->recordAudit(auth()->id(), 'affiliate.updated', Affiliate::class, $aff->id, request());
            session()->flash('status', 'Affiliate partner updated.');
        } else {
            $aff = Affiliate::query()->create($validated);
            $analytics->recordAudit(auth()->id(), 'affiliate.created', Affiliate::class, $aff->id, request());
            session()->flash('status', 'Affiliate partner added.');
        }

        $this->resetForm();
    }

    public function assignToTool(AnalyticsService $analytics): void
    {
        $validated = $this->validate([
            'assign_tool_id' => ['required', 'integer', 'exists:tools,id'],
            'assign_affiliate_id' => ['required', 'integer', 'exists:affiliates,id'],
            'assign_placement' => ['required', Rule::in(array_keys(AffiliateService::PLACEMENTS))],
            'assign_label' => ['nullable', 'string', 'max:120'],
            'assign_is_sponsored' => ['boolean'],
            'assign_is_approved' => ['boolean'],
            'assign_start_date' => ['nullable', 'date'],
            'assign_end_date' => ['nullable', 'date', 'after_or_equal:assign_start_date'],
        ]);

        $assignment = ToolAffiliate::query()->updateOrCreate(
            [
                'tool_id' => $validated['assign_tool_id'],
                'affiliate_id' => $validated['assign_affiliate_id'],
                'placement' => $validated['assign_placement'],
            ],
            [
                'label' => $validated['assign_label'] ?: null,
                'is_sponsored' => $validated['assign_is_sponsored'],
                'is_approved' => $validated['assign_is_approved'],
                'start_date' => $validated['assign_start_date'] ?: null,
                'end_date' => $validated['assign_end_date'] ?: null,
                'status' => 'active',
            ]
        );

        $analytics->recordAudit(auth()->id(), 'affiliate.assigned', ToolAffiliate::class, $assignment->id, request());
        session()->flash('status', 'Partner placement assigned to tool.');
        $this->reset(['assign_label', 'assign_is_sponsored', 'assign_start_date', 'assign_end_date']);
    }

    public function toggleAssignmentApproval(int $assignmentId): void
    {
        $item = ToolAffiliate::query()->findOrFail($assignmentId);
        $item->update(['is_approved' => ! $item->is_approved]);
    }

    public function deleteAssignment(int $assignmentId): void
    {
        ToolAffiliate::query()->findOrFail($assignmentId)->delete();
    }

    public function delete(int $id, AnalyticsService $analytics): void
    {
        Affiliate::query()->findOrFail($id)->delete();
        $analytics->recordAudit(auth()->id(), 'affiliate.deleted', Affiliate::class, $id, request());
        session()->flash('status', 'Affiliate partner deleted.');
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'company_name', 'website', 'affiliate_url']);
        $this->commission_type = 'percentage';
        $this->commission_value = '10.00';
        $this->verified_revenue = '0.00';
        $this->verified_conversions = 0;
        $this->status = 'active';
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render()
    {
        $affiliates = Affiliate::query()->withCount('clicks')->latest('id')->paginate(10);
        $allAffiliates = Affiliate::query()->orderBy('company_name')->get();
        $tools = Tool::query()->ordered()->get(['id', 'name']);
        $assignments = ToolAffiliate::query()->with(['tool:id,name,slug', 'affiliate:id,company_name'])->latest('id')->limit(25)->get();

        if ($this->assign_tool_id === 0 && $tools->isNotEmpty()) {
            $this->assign_tool_id = $tools->first()->id;
        }
        if ($this->assign_affiliate_id === 0 && $allAffiliates->isNotEmpty()) {
            $this->assign_affiliate_id = $allAffiliates->first()->id;
        }

        return view('livewire.admin.affiliate-manager', [
            'affiliates' => $affiliates,
            'allAffiliates' => $allAffiliates,
            'tools' => $tools,
            'assignments' => $assignments,
            'placements' => AffiliateService::PLACEMENTS,
        ]);
    }
}
