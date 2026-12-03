<?php

namespace App\Identity;

use App\Identity\Validation\CrpsIdentifierValidator;
use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use App\Identity\Validation\CrpsRegistrationNumberRecord;
use App\Identity\Validation\JmbIdentifierValidator;
use App\Identity\Validation\PibIdentifierValidator;
use App\Models\ForeignBranchIdentity;
use App\Models\ForeignBranchRepresentative;
use App\Models\LegalEntityAuthorizedPerson;
use App\Models\LegalEntityIdentity;
use App\Models\PhysicalPersonIdentity;
use App\Models\PlatformIdentity;
use App\Models\User;
use App\Security\JmbDualWrite;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Canonical identity writer. Not rollout-gated. If invoked, it persists.
 * Step 2 runtime never invokes it.
 * createForUser() preserves Step 4 create-only semantics.
 * updatePhysicalPersonGraph() is the narrow Step 7 same-branch FL updater.
 * updateLiveGraph() is the Step 8 same-subject live updater for HTTP profile/admin.
 * updateForeignBranchCrpsNumber() changes only the stored DSPD CRPS number.
 */
final class CanonicalIdentityWriter
{
    /**
     * @var list<string>
     */
    private const LEGAL_FORMS = [
        LegalEntityIdentity::FORM_OD,
        LegalEntityIdentity::FORM_KD,
        LegalEntityIdentity::FORM_AD,
        LegalEntityIdentity::FORM_DOO,
        LegalEntityIdentity::FORM_NVO_ASSOCIATION,
        LegalEntityIdentity::FORM_NVO_FOUNDATION,
        LegalEntityIdentity::FORM_SPORTS_ORGANIZATION,
    ];

    /**
     * @var list<string>
     */
    private const DOCUMENT_TYPES = [
        PhysicalPersonIdentity::DOCUMENT_JMB,
        PhysicalPersonIdentity::DOCUMENT_PASSPORT,
    ];

    public function __construct(
        private readonly JmbIdentifierValidator $jmbValidator = new JmbIdentifierValidator,
        private readonly PibIdentifierValidator $pibValidator = new PibIdentifierValidator,
        private readonly CrpsIdentifierValidator $crpsValidator = new CrpsIdentifierValidator,
    ) {
    }

    public function createForUser(User $user, IdentitySnapshot $snapshot): PlatformIdentity
    {
        $this->assertCreateable($user, $snapshot);

        try {
            return DB::transaction(function () use ($user, $snapshot) {
                if (PlatformIdentity::query()->where('user_id', $user->id)->exists()) {
                    throw new CanonicalIdentityWriteException('Platform identity already exists for this user.');
                }

                $platform = PlatformIdentity::query()->create([
                    'user_id' => $user->id,
                    'subject_type' => $snapshot->subjectType,
                    'mobile_phone' => $snapshot->mobilePhone,
                ]);

                match ($snapshot->subjectType) {
                    PlatformIdentity::SUBJECT_PHYSICAL_PERSON => $this->insertPhysicalPerson($platform, $snapshot),
                    PlatformIdentity::SUBJECT_LEGAL_ENTITY => $this->insertLegalEntity($platform, $snapshot),
                    PlatformIdentity::SUBJECT_FOREIGN_BRANCH => $this->insertForeignBranch($platform, $snapshot),
                    default => throw new CanonicalIdentityWriteException('Unsupported subject type.'),
                };

                return $platform->refresh();
            });
        } catch (CanonicalIdentityWriteException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new CanonicalIdentityWriteException('Canonical identity create failed.', 0, $e);
        }
    }

    /**
     * Additive Step 7 same-branch FL in-place update. Not a general updater.
     * Does not delete/recreate the graph. Does not mutate users.
     */
    public function updatePhysicalPersonGraph(User $user, IdentitySnapshot $snapshot): PlatformIdentity
    {
        $this->assertSameBranchFlUpdateSnapshot($user, $snapshot);

        try {
            return DB::transaction(function () use ($user, $snapshot) {
                $platform = PlatformIdentity::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($platform === null) {
                    throw new CanonicalIdentityWriteException('Platform identity does not exist for this user.');
                }

                $this->assertPersistedSameBranchFlGraph($platform);

                $fl = PhysicalPersonIdentity::query()
                    ->where('platform_identity_id', $platform->id)
                    ->lockForUpdate()
                    ->first();

                if ($fl === null) {
                    throw new CanonicalIdentityWriteException('Physical person identity does not exist for this platform.');
                }

                $person = $snapshot->physicalPerson;
                $platform->mobile_phone = $snapshot->mobilePhone;
                $platform->save();

                $fl->first_name = $person->firstName;
                $fl->last_name = $person->lastName;
                $fl->residential_status = $person->residentialStatus;
                $fl->id_document_type = $person->idDocumentType;
                JmbDualWrite::assignLogical($fl, 'jmb', $person->jmb);
                $fl->passport_number = $person->passportNumber;
                $fl->residence_country_code = $person->residenceCountryCode;
                $fl->is_entrepreneur = $person->isEntrepreneur;
                $fl->entrepreneur_business_name = $person->entrepreneurBusinessName;
                $fl->pib = $person->pib;
                $fl->crps_number = $person->crpsNumber;
                $fl->crps_number_original = $this->storedCrpsOriginal($person->crpsNumberOriginal);
                $fl->street_and_number = $person->streetAndNumber;
                $fl->city = $person->city;
                $fl->save();

                return $platform->refresh();
            });
        } catch (CanonicalIdentityWriteException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new CanonicalIdentityWriteException('Canonical identity update failed.', 0, $e);
        }
    }

    /**
     * Same-subject in-place live update for HTTP profile/admin.
     * Refuses branch destruction/rebuild (FL ↔ PL ↔ DSPD).
     */
    public function updateLiveGraph(User $user, IdentitySnapshot $snapshot): PlatformIdentity
    {
        if ($snapshot->userId !== $user->id) {
            throw new CanonicalIdentityWriteException('Snapshot user id does not match the target user.');
        }

        if (! $snapshot->isRegisteredSubject) {
            throw new CanonicalIdentityWriteException('Canonical update requires a registered subject.');
        }

        if ($snapshot->legacyFacts !== null) {
            throw new CanonicalIdentityWriteException('Canonical update does not accept legacy facts.');
        }

        try {
            return DB::transaction(function () use ($user, $snapshot) {
                $platform = PlatformIdentity::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($platform === null) {
                    throw new CanonicalIdentityWriteException('Platform identity does not exist for this user.');
                }

                if ($platform->subject_type !== $snapshot->subjectType) {
                    throw new CanonicalIdentityWriteException('Canonical update refuses subject-type transitions.');
                }

                $platform->mobile_phone = $snapshot->mobilePhone;
                $platform->save();

                return match ($snapshot->subjectType) {
                    PlatformIdentity::SUBJECT_PHYSICAL_PERSON => $this->updateLivePhysicalPerson($platform, $snapshot),
                    PlatformIdentity::SUBJECT_LEGAL_ENTITY => $this->updateLiveLegalEntity($platform, $snapshot),
                    default => throw new CanonicalIdentityWriteException('Canonical live update does not support this subject type.'),
                };
            });
        } catch (CanonicalIdentityWriteException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new CanonicalIdentityWriteException('Canonical identity live update failed.', 0, $e);
        }
    }

    /**
     * In-place CRPS correction for an existing DSPD graph.
     * Does not rebuild the branch and does not write any other identifier.
     */
    public function updateForeignBranchCrpsNumber(User $user, string $crpsNumber, ?string $crpsNumberOriginal = null): PlatformIdentity
    {
        try {
            return DB::transaction(function () use ($user, $crpsNumber, $crpsNumberOriginal) {
                $platform = PlatformIdentity::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($platform === null) {
                    throw new CanonicalIdentityWriteException('Platform identity does not exist for this user.');
                }

                if ($platform->subject_type !== PlatformIdentity::SUBJECT_FOREIGN_BRANCH) {
                    throw new CanonicalIdentityWriteException('Canonical update refuses subject-type transitions.');
                }

                $branch = ForeignBranchIdentity::query()
                    ->where('platform_identity_id', $platform->id)
                    ->lockForUpdate()
                    ->first();

                if ($branch === null) {
                    throw new CanonicalIdentityWriteException('Foreign branch identity does not exist for this platform.');
                }

                [$normalized, $original] = CrpsRegistrationNumberRecord::fromSubmission(
                    $branch->crps_number,
                    $branch->crps_number_original,
                    $crpsNumber,
                    $crpsNumberOriginal,
                );
                $this->assertCrpsPair($normalized, $original, CrpsIdentifierValidator::MARK_FOREIGN_BRANCH);
                $branch->crps_number = $normalized;
                $branch->crps_number_original = $original;
                $branch->save();

                return $platform->refresh();
            });
        } catch (CanonicalIdentityWriteException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new CanonicalIdentityWriteException('Canonical identity live update failed.', 0, $e);
        }
    }

    private function updateLivePhysicalPerson(PlatformIdentity $platform, IdentitySnapshot $snapshot): PlatformIdentity
    {
        $this->assertPhysicalPerson($snapshot);
        $person = $snapshot->physicalPerson;
        $this->assertOptionalIdentifier($person->jmb);
        $this->assertOptionalPib($person->pib);
        $this->assertCrpsPair($person->crpsNumber, $person->crpsNumberOriginal);
        $this->assertOptionalCountry($person->residenceCountryCode);

        $fl = PhysicalPersonIdentity::query()
            ->where('platform_identity_id', $platform->id)
            ->lockForUpdate()
            ->first();

        if ($fl === null) {
            throw new CanonicalIdentityWriteException('Physical person identity does not exist for this platform.');
        }

        $fl->first_name = $person->firstName;
        $fl->last_name = $person->lastName;
        $fl->residential_status = $person->residentialStatus;
        $fl->id_document_type = $person->idDocumentType;
        JmbDualWrite::assignLogical($fl, 'jmb', $person->jmb);
        $fl->passport_number = $person->passportNumber;
        $fl->residence_country_code = $person->residenceCountryCode;
        $fl->is_entrepreneur = $person->isEntrepreneur;
        $fl->entrepreneur_business_name = $person->entrepreneurBusinessName;
        $fl->pib = $person->pib;
        $fl->crps_number = $person->crpsNumber;
        $fl->crps_number_original = $this->storedCrpsOriginal($person->crpsNumberOriginal);
        $fl->street_and_number = $person->streetAndNumber;
        $fl->city = $person->city;
        $fl->save();

        return $platform->refresh();
    }

    private function updateLiveLegalEntity(PlatformIdentity $platform, IdentitySnapshot $snapshot): PlatformIdentity
    {
        $this->assertLegalEntity($snapshot);
        $legal = $snapshot->legalEntity;
        $this->assertOptionalIdentifier($legal->authorizedPerson?->jmb);
        $this->assertOptionalPib($legal->pib);
        $this->assertCrpsPair($legal->crpsNumber, $legal->crpsNumberOriginal);
        $this->assertOptionalCountry($legal->authorizedPerson?->passportIssuingCountryCode);

        $pl = LegalEntityIdentity::query()
            ->where('platform_identity_id', $platform->id)
            ->lockForUpdate()
            ->first();

        if ($pl === null) {
            throw new CanonicalIdentityWriteException('Legal entity identity does not exist for this platform.');
        }

        $pl->legal_form = $legal->legalForm;
        $pl->legal_name = $legal->legalName;
        $pl->pib = $legal->pib;
        $pl->crps_number = $legal->crpsNumber;
        $pl->crps_number_original = $this->storedCrpsOriginal($legal->crpsNumberOriginal);
        $pl->street_and_number = $legal->streetAndNumber;
        $pl->city = $legal->city;
        $pl->save();

        $person = $legal->authorizedPerson;
        $authorized = LegalEntityAuthorizedPerson::query()
            ->where('legal_entity_identity_id', $pl->id)
            ->lockForUpdate()
            ->first();

        if ($authorized === null || $person === null) {
            throw new CanonicalIdentityWriteException('Legal entity identity is missing authorized person.');
        }

        $authorized->first_name = $person->firstName;
        $authorized->last_name = $person->lastName;
        $authorized->id_document_type = $person->idDocumentType;
        JmbDualWrite::assignLogical($authorized, 'jmb', $person->jmb);
        $authorized->passport_number = $person->passportNumber;
        $authorized->passport_issuing_country_code = $person->passportIssuingCountryCode;
        $authorized->save();

        return $platform->refresh();
    }

    private function assertSameBranchFlUpdateSnapshot(User $user, IdentitySnapshot $snapshot): void
    {
        if ($snapshot->userId !== $user->id) {
            throw new CanonicalIdentityWriteException('Snapshot user id does not match the target user.');
        }

        if (! $snapshot->isRegisteredSubject) {
            throw new CanonicalIdentityWriteException('Canonical update requires a registered subject.');
        }

        if ($snapshot->legacyFacts !== null) {
            throw new CanonicalIdentityWriteException('Canonical update does not accept legacy facts.');
        }

        if ($snapshot->subjectType !== PlatformIdentity::SUBJECT_PHYSICAL_PERSON) {
            throw new CanonicalIdentityWriteException('Canonical update requires the physical person subject type.');
        }

        if ($snapshot->legalEntity !== null || $snapshot->foreignBranch !== null) {
            throw new CanonicalIdentityWriteException('Canonical update refuses non-FL branches.');
        }

        $this->assertPhysicalPerson($snapshot);

        $fl = $snapshot->physicalPerson;
        if ($fl->isEntrepreneur) {
            throw new CanonicalIdentityWriteException('Canonical update refuses entrepreneur graphs.');
        }

        if ($fl->residentialStatus !== PhysicalPersonIdentity::RESIDENTIAL_RESIDENT) {
            throw new CanonicalIdentityWriteException('Canonical update requires resident status.');
        }

        if ($fl->idDocumentType !== PhysicalPersonIdentity::DOCUMENT_JMB) {
            throw new CanonicalIdentityWriteException('Canonical update requires a JMB document.');
        }

        $this->assertOptionalIdentifier($fl->jmb);
        $this->assertOptionalPib($fl->pib);
        $this->assertCrpsPair($fl->crpsNumber, $fl->crpsNumberOriginal);
        $this->assertOptionalCountry($fl->residenceCountryCode);
    }

    private function assertPersistedSameBranchFlGraph(PlatformIdentity $platform): void
    {
        if ($platform->subject_type !== PlatformIdentity::SUBJECT_PHYSICAL_PERSON) {
            throw new CanonicalIdentityWriteException('Persisted graph is not a physical person branch.');
        }

        $flCount = PhysicalPersonIdentity::query()->where('platform_identity_id', $platform->id)->count();
        $leCount = LegalEntityIdentity::query()->where('platform_identity_id', $platform->id)->count();
        $fbCount = ForeignBranchIdentity::query()->where('platform_identity_id', $platform->id)->count();

        if ($flCount !== 1 || $leCount !== 0 || $fbCount !== 0) {
            throw new CanonicalIdentityWriteException('Persisted graph is not a same-branch Step-4 FL graph.');
        }

        $fl = PhysicalPersonIdentity::query()->where('platform_identity_id', $platform->id)->first();
        if ($fl === null) {
            throw new CanonicalIdentityWriteException('Persisted physical person row is missing.');
        }

        if ($fl->is_entrepreneur === true) {
            throw new CanonicalIdentityWriteException('Persisted graph is not a non-entrepreneur FL branch.');
        }

        if ($fl->residential_status !== PhysicalPersonIdentity::RESIDENTIAL_RESIDENT) {
            throw new CanonicalIdentityWriteException('Persisted graph is not a resident FL branch.');
        }

        if ($fl->id_document_type !== PhysicalPersonIdentity::DOCUMENT_JMB) {
            throw new CanonicalIdentityWriteException('Persisted graph is not a JMB FL branch.');
        }
    }

    private function assertCreateable(User $user, IdentitySnapshot $snapshot): void
    {
        if ($snapshot->userId !== $user->id) {
            throw new CanonicalIdentityWriteException('Snapshot user id does not match the target user.');
        }

        if (! $snapshot->isRegisteredSubject) {
            throw new CanonicalIdentityWriteException('Canonical create requires a registered subject.');
        }

        if ($snapshot->legacyFacts !== null) {
            throw new CanonicalIdentityWriteException('Canonical create does not accept legacy facts.');
        }

        $branches = array_filter([
            $snapshot->physicalPerson,
            $snapshot->legalEntity,
            $snapshot->foreignBranch,
        ]);

        if (count($branches) !== 1) {
            throw new CanonicalIdentityWriteException('Exactly one subject branch is required.');
        }

        if (PlatformIdentity::query()->where('user_id', $user->id)->exists()) {
            throw new CanonicalIdentityWriteException('Platform identity already exists for this user.');
        }

        match ($snapshot->subjectType) {
            PlatformIdentity::SUBJECT_PHYSICAL_PERSON => $this->assertPhysicalPerson($snapshot),
            PlatformIdentity::SUBJECT_LEGAL_ENTITY => $this->assertLegalEntity($snapshot),
            PlatformIdentity::SUBJECT_FOREIGN_BRANCH => $this->assertForeignBranch($snapshot),
            default => throw new CanonicalIdentityWriteException('Unsupported subject type.'),
        };

        $this->assertOptionalIdentifier($snapshot->physicalPerson?->jmb, $snapshot->legalEntity?->authorizedPerson?->jmb, $snapshot->foreignBranch?->representative?->jmb);
        $this->assertOptionalPib($snapshot->physicalPerson?->pib ?? $snapshot->legalEntity?->pib ?? $snapshot->foreignBranch?->pib);
        $this->assertSnapshotCrps($snapshot);
        $this->assertOptionalCountry($snapshot->physicalPerson?->residenceCountryCode);
        $this->assertOptionalCountry($snapshot->legalEntity?->authorizedPerson?->passportIssuingCountryCode);
        $this->assertOptionalCountry($snapshot->foreignBranch?->representative?->passportIssuingCountryCode);
    }

    private function assertPhysicalPerson(IdentitySnapshot $snapshot): void
    {
        if ($snapshot->physicalPerson === null || $snapshot->legalEntity !== null || $snapshot->foreignBranch !== null) {
            throw new CanonicalIdentityWriteException('Physical person create requires only the FL branch.');
        }

        $fl = $snapshot->physicalPerson;
        if ($fl->firstName === '' || $fl->lastName === '' || $fl->streetAndNumber === '' || $fl->city === '') {
            throw new CanonicalIdentityWriteException('Physical person required name/address fields are missing.');
        }

        if (! in_array($fl->residentialStatus, [
            PhysicalPersonIdentity::RESIDENTIAL_RESIDENT,
            PhysicalPersonIdentity::RESIDENTIAL_NON_RESIDENT,
        ], true)) {
            throw new CanonicalIdentityWriteException('Invalid canonical residential status.');
        }

        $this->assertDocumentType($fl->idDocumentType);
    }

    private function assertLegalEntity(IdentitySnapshot $snapshot): void
    {
        if ($snapshot->legalEntity === null || $snapshot->physicalPerson !== null || $snapshot->foreignBranch !== null) {
            throw new CanonicalIdentityWriteException('Legal entity create requires only the PL branch.');
        }

        $pl = $snapshot->legalEntity;
        if ($pl->authorizedPerson === null) {
            throw new CanonicalIdentityWriteException('Legal entity create requires exactly one authorized person.');
        }

        if ($pl->legalName === '' || $pl->streetAndNumber === '' || $pl->city === '') {
            throw new CanonicalIdentityWriteException('Legal entity required name/address fields are missing.');
        }

        if (! in_array($pl->legalForm, self::LEGAL_FORMS, true)) {
            throw new CanonicalIdentityWriteException('Unsupported legal form.');
        }

        $this->assertPersonInRole($pl->authorizedPerson);
    }

    private function assertForeignBranch(IdentitySnapshot $snapshot): void
    {
        if ($snapshot->foreignBranch === null || $snapshot->physicalPerson !== null || $snapshot->legalEntity !== null) {
            throw new CanonicalIdentityWriteException('Foreign branch create requires only the DSPD branch.');
        }

        $dspd = $snapshot->foreignBranch;
        if ($dspd->representative === null) {
            throw new CanonicalIdentityWriteException('Foreign branch create requires exactly one representative.');
        }

        if ($dspd->foreignCompanyName === '' || $dspd->branchNameInMontenegro === '' || $dspd->streetAndNumber === '' || $dspd->city === '') {
            throw new CanonicalIdentityWriteException('Foreign branch required name/address fields are missing.');
        }

        $this->assertPersonInRole($dspd->representative);
    }

    private function assertPersonInRole(PersonInRoleSnapshot $person): void
    {
        if ($person->firstName === '' || $person->lastName === '') {
            throw new CanonicalIdentityWriteException('Person-in-role required name fields are missing.');
        }

        $this->assertDocumentType($person->idDocumentType);
    }

    private function assertDocumentType(?string $type): void
    {
        if ($type !== null && ! in_array($type, self::DOCUMENT_TYPES, true)) {
            throw new CanonicalIdentityWriteException('Unsupported id document type.');
        }
    }

    private function assertOptionalIdentifier(?string ...$jmbs): void
    {
        foreach ($jmbs as $jmb) {
            if ($jmb !== null && ! $this->jmbValidator->isValid($jmb)) {
                throw new CanonicalIdentityWriteException('Invalid JMB.');
            }
        }
    }

    private function assertOptionalPib(?string $pib): void
    {
        if ($pib !== null && ! $this->pibValidator->isValid($pib)) {
            throw new CanonicalIdentityWriteException('Invalid PIB.');
        }
    }

    private function assertSnapshotCrps(IdentitySnapshot $snapshot): void
    {
        if ($snapshot->physicalPerson !== null) {
            $this->assertCrpsPair($snapshot->physicalPerson->crpsNumber, $snapshot->physicalPerson->crpsNumberOriginal);
        }

        if ($snapshot->legalEntity !== null) {
            $this->assertCrpsPair($snapshot->legalEntity->crpsNumber, $snapshot->legalEntity->crpsNumberOriginal);
        }

        if ($snapshot->foreignBranch !== null) {
            $this->assertCrpsPair($snapshot->foreignBranch->crpsNumber, $snapshot->foreignBranch->crpsNumberOriginal);
        }
    }

    private function assertCrpsPair(?string $normalized, ?string $original, ?int $expectedMark = null): void
    {
        if ($normalized !== null && ! $this->crpsValidator->isValid($normalized, $expectedMark)) {
            throw new CanonicalIdentityWriteException('Invalid CRPS number.');
        }

        $original = $this->storedCrpsOriginal($original);
        if ($original === null) {
            return;
        }

        if ($normalized === null || mb_strlen($original) > CrpsRegistrationNumberNormalizer::MAX_INPUT_LENGTH) {
            throw new CanonicalIdentityWriteException('CRPS original does not match the normalized number.');
        }

        $result = (new CrpsRegistrationNumberNormalizer)->normalize($original);
        if (! $result->accepted() || $result->value() !== $normalized) {
            throw new CanonicalIdentityWriteException('CRPS original does not match the normalized number.');
        }
    }

    private function storedCrpsOriginal(?string $original): ?string
    {
        return is_string($original) && $original !== '' ? $original : null;
    }

    private function assertOptionalCountry(?string $code): void
    {
        if ($code !== null && ! CountryCatalog::isValidCode($code)) {
            throw new CanonicalIdentityWriteException('Invalid country code.');
        }
    }

    private function insertPhysicalPerson(PlatformIdentity $platform, IdentitySnapshot $snapshot): void
    {
        $fl = $snapshot->physicalPerson;
        $identity = new PhysicalPersonIdentity([
            'platform_identity_id' => $platform->id,
            'first_name' => $fl->firstName,
            'last_name' => $fl->lastName,
            'residential_status' => $fl->residentialStatus,
            'id_document_type' => $fl->idDocumentType,
            'passport_number' => $fl->passportNumber,
            'residence_country_code' => $fl->residenceCountryCode,
            'is_entrepreneur' => $fl->isEntrepreneur,
            'entrepreneur_business_name' => $fl->entrepreneurBusinessName,
            'pib' => $fl->pib,
            'crps_number' => $fl->crpsNumber,
            'crps_number_original' => $this->storedCrpsOriginal($fl->crpsNumberOriginal),
            'street_and_number' => $fl->streetAndNumber,
            'city' => $fl->city,
        ]);
        JmbDualWrite::assignLogical($identity, 'jmb', $fl->jmb);
        $identity->save();
    }

    private function insertLegalEntity(PlatformIdentity $platform, IdentitySnapshot $snapshot): void
    {
        $pl = $snapshot->legalEntity;
        $legalEntity = LegalEntityIdentity::query()->create([
            'platform_identity_id' => $platform->id,
            'legal_form' => $pl->legalForm,
            'legal_name' => $pl->legalName,
            'pib' => $pl->pib,
            'crps_number' => $pl->crpsNumber,
            'crps_number_original' => $this->storedCrpsOriginal($pl->crpsNumberOriginal),
            'street_and_number' => $pl->streetAndNumber,
            'city' => $pl->city,
        ]);

        $person = $pl->authorizedPerson;
        $authorized = new LegalEntityAuthorizedPerson([
            'legal_entity_identity_id' => $legalEntity->id,
            'first_name' => $person->firstName,
            'last_name' => $person->lastName,
            'id_document_type' => $person->idDocumentType,
            'passport_number' => $person->passportNumber,
            'passport_issuing_country_code' => $person->passportIssuingCountryCode,
        ]);
        JmbDualWrite::assignLogical($authorized, 'jmb', $person->jmb);
        $authorized->save();
    }

    private function insertForeignBranch(PlatformIdentity $platform, IdentitySnapshot $snapshot): void
    {
        $dspd = $snapshot->foreignBranch;
        $branch = ForeignBranchIdentity::query()->create([
            'platform_identity_id' => $platform->id,
            'foreign_company_name' => $dspd->foreignCompanyName,
            'branch_name_in_montenegro' => $dspd->branchNameInMontenegro,
            'pib' => $dspd->pib,
            'crps_number' => $dspd->crpsNumber,
            'crps_number_original' => $this->storedCrpsOriginal($dspd->crpsNumberOriginal),
            'street_and_number' => $dspd->streetAndNumber,
            'city' => $dspd->city,
        ]);

        $person = $dspd->representative;
        $representative = new ForeignBranchRepresentative([
            'foreign_branch_identity_id' => $branch->id,
            'first_name' => $person->firstName,
            'last_name' => $person->lastName,
            'id_document_type' => $person->idDocumentType,
            'passport_number' => $person->passportNumber,
            'passport_issuing_country_code' => $person->passportIssuingCountryCode,
        ]);
        JmbDualWrite::assignLogical($representative, 'jmb', $person->jmb);
        $representative->save();
    }
}
