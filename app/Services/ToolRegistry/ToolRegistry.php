<?php

namespace App\Services\ToolRegistry;

use App\Contracts\ToolInterface;
use App\Models\Category;
use App\Models\Tool;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class ToolRegistry
{
    /** @var array<string, class-string<ToolInterface>> */
    protected array $tools = [];

    public function __construct(protected Container $container)
    {
        $configured = config('tools.registry', []);
        foreach ($configured as $slug => $class) {
            if (is_string($slug) && is_string($class) && class_exists($class)) {
                $this->register($slug, $class);
            }
        }
    }

    /**
     * @param  class-string<ToolInterface>  $serviceClass
     */
    public function register(string $slug, string $serviceClass): void
    {
        if (! is_subclass_of($serviceClass, ToolInterface::class)) {
            throw new InvalidArgumentException("Class {$serviceClass} must implement ToolInterface.");
        }

        $this->tools[$slug] = $serviceClass;
    }

    public function has(string $slug): bool
    {
        return array_key_exists($slug, $this->tools);
    }

    public function resolve(string $slug): ToolInterface
    {
        if (! $this->has($slug)) {
            throw new InvalidArgumentException("Tool [{$slug}] is not registered in ToolRegistry.");
        }

        return $this->container->make($this->tools[$slug]);
    }

    /**
     * @return Collection<string, ToolInterface>
     */
    public function all(): Collection
    {
        return collect($this->tools)->map(fn (string $class) => $this->container->make($class));
    }

    /**
     * @return array<string, class-string<ToolInterface>>
     */
    public function registeredClasses(): array
    {
        return $this->tools;
    }

    /**
     * Synchronize code-registered tools into the database safely without
     * overwriting admin-customized SEO metadata or statuses.
     */
    public function syncToDatabase(): int
    {
        $synced = 0;

        foreach ($this->all() as $toolInstance) {
            $meta = $toolInstance->getMetadata();
            $categorySlug = $meta['category'] ?? 'productivity-utilities';
            $category = Category::query()->where('slug', $categorySlug)->first();

            if (! $category) {
                continue;
            }

            $existing = Tool::query()->where('slug', $toolInstance->getSlug())->first();

            $payload = [
                'category_id' => $category->id,
                'name' => $meta['name'] ?? $toolInstance->getSlug(),
                'short_description' => $meta['short_description'] ?? '',
                'icon' => $meta['icon'] ?? 'wrench',
                'tool_type' => $meta['tool_type'] ?? 'utility',
                'component_key' => $meta['component'] ?? $toolInstance->getSlug(),
                'input_schema' => $toolInstance->getInputSchema(),
                'output_schema' => $meta['output_schema'] ?? [],
                'calculation_config' => $meta['calculation_config'] ?? [],
                'access_level' => 'free',
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                Tool::query()->create(array_merge($payload, [
                    'slug' => $toolInstance->getSlug(),
                    'description' => $meta['description'] ?? ($meta['short_description'] ?? ''),
                    'meta_title' => $meta['meta_title'] ?? ($meta['name'] ?? $toolInstance->getSlug()),
                    'meta_description' => $meta['meta_description'] ?? ($meta['short_description'] ?? ''),
                    'status' => 'active',
                    'published_at' => now(),
                ]));
            }

            $synced++;
        }

        return $synced;
    }
}
