<?php

namespace App\Http\Requests;

use App\Http\Controllers\ProfileController;
use App\Http\Requests\Concerns\NormalizesCrpsRegistrationNumber;
use App\Identity\CanonicalIdentityReadException;
use App\Identity\CanonicalIdentityReader;
use App\Identity\Runtime\CanonicalIdentifierUniqueness;
use App\Identity\Runtime\CurrentIdentityResolver;
use App\Identity\Validation\CrpsIdentifierValidator;
use App\Identity\Validation\CrpsRegistrationNumberNormalizer;
use App\Identity\Validation\JmbIdentifierValidator;
use App\Models\PhysicalPersonIdentity;
use App\Models\User;
use App\Security\JmbEncryptedReadException;
use App\Rules\AcceptsCrpsRegistrationNumber;
use App\Rules\ValidCrps;
use App\Rules\ValidPib;
use App\Support\KotorAddress;
use App\Support\Pib;
use App\Support\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProfileUpdateRequest extends FormRequest
{
    use NormalizesCrpsRegistrationNumber;

    protected function prepareForValidation(): void
    {
        [$street, $city] = KotorAddress::normalizeStreetAndCityInputs(
            $this->input('address'),
            $this->input('city')
        );

        $merge = [
            'address' => $street,
            'city' => $city,
        ];

        $currentType = $this->currentSubjectType($this->user());
        $postedType = $this->input('user_type');

        if (
            UserType::isNaturalPerson($currentType)
            && ! UserType::isLegalEntity($postedType)
            && $this->has('registers_as_entrepreneur')
        ) {
            $merge['user_type'] = $this->affirmativeEntrepreneurChoice($this->input('registers_as_entrepreneur'))
                ? UserType::ENTREPRENEUR
                : UserType::PHYSICAL_PERSON;
        }

        $this->merge($merge);
        $this->normalizeCrpsRegistrationNumber();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $user = $this->user();
        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:255'],
        ];

        if (! $this->collectsCurrentBusinessIdentity($user)) {
            return $rules;
        }

        $currentType = $this->currentSubjectType($user);
        $allowedTypes = UserType::allowedProfileWriteValues($currentType);

        $rules['user_type'] = ['required', 'string', Rule::in($allowedTypes)];

        $incomingType = $this->input('user_type', $currentType);

        if (UserType::requiresResidentialStatus($incomingType) || UserType::isNaturalPerson($currentType)) {
            $rules['residential_status'] = ['required', 'string', 'in:resident,non-resident'];
        }

        if (UserType::isNaturalPerson($currentType) || UserType::isNaturalPerson($incomingType)) {
            $rules['registers_as_entrepreneur'] = ['nullable', 'in:0,1'];
            $rules['jmb'] = [
                'nullable',
                'string',
                'size:13',
                'regex:/^[0-9]{13}$/',
            ];
            if ($this->input('residential_status', $this->currentResidentialStatus($user)) === 'resident') {
                $rules['jmb'] = [
                    'required',
                    'string',
                    'size:13',
                    'regex:/^[0-9]{13}$/',
                ];
            }

            if ($this->resultingIsEntrepreneur()) {
                $rules['entrepreneur_business_name'] = ['required', 'string', 'max:255'];
                $rules['pib'] = ['bail', 'required', 'string', 'regex:/^[0-9]{8}$/', new ValidPib];
                $rules['crps_number'] = [
                    'bail',
                    'required',
                    'string',
                    new AcceptsCrpsRegistrationNumber,
                    new ValidCrps(
                        CrpsIdentifierValidator::MARK_ENTREPRENEUR,
                        'CRPS registracioni broj ne odgovara preduzetniku.'
                    ),
                ];
            } else {
                $rules['entrepreneur_business_name'] = ['nullable', 'string', 'max:255'];
                $rules['pib'] = ['nullable', 'string'];
                $rules['crps_number'] = ['nullable', 'string'];
                $rules['company_name'] = ['nullable', 'string', 'max:255'];
            }
        } else {
            $rules['pib'] = [
                'required',
                'string',
                'size:'.Pib::LENGTH,
                'regex:'.Pib::REGEX,
            ];
            $rules['company_name'] = ['required', 'string', 'max:255'];
            if ($this->domesticCompanyTypeForValidation() !== null || UserType::isPrivateInstitution($currentType)) {
                $rules['crps_number'] = ['nullable', 'string', new AcceptsCrpsRegistrationNumber];
                $rules['jmb'] = $this->authorizedPersonUsesPassport()
                    ? ['nullable']
                    : ['nullable', 'string', 'regex:/^[0-9]{13}$/'];
            } else {
                $rules['jmb'] = ['nullable'];
            }
        }

        if ($this->input('residential_status') !== 'resident' && UserType::requiresResidentialStatus($incomingType)) {
            $rules['passport_number'] = [
                'nullable',
                'string',
                'max:50',
                Rule::unique(User::class)->ignore($user->id),
            ];
        } else {
            $rules['passport_number'] = ['nullable'];
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            if (!$this->requiresKotorAddress()) {
                return;
            }

            if (!KotorAddress::isValidStreetLine($this->input('address'))) {
                $validator->errors()->add('address', KotorAddress::streetLineValidationMessage());

                return;
            }

            if (KotorAddress::isOnlyLocality($this->input('address'))) {
                $validator->errors()->add('address', KotorAddress::streetValidationMessage());

                return;
            }

            $fullAddress = KotorAddress::formatStreetAndCity(
                $this->input('address'),
                $this->input('city')
            );
            if (!KotorAddress::isInKotorMunicipality($fullAddress)) {
                $validator->errors()->add('city', KotorAddress::cityValidationMessage());
            }
        });

        $validator->after(function (Validator $validator): void {
            if ($this->resultingIsEntrepreneur()) {
                $this->refineEntrepreneurIdentifiers($validator);
                $this->refinePibUniqueness($validator);

                return;
            }

            if ($this->collectsLegalEntityPib()) {
                $this->refinePibUniqueness($validator);
            }

            $this->refineDomesticCompanyIdentifiers($validator);
            $this->refinePrivateInstitutionIdentifiers($validator);
        });

        $validator->after(function (Validator $validator): void {
            $this->refineJmbUniqueness($validator);
        });
    }

    private function requiresKotorAddress(): bool
    {
        if ($this->input('residential_status') === 'resident') {
            return true;
        }

        $user = $this->user();
        $fallbackType = config('identity.canonical_read')
            ? $this->currentSubjectType($user)
            : $user?->user_type;

        return UserType::isLegalEntity($this->input('user_type', $fallbackType));
    }

    private function collectsCurrentBusinessIdentity(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (! config('identity.canonical_read')) {
            return $user->collectsBusinessIdentity();
        }

        $view = app(CurrentIdentityResolver::class)->viewFor($user);
        if (! $view->hasCurrentSubjectIdentity()) {
            return false;
        }

        return UserType::isNaturalPerson($view->userType) || UserType::isLegalEntity($view->userType);
    }

    private function currentSubjectType(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        if (! config('identity.canonical_read')) {
            return $user->user_type;
        }

        return app(CurrentIdentityResolver::class)->viewFor($user)->userType;
    }

    private function currentResidentialStatus(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        if (! config('identity.canonical_read')) {
            return $user->residential_status;
        }

        return app(CurrentIdentityResolver::class)->viewFor($user)->residentialStatus;
    }

    private function resultingIsEntrepreneur(): bool
    {
        if ($this->has('registers_as_entrepreneur')) {
            return $this->affirmativeEntrepreneurChoice($this->input('registers_as_entrepreneur'));
        }

        $user = $this->user();
        $incomingType = $this->input('user_type', $this->currentSubjectType($user));

        return UserType::isEntrepreneur($incomingType);
    }

    private function affirmativeEntrepreneurChoice(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (! is_string($value)) {
            return false;
        }

        return in_array(strtolower(trim($value)), ['1', 'da', 'yes', 'true'], true);
    }

    private function refineEntrepreneurIdentifiers(Validator $validator): void
    {
        $crps = $this->input('crps_number');
        $base = is_string($crps) ? (new CrpsRegistrationNumberNormalizer)->acceptedBase($crps) : null;
        if ($base === null) {
            return;
        }

        $message = (new CrpsIdentifierValidator)->diagnosticMessage(
            $base,
            CrpsIdentifierValidator::MARK_ENTREPRENEUR,
            'CRPS registracioni broj ne odgovara preduzetniku.'
        );
        if ($message === null) {
            return;
        }

        $validator->errors()->forget('crps_number');
        $validator->errors()->add('crps_number', $message);
    }

    private function collectsLegalEntityPib(): bool
    {
        $user = $this->user();
        if (! $this->collectsCurrentBusinessIdentity($user)) {
            return false;
        }

        $currentType = $this->currentSubjectType($user);
        $incomingType = $this->input('user_type', $currentType);

        return ! UserType::isNaturalPerson($currentType) && ! UserType::isNaturalPerson($incomingType);
    }

    private function refinePibUniqueness(Validator $validator): void
    {
        $pib = $this->input('pib');
        if (! is_string($pib) || $pib === '' || $validator->errors()->has('pib')) {
            return;
        }

        $userId = $this->user()?->id;
        if (app(CanonicalIdentifierUniqueness::class)->pibTaken($pib, $userId)) {
            $validator->errors()->add('pib', CanonicalIdentifierUniqueness::PIB_TAKEN_MESSAGE);
        }
    }

    private function domesticCompanyTypeForValidation(): ?string
    {
        $current = $this->currentSubjectType($this->user());
        if (! ProfileController::domesticCompanyProfile($current)) {
            return null;
        }

        $posted = $this->input('user_type');
        if (is_string($posted) && ProfileController::domesticCompanyProfile($posted)) {
            return $posted;
        }

        return $current;
    }

    private function authorizedPersonUsesPassport(): bool
    {
        $user = $this->user();
        if ($user === null || ! config('identity.canonical_read')) {
            return false;
        }

        try {
            $documentType = app(CanonicalIdentityReader::class)
                ->forUser($user)
                ->legalEntity?->authorizedPerson?->idDocumentType;
        } catch (CanonicalIdentityReadException|JmbEncryptedReadException) {
            return false;
        }

        return $documentType === PhysicalPersonIdentity::DOCUMENT_PASSPORT;
    }

    private function refineDomesticCompanyIdentifiers(Validator $validator): void
    {
        $type = $this->domesticCompanyTypeForValidation();
        $mark = match ($type) {
            UserType::LIMITED_LIABILITY_COMPANY => CrpsIdentifierValidator::MARK_DOO,
            UserType::JOINT_STOCK_COMPANY => CrpsIdentifierValidator::MARK_AD,
            UserType::GENERAL_PARTNERSHIP => CrpsIdentifierValidator::MARK_OD,
            UserType::LIMITED_PARTNERSHIP => CrpsIdentifierValidator::MARK_KD,
            default => null,
        };
        if ($mark === null) {
            return;
        }

        if (! $this->authorizedPersonUsesPassport()) {
            $jmb = $this->input('jmb');
            if (is_string($jmb) && preg_match('/^[0-9]{13}$/', $jmb) && ! $validator->errors()->has('jmb')) {
                if (! (new JmbIdentifierValidator)->isValid($jmb)) {
                    $validator->errors()->add('jmb', 'JMB nije ispravan.');
                }
            }
        }

        $crps = $this->input('crps_number');
        $base = is_string($crps) ? (new CrpsRegistrationNumberNormalizer)->acceptedBase($crps) : null;
        if ($base === null || $validator->errors()->has('crps_number')) {
            return;
        }

        $message = (new CrpsIdentifierValidator)->diagnosticMessage(
            $base,
            $mark,
            'CRPS registracioni broj ne odgovara izabranom pravnom obliku.'
        );
        if ($message === null) {
            return;
        }

        $validator->errors()->forget('crps_number');
        $validator->errors()->add('crps_number', $message);
    }

    private function refinePrivateInstitutionIdentifiers(Validator $validator): void
    {
        if (! UserType::isPrivateInstitution($this->currentSubjectType($this->user()))) {
            return;
        }

        if (! $this->authorizedPersonUsesPassport()) {
            $jmb = $this->input('jmb');
            if (is_string($jmb) && preg_match('/^[0-9]{13}$/', $jmb) && ! $validator->errors()->has('jmb')) {
                if (! (new JmbIdentifierValidator)->isValid($jmb)) {
                    $validator->errors()->add('jmb', 'JMB nije ispravan.');
                }
            }
        }

        $crps = $this->input('crps_number');
        $base = is_string($crps) ? (new CrpsRegistrationNumberNormalizer)->acceptedBase($crps) : null;
        if ($base === null || $validator->errors()->has('crps_number')) {
            return;
        }

        $message = (new CrpsIdentifierValidator)->diagnosticMessage(
            $base,
            CrpsIdentifierValidator::MARK_INSTITUTION,
            'CRPS registracioni broj ne odgovara izabranom pravnom obliku.'
        );
        if ($message === null) {
            return;
        }

        $validator->errors()->forget('crps_number');
        $validator->errors()->add('crps_number', $message);
    }

    private function refineJmbUniqueness(Validator $validator): void
    {
        $user = $this->user();
        if (! $this->collectsCurrentBusinessIdentity($user)) {
            return;
        }

        $currentType = $this->currentSubjectType($user);
        $incomingType = $this->input('user_type', $currentType);
        if (! UserType::isNaturalPerson($currentType) && ! UserType::isNaturalPerson($incomingType)) {
            return;
        }

        $jmb = $this->input('jmb');
        if (! is_string($jmb) || ! preg_match('/^[0-9]{13}$/', $jmb)) {
            return;
        }

        if ($validator->errors()->has('jmb')) {
            return;
        }

        app(CanonicalIdentifierUniqueness::class)->addJmbTakenValidationError(
            $validator,
            'jmb',
            $jmb,
            $user?->id,
        );
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        $messages = [
            'first_name.required' => 'Ime je obavezno.',
            'last_name.required' => 'Prezime je obavezno.',
            'email.required' => 'Email adresa je obavezna.',
            'email.email' => 'Unijete validnu email adresu.',
            'email.unique' => 'Email adresa je već u upotrebi.',
            'phone.required' => 'Broj telefona je obavezan.',
            'address.required' => 'Ulica i broj (ili bb) je obavezna.',
            'address.max' => 'Adresa ne može biti duža od 500 karaktera.',
            'city.required' => 'Grad je obavezan.',
            'city.max' => 'Naziv grada ne može biti duži od 255 karaktera.',
            'user_type.required' => 'Tip korisnika je obavezan.',
            'user_type.in' => 'Izaberite validan tip korisnika.',
            'residential_status.required' => 'Status rezidentnosti je obavezan.',
            'residential_status.in' => 'Izaberite validan status rezidentnosti.',
            'jmb.required' => 'JMB je obavezan za fizička lica.',
            'jmb.size' => 'JMB mora imati tačno 13 cifara.',
            'jmb.regex' => 'JMB mora sadržati samo cifre.',
            'jmb.unique' => 'JMB je već u upotrebi.',
            'pib.required' => 'PIB je obavezan za pravna lica.',
            'pib.size' => Pib::VALIDATION_MESSAGE,
            'pib.regex' => 'PIB mora imati tačno 8 cifara.',
            'passport_number.unique' => 'Broj pasoša je već u upotrebi.',
            'entrepreneur_business_name.required' => 'Unesite naziv preduzetnika.',
            'crps_number.required' => 'Unesite CRPS registracioni broj.',
            'crps_number.regex' => CrpsRegistrationNumberNormalizer::MESSAGE_EXACT_LENGTH,
        ];

        if ($this->resultingIsEntrepreneur()) {
            $messages['pib.required'] = 'Unesite PIB.';
        }

        return $messages;
    }
}
