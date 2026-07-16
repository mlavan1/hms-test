<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_subscriptions', function (Blueprint $table) {
            $table->json('module_pricing')->nullable()->after('allowed_modules');
            $table->decimal('total_amount', 10, 2)->default(0)->after('module_pricing');
            $table->enum('billing_cycle', ['monthly', 'yearly'])->default('monthly')->after('total_amount');
            $table->string('currency', 10)->default('LKR')->after('billing_cycle');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['module_pricing', 'total_amount', 'billing_cycle', 'currency']);
        });
    }
};