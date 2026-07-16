<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('doc_license')->nullable()->after('profile_photo');
            $table->string('doc_certificate')->nullable()->after('doc_license');
            $table->string('doc_national_id')->nullable()->after('doc_certificate');
            $table->string('doc_other')->nullable()->after('doc_national_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['doc_license', 'doc_certificate', 'doc_national_id', 'doc_other']);
        });
    }
};