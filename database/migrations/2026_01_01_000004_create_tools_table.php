<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 160)->unique();
            $table->string('short_description', 320);
            $table->longText('description')->nullable();
            $table->string('icon', 80)->default('calculator');
            $table->string('thumbnail')->nullable();
            $table->string('tool_type', 60)->default('calculator')->index();
            $table->string('component_key', 120)->nullable()->index();
            $table->json('input_schema')->nullable();
            $table->json('output_schema')->nullable();
            $table->json('calculation_config')->nullable();
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('meta_keywords', 320)->nullable();
            $table->string('canonical_url', 255)->nullable();
            $table->string('access_level', 20)->default('free');
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_trending')->default(false)->index();
            $table->boolean('is_popular')->default(false)->index();
            $table->boolean('is_new')->default(false)->index();
            $table->string('status', 20)->default('active')->index();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();

            $table->index(['category_id', 'status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tools');
    }
};
