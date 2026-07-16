<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('blood_group')->nullable()->after('gender');
            $table->string('national_id')->nullable()->after('blood_group');
            $table->string('nok_relationship')->nullable()->after('emergency_contact_phone');
            $table->enum('employment_type', ['full_time', 'part_time', 'contract'])->default('full_time')->after('joining_date');
            $table->enum('shift', ['morning', 'evening', 'night'])->nullable()->after('employment_type');
            $table->string('qualification')->nullable()->after('shift');
            $table->string('license_no')->nullable()->after('qualification');
            $table->integer('experience_years')->default(0)->after('license_no');
            $table->decimal('allowance_transport', 10, 2)->default(0)->after('pay_rate');
            $table->decimal('allowance_meal', 10, 2)->default(0)->after('allowance_transport');
            $table->decimal('allowance_housing', 10, 2)->default(0)->after('allowance_meal');
            $table->string('bank_account_name')->nullable()->after('allowance_housing');
            $table->string('bank_account_no')->nullable()->after('bank_account_name');
            $table->string('bank_name')->nullable()->after('bank_account_no');
            $table->string('payment_method')->nullable()->after('bank_name');
            $table->integer('leave_balance')->default(14)->after('employment_status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'blood_group', 'national_id', 'nok_relationship',
                'employment_type', 'shift', 'qualification', 'license_no',
                'experience_years', 'allowance_transport', 'allowance_meal',
                'allowance_housing', 'bank_account_name', 'bank_account_no',
                'bank_name', 'payment_method', 'leave_balance',
            ]);
        });
    }
};