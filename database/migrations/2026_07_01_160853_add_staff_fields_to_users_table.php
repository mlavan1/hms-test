<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_id')->unique()->nullable()->after('id');
            $table->unsignedBigInteger('department_id')->nullable()->after('phone');
            $table->foreign('department_id')->references('id')->on('tbl_departments')->onDelete('set null');
            $table->date('joining_date')->nullable()->after('department_id');
            $table->date('dob')->nullable()->after('joining_date');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('dob');
            $table->text('address')->nullable()->after('gender');
            $table->enum('pay_type', ['hourly', 'daily', 'monthly'])->default('monthly')->after('address');
            $table->decimal('pay_rate', 10, 2)->default(0)->after('pay_type');
            $table->string('currency', 10)->default('LKR')->after('pay_rate');
            $table->enum('employment_status', ['active', 'on_leave', 'resigned', 'terminated'])->default('active')->after('currency');
            $table->string('emergency_contact_name')->nullable()->after('employment_status');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            $table->string('profile_photo')->nullable()->after('emergency_contact_phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn([
                'employee_id', 'department_id', 'joining_date', 'dob',
                'gender', 'address', 'pay_type', 'pay_rate', 'currency',
                'employment_status', 'emergency_contact_name',
                'emergency_contact_phone', 'profile_photo',
            ]);
        });
    }
};