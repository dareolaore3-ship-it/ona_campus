<?php

namespace Tests\Feature;

use App\Models\Discussion;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsInstitutions;
use Tests\TestCase;

/** DDL migration test (own schema, see FeeLedgerConsolidationTest). */
class ReactionsUniqueMigrationTest extends TestCase
{
    use BuildsInstitutions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_upgrade_collapses_existing_duplicates_and_rollback_works(): void
    {
        $migration = require database_path('migrations/2026_12_31_000004_add_unique_constraint_to_reactions.php');
        $migration->down();
        $a = $this->makeInstitution('AAA');
        $d = Discussion::withoutGlobalScopes()->create(['user_id' => $a['student']->user_id, 'university_id' => $a['institution']->id, 'title' => 'T', 'content' => 'C', 'category' => 'general', 'status' => 'active']);
        $row = ['reactable_id' => $d->id, 'reactable_type' => Discussion::class, 'user_id' => $a['student']->user_id, 'type' => 'like', 'created_at' => now(), 'updated_at' => now()];
        DB::table('reactions')->insert([$row, $row, $row, ['type' => 'helpful'] + $row]);

        $migration->up();
        $this->assertSame(1, DB::table('reactions')->where('type', 'like')->count());
        $this->assertSame(2, DB::table('reactions')->count());

        $migration->down();
        DB::table('reactions')->insert($row);
        $this->assertSame(2, DB::table('reactions')->where('type', 'like')->count());
        $migration->up();
        $this->assertSame(1, DB::table('reactions')->where('type', 'like')->count());
    }
}
