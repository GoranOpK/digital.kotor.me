<?php

namespace App\Support;

/**
 * Platformski SSOT za osnovne kategorije korisnika (identitet / oblik).
 *
 * Ne modeluje konkursni eligibility sloj.
 */
final class UserType
{
    public const PHYSICAL_PERSON = 'Fizičko lice';

    public const ENTREPRENEUR = 'Preduzetnik';

    public const LIMITED_LIABILITY_COMPANY = 'Društvo sa ograničenom odgovornošću';

    public const JOINT_STOCK_COMPANY = 'Akcionarsko društvo';

    public const GENERAL_PARTNERSHIP = 'Ortačko društvo';

    public const LIMITED_PARTNERSHIP = 'Komanditno društvo';

    public const PRIVATE_INSTITUTION = 'Privatna ustanova';

    public const NGO_ASSOCIATION = 'Nevladino udruženje';

    public const NGO_FOUNDATION = 'Nevladina fondacija';

    public const SPORTS_ORGANIZATION = 'Sportska organizacija';

    public const FOREIGN_BRANCH = 'Dio stranog privrednog društva';

    public const REGISTRATION_GROUP_BUSINESS = 'Registrovan privredni subjekt';

    public const REGISTRATION_GROUP_LEGAL_ENTITY = 'Pravno lice';

    public const LEGACY_FOREIGN_BRANCH = 'Dio stranog društva (predstavništvo ili poslovna jedinica)';

    public const LEGACY_ASSOCIATION_BUNDLE = 'Udruženje (nvo, fondacije, sportske organizacije)';

    public const LEGACY_INSTITUTION_BUNDLE = 'Ustanova (državne i privatne)';

    public const LEGACY_OTHER_ORGANIZATIONS = 'Druge organizacije (Političke partije, Vjerske zajednice, Komore, Sindikati)';

    /**
     * @return list<string>
     */
    public static function canonicalStorageValues(): array
    {
        return [
            self::PHYSICAL_PERSON,
            self::ENTREPRENEUR,
            self::LIMITED_LIABILITY_COMPANY,
            self::JOINT_STOCK_COMPANY,
            self::GENERAL_PARTNERSHIP,
            self::LIMITED_PARTNERSHIP,
            self::NGO_ASSOCIATION,
            self::SPORTS_ORGANIZATION,
            self::PRIVATE_INSTITUTION,
        ];
    }

    /**
     * @return list<string>
     */
    public static function naturalPersonStorageValues(): array
    {
        return [
            self::PHYSICAL_PERSON,
            self::ENTREPRENEUR,
        ];
    }

    /**
     * @return list<string>
     */
    public static function canonicalLegalEntityStorageValues(): array
    {
        return [
            self::LIMITED_LIABILITY_COMPANY,
            self::JOINT_STOCK_COMPANY,
            self::GENERAL_PARTNERSHIP,
            self::LIMITED_PARTNERSHIP,
            self::NGO_ASSOCIATION,
            self::NGO_FOUNDATION,
            self::SPORTS_ORGANIZATION,
        ];
    }

    /**
     * @return list<string>
     */
    public static function retainedLegacyStorageValues(): array
    {
        return [
            self::LEGACY_FOREIGN_BRANCH,
            self::LEGACY_ASSOCIATION_BUNDLE,
            self::LEGACY_INSTITUTION_BUNDLE,
            self::LEGACY_OTHER_ORGANIZATIONS,
        ];
    }

    /**
     * @return list<string>
     */
    public static function allLegalEntityStorageValues(): array
    {
        return array_values(array_unique(array_merge(
            self::canonicalLegalEntityStorageValues(),
            self::retainedLegacyStorageValues()
        )));
    }

    /**
     * Vrijednosti koje smiju ući u novi zapis (registracija / novi izbor na profilu).
     *
     * @return list<string>
     */
    public static function allowedNewWriteValues(): array
    {
        return self::canonicalStorageValues();
    }

    /**
     * @return list<string>
     */
    public static function registrationBusinessStorageValues(): array
    {
        return [
            self::ENTREPRENEUR,
            ...self::canonicalLegalEntityStorageValues(),
        ];
    }

    /**
     * Pravni oblici u registracionom meniju. PU stoji neposredno nakon KD.
     * Kanonski `legal_form` ostaje `private_institution`, odvojen od DOO, AD, OD i KD.
     *
     * @return list<string>
     */
    public static function registrationLegalEntityStorageValues(): array
    {
        $values = self::canonicalLegalEntityStorageValues();
        $partnership = array_search(self::LIMITED_PARTNERSHIP, $values, true);
        array_splice(
            $values,
            $partnership === false ? count($values) : $partnership + 1,
            0,
            [self::PRIVATE_INSTITUTION]
        );

        return $values;
    }

    /**
     * Allowed Obrazac 1 registration_form values: historical dropdown labels
     * plus canonical legal-entity storage values used by start-context.
     *
     * @return list<string>
     */
    public static function obrazacRegistrationFormValues(): array
    {
        return array_values(array_unique(array_merge(
            [
                self::ENTREPRENEUR,
                self::GENERAL_PARTNERSHIP,
                self::LIMITED_PARTNERSHIP,
                self::LIMITED_LIABILITY_COMPANY,
                self::JOINT_STOCK_COMPANY,
                self::PRIVATE_INSTITUTION,
                self::LEGACY_FOREIGN_BRANCH,
                self::LEGACY_ASSOCIATION_BUNDLE,
                self::LEGACY_INSTITUTION_BUNDLE,
                self::LEGACY_OTHER_ORGANIZATIONS,
                self::NGO_ASSOCIATION,
                self::NGO_FOUNDATION,
                self::SPORTS_ORGANIZATION,
                self::FOREIGN_BRANCH,
            ],
            self::registrationBusinessStorageValues(),
            self::retainedLegacyStorageValues()
        )));
    }

    public static function requiresCrps(?string $type): bool
    {
        return in_array($type, [
            self::ENTREPRENEUR,
            self::GENERAL_PARTNERSHIP,
            self::LIMITED_PARTNERSHIP,
            self::JOINT_STOCK_COMPANY,
            self::LIMITED_LIABILITY_COMPANY,
            self::PRIVATE_INSTITUTION,
            self::FOREIGN_BRANCH,
        ], true);
    }

    public static function isForeignBranch(?string $type): bool
    {
        return $type === self::FOREIGN_BRANCH;
    }

    public static function isNgoFoundation(?string $type): bool
    {
        return $type === self::NGO_FOUNDATION;
    }

    /**
     * @return list<string>
     */
    public static function mysqlEnumValues(): array
    {
        $withoutInstitution = array_values(array_filter(
            self::canonicalStorageValues(),
            fn (string $value): bool => $value !== self::PRIVATE_INSTITUTION
        ));

        return array_values(array_unique(array_merge(
            $withoutInstitution,
            self::retainedLegacyStorageValues(),
            [self::PRIVATE_INSTITUTION]
        )));
    }

    /**
     * @return list<string>
     */
    public static function allowedProfileWriteValues(?string $current): array
    {
        if ($current === self::PRIVATE_INSTITUTION) {
            return [self::PRIVATE_INSTITUTION];
        }

        if (self::isNaturalPerson($current)) {
            return self::naturalPersonStorageValues();
        }

        if (self::isLegalEntity($current) || self::isRetainedLegacy($current)) {
            $allowed = array_values(array_filter(
                self::allowedNewWriteValues(),
                fn (string $value): bool => self::isLegalEntity($value) && $value !== self::PRIVATE_INSTITUTION
            ));

            if (is_string($current) && $current !== '' && ! in_array($current, $allowed, true)) {
                $allowed[] = $current;
            }

            return array_values(array_unique($allowed));
        }

        $allowed = self::allowedNewWriteValues();

        if (is_string($current) && $current !== '' && self::isRetainedLegacy($current)) {
            $allowed[] = $current;
        }

        return array_values(array_unique($allowed));
    }

    public static function isNaturalPerson(?string $type): bool
    {
        return in_array($type, self::naturalPersonStorageValues(), true);
    }

    public static function isEntrepreneur(?string $type): bool
    {
        return $type === self::ENTREPRENEUR;
    }

    public static function isPrivateInstitution(?string $type): bool
    {
        return $type === self::PRIVATE_INSTITUTION;
    }

    public static function isLegalEntity(?string $type): bool
    {
        return self::isPrivateInstitution($type)
            || in_array($type, self::allLegalEntityStorageValues(), true);
    }

    public static function isCanonical(?string $type): bool
    {
        return in_array($type, self::canonicalStorageValues(), true);
    }

    public static function isRetainedLegacy(?string $type): bool
    {
        return in_array($type, self::retainedLegacyStorageValues(), true);
    }

    public static function requiresResidentialStatus(?string $type): bool
    {
        return self::isNaturalPerson($type);
    }

    public static function canonicalCode(?string $type): ?string
    {
        return match ($type) {
            self::PHYSICAL_PERSON => 'FL',
            self::ENTREPRENEUR => 'PREDUZETNIK',
            self::LIMITED_LIABILITY_COMPANY => 'DOO',
            self::JOINT_STOCK_COMPANY => 'AD',
            self::GENERAL_PARTNERSHIP => 'OD',
            self::LIMITED_PARTNERSHIP => 'KD',
            self::PRIVATE_INSTITUTION => 'PU',
            self::NGO_ASSOCIATION => 'NVO',
            self::NGO_FOUNDATION => 'NVO_FONDACIJA',
            self::SPORTS_ORGANIZATION => 'SPORTSKA_ORGANIZACIJA',
            self::FOREIGN_BRANCH => 'DSPD',
            default => null,
        };
    }

    public static function displayLabel(?string $type): string
    {
        if (! is_string($type) || $type === '') {
            return '';
        }

        $code = self::canonicalCode($type);

        return match ($code) {
            'DOO', 'AD', 'OD', 'KD', 'PU' => $code.' — '.$type,
            default => $type,
        };
    }

    /**
     * @return array<string, string> storage value => label
     */
    public static function registrationBusinessOptions(): array
    {
        $options = [];
        foreach (self::registrationBusinessStorageValues() as $value) {
            $options[$value] = self::displayLabel($value);
        }

        return $options;
    }

    /**
     * Legal-entity forms offered under the Pravno lice registration branch.
     * Preduzetnik is not a legal form.
     *
     * @return array<string, string>
     */
    public static function registrationLegalEntityOptions(): array
    {
        $options = [];
        foreach (self::registrationLegalEntityStorageValues() as $value) {
            $options[$value] = self::displayLabel($value);
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function profileSelectOptions(?string $current): array
    {
        if (self::isNaturalPerson($current)) {
            return [
                self::PHYSICAL_PERSON => self::PHYSICAL_PERSON,
            ];
        }

        $options = [];
        foreach (self::allowedProfileWriteValues($current) as $value) {
            $options[$value] = self::isRetainedLegacy($value)
                ? $value.' (naslijeđena kategorija)'
                : self::displayLabel($value);
        }

        return $options;
    }
}
