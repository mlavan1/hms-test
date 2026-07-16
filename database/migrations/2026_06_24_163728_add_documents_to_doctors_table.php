<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_doctors', function (Blueprint $table) {
            $table->string('license_file')->nullable()->after('registration_number');
            $table->string('license_file_name')->nullable()->after('license_file');
            $table->date('license_expiry')->nullable()->after('license_file_name');
            $table->string('certificate_file')->nullable()->after('license_expiry');
            $table->string('certificate_file_name')->nullable()->after('certificate_file');
            $table->string('id_file')->nullable()->after('certificate_file_name');
            $table->string('id_file_name')->nullable()->after('id_file');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_doctors', function (Blueprint $table) {
            $table->dropColumn([
                'license_file', 'license_file_name', 'license_expiry',
                'certificate_file', 'certificate_file_name',
                'id_file', 'id_file_name',
            ]);
        });
    }
};