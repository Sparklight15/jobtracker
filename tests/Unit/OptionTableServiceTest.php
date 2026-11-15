<?php

namespace Tests\Unit;

use App\Services\OptionTableService;
use PHPUnit\Framework\TestCase;

class OptionTableServiceTest extends TestCase
{
    public function test_rows_pad_shorter_columns_with_null(): void
    {
        $rows = (new OptionTableService)->rows([
            'a' => collect([1, 2, 3]),
            'b' => collect([9]),
        ]);

        $this->assertSame([
            ['a' => 1, 'b' => 9],
            ['a' => 2, 'b' => null],
            ['a' => 3, 'b' => null],
        ], $rows);
    }

    public function test_no_options_gives_no_rows(): void
    {
        $this->assertSame([], (new OptionTableService)->rows(['a' => collect(), 'b' => collect()]));
    }
}
