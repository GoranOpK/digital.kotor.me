<?php

namespace Tests\Unit;

use App\Models\ApplicationEliminatoryCheck;
use App\Support\EliminatoryProfileConfig;
use PHPUnit\Framework\TestCase;

/**
 * Patch 10: ŽP default EliminatoryProfileConfig criterion 3 uses Article 11.
 */
class EliminatoryProfileConfigTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Integration worktree may share vendor with another checkout; ensure this
        // worktree's class file is loaded for App\Support\EliminatoryProfileConfig.
        if (! class_exists(EliminatoryProfileConfig::class, false)) {
            require_once dirname(__DIR__, 2).'/app/Support/EliminatoryProfileConfig.php';
        }
    }

    public function test_default_zp_criterion_3_statement_uses_article_11(): void
    {
        $profile = EliminatoryProfileConfig::for(null);
        $statement = $profile->statement(3);

        $this->assertStringContainsString('članu 11 Odluke', $statement);
        $this->assertStringNotContainsString('članu 10 Odluke', $statement);
        $this->assertSame(
            'Biznis plan je vezan za prioritetne oblasti navedene u članu 11 Odluke?',
            $statement
        );
    }

    public function test_default_zp_profile_for_zensko_type_also_uses_article_11(): void
    {
        $profile = EliminatoryProfileConfig::for('zensko');
        $this->assertStringContainsString('članu 11 Odluke', $profile->statement(3));
        $this->assertStringNotContainsString('članu 10 Odluke', $profile->statement(3));
    }

    public function test_omladinsko_criterion_3_statement_uses_article_12_question(): void
    {
        $profile = EliminatoryProfileConfig::for('omladinsko');
        $statement = $profile->statement(3);

        $this->assertSame(
            'Biznis plan je povezan sa prioritetnim oblastima iz člana 12 Odluke o podršci preduzetništvu mladih?',
            $statement
        );
        $this->assertStringNotContainsString('članu 11 Odluke', $statement);
        $this->assertStringNotContainsString('članu 10 Odluke', $statement);
    }

    public function test_omladinsko_criteria_use_da_ne_questions(): void
    {
        $profile = EliminatoryProfileConfig::for('omladinsko');

        $this->assertSame('Dostavljena je potpuna dokumentacija?', $profile->statement(1));
        $this->assertSame(EliminatoryProfileConfig::YOUTH_CRITERION_2_STATEMENT, $profile->statement(2));
        $this->assertSame('Da', $profile->optionPassLabel(1));
        $this->assertSame('Ne*', $profile->optionFailLabel(1));
        $this->assertSame('Da', $profile->passLabel);
        $this->assertSame('Ne*', $profile->failLabel);
        $this->assertTrue($profile->allowsNotApplicable(2));
        $this->assertFalse($profile->allowsNotApplicable(1));
        $this->assertFalse($profile->allowsNotApplicable(3));
        $this->assertSame(
            'Nije primjenjivo – ranije nije koristio sredstva Opštine.',
            $profile->optionNotApplicableLabel(2)
        );
        $this->assertSame(
            $profile->optionNotApplicableLabel(2),
            $profile->displayValue(2, 2, false, false)
        );
        $this->assertSame('Da', $profile->displayValue(2, 1, true, false));
        $this->assertSame('Ne*', $profile->displayValue(2, 0, false, true));
    }

    public function test_zensko_criterion_2_does_not_allow_not_applicable(): void
    {
        $profile = EliminatoryProfileConfig::for('zensko');

        $this->assertFalse($profile->allowsNotApplicable(1));
        $this->assertFalse($profile->allowsNotApplicable(2));
        $this->assertFalse($profile->allowsNotApplicable(3));
        $this->assertSame('Nije označeno', $profile->displayValue(2, 2, false, false));
    }

    public function test_youth_criterion_2_request_value_two_stays_distinct(): void
    {
        $this->assertSame(2, ApplicationEliminatoryCheck::storedValueFromRequest('2', true));
        $this->assertSame(2, ApplicationEliminatoryCheck::storedValueFromRequest(2, true));
        $this->assertTrue(ApplicationEliminatoryCheck::storedValueFromRequest('1', true));
        $this->assertFalse(ApplicationEliminatoryCheck::storedValueFromRequest('0', true));
        $this->assertFalse(ApplicationEliminatoryCheck::storedValueFromRequest('2', false));
        $this->assertSame('2', ApplicationEliminatoryCheck::radioValueFromOldAndSaved(null, 2));
        $this->assertSame('1', ApplicationEliminatoryCheck::radioValueFromOldAndSaved(null, null));
        $this->assertSame('0', ApplicationEliminatoryCheck::radioValueFromOldAndSaved(null, false));
    }
}
