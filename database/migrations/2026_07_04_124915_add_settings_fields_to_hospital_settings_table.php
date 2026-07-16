<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tbl_hospital_settings', function (Blueprint $table) {
            $table->string('date_format')->default('d M Y')->after('timezone');
            $table->string('mrn_prefix')->default('HMS')->after('date_format');
            $table->string('doctor_id_prefix')->default('DR')->after('mrn_prefix');
            $table->string('employee_id_prefix')->default('EMP')->after('doctor_id_prefix');
            $table->unsignedInteger('low_stock_threshold')->default(10)->after('employee_id_prefix');
            $table->unsignedInteger('near_expiry_days')->default(30)->after('low_stock_threshold');
            $table->unsignedInteger('round_alert_hours')->default(1)->after('near_expiry_days');
            $table->boolean('auto_patient_login')->default(true)->after('round_alert_hours');
            $table->boolean('auto_doctor_login')->default(true)->after('auto_patient_login');
            $table->json('features_enabled')->nullable()->after('auto_doctor_login');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_hospital_settings', function (Blueprint $table) {
            $table->dropColumn([
                'date_format', 'mrn_prefix', 'doctor_id_prefix', 'employee_id_prefix',
                'low_stock_threshold', 'near_expiry_days', 'round_alert_hours',
                'auto_patient_login', 'auto_doctor_login', 'features_enabled',
            ]);
        });
    }
};
