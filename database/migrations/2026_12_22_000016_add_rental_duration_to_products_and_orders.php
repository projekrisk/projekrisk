<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('duration_label', 60)->nullable()->after('original_price');
            $table->unsignedInteger('duration_days')->nullable()->after('duration_label');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('duration_label', 60)->nullable()->after('price_numeric');
            $table->unsignedInteger('duration_days')->nullable()->after('duration_label');
            $table->timestamp('active_until')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['duration_label', 'duration_days']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['duration_label', 'duration_days', 'active_until']);
        });
    }
};
