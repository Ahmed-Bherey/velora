<?php

/**
 * NEUTRALISED MIGRATION — P0-001 Fix
 *
 * This file originally duplicated Schema::create('users') which was already
 * created by 0001_01_01_000000_create_users_table.php.
 *
 * The project-specific columns (phone, softDeletes) have been merged into the
 * canonical Laravel migration (0001_01_01_000000). This file is kept as a
 * tracked no-op so that git history is preserved and existing deployments that
 * have already run this migration do not break.
 *
 * DO NOT delete this file. DO NOT add Schema operations back to it.
 */

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // No-op: users table is fully defined in 0001_01_01_000000_create_users_table.php
    }

    public function down(): void
    {
        // No-op: rollback is handled by 0001_01_01_000000_create_users_table.php
    }
};
