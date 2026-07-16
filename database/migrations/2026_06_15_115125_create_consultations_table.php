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
    Schema::create('tbl_consultations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('appointment_id')->constrained('tbl_appointments')->onDelete('cascade');
        $table->foreignId('patient_id')->constrained('tbl_patients')->onDelete('cascade');
        $table->foreignId('doctor_id')->constrained('tbl_doctors')->onDelete('cascade');
        // Vitals
        $table->string('blood_pressure')->nullable();
        $table->string('temperature')->nullable();
        $table->string('pulse_rate')->nullable();
        $table->string('weight')->nullable();
        $table->string('height')->nullable();
        $table->string('spo2')->nullable();
        // Notes
        $table->text('chief_complaint')->nullable();
        $table->text('diagnosis')->nullable();
        $table->text('treatment_plan')->nullable();
        $table->text('notes')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
