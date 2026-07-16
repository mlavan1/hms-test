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
    Schema::create('tbl_patients', function (Blueprint $table) {
        $table->id();
        $table->string('mrn')->unique();          
        $table->string('name');
        $table->string('phone')->nullable();
        $table->string('email')->nullable();
        $table->date('dob')->nullable();
        $table->enum('gender', ['male', 'female', 'other']);
        $table->string('blood_group')->nullable();
        $table->text('address')->nullable();
        $table->string('emergency_contact')->nullable();
        $table->string('emergency_contact_name')->nullable();
        $table->string('nationality')->nullable()->default('Indian');
        $table->enum('marital_status', ['single','married','divorced','widowed'])->nullable();
        $table->string('occupation')->nullable();
        $table->enum('status', ['active','discharged','deceased'])->default('active');
        $table->enum('patient_type', ['op','ip'])->default('op');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_patients');
    }
};
