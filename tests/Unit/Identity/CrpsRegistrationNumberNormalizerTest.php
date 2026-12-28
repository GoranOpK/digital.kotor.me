<?php

namespace Tests\Unit\Identity;

use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use PHPUnit\Framework\TestCase;

class CrpsRegistrationNumberNormalizerTest extends TestCase
{
    public function test_supported_formats_become_the_eight_digit_base_number(): void
    {
        $normalizer = new CrpsRegistrationNumberNormalizer;
        $formats = [
            '50006453',
            '5-0006453',
            '5 - 0006453',
            '5-0006453/006',
            '5 - 0006453 / 006',
            '  50006453/006  ',
            '5-0006453 / 6',
            '5-0006453/123456',
        ];

        foreach ($formats as $format) {
            $result = $normalizer->normalize($format);

            $this->assertTrue($result->accepted(), $format);
            $this->assertSame('50006453', $result->value(), $format);
            $this->assertSame(trim($format), $result->original(), $format);
        }
    }

    public function test_each_collected_legal_form_mark_keeps_its_seven_digit_serial(): void
    {
        $normalizer = new CrpsRegistrationNumberNormalizer;

        foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13] as $mark) {
            $result = $normalizer->normalize($mark.' - 0006453 / 006');

            $this->assertTrue($result->accepted());
            $this->assertSame($mark.'0006453', $result->value());
        }
    }

    public function test_change_number_is_not_appended_and_zero_serial_stays_intact_for_the_validator(): void
    {
        $normalizer = new CrpsRegistrationNumberNormalizer;

        $withChange = $normalizer->normalize('5-0006453/006');
        $this->assertSame('50006453', $withChange->value());
        $this->assertNotSame('50006453006', $withChange->value());

        $zeroSerial = $normalizer->normalize('1-0000000');
        $this->assertTrue($zeroSerial->accepted());
        $this->assertSame('10000000', $zeroSerial->value());
    }

    public function test_letters_and_surplus_digits_are_rejected_instead_of_stripped(): void
    {
        $normalizer = new CrpsRegistrationNumberNormalizer;

        $letters = $normalizer->normalize('5-0006453A');
        $this->assertFalse($letters->accepted());
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_CHARACTERS, $letters->message());

        $word = $normalizer->normalize('CRPS 50006453');
        $this->assertFalse($word->accepted());
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_CHARACTERS, $word->message());

        $tooMany = $normalizer->normalize('500064531');
        $this->assertFalse($tooMany->accepted());
        $this->assertSame(
            'CRPS registracioni broj mora sadržati odgovarajuću identifikacionu oznaku i sedmocifreni redni broj.',
            CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH
        );
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH, $tooMany->message());
        $this->assertNotSame('50006453', $tooMany->value());

        $tooFew = $normalizer->normalize('5-000645');
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH, $tooFew->message());

        $brokenGroups = $normalizer->normalize('50-006453');
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_STRUCTURE, $brokenGroups->message());

        $spaceInside = $normalizer->normalize('5-000 6453');
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_STRUCTURE, $spaceInside->message());

        $twoSlashes = $normalizer->normalize('5-0006453/006/1');
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_STRUCTURE, $twoSlashes->message());

        $tooLong = $normalizer->normalize(str_repeat('5', 31));
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_TOO_LONG, $tooLong->message());
        $this->assertNull($tooLong->value());

        $validPrefix = '6'.str_repeat(' ', 8).'-'.str_repeat(' ', 9).'0006453/006';
        $this->assertSame(30, mb_strlen($validPrefix));
        $this->assertTrue($normalizer->normalize($validPrefix)->accepted());
        $prefixPlusOne = $normalizer->normalize($validPrefix.'9');
        $this->assertFalse($prefixPlusOne->accepted());
        $this->assertSame(CrpsRegistrationNumberNormalizer::MESSAGE_TOO_LONG, $prefixPlusOne->message());
        $this->assertNull($prefixPlusOne->value());
    }

    public function test_two_digit_prefixes_keep_the_original_text_and_reject_unknown_marks(): void
    {
        $normalizer = new CrpsRegistrationNumberNormalizer;

        $formatted = $normalizer->normalize('  10 - 0000001 / 12  ');
        $this->assertTrue($formatted->accepted());
        $this->assertSame('100000001', $formatted->value());
        $this->assertSame('10 - 0000001 / 12', $formatted->original());

        $upper = $normalizer->normalize('12-9999999');
        $this->assertSame('129999999', $upper->value());
        $this->assertSame('12-9999999', $upper->original());

        $zeroSerial = $normalizer->normalize('8-0000000');
        $this->assertTrue($zeroSerial->accepted());
        $this->assertSame('80000000', $zeroSerial->value());

        $inactive = $normalizer->normalize('13 - 0000001');
        $this->assertTrue($inactive->accepted());
        $this->assertSame('130000001', $inactive->value());
        $this->assertSame('13 - 0000001', $inactive->original());

        $this->assertSame(
            CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_STRUCTURE,
            $normalizer->normalize('0-0000001')->message()
        );
        $this->assertSame(
            CrpsRegistrationNumberNormalizer::MESSAGE_INVALID_STRUCTURE,
            $normalizer->normalize('14-0000001')->message()
        );
        $this->assertSame(
            CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH,
            $normalizer->normalize('140000001')->message()
        );
        $this->assertSame(
            CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH,
            $normalizer->normalize('8-000000')->message()
        );
    }

    public function test_blank_input_is_left_empty(): void
    {
        $result = (new CrpsRegistrationNumberNormalizer)->normalize('   ');

        $this->assertTrue($result->isEmpty());
        $this->assertFalse($result->accepted());
    }
}
