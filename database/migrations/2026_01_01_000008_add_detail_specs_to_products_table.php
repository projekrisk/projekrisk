<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('devices')->default('Web, Desktop, & Mobile')->after('description');
            $table->string('scope')->default('Siap pakai & kustom')->after('devices');
            $table->string('support')->default('Panduan & konsultasi')->after('scope');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['devices', 'scope', 'support']);
        });
    }
};
