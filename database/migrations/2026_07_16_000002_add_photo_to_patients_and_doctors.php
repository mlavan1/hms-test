<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_patients', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('occupation');
        });

        Schema::table('tbl_doctors', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_patients', fn (Blueprint $t) => $t->dropColumn('photo'));
        Schema::table('tbl_doctors', fn (Blueprint $t) => $t->dropColumn('photo'));
    }
};
