<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertisements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('placement', 60)->index();
            $table->text('ad_code');
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->string('device_target', 20)->default('all');
            $table->unsignedBigInteger('impressions')->default(0);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('ad_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advertisement_id')->constrained('advertisements')->cascadeOnDelete();
            $table->foreignId('tool_id')->nullable()->constrained('tools')->nullOnDelete();
            $table->string('anonymous_session_id', 100)->nullable()->index();
            $table->timestamp('clicked_at')->useCurrent()->index();
        });

        Schema::create('affiliates', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 160);
            $table->string('website', 255)->nullable();
            $table->string('logo', 255)->nullable();
            $table->string('affiliate_url', 500);
            $table->string('commission_type', 30)->default('percentage');
            $table->decimal('commission_value', 10, 2)->default(0);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('tool_affiliates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tool_id')->constrained('tools')->cascadeOnDelete();
            $table->foreignId('affiliate_id')->constrained('affiliates')->cascadeOnDelete();
            $table->string('placement', 50)->default('below_result');
            $table->string('label', 120)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->unique(['tool_id', 'affiliate_id', 'placement']);
        });

        Schema::create('affiliate_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained('affiliates')->cascadeOnDelete();
            $table->foreignId('tool_id')->nullable()->constrained('tools')->nullOnDelete();
            $table->string('session_id', 100)->nullable()->index();
            $table->timestamp('clicked_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_clicks');
        Schema::dropIfExists('tool_affiliates');
        Schema::dropIfExists('affiliates');
        Schema::dropIfExists('ad_clicks');
        Schema::dropIfExists('advertisements');
    }
};
