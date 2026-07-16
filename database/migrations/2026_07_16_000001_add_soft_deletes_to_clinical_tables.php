<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Medical & financial records must never be hard-deleted (records-retention
 * requirements). Adds deleted_at so all clinical models can use SoftDeletes.
 */
return new class extends Migration
{
    private array $tables = [
        'tbl_patients',
        'tbl_invoices',
        'tbl_appointments',
        'tbl_consultations',
        'tbl_prescriptions',
        'tbl_lab_orders',
        'tbl_lab_results',
        'tbl_admissions',
        'tbl_drug_dispensings',
        'tbl_payments',
        'tbl_consent_forms',
        'tbl_patient_medical_records',
        'tbl_nursing_notes',
        'tbl_medication_administrations',
        'tbl_vitals',
        'tbl_radiology_orders',
        'tbl_referrals',
        'tbl_er_registrations',
        'tbl_icu_charts',
        'tbl_ot_schedules',
        'tbl_blood_transfusions',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
            }
        }
    }
};
