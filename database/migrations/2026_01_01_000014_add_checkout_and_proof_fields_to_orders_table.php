<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('unique_code')->default(0)->after('price_numeric');
            $table->unsignedBigInteger('total_amount')->default(0)->after('unique_code');
            $table->string('payment_account_bank', 80)->nullable()->after('payment_method');
            $table->string('payment_account_number', 60)->nullable()->after('payment_account_bank');
            $table->string('payment_account_holder', 120)->nullable()->after('payment_account_number');
            $table->string('payment_proof_path', 500)->nullable()->after('payment_reference');
            $table->timestamp('payment_proof_uploaded_at')->nullable()->after('payment_proof_path');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'unique_code',
                'total_amount',
                'payment_account_bank',
                'payment_account_number',
                'payment_account_holder',
                'payment_proof_path',
                'payment_proof_uploaded_at',
            ]);
        });
    }
};
