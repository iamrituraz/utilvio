<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="small text-body-secondary mb-0">Ads are automatically suppressed inside sensitive developer utilities.</p>
        <button type="button" wire:click="openCreate" class="btn btn-tn-primary btn-sm">+ New Advertisement</button>
    </div>

    @if($showForm)
        <div class="tn-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">{{ $editingId ? 'Edit Advertisement' : 'Create Advertisement' }}</h2>
            <form wire:submit="save" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Campaign Title</label>
                    <input type="text" wire:model="title" class="form-control @error('title') is-invalid @enderror">
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Placement</label>
                    <select wire:model="placement" class="form-select">
                        @foreach($placements as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Device Target</label>
                    <select wire:model="device_target" class="form-select">
                        <option value="all">All Devices</option>
                        <option value="desktop">Desktop</option>
                        <option value="mobile">Mobile</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Status</label>
                    <select wire:model="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Start Date (Optional)</label>
                    <input type="datetime-local" wire:model="start_date" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">End Date (Optional)</label>
                    <input type="datetime-local" wire:model="end_date" class="form-control @error('end_date') is-invalid @enderror">
                    @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Google AdSense / Authorized Ad HTML Snippet</label>
                    <textarea wire:model="ad_code" rows="4" class="form-control font-monospace small @error('ad_code') is-invalid @enderror"></textarea>
                    @error('ad_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-tn-primary btn-sm">Save Ad</button>
                    <button type="button" wire:click="resetForm" class="btn btn-outline-secondary btn-sm">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    <div class="tn-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Placement</th>
                        <th>Device</th>
                        <th>Impressions</th>
                        <th>Clicks</th>
                        <th>CTR</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ads as $ad)
                        @php
                            $ctr = $ad->impressions > 0 ? round(($ad->clicks_count / $ad->impressions) * 100, 2) : 0;
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $ad->title }}</td>
                            <td><code>{{ $ad->placement }}</code></td>
                            <td>{{ ucfirst($ad->device_target) }}</td>
                            <td>{{ number_format($ad->impressions) }}</td>
                            <td>{{ number_format($ad->clicks_count) }}</td>
                            <td>{{ number_format($ctr, 2) }}%</td>
                            <td>
                                <button type="button" wire:click="toggleStatus({{ $ad->id }})" class="badge border-0 {{ $ad->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ ucfirst($ad->status) }}
                                </button>
                            </td>
                            <td class="text-end">
                                <button type="button" wire:click="edit({{ $ad->id }})" class="btn btn-sm btn-outline-primary">Edit</button>
                                <button type="button" wire:click="delete({{ $ad->id }})" wire:confirm="Delete this advertisement?" class="btn btn-sm btn-outline-danger">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-4 text-body-secondary">No advertisements configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $ads->links() }}</div>
</div>
