<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="small text-body-secondary mb-0">Manage affiliate partners, sponsored placements, approvals, and verified revenue.</p>
        <button type="button" wire:click="openCreate" class="btn btn-tn-primary btn-sm">+ New Affiliate Partner</button>
    </div>

    @if($showForm)
        <div class="tn-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">{{ $editingId ? 'Edit Affiliate Partner' : 'Add Affiliate Partner' }}</h2>
            <form wire:submit="save" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Company Name</label>
                    <input type="text" wire:model="company_name" class="form-control @error('company_name') is-invalid @enderror">
                    @error('company_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Website URL</label>
                    <input type="url" wire:model="website" class="form-control @error('website') is-invalid @enderror">
                    @error('website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Tracking Affiliate URL</label>
                    <input type="url" wire:model="affiliate_url" class="form-control @error('affiliate_url') is-invalid @enderror">
                    @error('affiliate_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Commission Type</label>
                    <select wire:model="commission_type" class="form-select">
                        <option value="percentage">Percentage (%)</option>
                        <option value="fixed">Fixed ($)</option>
                        <option value="cpl">Cost Per Lead</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Commission Value</label>
                    <input type="number" step="0.01" wire:model="commission_value" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Verified Conv.</label>
                    <input type="number" wire:model="verified_conversions" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Verified Revenue ($)</label>
                    <input type="number" step="0.01" wire:model="verified_revenue" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Status</label>
                    <select wire:model="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-tn-primary btn-sm">Save Partner</button>
                    <button type="button" wire:click="resetForm" class="btn btn-outline-secondary btn-sm">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    <div class="tn-card overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Partner</th>
                        <th>Commission</th>
                        <th>Clicks</th>
                        <th>Verified Conv.</th>
                        <th>Verified Revenue</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($affiliates as $aff)
                        <tr>
                            <td class="fw-semibold">{{ $aff->company_name }}</td>
                            <td>{{ $aff->commission_value }} ({{ $aff->commission_type }})</td>
                            <td>{{ number_format($aff->clicks_count) }}</td>
                            <td>{{ number_format($aff->verified_conversions) }}</td>
                            <td class="fw-semibold text-success">${{ number_format((float) $aff->verified_revenue, 2) }}</td>
                            <td><span class="badge {{ $aff->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($aff->status) }}</span></td>
                            <td class="text-end">
                                <button type="button" wire:click="edit({{ $aff->id }})" class="btn btn-sm btn-outline-primary">Edit</button>
                                <button type="button" wire:click="delete({{ $aff->id }})" wire:confirm="Delete this affiliate?" class="btn btn-sm btn-outline-danger">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-body-secondary">No affiliate partners added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="tn-card p-4 mb-4">
        <h2 class="h6 fw-bold mb-3">Assign Affiliate or Sponsored Placement to Tool</h2>
        <form wire:submit="assignToTool" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Tool</label>
                <select wire:model="assign_tool_id" class="form-select form-select-sm">
                    @foreach($tools as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Affiliate Partner</label>
                <select wire:model="assign_affiliate_id" class="form-select form-select-sm">
                    @foreach($allAffiliates as $a)
                        <option value="{{ $a->id }}">{{ $a->company_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold small">Placement</label>
                <select wire:model="assign_placement" class="form-select form-select-sm">
                    @foreach($placements as $pk => $pl)
                        <option value="{{ $pk }}">{{ $pl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">CTA Label</label>
                <input type="text" wire:model="assign_label" class="form-control form-control-sm" placeholder="e.g. Deploy on Cloud Provider">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Start Date</label>
                <input type="datetime-local" wire:model="assign_start_date" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">End Date</label>
                <input type="datetime-local" wire:model="assign_end_date" class="form-control form-control-sm">
            </div>
            <div class="col-md-4 d-flex gap-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" wire:model="assign_is_sponsored" id="chkSponsored">
                    <label class="form-check-label small" for="chkSponsored">Label as Sponsored</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" wire:model="assign_is_approved" id="chkApproved">
                    <label class="form-check-label small" for="chkApproved">Sponsor Approved</label>
                </div>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-tn-primary btn-sm">Assign</button>
            </div>
        </form>
    </div>

    @if($assignments->isNotEmpty())
        <div class="tn-card overflow-hidden">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead>
                        <tr><th>Tool</th><th>Partner</th><th>Placement</th><th>Type</th><th>Approved</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                        @foreach($assignments as $as)
                            <tr>
                                <td>{{ $as->tool?->name }}</td>
                                <td>{{ $as->affiliate?->company_name }}</td>
                                <td><code>{{ $as->placement }}</code></td>
                                <td>
                                    @if($as->is_sponsored)
                                        <span class="badge text-bg-warning">Sponsored</span>
                                    @else
                                        <span class="badge text-bg-light border">Affiliate</span>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" wire:click="toggleAssignmentApproval({{ $as->id }})" class="badge border-0 {{ $as->is_approved ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $as->is_approved ? 'Approved' : 'Pending' }}
                                    </button>
                                </td>
                                <td class="text-end">
                                    <button type="button" wire:click="deleteAssignment({{ $as->id }})" class="btn btn-sm btn-outline-danger">Remove</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
