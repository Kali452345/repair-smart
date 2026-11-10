<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostgresConnectionTest extends TestCase
{
    public function test_tests_use_the_postgresql_test_database(): void
    {
        $connection = DB::connection();

        $this->assertSame('pgsql', $connection->getDriverName());
        $this->assertSame('repair_smart_test', $connection->getDatabaseName());

        $row = DB::selectOne('select 1 as value');
        $this->assertSame(1, (int) $row->value);

        $version = DB::selectOne("select current_setting('server_version') as version")->version;
        $this->assertStringStartsWith('18.6', $version);
    }
}
