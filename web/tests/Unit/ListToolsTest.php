<?php

namespace Tests\Unit;

use App\Support\ListFilter;
use App\Support\ListSorting;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class ListToolsTest extends TestCase
{
    /** @return list<string> */
    private function sortedNames(string $direction): array
    {
        $items = collect([
            ['name' => 'b', 'saving' => 0.2],
            ['name' => 'tanpa-nilai-1', 'saving' => null],
            ['name' => 'a', 'saving' => 0.5],
            ['name' => 'c', 'saving' => 0.2],
            ['name' => 'tanpa-nilai-2', 'saving' => null],
        ]);
        $sorting = ListSorting::fromRequest(Request::create('/', 'GET', ['sort' => 'saving', 'dir' => $direction]), ['saving' => 'desc'], 'saving');

        return $sorting->apply($items, ['saving' => fn (array $i) => $i['saving']])->pluck('name')->all();
    }

    public function test_empty_values_stay_at_the_bottom_in_both_directions_and_ties_keep_their_order(): void
    {
        $this->assertSame(['a', 'b', 'c', 'tanpa-nilai-1', 'tanpa-nilai-2'], $this->sortedNames('desc'));
        $this->assertSame(['b', 'c', 'a', 'tanpa-nilai-1', 'tanpa-nilai-2'], $this->sortedNames('asc'));
    }

    public function test_search_matches_a_field_that_is_exactly_zero(): void
    {
        $this->assertTrue(ListFilter::matches('0', '0'));
        $this->assertTrue(ListFilter::matches('', null));
        $this->assertTrue(ListFilter::matches('abc', null, 'xABCx'));
        $this->assertFalse(ListFilter::matches('zzz', 'abc', null));
    }
}
