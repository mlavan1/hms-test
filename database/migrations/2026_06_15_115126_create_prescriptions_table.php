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
    Schema::create('tbl_prescriptions', function (Blueprint $table) {
        $table->id();
        $table->string('prescription_no')->unique();
        $table->foreignId('consultation_id')->constrained('tbl_consultations')->onDelete('cascade');
        $table->foreignId('patient_id')->constrained('tbl_patients')->onDelete('cascade');
        $table->foreignId('doctor_id')->constrained('tbl_doctors')->onDelete('cascade');
        $table->date('prescription_date');
        $table->text('notes')->nullable();
        $table->enum('status', ['active', 'completed'])->default('active');
        $table->timestamps();
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
