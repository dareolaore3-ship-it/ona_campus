<?php

namespace Tests\Unit;

use App\Support\PhoneNumberNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhoneNumberNormalizerTest extends TestCase
{
    #[DataProvider('nigerianNumbers')]
    public function test_it_normalizes_nigerian_phone_formats(string $phone): void
    {
        $this->assertSame('+2348012345678', PhoneNumberNormalizer::normalize($phone));
    }

    public static function nigerianNumbers(): array
    {
        return [['08012345678'], ['+2348012345678'], ['2348012345678'], ['080 123 456 78']];
    }

    public function test_it_rejects_unsupported_numbers(): void
    {
        $this->assertNull(PhoneNumberNormalizer::normalize(null));
        $this->assertNull(PhoneNumberNormalizer::normalize('not-a-phone'));
        $this->assertNull(PhoneNumberNormalizer::normalize('+14155552671'));
    }
}
