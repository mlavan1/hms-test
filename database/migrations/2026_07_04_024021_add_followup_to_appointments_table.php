<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
   public function up(): void
{
    
    DB::statement("ALTER TABLE tbl_appointments MODIFY COLUMN type ENUM('op', 'emergency', 'consult', 'followup') DEFAULT 'op'");
}

    public function down(): void
    {
        Schema::table('tbl_appointments', function (Blueprint $table) {
            $table->dropForeign(['parent_appointment_id']);
            $table->dropColumn('parent_appointment_id');
        });
        DB::statement("ALTER TABLE tbl_appointments MODIFY COLUMN type ENUM('op', 'emergency', 'consult') DEFAULT 'op'");
    }
};