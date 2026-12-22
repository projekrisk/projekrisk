<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('download_token', 48)->nullable()->unique()->after('code');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('download_code', 48)->nullable()->unique()->after('app_file_name');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['download_token']);
            $table->dropColumn('download_token');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['download_code']);
            $table->dropColumn('download_code');
        });
    }
};
