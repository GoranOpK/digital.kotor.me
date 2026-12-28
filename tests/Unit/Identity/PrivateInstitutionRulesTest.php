<?php

namespace Tests\Unit\Identity;

use App\Services\Payments\EpCanonicalCatalog;
use App\Support\CompetitionApplicantType;
use App\Support\KnApplicationClassification;
use App\Support\UserType;
use PHPUnit\Framework\TestCase;

class PrivateInstitutionRulesTest extends TestCase
{
    public function test_registration_menu_places_the_institution_immediately_after_limited_partnership(): void
    {
        $values = UserType::registrationLegalEntityStorageValues();
        $partnership = array_search(UserType::LIMITED_PARTNERSHIP, $values, true);
        $institution = array_search(UserType::PRIVATE_INSTITUTION, $values, true);

        $this->assertNotFalse($partnership);
        $this->assertSame($partnership + 1, $institution);
        $this->assertSame('PU — Privatna ustanova', UserType::displayLabel(UserType::PRIVATE_INSTITUTION));
        $this->assertTrue(UserType::requiresCrps(UserType::PRIVATE_INSTITUTION));
        $this->assertSame('PU', UserType::canonicalCode(UserType::PRIVATE_INSTITUTION));
        $this->assertTrue(UserType::isCanonical(UserType::PRIVATE_INSTITUTION));
        $this->assertContains(UserType::PRIVATE_INSTITUTION, UserType::canonicalStorageValues());
        $this->assertNotContains(UserType::PRIVATE_INSTITUTION, UserType::canonicalLegalEntityStorageValues());
        $this->assertNull(\App\Support\KnCommercialCompanyForm::fromUserType(UserType::PRIVATE_INSTITUTION));
    }

    public function test_profile_lock_does_not_offer_the_institution_to_existing_companies(): void
    {
        $this->assertSame(
            [UserType::PRIVATE_INSTITUTION],
            UserType::allowedProfileWriteValues(UserType::PRIVATE_INSTITUTION)
        );
        $this->assertNotContains(
            UserType::PRIVATE_INSTITUTION,
            UserType::allowedProfileWriteValues(UserType::LIMITED_LIABILITY_COMPANY)
        );
        $this->assertNotContains(
            UserType::PRIVATE_INSTITUTION,
            UserType::allowedProfileWriteValues(UserType::NGO_ASSOCIATION)
        );
        $this->assertSame(
            UserType::mysqlEnumValues()[count(UserType::mysqlEnumValues()) - 1],
            UserType::PRIVATE_INSTITUTION
        );
    }

    public function test_contest_classification_opens_the_institution_forms_and_keeps_the_legacy_category(): void
    {
        $women = KnApplicationClassification::fromUserType(UserType::PRIVATE_INSTITUTION, 'zensko');
        $youth = KnApplicationClassification::fromUserType(UserType::PRIVATE_INSTITUTION, 'omladinsko');
        $legacy = KnApplicationClassification::fromUserType(UserType::LEGACY_INSTITUTION_BUNDLE, 'zensko');

        $this->assertSame([KnApplicationClassification::FORM_OSTALO], $women->allowedApplicantTypes);
        $this->assertSame(KnApplicationClassification::FORM_OSTALO, $women->lockedApplicantType);
        $this->assertSame([KnApplicationClassification::FORM_PRIVREDNO_DRUSTVO], $youth->allowedApplicantTypes);
        $this->assertSame('ostalo', CompetitionApplicantType::fromUserType(UserType::PRIVATE_INSTITUTION));
        $this->assertSame('P1b', \App\Support\CanonicalLegalForm::formCode(\App\Support\CanonicalLegalForm::forUserType(UserType::PRIVATE_INSTITUTION)));
        $this->assertSame(\App\Support\CanonicalLegalForm::USTANOVA, \App\Support\CanonicalLegalForm::forUserType(UserType::PRIVATE_INSTITUTION));
        $this->assertSame(KnApplicationClassification::FORM_OSTALO, $legacy->lockedApplicantType);
        $this->assertSame('ostalo', CompetitionApplicantType::fromUserType(UserType::LEGACY_INSTITUTION_BUNDLE));
    }

    public function test_payment_catalog_gives_the_institution_the_same_rows_as_domestic_companies(): void
    {
        foreach ([
            EpCanonicalCatalog::SET_ALL8,
            EpCanonicalCatalog::SET_LEGAL6,
            EpCanonicalCatalog::SET_BIZ6,
            EpCanonicalCatalog::SET_ALL8_MINUS_FL,
        ] as $set) {
            $types = array_column(EpCanonicalCatalog::availabilityRows($set), 'user_type');
            $this->assertContains(UserType::LIMITED_LIABILITY_COMPANY, $types);
            $this->assertContains(UserType::PRIVATE_INSTITUTION, $types);
        }

        foreach ([EpCanonicalCatalog::SET_FL2, EpCanonicalCatalog::SET_PRED2] as $set) {
            $types = array_column(EpCanonicalCatalog::availabilityRows($set), 'user_type');
            $this->assertNotContains(UserType::LIMITED_LIABILITY_COMPANY, $types);
            $this->assertNotContains(UserType::PRIVATE_INSTITUTION, $types);
        }
    }
};
