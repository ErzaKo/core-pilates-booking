<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    #[DataProvider('validNumbers')]
    public function test_it_normalizes_valid_numbers(string $input, string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function validNumbers(): array
    {
        return [
            'local with spaces' => ['044 123 456', '+38344123456'],
            'local no spaces' => ['049123456', '+38349123456'],
            'local with dashes' => ['045-123-456', '+38345123456'],
            'without leading zero' => ['44123456', '+38344123456'],
            'international +383' => ['+383 44 123 456', '+38344123456'],
            'international 00383' => ['00383 44 123 456', '+38344123456'],
            '383 without plus' => ['38344123456', '+38344123456'],
            'landline Prishtina' => ['038 123 456', '+38338123456'],
            'Swiss diaspora' => ['+41 79 123 45 67', '+41791234567'],
            'German with 00' => ['0049 151 12345678', '+4915112345678'],
        ];
    }

    #[DataProvider('invalidNumbers')]
    public function test_it_rejects_invalid_numbers(?string $input): void
    {
        $this->assertNull(PhoneNumber::normalize($input));
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function invalidNumbers(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'letters' => ['044 abc 456'],
            'too short' => ['044 123'],
            'too long local' => ['044 123 4567'],
            'kosovo wrong length' => ['+383 44 123 45'],
            'plus then zero' => ['+044123456'],
            'too long international' => ['+1234567890123456'],
        ];
    }
}
