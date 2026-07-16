<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Widen columns that will hold AES-256 ciphertext instead of plain values.
        // Using raw SQL because doctrine/dbal (required by Blueprint::change()) isn't installed.
        DB::statement('ALTER TABLE tbl_patients MODIFY name TEXT NOT NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY phone TEXT NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY email TEXT NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY dob TEXT NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY blood_group TEXT NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY emergency_contact TEXT NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY emergency_contact_name TEXT NULL');

        Schema::table('tbl_patients', function (Blueprint $table) {
            // Blind index columns for exact-match search on encrypted fields.
            $table->string('name_hash', 64)->nullable()->after('name');
            $table->string('phone_hash', 64)->nullable()->after('phone');
            $table->string('email_hash', 64)->nullable()->after('email');

            $table->index('name_hash');
            $table->index('phone_hash');
            $table->index('email_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_patients', function (Blueprint $table) {
            $table->dropIndex(['name_hash']);
            $table->dropIndex(['phone_hash']);
            $table->dropIndex(['email_hash']);
            $table->dropColumn(['name_hash', 'phone_hash', 'email_hash']);
        });

        DB::statement('ALTER TABLE tbl_patients MODIFY name VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY phone VARCHAR(255) NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY email VARCHAR(255) NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY dob DATE NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY blood_group VARCHAR(255) NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY emergency_contact VARCHAR(255) NULL');
        DB::statement('ALTER TABLE tbl_patients MODIFY emergency_contact_name VARCHAR(255) NULL');
    }
};
