<?php

namespace Tests\Unit\Identity;

use App\Identity\Validation\CrpsRegistrationNumberRecord;
use PHPUnit\Framework\TestCase;

class CrpsRegistrationNumberRecordTest extends TestCase
{
    public function test_display_uses_the_original_text_and_falls_back_to_the_normalized_number(): void
    {
        $this->assertSame('5 - 0006453 / 006', CrpsRegistrationNumberRecord::display('50006453', '5 - 0006453 / 006'));
        $this->assertSame('50006453', CrpsRegistrationNumberRecord::display('50006453', null));
        $this->assertSame('50006453', CrpsRegistrationNumberRecord::display('50006453', ''));
        $this->assertNull(CrpsRegistrationNumberRecord::display(null, null));
    }

    public function test_resubmitting_the_shown_value_does_not_replace_a_stored_original_or_invent_one(): void
    {
        $this->assertSame(
            ['50006453', '5 - 0006453 / 006'],
            CrpsRegistrationNumberRecord::fromSubmission('50006453', '5 - 0006453 / 006', '50006453', '5 - 0006453 / 006')
        );

        $this->assertSame(
            ['50006453', null],
            CrpsRegistrationNumberRecord::fromSubmission('50006453', null, '50006453', '50006453')
        );
    }

    public function test_an_edited_registration_text_replaces_the_stored_original_in_the_same_pair(): void
    {
        $this->assertSame(
            ['50006453', '5-0006453/007'],
            CrpsRegistrationNumberRecord::fromSubmission('50006453', '5 - 0006453 / 006', '50006453', '5-0006453/007')
        );

        $this->assertSame(
            ['50006454', '5-0006454'],
            CrpsRegistrationNumberRecord::fromSubmission('50006453', '5 - 0006453 / 006', '50006454', '5-0006454')
        );
    }

    public function test_an_empty_submission_leaves_the_stored_pair_untouched(): void
    {
        $this->assertSame(
            ['50006453', '5-0006453/006'],
            CrpsRegistrationNumberRecord::fromSubmission('50006453', '5-0006453/006', '', '5-0000000')
        );
    }
}
