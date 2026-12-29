<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;

trait AssertsDenied
{
    /** Cross-tenant or wrong-role access must be refused as forbidden or not found, never served. */
    protected function assertDenied(TestResponse $response): TestResponse
    {
        $this->assertContains($response->status(), [403, 404], 'Expected 403 or 404, got ' . $response->status());

        return $response;
    }
}
