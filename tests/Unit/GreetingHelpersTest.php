<?php

namespace Tests\Unit;

use Tests\TestCase;

class GreetingHelpersTest extends TestCase
{
    public function test_greeting_name_skips_honorifics(): void
    {
        $this->assertSame('Jane', greeting_name('Dr. Jane Smith'));
        $this->assertSame('Ada', greeting_name('Prof Engr. Ada Obi'));
        $this->assertSame('Tunde', greeting_name('Tunde Bakare'));
        $this->assertSame('', greeting_name(''));
    }

    public function test_time_greeting_is_one_of_three(): void
    {
        $this->assertContains(time_greeting(), ['Good morning', 'Good afternoon', 'Good evening']);
    }

    public function test_money_is_compact_and_keeps_kobo_when_present(): void
    {
        $this->assertSame('₦150,000', money(150000, 'NGN'));
        $this->assertSame('₦1,250.50', money(1250.5, 'NGN'));
        $this->assertSame('XOF 900', money(900, 'XOF'));
    }
}
