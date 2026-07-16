<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE tbl_appointments MODIFY COLUMN type ENUM('op', 'emergency', 'consult') DEFAULT 'op'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tbl_appointments MODIFY COLUMN type ENUM('op', 'emergency') DEFAULT 'op'");
    }
};