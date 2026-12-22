<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('app_file_path', 500)->nullable()->after('original_price');
            $table->string('app_file_name', 255)->nullable()->after('app_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['app_file_path', 'app_file_name']);
        });
    }
};
