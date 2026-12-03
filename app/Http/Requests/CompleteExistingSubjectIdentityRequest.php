<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesCrpsRegistrationNumber;
use App\Identity\CountryCatalog;
use App\Identity\PhoneCallingCodeCatalog;
use App\Identity\Runtime\CanonicalIdentifierUniqueness;
use App\Identity\Runtime\ExistingSubjectIdentityEligibility;
use App\Identity\Runtime\ExistingSubjectIdentityEligibilityResult;
use App\Identity\Runtime\ExistingSubjectIdentityStoredJmb;
use App\Security\JmbEncryptedReadException;
use App\Security\JmbLookupException;
use App\Identity\Validation\CrpsIdentifierValidator;
use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use App\Identity\Validation\JmbIdentifierValidator;
use App\Models\PhysicalPersonIdentity;
use App\Rules\AcceptsCrpsRegistrationNumber;
use App\Rules\ValidCrps;
use App\Rules\ValidJmb;
use App\Rules\ValidPib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CompleteExistingSubjectIdentityRequest extends FormRequest
{
    use NormalizesCrpsRegistrationNumber;

    private ?ExistingSubjectIdentityEligibilityResult $eligibilityResult = null;

    protected function prepareForValidation(): void
    {
        $this->normalizeCrpsRegistrationNumber();
    }

    public function authorize(): bool
    {
        $result = $this->eligibility();
        if ($result === null) {
            return false;
        }

        return $result->eligible || $result->isCurrent();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $result = $this->eligibility();
        if ($result === null || $result->isCurrent()) {
            return [];
        }

        $phoneRules = $this->phoneRules();

        if ($result->branch === ExistingSubjectIdentityEligibilityResult::BRANCH_DOO) {
            return array_merge($phoneRules, $this->dooRules());
        }

        if ($result->branch === ExistingSubjectIdentityEligibilityResult::BRANCH_PHYSICAL_PERSON) {
            return array_merge($phoneRules, $this->physicalPersonRules());
        }

        return array_merge($phoneRules, $this->preduzetnikRules());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $result = $this->eligibility();
            if ($result === null || $result->isCurrent() || $validator->errors()->isNotEmpty()) {
                return;
            }

            $this->refineIdentifierMessages($validator, $result);
            $this->refineJmbUniqueness($validator, $result);
            $this->refinePibUniqueness($validator, $result);
            $this->refinePhone($validator);
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'legal_name.required' => 'Unesite puni naziv pravnog lica.',
            'first_name.required' => 'Unesite ime.',
            'last_name.required' => 'Unesite prezime.',
            'residential_status.required' => 'Izaberite status rezidentnosti.',
            'residential_status.in' => 'Izaberite status rezidentnosti.',
            'id_document_type.required' => 'Izaberite vrstu identifikacionog dokumenta.',
            'id_document_type.in' => 'Izaberite vrstu identifikacionog dokumenta.',
            'jmb.required' => 'Unesite JMB.',
            'jmb.regex' => 'JMB mora imati tačno 13 cifara.',
            'passport_number.required' => 'Unesite broj pasoša.',
            'residence_country_code.required' => 'Izaberite državu prebivališta.',
            'residence_country_code.in' => 'Izaberite državu prebivališta iz liste.',
            'entrepreneur_business_name.required' => 'Unesite naziv preduzetnika.',
            'pib.required' => 'Unesite PIB.',
            'pib.regex' => 'PIB mora imati tačno 8 cifara.',
            'crps_number.required' => 'Unesite CRPS registracioni broj.',
            'crps_number.regex' => CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH,
            'street_and_number.required' => 'Unesite ulicu i broj.',
            'city.required' => 'Unesite grad.',
            'phone_calling_code.required' => 'Izaberite pozivni broj.',
            'phone_calling_code.in' => 'Izaberite pozivni broj.',
            'phone_national.required' => 'Unesite broj mobilnog telefona.',
            'authorized_first_name.required' => 'Unesite ime ovlašćenog lica.',
            'authorized_last_name.required' => 'Unesite prezime ovlašćenog lica.',
            'authorized_id_document_type.required' => 'Izaberite vrstu identifikacionog dokumenta ovlašćenog lica.',
            'authorized_id_document_type.in' => 'Izaberite vrstu identifikacionog dokumenta ovlašćenog lica.',
            'authorized_jmb.required' => 'Unesite JMB ovlašćenog lica.',
            'authorized_jmb.regex' => 'JMB mora imati tačno 13 cifara.',
            'authorized_passport_number.required' => 'Unesite broj pasoša ovlašćenog lica.',
            'authorized_passport_issuing_country_code.required' => 'Izaberite državu izdavanja pasoša.',
            'authorized_passport_issuing_country_code.in' => 'Izaberite državu izdavanja pasoša iz liste.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $failed = $validator->failed();
        $reason = is_array($failed) && $failed !== [] ? (string) array_key_first($failed) : 'validation';

        Log::info('identity.completion', [
            'user_id' => $this->user()?->id,
            'branch' => $this->eligibility()?->branch,
            'outcome' => 'validation_failed',
            'reason_code' => $reason,
        ]);

        parent::failedValidation($validator);
    }

    public function branch(): ?string
    {
        return $this->eligibility()?->branch;
    }

    public function eligibility(): ?ExistingSubjectIdentityEligibilityResult
    {
        if ($this->eligibilityResult !== null) {
            return $this->eligibilityResult;
        }

        $user = $this->user();
        if ($user === null) {
            return null;
        }

        return $this->eligibilityResult = app(ExistingSubjectIdentityEligibility::class)->inspect($user);
    }

    /**
     * @return array<string, mixed>
     */
    private function phoneRules(): array
    {
        $codes = array_values(array_unique(array_map(
            fn (array $entry): string => $entry['calling_code'],
            PhoneCallingCodeCatalog::pickerEntries(),
        )));

        return [
            'phone_calling_code' => ['required', 'string', Rule::in($codes)],
            'phone_national' => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'street_and_number' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dooRules(): array
    {
        $countryCodes = CountryCatalog::codes();
        $documentType = $this->input('authorized_id_document_type');

        $rules = [
            'legal_name' => ['required', 'string', 'max:255'],
            'pib' => ['bail', 'required', 'string', 'regex:/^[0-9]{8}$/', new ValidPib],
            'crps_number' => [
                'bail',
                'required',
                'string',
                new AcceptsCrpsRegistrationNumber,
                new ValidCrps(CrpsIdentifierValidator::MARK_DOO, 'CRPS registracioni broj ne odgovara izabranom pravnom obliku.'),
            ],
            'authorized_first_name' => ['required', 'string', 'max:255'],
            'authorized_last_name' => ['required', 'string', 'max:255'],
            'authorized_id_document_type' => ['required', 'string', Rule::in([
                PhysicalPersonIdentity::DOCUMENT_JMB,
                PhysicalPersonIdentity::DOCUMENT_PASSPORT,
            ])],
        ];

        if ($documentType === PhysicalPersonIdentity::DOCUMENT_JMB) {
            $rules['authorized_jmb'] = ['required', 'string', 'regex:/^[0-9]{13}$/', new ValidJmb];
        } elseif ($documentType === PhysicalPersonIdentity::DOCUMENT_PASSPORT) {
            $rules['authorized_passport_number'] = ['required', 'string', 'min:3', 'max:50'];
            $rules['authorized_passport_issuing_country_code'] = ['required', 'string', Rule::in($countryCodes)];
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    private function preduzetnikRules(): array
    {
        $countryCodes = CountryCatalog::codes();
        $residential = $this->input('residential_status');

        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'residential_status' => ['required', 'string', Rule::in(['resident', 'non-resident'])],
            'entrepreneur_business_name' => ['required', 'string', 'max:255'],
            'pib' => ['bail', 'required', 'string', 'regex:/^[0-9]{8}$/', new ValidPib],
            'crps_number' => [
            'bail',
            'required',
            'string',
            new AcceptsCrpsRegistrationNumber,
            new ValidCrps(CrpsIdentifierValidator::MARK_ENTREPRENEUR, 'CRPS registracioni broj ne odgovara preduzetniku.'),
        ],
        ];

        if ($residential === 'resident') {
            $rules['jmb'] = ['required', 'string', 'regex:/^[0-9]{13}$/', new ValidJmb];
        } elseif ($residential === 'non-resident') {
            $rules['id_document_type'] = ['required', 'string', Rule::in([
                PhysicalPersonIdentity::DOCUMENT_JMB,
                PhysicalPersonIdentity::DOCUMENT_PASSPORT,
            ])];
            $rules['residence_country_code'] = ['required', 'string', Rule::in($countryCodes)];

            if ($this->input('id_document_type') === PhysicalPersonIdentity::DOCUMENT_JMB) {
                $rules['jmb'] = ['required', 'string', 'regex:/^[0-9]{13}$/', new ValidJmb];
            } elseif ($this->input('id_document_type') === PhysicalPersonIdentity::DOCUMENT_PASSPORT) {
                $rules['passport_number'] = ['required', 'string', 'min:3', 'max:50'];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    private function physicalPersonRules(): array
    {
        $user = $this->user();
        $hideJmb = false;
        if ($user !== null) {
            try {
                $hideJmb = app(ExistingSubjectIdentityStoredJmb::class)->readUsable($user) !== null;
            } catch (JmbEncryptedReadException $e) {
                abort(403, JmbEncryptedReadException::USER_MESSAGE);
            }
        }

        $countryCodes = CountryCatalog::codes();
        $residential = $this->input('residential_status');
        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'residential_status' => ['required', 'string', Rule::in(['resident', 'non-resident'])],
        ];

        if ($hideJmb) {
            $rules['jmb'] = ['prohibited'];
            $rules['id_document_type'] = ['prohibited'];
            $rules['passport_number'] = ['prohibited'];
            if ($residential === 'non-resident') {
                $rules['residence_country_code'] = ['required', 'string', Rule::in($countryCodes)];
            }

            return $rules;
        }

        if ($residential === 'resident') {
            $rules['jmb'] = ['required', 'string', 'regex:/^[0-9]{13}$/', new ValidJmb];
        } elseif ($residential === 'non-resident') {
            $rules['id_document_type'] = ['required', 'string', Rule::in([
                PhysicalPersonIdentity::DOCUMENT_JMB,
                PhysicalPersonIdentity::DOCUMENT_PASSPORT,
            ])];
            $rules['residence_country_code'] = ['required', 'string', Rule::in($countryCodes)];

            if ($this->input('id_document_type') === PhysicalPersonIdentity::DOCUMENT_JMB) {
                $rules['jmb'] = ['required', 'string', 'regex:/^[0-9]{13}$/', new ValidJmb];
            } elseif ($this->input('id_document_type') === PhysicalPersonIdentity::DOCUMENT_PASSPORT) {
                $rules['passport_number'] = ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9]+$/'];
            }
        }

        return $rules;
    }

    private function refineIdentifierMessages(Validator $validator, ExistingSubjectIdentityEligibilityResult $result): void
    {
        $jmbFields = $result->branch === ExistingSubjectIdentityEligibilityResult::BRANCH_DOO
            ? ['authorized_jmb']
            : ['jmb'];
        foreach ($jmbFields as $field) {
            $jmb = $this->input($field);
            if (is_string($jmb) && preg_match('/^[0-9]{13}$/', $jmb) && ! (new JmbIdentifierValidator)->isValid($jmb)) {
                $validator->errors()->forget($field);
                $validator->errors()->add($field, 'JMB nije ispravan.');
            }
        }

        $crps = $this->input('crps_number');
        $base = is_string($crps) ? (new CrpsRegistrationNumberNormalizer)->acceptedBase($crps) : null;
        if (
            ! in_array($result->branch, [
                ExistingSubjectIdentityEligibilityResult::BRANCH_DOO,
                ExistingSubjectIdentityEligibilityResult::BRANCH_PREDUZETNIK,
            ], true)
            || $base === null
        ) {
            return;
        }

        $mark = $result->branch === ExistingSubjectIdentityEligibilityResult::BRANCH_DOO
            ? CrpsIdentifierValidator::MARK_DOO
            : CrpsIdentifierValidator::MARK_ENTREPRENEUR;
        $crpsValidator = new CrpsIdentifierValidator;
        if ($crpsValidator->isValid($base, $mark)) {
            return;
        }

        $validator->errors()->forget('crps_number');
        if (! $crpsValidator->isValid($base)) {
            $validator->errors()->add('crps_number', 'CRPS registracioni broj nije ispravan.');

            return;
        }

        $message = $result->branch === ExistingSubjectIdentityEligibilityResult::BRANCH_PREDUZETNIK
            ? 'CRPS registracioni broj ne odgovara preduzetniku.'
            : 'CRPS registracioni broj ne odgovara izabranom pravnom obliku.';
        $validator->errors()->add('crps_number', $message);
    }

    private function refineJmbUniqueness(Validator $validator, ExistingSubjectIdentityEligibilityResult $result): void
    {
        if (! in_array($result->branch, [
            ExistingSubjectIdentityEligibilityResult::BRANCH_PREDUZETNIK,
            ExistingSubjectIdentityEligibilityResult::BRANCH_PHYSICAL_PERSON,
        ], true)) {
            return;
        }

        $jmb = $this->input('jmb');
        if (! is_string($jmb) || ! preg_match('/^[0-9]{13}$/', $jmb)) {
            return;
        }

        if ($validator->errors()->has('jmb')) {
            return;
        }

        if ($result->branch === ExistingSubjectIdentityEligibilityResult::BRANCH_PHYSICAL_PERSON) {
            try {
                if (app(CanonicalIdentifierUniqueness::class)->jmbTaken($jmb, $this->user()?->id)) {
                    $validator->errors()->add('jmb', ExistingSubjectIdentityStoredJmb::CONFLICT_MESSAGE);
                }
            } catch (JmbLookupException) {
                $validator->errors()->add('jmb', CanonicalIdentifierUniqueness::JMB_LOOKUP_UNAVAILABLE_MESSAGE);
            }

            return;
        }

        app(CanonicalIdentifierUniqueness::class)->addJmbTakenValidationError(
            $validator,
            'jmb',
            $jmb,
            $this->user()?->id,
        );
    }

    private function refinePibUniqueness(Validator $validator, ExistingSubjectIdentityEligibilityResult $result): void
    {
        if (! in_array($result->branch, [
            ExistingSubjectIdentityEligibilityResult::BRANCH_DOO,
            ExistingSubjectIdentityEligibilityResult::BRANCH_PREDUZETNIK,
        ], true)) {
            return;
        }

        $pib = $this->input('pib');
        if (! is_string($pib) || $pib === '' || $validator->errors()->has('pib')) {
            return;
        }

        if (app(CanonicalIdentifierUniqueness::class)->pibTaken($pib, $this->user()?->id)) {
            $validator->errors()->add('pib', CanonicalIdentifierUniqueness::PIB_TAKEN_MESSAGE);
        }
    }

    private function refinePhone(Validator $validator): void
    {
        $code = (string) $this->input('phone_calling_code');
        $national = (string) $this->input('phone_national');
        if ($code === '+382' && str_starts_with($national, '0')) {
            $validator->errors()->add('phone_national', 'Unesite broj mobilnog telefona bez pozivnog broja i bez početne nule.');
        }
    }
}
