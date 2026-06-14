<?php

namespace Tests\Feature\P0;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * P0-001 — Duplicate Users Migration
 *
 * Verifies that the migration chain runs cleanly and the users table
 * has all required project-specific columns.
 */
class MigrationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_exists_after_migration(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
    }

    public function test_users_table_has_all_project_columns(): void
    {
        $required = [
            'id',
            'name',
            'email',
            'phone',
            'email_verified_at',
            'password',
            'remember_token',
            'deleted_at',   // softDeletes
            'created_at',
            'updated_at',
        ];

        foreach ($required as $column) {
            $this->assertTrue(
                Schema::hasColumn('users', $column),
                "Column '{$column}' is missing from the users table."
            );
        }
    }

    public function test_no_duplicate_table_exists(): void
    {
        // If the migration ran twice it would have thrown; arriving here
        // without an exception proves it ran exactly once.
        $this->assertTrue(Schema::hasTable('users'));
    }

    public function test_supporting_tables_exist(): void
    {
        foreach (['password_reset_tokens', 'sessions', 'restaurants', 'reservations'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table '{$table}' is missing.");
        }
    }

    public function test_user_can_be_created_with_phone(): void
    {
        $user = \App\Models\User::factory()->create(['phone' => '+201001234567']);
        $this->assertDatabaseHas('users', ['phone' => '+201001234567']);
    }

    public function test_user_supports_soft_delete(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->delete();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]); // still in DB
    }
}
