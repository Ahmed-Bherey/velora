<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite stores enum as text — no ALTER needed.
        // MySQL requires an explicit MODIFY COLUMN to extend the enum.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE reservations
                MODIFY COLUMN status
                ENUM('pending','confirmed','checked_in','completed','cancelled','expired','no_show')
                NOT NULL DEFAULT 'pending'
            ");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE reservations
                MODIFY COLUMN status
                ENUM('pending','confirmed','checked_in','completed','cancelled','expired')
                NOT NULL DEFAULT 'pending'
            ");
        }
    }
};
