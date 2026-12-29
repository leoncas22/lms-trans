<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
    public function test_the_application_works_in_utc_and_displays_jakarta_time_by_default(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('UTC', date_default_timezone_get());
        $this->assertSame('Asia/Jakarta', config('app.display_timezone'));

        $stored = Date::parse('2027-01-01 18:30:00');

        $this->assertSame('2027-01-02 01:30', $stored->timezone(config('app.display_timezone'))->format('Y-m-d H:i'));
    }
}
