<?php

namespace App\Livewire\Admin;

use App\Models\BlogPost;
use App\Models\Category;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class BlogManager extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $editingId = null;

    public ?int $category_id = null;

    public string $title = '';

    public string $slug = '';

    public string $excerpt = '';

    public string $content = '';

    public string $meta_title = '';

    public string $meta_description = '';

    public string $status = 'published';

    public ?string $published_at = null;

    public bool $showForm = false;

    public function updatedTitle(string $value): void
    {
        if (! $this->editingId) {
            $this->slug = Str::slug($value);
        }
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->category_id = Category::query()->ordered()->value('id');
        $this->published_at = now()->format('Y-m-d\TH:i');
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $post = BlogPost::query()->findOrFail($id);
        $this->editingId = $post->id;
        $this->category_id = $post->category_id;
        $this->title = $post->title;
        $this->slug = $post->slug;
        $this->excerpt = (string) $post->excerpt;
        $this->content = $post->content;
        $this->meta_title = (string) $post->meta_title;
        $this->meta_description = (string) $post->meta_description;
        $this->status = $post->status;
        $this->published_at = $post->published_at?->format('Y-m-d\TH:i');
        $this->showForm = true;
    }

    public function save(AnalyticsService $analytics): void
    {
        $validated = $this->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', 'alpha_dash', Rule::unique('blog_posts', 'slug')->ignore($this->editingId)],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'content' => ['required', 'string', 'max:200000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ]);

        $payload = [
            'category_id' => $validated['category_id'] ?: null,
            'author_id' => auth()->id(),
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'excerpt' => $validated['excerpt'] ?: Str::limit(strip_tags($validated['content']), 180),
            'content' => $validated['content'],
            'meta_title' => $validated['meta_title'] ?: $validated['title'],
            'meta_description' => $validated['meta_description'] ?: ($validated['excerpt'] ?? ''),
            'status' => $validated['status'],
            'published_at' => $validated['published_at'] ?: now(),
        ];

        if ($this->editingId) {
            $post = BlogPost::query()->findOrFail($this->editingId);
            $post->update($payload);
            $analytics->recordAudit(auth()->id(), 'blog_post.updated', BlogPost::class, $post->id, request());
            session()->flash('status', 'Article updated.');
        } else {
            $post = BlogPost::query()->create($payload);
            $analytics->recordAudit(auth()->id(), 'blog_post.created', BlogPost::class, $post->id, request());
            session()->flash('status', 'Article created.');
        }

        $this->resetForm();
    }

    public function delete(int $id, AnalyticsService $analytics): void
    {
        BlogPost::query()->findOrFail($id)->delete();
        $analytics->recordAudit(auth()->id(), 'blog_post.deleted', BlogPost::class, $id, request());
        session()->flash('status', 'Article deleted.');
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'category_id', 'title', 'slug', 'excerpt', 'content', 'meta_title', 'meta_description', 'published_at']);
        $this->status = 'published';
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render()
    {
        $posts = BlogPost::query()
            ->with(['category', 'author'])
            ->when(trim($this->search) !== '', fn ($q) => $q->where('title', 'like', '%'.trim($this->search).'%'))
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.blog-manager', [
            'posts' => $posts,
            'categories' => Category::query()->ordered()->get(),
        ]);
    }
}
