<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_patients', function (Blueprint $table) {
            $table->index(['status', 'patient_type']);
        });

        Schema::table('tbl_appointments', function (Blueprint $table) {
            $table->index(['appointment_date', 'status']);
            $table->index(['doctor_id', 'appointment_date']);
        });

        Schema::table('tbl_lab_orders', function (Blueprint $table) {
            $table->index(['status', 'doctor_id']);
        });

        Schema::table('tbl_invoices', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('tbl_patients', function (Blueprint $table) {
            $table->dropIndex(['status', 'patient_type']);
        });

        Schema::table('tbl_appointments', function (Blueprint $table) {
            $table->dropIndex(['appointment_date', 'status']);
            $table->dropIndex(['doctor_id', 'appointment_date']);
        });

        Schema::table('tbl_lab_orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'doctor_id']);
        });

        Schema::table('tbl_invoices', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
        });
    }
};
