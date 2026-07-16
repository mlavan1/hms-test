<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
{
    if (!Schema::hasTable('tbl_admissions')) {
        Schema::create('tbl_admissions', function (Blueprint $table) {
            $table->id();
            $table->string('admission_no')->unique();
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('ward_id');
            $table->unsignedBigInteger('bed_id');
            $table->unsignedBigInteger('doctor_id');
            $table->foreign('patient_id')->references('id')->on('tbl_patients')->onDelete('cascade');
            $table->foreign('ward_id')->references('id')->on('tbl_wards')->onDelete('cascade');
            $table->foreign('bed_id')->references('id')->on('tbl_beds')->onDelete('cascade');
            $table->foreign('doctor_id')->references('id')->on('tbl_doctors')->onDelete('cascade');
            $table->date('admission_date');
            $table->date('discharge_date')->nullable();
            $table->enum('status', ['admitted', 'discharged', 'transferred'])->default('admitted');
            $table->text('admission_reason')->nullable();
            $table->text('discharge_notes')->nullable();
            $table->decimal('total_charges', 10, 2)->default(0);
            $table->timestamps();
        });
    }
}

    public function down(): void
    {
        Schema::dropIfExists('tbl_admissions');
    }
};