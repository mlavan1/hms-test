<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_blood_transfusions', function (Blueprint $table) {
            $table->id();
            $table->string('transfusion_no')->unique();
            $table->unsignedBigInteger('patient_id');
            $table->foreign('patient_id')->references('id')->on('tbl_patients')->onDelete('cascade');
            $table->unsignedBigInteger('blood_unit_id');
            $table->foreign('blood_unit_id')->references('id')->on('tbl_blood_units')->onDelete('cascade');
            $table->unsignedBigInteger('administered_by')->nullable();
            $table->foreign('administered_by')->references('id')->on('users')->onDelete('set null');
            $table->string('indication')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'adverse_reaction'])->default('pending');
            $table->text('reaction_notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_blood_transfusions');
    }
};
