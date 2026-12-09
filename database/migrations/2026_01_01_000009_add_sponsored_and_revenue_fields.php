<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('affiliates', function (Blueprint $table) {
            $table->decimal('verified_revenue', 12, 2)->default(0)->after('commission_value');
            $table->unsignedInteger('verified_conversions')->default(0)->after('verified_revenue');
        });

        Schema::table('tool_affiliates', function (Blueprint $table) {
            $table->boolean('is_sponsored')->default(false)->after('label');
            $table->boolean('is_approved')->default(true)->after('is_sponsored');
            $table->timestamp('start_date')->nullable()->after('is_approved');
            $table->timestamp('end_date')->nullable()->after('start_date');
        });
    }

    public function down(): void
    {
        Schema::table('tool_affiliates', function (Blueprint $table) {
            $table->dropColumn(['is_sponsored', 'is_approved', 'start_date', 'end_date']);
        });

        Schema::table('affiliates', function (Blueprint $table) {
            $table->dropColumn(['verified_revenue', 'verified_conversions']);
        });
    }
};
