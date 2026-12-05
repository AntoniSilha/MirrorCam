<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `tenants` MODIFY COLUMN `status_mitra` VARCHAR(50) NOT NULL DEFAULT 'noverified'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `tenants` MODIFY COLUMN `status_mitra` VARCHAR(50) NOT NULL DEFAULT 'noverified'");
    }
};
