<div>
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="col-md-4">
            <input type="search" wire:model.live.debounce.250ms="search" class="form-control" placeholder="Search categories...">
        </div>
        <button type="button" wire:click="openCreate" class="btn btn-tn-primary">
            <i data-lucide="plus" width="16" height="16"></i> New Category
        </button>
    </div>

    @if($showForm)
        <div class="tn-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">{{ $editingId ? 'Edit Category' : 'Create Category' }}</h2>
            <form wire:submit="save" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Name</label>
                    <input type="text" wire:model.live="name" class="form-control @error('name') is-invalid @enderror">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Slug</label>
                    <input type="text" wire:model="slug" class="form-control @error('slug') is-invalid @enderror">
                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Parent Category (Optional)</label>
                    <select wire:model="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                        <option value="">None (Root Category)</option>
                        @foreach($parentOptions as $opt)
                            <option value="{{ $opt->id }}">{{ $opt->name }}</option>
                        @endforeach
                    </select>
                    @error('parent_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Lucide Icon Name</label>
                    <input type="text" wire:model="icon" class="form-control @error('icon') is-invalid @enderror" placeholder="e.g. calculator, bot, code-2">
                    @error('icon') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Sort Order</label>
                    <input type="number" wire:model="sort_order" class="form-control @error('sort_order') is-invalid @enderror">
                    @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Status</label>
                    <select wire:model="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea wire:model="description" rows="2" class="form-control @error('description') is-invalid @enderror"></textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
                    <button type="submit" class="btn btn-tn-primary">Save Category</button>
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
                        <th>Order</th>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Parent</th>
                        <th>Tools</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>{{ $category->sort_order }}</td>
                            <td class="fw-semibold">
                                <i data-lucide="{{ $category->icon ?: 'folder' }}" width="16" height="16" class="me-1 text-primary"></i>
                                {{ $category->name }}
                            </td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td>{{ $category->parent?->name ?? 'â€”' }}</td>
                            <td><span class="badge text-bg-secondary">{{ $category->tools_count }}</span></td>
                            <td>
                                <span class="badge {{ $category->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ ucfirst($category->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" wire:click="edit({{ $category->id }})" class="btn btn-sm btn-outline-primary">Edit</button>
                                <button type="button" wire:click="delete({{ $category->id }})" wire:confirm="Delete this category?" class="btn btn-sm btn-outline-danger">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-body-secondary">No categories found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $categories->links() }}</div>
</div>
