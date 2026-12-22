<?php

namespace Tests\Unit;

use App\Support\Khmer;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class KhmerTest extends TestCase
{
    public function test_it_converts_numbers_to_khmer_digits(): void
    {
        $this->assertSame('២០២៦', Khmer::number(2026));
        $this->assertSame('៤,១០០', Khmer::number('4,100'));
    }

    public function test_it_formats_riel_and_khmer_dates(): void
    {
        $this->assertSame('៤,១០០ ៛', Khmer::riel(4100));
        $this->assertSame('ថ្ងៃទី២១ ខែធ្នូ ឆ្នាំ២០២៦', Khmer::date(Carbon::create(2026, 12, 21)));
    }
}
