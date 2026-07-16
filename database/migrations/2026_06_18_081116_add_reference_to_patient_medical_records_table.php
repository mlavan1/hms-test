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
    Schema::table('tbl_patient_medical_records', function (Blueprint $table) {
        $table->unsignedBigInteger('reference_id')->nullable()->after('notes');
        $table->string('reference_type')->nullable()->after('reference_id');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patient_medical_records', function (Blueprint $table) {
            //
        });
    }
};
