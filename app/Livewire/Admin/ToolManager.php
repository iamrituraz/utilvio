<?php

namespace App\Livewire\Admin;

use App\Enums\ToolType;
use App\Models\Category;
use App\Models\Tool;
use App\Services\Analytics\AnalyticsService;
use App\Services\ToolRegistry\ToolRegistry;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class ToolManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public ?int $editingId = null;

    public int $category_id = 0;

    public string $name = '';

    public string $slug = '';

    public string $short_description = '';

    public string $description = '';

    public string $icon = 'calculator';

    public string $tool_type = 'calculator';

    public string $component_key = '';

    public string $input_schema_json = '[]';

    public string $output_schema_json = '[]';

    public string $calculation_config_json = '{}';

    public string $meta_title = '';

    public string $meta_description = '';

    public bool $is_featured = false;

    public bool $is_popular = false;

    public bool $is_trending = false;

    public bool $is_new = false;

    public string $status = 'active';

    public int $sort_order = 0;

    public ?string $published_at = null;

    public bool $showForm = false;

    public function updatedName(string $value): void
    {
        if (! $this->editingId) {
            $this->slug = Str::slug($value);
            $this->component_key = $this->slug;
        }
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->category_id = (int) (Category::query()->ordered()->value('id') ?? 0);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $tool = Tool::query()->findOrFail($id);
        $this->editingId = $tool->id;
        $this->category_id = $tool->category_id;
        $this->name = $tool->name;
        $this->slug = $tool->slug;
        $this->short_description = $tool->short_description;
        $this->description = (string) $tool->description;
        $this->icon = $tool->icon ?: 'calculator';
        $this->tool_type = $tool->tool_type ?: 'calculator';
        $this->component_key = (string) $tool->component_key;
        $this->input_schema_json = json_encode($tool->input_schema ?? [], JSON_PRETTY_PRINT);
        $this->output_schema_json = json_encode($tool->output_schema ?? [], JSON_PRETTY_PRINT);
        $this->calculation_config_json = json_encode($tool->calculation_config ?? [], JSON_PRETTY_PRINT);
        $this->meta_title = (string) $tool->meta_title;
        $this->meta_description = (string) $tool->meta_description;
        $this->is_featured = $tool->is_featured;
        $this->is_popular = $tool->is_popular;
        $this->is_trending = $tool->is_trending;
        $this->is_new = $tool->is_new;
        $this->status = $tool->status;
        $this->sort_order = (int) $tool->sort_order;
        $this->published_at = $tool->published_at?->format('Y-m-d\TH:i');
        $this->showForm = true;
    }

    public function save(AnalyticsService $analytics): void
    {
        $validated = $this->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:160', 'alpha_dash', Rule::unique('tools', 'slug')->ignore($this->editingId)],
            'short_description' => ['required', 'string', 'max:320'],
            'description' => ['nullable', 'string'],
            'icon' => ['required', 'string', 'max:80'],
            'tool_type' => ['required', 'string', 'max:60'],
            'component_key' => ['nullable', 'string', 'max:120'],
            'input_schema_json' => ['required', 'string', 'json'],
            'output_schema_json' => ['required', 'string', 'json'],
            'calculation_config_json' => ['required', 'string', 'json'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_featured' => ['boolean'],
            'is_popular' => ['boolean'],
            'is_trending' => ['boolean'],
            'is_new' => ['boolean'],
            'status' => ['required', Rule::in(['active', 'draft', 'scheduled', 'archived'])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'published_at' => ['nullable', 'date'],
        ]);

        // Declarative JSON schema only: never allow executable code in configuration.
        $payload = [
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'short_description' => $validated['short_description'],
            'description' => $validated['description'],
            'icon' => $validated['icon'],
            'tool_type' => $validated['tool_type'],
            'component_key' => $validated['component_key'] ?: $validated['slug'],
            'input_schema' => json_decode($validated['input_schema_json'], true),
            'output_schema' => json_decode($validated['output_schema_json'], true),
            'calculation_config' => json_decode($validated['calculation_config_json'], true),
            'meta_title' => $validated['meta_title'],
            'meta_description' => $validated['meta_description'],
            'access_level' => 'free',
            'is_featured' => $validated['is_featured'],
            'is_popular' => $validated['is_popular'],
            'is_trending' => $validated['is_trending'],
            'is_new' => $validated['is_new'],
            'status' => $validated['status'],
            'sort_order' => $validated['sort_order'],
            'published_at' => $validated['published_at'] ?: now(),
        ];

        if ($this->editingId) {
            $tool = Tool::query()->findOrFail($this->editingId);
            $tool->update($payload);
            $analytics->recordAudit(auth()->id(), 'tool.updated', Tool::class, $tool->id, request(), ['slug' => $tool->slug]);
            session()->flash('status', 'Tool updated successfully.');
        } else {
            $tool = Tool::query()->create($payload);
            $analytics->recordAudit(auth()->id(), 'tool.created', Tool::class, $tool->id, request(), ['slug' => $tool->slug]);
            session()->flash('status', 'Tool created successfully.');
        }

        $this->resetForm();
    }

    public function syncRegistry(ToolRegistry $registry, AnalyticsService $analytics): void
    {
        $count = $registry->syncToDatabase();
        $analytics->recordAudit(auth()->id(), 'tool.registry_synced', null, null, request(), ['synced' => $count]);
        session()->flash('status', "Synced {$count} registered tool(s) from ToolRegistry.");
    }

    public function archive(int $id, AnalyticsService $analytics): void
    {
        $tool = Tool::query()->findOrFail($id);
        $tool->update(['status' => 'archived']);
        $analytics->recordAudit(auth()->id(), 'tool.archived', Tool::class, $tool->id, request(), ['slug' => $tool->slug]);
        session()->flash('status', 'Tool archived.');
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingId', 'name', 'slug', 'short_description', 'description',
            'component_key', 'meta_title', 'meta_description', 'published_at',
        ]);
        $this->icon = 'calculator';
        $this->tool_type = 'calculator';
        $this->input_schema_json = '[]';
        $this->output_schema_json = '[]';
        $this->calculation_config_json = '{}';
        $this->is_featured = false;
        $this->is_popular = false;
        $this->is_trending = false;
        $this->is_new = false;
        $this->status = 'active';
        $this->sort_order = 0;
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render(ToolRegistry $registry)
    {
        $tools = Tool::query()
            ->with('category')
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where('name', 'like', $term)->orWhere('slug', 'like', $term);
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->ordered()
            ->paginate(15);

        return view('livewire.admin.tool-manager', [
            'tools' => $tools,
            'categories' => Category::query()->ordered()->get(),
            'toolTypes' => ToolType::cases(),
            'registeredSlugs' => array_keys($registry->registeredClasses()),
        ]);
    }
}
