<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class CategoryManager extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $editingId = null;

    public ?int $parent_id = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $icon = 'folder';

    public string $meta_title = '';

    public string $meta_description = '';

    public int $sort_order = 0;

    public string $status = 'active';

    public bool $showForm = false;

    public function updatedName(string $value): void
    {
        if (! $this->editingId) {
            $this->slug = Str::slug($value);
        }
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $category = Category::query()->findOrFail($id);
        $this->editingId = $category->id;
        $this->parent_id = $category->parent_id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->description = (string) $category->description;
        $this->icon = $category->icon ?: 'folder';
        $this->meta_title = (string) $category->meta_title;
        $this->meta_description = (string) $category->meta_description;
        $this->sort_order = (int) $category->sort_order;
        $this->status = $category->status;
        $this->showForm = true;
    }

    public function save(AnalyticsService $analytics): void
    {
        $validated = $this->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['required', 'string', 'max:80'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($this->editingId && $validated['parent_id'] === $this->editingId) {
            $this->addError('parent_id', 'A category cannot be its own parent.');

            return;
        }

        if ($this->editingId) {
            $category = Category::query()->findOrFail($this->editingId);
            $category->update($validated);
            $analytics->recordAudit(auth()->id(), 'category.updated', Category::class, $category->id, request(), ['slug' => $category->slug]);
            session()->flash('status', 'Category updated successfully.');
        } else {
            $category = Category::query()->create($validated);
            $analytics->recordAudit(auth()->id(), 'category.created', Category::class, $category->id, request(), ['slug' => $category->slug]);
            session()->flash('status', 'Category created successfully.');
        }

        $this->resetForm();
    }

    public function delete(int $id, AnalyticsService $analytics): void
    {
        $category = Category::query()->withCount('tools')->findOrFail($id);

        if ($category->tools_count > 0) {
            session()->flash('error', 'Cannot delete category while tools are assigned to it.');

            return;
        }

        $slug = $category->slug;
        $category->delete();
        $analytics->recordAudit(auth()->id(), 'category.deleted', Category::class, $id, request(), ['slug' => $slug]);
        session()->flash('status', 'Category deleted.');
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'parent_id', 'name', 'slug', 'description', 'meta_title', 'meta_description']);
        $this->icon = 'folder';
        $this->sort_order = 0;
        $this->status = 'active';
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render()
    {
        $categories = Category::query()
            ->with('parent')
            ->withCount('tools')
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where('name', 'like', $term)->orWhere('slug', 'like', $term);
            })
            ->ordered()
            ->paginate(15);

        $parentOptions = Category::query()
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->ordered()
            ->get();

        return view('livewire.admin.category-manager', [
            'categories' => $categories,
            'parentOptions' => $parentOptions,
        ]);
    }
}
