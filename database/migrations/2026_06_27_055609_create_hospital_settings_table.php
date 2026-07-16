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
        Schema::create('tbl_hospital_settings', function (Blueprint $table) {
             $table->id();
        $table->string('hospital_name');
        $table->string('hospital_code')->nullable();
        $table->string('address')->nullable();
        $table->string('city')->nullable();
        $table->string('country')->default('Sri Lanka');
        $table->string('phone')->nullable();
        $table->string('email')->nullable();
        $table->string('website')->nullable();
        $table->string('logo')->nullable();
        $table->string('registration_number')->nullable();
        $table->string('tax_number')->nullable();
        $table->string('currency')->default('LKR');
        $table->string('timezone')->default('Asia/Colombo');
        $table->text('footer_note')->nullable();
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_hospital_settings');
    }
};
