<?php

namespace Database\Seeders;

use App\Models\Tool;
use App\Services\ToolRegistry\ToolRegistry;
use Illuminate\Database\Seeder;

class ToolRegistrySeeder extends Seeder
{
    public function run(ToolRegistry $registry): void
    {
        $registry->syncToDatabase();

        // Mark featured/popular/trending/new flags from tool metadata
        $sort = 1;
        foreach ($registry->all() as $toolInstance) {
            $meta = $toolInstance->getMetadata();
            Tool::query()->where('slug', $toolInstance->getSlug())->update([
                'is_featured' => (bool) ($meta['is_featured'] ?? false),
                'is_popular' => (bool) ($meta['is_popular'] ?? false),
                'is_trending' => (bool) ($meta['is_trending'] ?? false),
                'is_new' => (bool) ($meta['is_new'] ?? false),
                'description' => $meta['methodology'] ?? ($meta['short_description'] ?? ''),
                'calculation_config' => $meta['calculation_config'] ?? [],
                'sort_order' => $sort++,
            ]);
        }
    }
}
