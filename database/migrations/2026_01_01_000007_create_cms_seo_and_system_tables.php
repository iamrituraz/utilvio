<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 200)->unique();
            $table->string('excerpt', 400)->nullable();
            $table->longText('content');
            $table->string('featured_image')->nullable();
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->json('schema_json')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('seo_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('source_path', 255)->unique();
            $table->string('destination_path', 255);
            $table->unsignedSmallInteger('redirect_type')->default(301);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_group', 50)->index();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->string('subject', 200);
            $table->text('message');
            $table->string('status', 20)->default('new')->index();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('entity_type', 100)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pricing_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 140);
            $table->string('category', 50)->index();
            $table->string('source_url', 500);
            $table->date('effective_date')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('provider_pricing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_source_id')->nullable()->constrained('pricing_sources')->nullOnDelete();
            $table->string('provider', 80)->index();
            $table->string('service_type', 50)->index();
            $table->string('model_or_tier', 120);
            $table->string('unit', 50);
            $table->decimal('input_cost_per_unit', 14, 6)->default(0);
            $table->decimal('output_cost_per_unit', 14, 6)->default(0);
            $table->string('currency', 10)->default('USD');
            $table->date('effective_date')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_current')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('regional_tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('country_code', 10)->index();
            $table->string('region', 100);
            $table->string('tariff_type', 50)->index();
            $table->string('rate_name', 120);
            $table->decimal('rate_value', 12, 4);
            $table->string('unit', 40);
            $table->string('currency', 10)->default('USD');
            $table->date('effective_date')->nullable();
            $table->string('source_url', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('user_consent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_id', 100)->nullable()->index();
            $table->boolean('analytics_consent')->default(false);
            $table->boolean('ad_consent')->default(false);
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('consented_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('key_hash', 64)->unique();
            $table->string('key_prefix', 16);
            $table->json('scopes')->nullable();
            $table->unsignedInteger('rate_limit_per_minute')->default(60);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('api_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_key_id')->nullable()->constrained('api_keys')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('endpoint', 150)->index();
            $table->string('method', 10);
            $table->unsignedSmallInteger('status_code');
            $table->unsignedInteger('execution_time_ms')->default(0);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_usage_logs');
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('user_consent');
        Schema::dropIfExists('regional_tariffs');
        Schema::dropIfExists('provider_pricing');
        Schema::dropIfExists('pricing_sources');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('seo_redirects');
        Schema::dropIfExists('blog_posts');
    }
};
