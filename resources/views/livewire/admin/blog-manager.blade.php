<div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="col-md-4">
            <input type="search" wire:model.live.debounce.250ms="search" class="form-control" placeholder="Search articles...">
        </div>
        <button type="button" wire:click="openCreate" class="btn btn-tn-primary btn-sm">+ New Guide / Article</button>
    </div>

    @if($showForm)
        <div class="tn-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">{{ $editingId ? 'Edit Article' : 'Create Article' }}</h2>
            <form wire:submit="save" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Title</label>
                    <input type="text" wire:model.live="title" class="form-control @error('title') is-invalid @enderror">
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Slug</label>
                    <input type="text" wire:model="slug" class="form-control @error('slug') is-invalid @enderror">
                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Category</label>
                    <select wire:model="category_id" class="form-select">
                        <option value="">Uncategorized</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Excerpt</label>
                    <input type="text" wire:model="excerpt" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Markdown Content</label>
                    <textarea wire:model="content" rows="8" class="form-control font-monospace small @error('content') is-invalid @enderror"></textarea>
                    @error('content') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">SEO Meta Title</label>
                    <input type="text" wire:model="meta_title" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">SEO Meta Description</label>
                    <input type="text" wire:model="meta_description" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Status</label>
                    <select wire:model="status" class="form-select">
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">Publish At</label>
                    <input type="datetime-local" wire:model="published_at" class="form-control">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-tn-primary btn-sm">Save Article</button>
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
                        <th>Category</th>
                        <th>Status</th>
                        <th>Published</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($posts as $post)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $post->title }}</div>
                                <div class="text-body-secondary"><code>/blog/{{ $post->slug }}</code></div>
                            </td>
                            <td>{{ $post->category?->name ?? 'â€”' }}</td>
                            <td><span class="badge {{ $post->status === 'published' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($post->status) }}</span></td>
                            <td>{{ $post->published_at?->format('M d, Y') ?? 'â€”' }}</td>
                            <td class="text-end">
                                <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="btn btn-sm btn-outline-secondary">View</a>
                                <button type="button" wire:click="edit({{ $post->id }})" class="btn btn-sm btn-outline-primary">Edit</button>
                                <button type="button" wire:click="delete({{ $post->id }})" wire:confirm="Delete this article?" class="btn btn-sm btn-outline-danger">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4 text-body-secondary">No articles yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $posts->links() }}</div>
</div>
