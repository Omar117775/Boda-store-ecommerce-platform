<?php

namespace Tests\Unit;

use App\Rules\EgyptianPhone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EgyptianPhoneTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            'local' => ['01012345678', '01012345678'],
            'international' => ['+20 100 123 4567', '01001234567'],
            'double zero' => ['00201512345678', '01512345678'],
            'arabic digits' => ['٠١١١٢٣٤٥٦٧٨', '01112345678'],
            'landline' => ['0223456789', null],
            'bad prefix' => ['01312345678', null],
            'too short' => ['0101234567', null],
            'text' => ['hello', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_normalise(string $input, ?string $expected): void
    {
        $this->assertSame($expected, EgyptianPhone::normalise($input));
    }
}
