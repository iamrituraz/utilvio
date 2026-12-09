<div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <input type="search" wire:model.live.debounce.250ms="search" class="form-control" style="width: 240px;" placeholder="Search tools...">
            <select wire:model.live="statusFilter" class="form-select" style="width: 160px;">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="draft">Draft</option>
                <option value="scheduled">Scheduled</option>
                <option value="archived">Archived</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="button" wire:click="syncRegistry" class="btn btn-outline-primary">
                <i data-lucide="refresh-cw" width="16" height="16"></i> Sync Registry ({{ count($registeredSlugs) }})
            </button>
            <button type="button" wire:click="openCreate" class="btn btn-tn-primary">
                <i data-lucide="plus" width="16" height="16"></i> New Tool
            </button>
        </div>
    </div>

    @if($showForm)
        <div class="tn-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">{{ $editingId ? 'Edit Tool' : 'Create Tool' }}</h2>
            <form wire:submit="save" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Tool Name</label>
                    <input type="text" wire:model.live="name" class="form-control @error('name') is-invalid @enderror">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Slug</label>
                    <input type="text" wire:model="slug" class="form-control @error('slug') is-invalid @enderror">
                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Category</label>
                    <select wire:model="category_id" class="form-select @error('category_id') is-invalid @enderror">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tool Type</label>
                    <select wire:model="tool_type" class="form-select">
                        @foreach($toolTypes as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Component Key</label>
                    <input type="text" wire:model="component_key" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select wire:model="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="draft">Draft</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Publish At</label>
                    <input type="datetime-local" wire:model="published_at" class="form-control">
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Short Description</label>
                    <input type="text" wire:model="short_description" class="form-control @error('short_description') is-invalid @enderror">
                    @error('short_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Icon</label>
                    <input type="text" wire:model="icon" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Sort Order</label>
                    <input type="number" wire:model="sort_order" class="form-control">
                </div>
                <div class="col-12 d-flex flex-wrap gap-3">
                    <div class="form-check"><input class="form-check-input" type="checkbox" wire:model="is_featured" id="chkFeatured"><label class="form-check-label" for="chkFeatured">Featured</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" wire:model="is_popular" id="chkPopular"><label class="form-check-label" for="chkPopular">Popular</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" wire:model="is_trending" id="chkTrending"><label class="form-check-label" for="chkTrending">Trending</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" wire:model="is_new" id="chkNew"><label class="form-check-label" for="chkNew">New</label></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Input Schema (JSON)</label>
                    <textarea wire:model="input_schema_json" rows="4" class="form-control font-monospace small @error('input_schema_json') is-invalid @enderror"></textarea>
                    @error('input_schema_json') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Output Schema (JSON)</label>
                    <textarea wire:model="output_schema_json" rows="4" class="form-control font-monospace small @error('output_schema_json') is-invalid @enderror"></textarea>
                    @error('output_schema_json') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Calculation Config (JSON)</label>
                    <textarea wire:model="calculation_config_json" rows="4" class="form-control font-monospace small @error('calculation_config_json') is-invalid @enderror"></textarea>
                    @error('calculation_config_json') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">SEO Meta Title</label>
                    <input type="text" wire:model="meta_title" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">SEO Meta Description</label>
                    <input type="text" wire:model="meta_description" class="form-control">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-tn-primary">Save Tool</button>
                    <button type="button" wire:click="resetForm" class="btn btn-outline-secondary">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    <div class="tn-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tool</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Registry</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tools as $tool)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $tool->name }}</div>
                                <div class="small text-body-secondary"><code>{{ $tool->slug }}</code></div>
                            </td>
                            <td>{{ $tool->category?->name }}</td>
                            <td><span class="badge text-bg-light border">{{ $tool->tool_type }}</span></td>
                            <td>
                                @if(in_array($tool->slug, $registeredSlugs, true))
                                    <span class="badge text-bg-success">Registered</span>
                                @else
                                    <span class="badge text-bg-warning">Metadata Only</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $tool->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ ucfirst($tool->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tools.show', $tool->slug) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Preview</a>
                                <button type="button" wire:click="edit({{ $tool->id }})" class="btn btn-sm btn-outline-primary">Edit</button>
                                <button type="button" wire:click="archive({{ $tool->id }})" wire:confirm="Archive this tool?" class="btn btn-sm btn-outline-danger">Archive</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-body-secondary">
                                No tools in database yet. Phase 2 will register and sync the first 20 production tools.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $tools->links() }}</div>
</div>
