<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_saka_tables_exist(): void
    {
        foreach (['statuses', 'options', 'job_postings', 'status_histories'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel $table tidak ada.");
        }
    }
}
