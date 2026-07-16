<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    if (!Schema::hasTable('tbl_beds')) {
        Schema::create('tbl_beds', function (Blueprint $table) {
            $table->id();
            $table->string('bed_no')->unique();
            $table->unsignedBigInteger('ward_id');
            $table->foreign('ward_id')->references('id')->on('tbl_wards')->onDelete('cascade');
            $table->enum('type', ['standard', 'electric', 'icu', 'nicu'])->default('standard');
            $table->enum('status', ['available', 'occupied', 'maintenance', 'reserved'])->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }
}

    public function down(): void
    {
        Schema::dropIfExists('tbl_beds');
    }
};