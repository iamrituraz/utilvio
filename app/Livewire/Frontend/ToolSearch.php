<?php

namespace App\Livewire\Frontend;

use App\Models\Category;
use App\Models\Tool;
use Livewire\Attributes\Url;
use Livewire\Component;

class ToolSearch extends Component
{
    #[Url(as: 'q')]
    public string $query = '';

    #[Url(as: 'category')]
    public string $categorySlug = '';

    public bool $compact = false;

    public function resetFilters(): void
    {
        $this->query = '';
        $this->categorySlug = '';
    }

    public function render()
    {
        $categories = Category::query()->active()->roots()->ordered()->get();

        $toolsQuery = Tool::query()
            ->with('category')
            ->published()
            ->ordered();

        if ($this->categorySlug !== '') {
            $toolsQuery->whereHas('category', fn ($q) => $q->where('slug', $this->categorySlug));
        }

        if (trim($this->query) !== '') {
            $term = '%'.trim($this->query).'%';
            $toolsQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('short_description', 'like', $term)
                    ->orWhere('slug', 'like', $term);
            });
        }

        $tools = $this->compact
            ? $toolsQuery->limit(8)->get()
            : $toolsQuery->paginate(24);

        return view('livewire.frontend.tool-search', [
            'tools' => $tools,
            'categories' => $categories,
        ]);
    }
}
