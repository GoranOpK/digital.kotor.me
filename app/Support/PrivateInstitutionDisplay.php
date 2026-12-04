<?php

namespace App\Support;

/**
 * Korisnički prikaz sačuvanog pravnog oblika PU.
 * Ne izvodi oblik iz tehničke oznake obrasca i ne mijenja sačuvane prijave.
 */
final class PrivateInstitutionDisplay
{
    public const LEGAL_FORM = 'PU – Privatna ustanova';

    public const REGISTRATION_HEADING = '(za oblik registracije PU)';

    public const MMSP_FORM_HEADING = 'Obrazac P1b (za oblik registracije PU)';

    public static function isRegistration(?string $registrationForm): bool
    {
        return $registrationForm === UserType::PRIVATE_INSTITUTION;
    }

    public static function isCanonical(?string $legalForm): bool
    {
        return $legalForm === CanonicalLegalForm::USTANOVA;
    }

    public static function youthApplicantTypeLabel(object $application): string
    {
        if (self::isRegistration(self::stringOrNull($application->registration_form ?? null))) {
            return self::LEGAL_FORM;
        }

        $commercialForm = null;
        foreach ([
            $application->company_legal_form ?? null,
            KnCommercialCompanyForm::fromRegistrationForm(self::stringOrNull($application->registration_form ?? null)),
            KnCommercialCompanyForm::fromUserType(self::stringOrNull($application->registration_form ?? null)),
            is_string($application->registration_form ?? null) ? strtolower((string) $application->registration_form) : null,
        ] as $candidate) {
            if (! is_string($candidate) || $candidate === '') {
                continue;
            }
            $label = KnCommercialCompanyForm::headingCode(strtolower($candidate));
            if ($label !== null) {
                $commercialForm = $label;
                break;
            }
        }

        return match ((string) ($application->applicant_type ?? '')) {
            'preduzetnik' => 'Preduzetnik',
            'fizicko_lice' => 'Fizičko lice',
            'doo' => 'DOO',
            'privredno_drustvo' => $commercialForm ?? 'Privredno društvo',
            'ostalo' => $commercialForm ?? 'Ostalo',
            default => 'Ostalo',
        };
    }

    public static function legacyApplicantTypeLabel(object $application): string
    {
        if (self::isRegistration(self::stringOrNull($application->registration_form ?? null))) {
            return self::LEGAL_FORM;
        }

        return match ((string) ($application->applicant_type ?? '')) {
            'preduzetnica' => 'Preduzetnica',
            'doo' => 'DOO',
            'fizicko_lice' => 'Fizičko lice',
            default => 'Ostalo',
        };
    }

    public static function decisionLine(string $institutionName, string $authorizedPerson): string
    {
        return $institutionName.', koju zastupa ovlašćeno lice '.$authorizedPerson;
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
