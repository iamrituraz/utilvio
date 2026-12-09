<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_id', 100)->nullable()->index();
            $table->foreignId('tool_id')->constrained('tools')->cascadeOnDelete();
            $table->unsignedInteger('execution_time_ms')->default(0);
            $table->string('status', 20)->default('success')->index();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['tool_id', 'created_at']);
        });

        Schema::create('saved_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tool_id')->constrained('tools')->cascadeOnDelete();
            $table->string('title', 180);
            $table->json('input_data');
            $table->json('result_data');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('tool_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tool_id')->constrained('tools')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'tool_id']);
        });

        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('theme', 20)->default('light');
            $table->string('currency', 10)->default('USD');
            $table->string('timezone', 64)->default('UTC');
            $table->string('language', 10)->default('en');
            $table->timestamps();
        });

        Schema::create('tool_usage_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tool_id')->constrained('tools')->cascadeOnDelete();
            $table->date('usage_date');
            $table->unsignedBigInteger('total_views')->default(0);
            $table->unsignedBigInteger('total_executions')->default(0);
            $table->unsignedBigInteger('total_exports')->default(0);
            $table->unsignedBigInteger('unique_sessions')->default(0);
            $table->timestamps();

            $table->unique(['tool_id', 'usage_date']);
        });

        Schema::create('rate_limit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_id', 100)->nullable()->index();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->foreignId('tool_id')->nullable()->constrained('tools')->nullOnDelete();
            $table->string('limit_key', 100)->index();
            $table->unsignedInteger('attempts')->default(1);
            $table->timestamp('window_reset_at')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_limit_logs');
        Schema::dropIfExists('tool_usage_counters');
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('tool_favorites');
        Schema::dropIfExists('saved_calculations');
        Schema::dropIfExists('tool_usage_logs');
    }
};
