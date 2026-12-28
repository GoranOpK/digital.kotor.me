@extends('layouts.app')

@section('content')
<style>
    :root {
        --primary: #0B3D91;
        --primary-dark: #0A347B;
        --secondary: #B8860B;
    }
    .profile-edit {
        background: #f9fafb;
        min-height: 100vh;
        padding: 24px 0;
    }
    .profile-header {
        background: linear-gradient(90deg, var(--primary), var(--primary-dark));
        color: #fff;
        padding: 24px;
        border-radius: 16px;
        margin-bottom: 24px;
    }
    .profile-header h1 {
        color: #fff;
        font-size: 32px;
        font-weight: 700;
        margin: 0;
    }
    .profile-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 1px 2px rgba(0,0,0,.06);
        margin-bottom: 24px;
    }
    .profile-card h2 {
        font-size: 20px;
        font-weight: 700;
        color: #111827;
        margin: 0 0 20px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e5e7eb;
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-label {
        display: block;
        font-weight: 600;
        color: #374151;
        margin-bottom: 8px;
        font-size: 14px;
    }
    .form-label .required {
        color: #dc2626;
    }
    .form-control {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color .2s;
    }
    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(11,61,145,.1);
    }
    .form-error {
        color: #dc2626;
        font-size: 12px;
        margin-top: 4px;
    }
    .btn {
        display: inline-block;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 14px;
        transition: background-color .2s;
    }
    .btn-primary {
        background: var(--primary);
        color: #fff;
        border: none;
    }
    .btn-primary:hover {
        background: var(--primary-dark);
    }
    .btn-secondary {
        background: #6b7280;
        color: #fff;
        border: none;
    }
    .btn-secondary:hover {
        background: #4b5563;
    }
    .alert {
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
        border: 1px solid;
    }
    .alert-success {
        background: #d1fae5;
        border-color: #10b981;
        color: #065f46;
    }
</style>

<div class="profile-edit">
    <div class="container mx-auto px-4">
        <div class="profile-header">
            <h1>Izmjena profila</h1>
        </div>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert" style="background: #fee2e2; border-color: #dc2626; color: #991b1b;">
                <strong>Greška:</strong> Molimo provjerite unijete podatke.
                <ul style="margin: 8px 0 0 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('profile.partials.update-name-form', ['nameFormContext' => 'profile'])

        <!-- Osnovni podaci -->
        <div class="profile-card">
            <h2>Osnovni podaci</h2>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                @php
                    $legalEntityProfile = \App\Http\Controllers\ProfileController::domesticCompanyProfile($subjectIdentity->userType);
                    $privateInstitutionProfile = \App\Support\UserType::isPrivateInstitution($subjectIdentity->userType);
                    $profileFirstName = app(\App\Identity\Runtime\UserNameService::class)->isAccountOnly($user)
                        ? $user->first_name
                        : $subjectIdentity->firstName;
                    $profileLastName = app(\App\Identity\Runtime\UserNameService::class)->isAccountOnly($user)
                        ? $user->last_name
                        : $subjectIdentity->lastName;
                    $domesticIdentifiersEditable = ($legalEntityProfile || $privateInstitutionProfile)
                        && (bool) config('identity.canonical_read')
                        && (bool) config('identity.canonical_write');
                    $authorizedUsesPassport = false;
                    if ($domesticIdentifiersEditable) {
                        $authorizedUsesPassport = app(\App\Identity\CanonicalIdentityReader::class)
                            ->forUser($user)
                            ->legalEntity?->authorizedPerson?->idDocumentType === \App\Models\PhysicalPersonIdentity::DOCUMENT_PASSPORT;
                    }
                @endphp
                @if($legalEntityProfile)
                    <input type="hidden" name="first_name" value="{{ $profileFirstName }}">
                    <input type="hidden" name="last_name" value="{{ $profileLastName }}">
                @else
                <div class="form-group">
                    <label for="first_name" class="form-label">{{ \App\Support\UserType::isLegalEntity($subjectIdentity->userType) ? 'Ime ovlašćenog lica' : 'Ime' }} <span class="required">*</span></label>
                    <input type="text" name="first_name" id="first_name" class="form-control" 
                           value="{{ old('first_name', $profileFirstName) }}" required>
                    @error('first_name')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="last_name" class="form-label">{{ \App\Support\UserType::isLegalEntity($subjectIdentity->userType) ? 'Prezime ovlašćenog lica' : 'Prezime' }} <span class="required">*</span></label>
                    <input type="text" name="last_name" id="last_name" class="form-control" 
                           value="{{ old('last_name', $profileLastName) }}" required>
                    @error('last_name')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
                @endif

                <div class="form-group">
                    <label for="email" class="form-label">Email adresa <span class="required">*</span></label>
                    <input type="email" name="email" id="email" class="form-control" 
                           value="{{ old('email', $user->email) }}" required>
                    @error('email')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Broj telefona <span class="required">*</span></label>
                    <input type="text" name="phone" id="phone" class="form-control" 
                           value="{{ old('phone', $subjectIdentity->phone) }}" required>
                    @error('phone')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="address" class="form-label">Ulica i broj (ili bb) <span class="required">*</span></label>
                    <input type="text" name="address" id="address" class="form-control" 
                           value="{{ old('address', $subjectIdentity->address) }}" required
                           autocomplete="address-line1"
                           placeholder="Npr. Njegoševa 12 ili Njegoševa bb">
                    <p style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                        Unesite ulicu i broj ili oznaku bb (bez broja). Grad unesite u polje ispod.
                    </p>
                    @error('address')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="city" class="form-label">Grad <span class="required">*</span></label>
                    <input type="text" name="city" id="city" class="form-control" 
                           value="{{ old('city', $subjectIdentity->city) }}" required
                           placeholder="Npr. Kotor, Dobrota, Risan">
                    <p style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                        Za rezidente i pravna lica grad mora biti na teritoriji Opštine Kotor.
                    </p>
                    @error('city')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                    @php
                        $identityFormBranch = config('identity.canonical_read')
                            ? ($subjectIdentity->hasCurrentSubjectIdentity()
                                && (
                                    \App\Support\UserType::isNaturalPerson($subjectIdentity->userType)
                                    || \App\Support\UserType::isLegalEntity($subjectIdentity->userType)
                                ))
                            : $user->collectsBusinessIdentity();
                        $isNaturalPersonIdentity = \App\Support\UserType::isNaturalPerson($subjectIdentity->userType);
                        $isLegalEntityIdentity = \App\Support\UserType::isLegalEntity($subjectIdentity->userType);
                    @endphp
                    @if($identityFormBranch)
                    @if($isNaturalPersonIdentity)
                    <div class="form-group">
                        <label class="form-label">Vrsta subjekta</label>
                        <input type="text" class="form-control" value="Fizičko lice" readonly>
                        <input type="hidden" name="user_type" id="user_type" value="{{ \App\Support\UserType::PHYSICAL_PERSON }}">
                    </div>

                    @php
                        $oldEntrepreneur = old('registers_as_entrepreneur');
                        $isEntrepreneur = $oldEntrepreneur !== null
                            ? in_array((string) $oldEntrepreneur, ['1', 'da', 'yes', 'true'], true)
                            : \App\Support\UserType::isEntrepreneur($subjectIdentity->userType);
                    @endphp

                    <div class="form-group" id="entrepreneurStatusGroup">
                        <label for="registers_as_entrepreneur" class="form-label">Da li ste registrovani kao preduzetnik? <span class="required">*</span></label>
                        <select name="registers_as_entrepreneur" id="registers_as_entrepreneur" class="form-control" required onchange="toggleEntrepreneurFields()">
                            <option value="1" {{ $isEntrepreneur ? 'selected' : '' }}>Da</option>
                            <option value="0" {{ ! $isEntrepreneur ? 'selected' : '' }}>Ne</option>
                        </select>
                        @error('registers_as_entrepreneur')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                    @else
                    <div class="form-group">
                    <label for="user_type" class="form-label">Tip korisnika <span class="required">*</span></label>
                    <select name="user_type" id="user_type" class="form-control" required onchange="toggleUserTypeFields()">
                        @foreach(\App\Support\UserType::profileSelectOptions($subjectIdentity->userType) as $value => $label)
                            <option value="{{ $value }}" {{ old('user_type', $subjectIdentity->userType) === $value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('user_type')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
                    @endif

                @php
                    $selectedType = old('user_type', $subjectIdentity->userType);
                    $isNaturalPerson = $isNaturalPersonIdentity || \App\Support\UserType::isNaturalPerson($selectedType);
                    $isLegalEntity = $isLegalEntityIdentity || \App\Support\UserType::isLegalEntity($selectedType);
                    if (! isset($isEntrepreneur)) {
                        $isEntrepreneur = false;
                    }
                @endphp

                <div class="form-group" id="residentialStatusGroup" style="{{ $isNaturalPerson ? '' : 'display: none;' }}">
                    <label for="residential_status" class="form-label">Status rezidentnosti <span class="required">*</span></label>
                    <select name="residential_status" id="residential_status" class="form-control" @if($isNaturalPerson) required @endif>
                        <option value="resident" {{ old('residential_status', $subjectIdentity->residentialStatus) === 'resident' ? 'selected' : '' }}>Rezident</option>
                        <option value="non-resident" {{ old('residential_status', $subjectIdentity->residentialStatus) === 'non-resident' ? 'selected' : '' }}>Nerezident</option>
                    </select>
                    @error('residential_status')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                @if(! $legalEntityProfile)
                <div id="physicalPersonFields" class="{{ $isNaturalPerson ? '' : 'conditional-field' }}" style="{{ $isNaturalPerson ? '' : 'display: none;' }}">
                    <div class="form-group">
                        <label for="jmb" class="form-label">JMB @if(old('residential_status', $subjectIdentity->residentialStatus) === 'resident')<span class="required">*</span>@endif</label>
                        @if($subjectIdentity->access === \App\Identity\Runtime\IdentityAccess::INVALID)
                            <input type="text" id="jmb" class="form-control" value="" disabled>
                            <div class="form-error">{{ \App\Security\JmbEncryptedReadException::USER_MESSAGE }}</div>
                        @else
                        <input type="text" name="jmb" id="jmb" class="form-control" 
                               value="{{ old('jmb', $subjectIdentity->jmb) }}" 
                               maxlength="13" 
                               pattern="[0-9]{13}"
                               placeholder="13 cifara">
                        @error('jmb')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                        @endif
                        <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                            Jedinstveni matični broj (13 cifara)
                        </div>
                    </div>
                </div>
                @endif

                @if($isNaturalPersonIdentity)
                <div id="entrepreneurFields" class="{{ $isEntrepreneur ? '' : 'conditional-field' }}" style="{{ $isEntrepreneur ? '' : 'display: none;' }}">
                    <div class="form-group">
                        <label for="entrepreneur_business_name" class="form-label">Poslovno ime <span class="required">*</span></label>
                        <input type="text" name="entrepreneur_business_name" id="entrepreneur_business_name" class="form-control"
                               value="{{ old('entrepreneur_business_name', $subjectIdentity->companyName) }}"
                               maxlength="255"
                               @if($isEntrepreneur) required @endif>
                        @error('entrepreneur_business_name')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="entrepreneur_pib" class="form-label">PIB <span class="required">*</span></label>
                        <input type="text" name="pib" id="entrepreneur_pib" class="form-control"
                               value="{{ old('pib', $subjectIdentity->pib) }}"
                               maxlength="8"
                               inputmode="numeric"
                               pattern="[0-9]{8}"
                               placeholder="8 cifara"
                               @if($isEntrepreneur) required @endif>
                        @error('pib')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                        <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                            Poreski identifikacioni broj (8 cifara)
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="crps_number" class="form-label">Broj registracije u CRPS <span class="required">*</span></label>
                        <input type="text" name="crps_number" id="crps_number" class="form-control"
                               value="{{ old('crps_number', $subjectIdentity->crpsNumber) }}"
                               placeholder="npr. 5-0006453"
                               @if($isEntrepreneur) required @endif>
                        <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                            {{ \App\Identity\Validation\CrpsRegistrationNumberNormalizer::INPUT_HINT }}
                        </div>
                        @error('crps_number')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                @endif

                @if($isLegalEntityIdentity)
                <div id="companyNameFields" class="{{ $isLegalEntity ? '' : 'conditional-field' }}" style="{{ $isLegalEntity ? '' : 'display: none;' }}">
                    <div class="form-group">
                        <label for="company_name" class="form-label" id="companyNameLabel">{{ $privateInstitutionProfile ? 'Puni naziv pravnog lica' : 'Naziv privrednog subjekta' }} <span class="required">*</span></label>
                        <input type="text" name="company_name" id="company_name" class="form-control"
                               value="{{ old('company_name', $subjectIdentity->companyName) }}"
                               maxlength="255"
                               @if($isLegalEntity) required @endif>
                        @error('company_name')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div id="legalEntityFields" class="{{ $isLegalEntity ? '' : 'conditional-field' }}" style="{{ $isLegalEntity ? '' : 'display: none;' }}">
                    <div class="form-group">
                        <label for="pib" class="form-label">PIB <span class="required">*</span></label>
                        <input type="text" name="pib" id="pib" class="form-control" 
                               value="{{ old('pib', $subjectIdentity->pib) }}" 
                               maxlength="8"
                               pattern="[0-9]{8}"
                               placeholder="8 cifara"
                               @if($isLegalEntity) required @endif>
                        @error('pib')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                        <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                            Poreski identifikacioni broj (8 cifara)
                        </div>
                    </div>
                    @if($legalEntityProfile || $privateInstitutionProfile)
                    <div class="form-group">
                        <label for="authorized_person_jmb" class="form-label">JMB ovlašćenog lica</label>
                        @if($domesticIdentifiersEditable && ! $authorizedUsesPassport)
                        <input type="text" name="jmb" id="authorized_person_jmb" class="form-control"
                               value="{{ old('jmb', $subjectIdentity->jmb) }}"
                               maxlength="13"
                               inputmode="numeric"
                               pattern="[0-9]{13}"
                               placeholder="13 cifara">
                        @else
                        <input type="text" id="authorized_person_jmb" class="form-control"
                               value="{{ $subjectIdentity->jmb }}"
                               readonly disabled>
                        @endif
                        @error('jmb')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                        <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                            @if($authorizedUsesPassport)
                                Za pasoš se JMB ne unosi na ovoj stranici.
                            @elseif($domesticIdentifiersEditable)
                                Koristi se pri kreiranju novih prijava.
                            @else
                                JMB ovlašćenog lica se ne može mijenjati na ovoj stranici.
                            @endif
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="authorized_entity_crps" class="form-label">Broj registracije u CRPS</label>
                        @if($domesticIdentifiersEditable)
                        <input type="text" name="crps_number" id="authorized_entity_crps" class="form-control"
                               value="{{ old('crps_number', $subjectIdentity->crpsNumber) }}"
                               placeholder="npr. 5-0006453">
                        @else
                        <input type="text" id="authorized_entity_crps" class="form-control"
                               value="{{ $subjectIdentity->crpsNumber }}"
                               readonly disabled>
                        @endif
                        @error('crps_number')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                        <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                            @if($domesticIdentifiersEditable)
                                {{ \App\Identity\Validation\CrpsRegistrationNumberNormalizer::INPUT_HINT }}
                                Koristi se pri kreiranju novih prijava.
                            @else
                                CRPS se ne može mijenjati na ovoj stranici.
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                @if(! $legalEntityProfile)
                <!-- Polje za passport (opciono za nerezidente fizička lica / preduzetnike) -->
                <div id="passportFields" class="{{ ($isNaturalPerson && old('residential_status', $subjectIdentity->residentialStatus) !== 'resident') ? '' : 'conditional-field' }}" style="{{ ($isNaturalPerson && old('residential_status', $subjectIdentity->residentialStatus) !== 'resident') ? '' : 'display: none;' }}">
                    <div class="form-group">
                        <label for="passport_number" class="form-label">Broj pasoša</label>
                        <input type="text" name="passport_number" id="passport_number" class="form-control"
                               value="{{ old('passport_number', $subjectIdentity->passportNumber) }}"
                               maxlength="50"
                               placeholder="Broj pasoša">
                        @error('passport_number')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                        <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                            Obavezno za nerezidente koji nemaju JMB
                        </div>
                    </div>
                </div>
                @endif
                    @endif

                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" class="btn btn-primary">Sačuvaj izmjene</button>
                    <a href="{{ route('dashboard') }}" class="btn btn-secondary">Otkaži</a>
                </div>
            </form>
        </div>

        @if(\App\Http\Controllers\ProfileController::foreignBranchCrpsEditable($user, $subjectIdentity->userType))
        <div class="profile-card">
            <h2>Broj registracije u CRPS</h2>
            <form method="POST" action="{{ route('profile.crps.update') }}">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label for="foreign_branch_crps" class="form-label">Broj registracije u CRPS <span class="required">*</span></label>
                    <input type="text" id="foreign_branch_crps" name="crps_number" class="form-control"
                           value="{{ old('crps_number', $subjectIdentity->crpsNumber) }}"
                           placeholder="npr. 6-0006453">
                    <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                        {{ \App\Identity\Validation\CrpsRegistrationNumberNormalizer::INPUT_HINT }}
                        Koristi se pri kreiranju novih prijava.
                    </div>
                    @error('crps_number')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-primary">Sačuvaj CRPS broj</button>
            </form>
        </div>
        @endif

        <div class="profile-card">
            <h2>Newsletter</h2>
            <p style="color: #4b5563; margin: 0 0 16px;">Upravljajte pretplatom na Newsletter Kalendara kulture.</p>
            <a href="{{ route('newsletter.settings') }}" class="btn btn-primary">Newsletter</a>
        </div>

        <!-- Promjena lozinke -->
        <div class="profile-card">
            <h2>Promjena lozinke</h2>
            <form method="POST" action="{{ route('profile.password.update') }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="current_password" class="form-label">Trenutna lozinka <span class="required">*</span></label>
                    <input type="password" name="current_password" id="current_password" class="form-control" required>
                    @error('current_password')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Nova lozinka <span class="required">*</span></label>
                    <input type="password" name="password" id="password" class="form-control" required minlength="8">
                    @error('password')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Potvrda nove lozinke <span class="required">*</span></label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                </div>

                <div style="margin-top: 24px;">
                    <button type="submit" class="btn btn-primary">Promijeni lozinku</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const naturalPersonTypes = @json(\App\Support\UserType::naturalPersonStorageValues());
const legalEntityTypes = @json(\App\Support\UserType::allLegalEntityStorageValues());

function setRequired(el, required) {
    if (!el) {
        return;
    }
    if (required) {
        el.setAttribute('required', 'required');
    } else {
        el.removeAttribute('required');
    }
}

function toggleEntrepreneurFields() {
    const entrepreneurSelect = document.getElementById('registers_as_entrepreneur');
    if (!entrepreneurSelect) {
        return;
    }
    const isEntrepreneur = entrepreneurSelect.value === '1';
    const entrepreneurFields = document.getElementById('entrepreneurFields');
    if (entrepreneurFields) {
        entrepreneurFields.style.display = isEntrepreneur ? 'block' : 'none';
    }
    setRequired(document.getElementById('entrepreneur_business_name'), isEntrepreneur);
    setRequired(document.getElementById('entrepreneur_pib'), isEntrepreneur);
    setRequired(document.getElementById('crps_number'), isEntrepreneur);
}

function toggleUserTypeFields() {
    const userTypeSelect = document.getElementById('user_type');
    if (!userTypeSelect || userTypeSelect.tagName !== 'SELECT') {
        toggleEntrepreneurFields();
        togglePassportField();
        return;
    }
    const userType = userTypeSelect.value;
    const isNatural = naturalPersonTypes.includes(userType);
    const isLegal = legalEntityTypes.includes(userType);

    const physicalPersonFields = document.getElementById('physicalPersonFields');
    const companyNameFields = document.getElementById('companyNameFields');
    const legalEntityFields = document.getElementById('legalEntityFields');
    const residentialGroup = document.getElementById('residentialStatusGroup');
    const jmbInput = document.getElementById('jmb');
    const pibInput = document.getElementById('pib');
    const companyNameInput = document.getElementById('company_name');

    if (physicalPersonFields) {
        physicalPersonFields.style.display = isNatural ? 'block' : 'none';
    }
    if (companyNameFields) {
        companyNameFields.style.display = isLegal ? 'block' : 'none';
    }
    if (legalEntityFields) {
        legalEntityFields.style.display = isLegal ? 'block' : 'none';
    }
    if (residentialGroup) {
        residentialGroup.style.display = isNatural ? 'block' : 'none';
        setRequired(document.getElementById('residential_status'), isNatural);
    }
    setRequired(jmbInput, isNatural);
    setRequired(pibInput, isLegal);
    setRequired(companyNameInput, isLegal);

    toggleEntrepreneurFields();
    togglePassportField();
}

function togglePassportField() {
    const userTypeSelect = document.getElementById('user_type');
    const residentialStatusSelect = document.getElementById('residential_status');
    const passportFields = document.getElementById('passportFields');
    const passportInput = document.getElementById('passport_number');
    const userType = userTypeSelect ? userTypeSelect.value : '';
    const isNatural = naturalPersonTypes.includes(userType);
    const residentialStatus = residentialStatusSelect ? residentialStatusSelect.value : 'resident';

    if (isNatural && residentialStatus !== 'resident') {
        if (passportFields) {
            passportFields.style.display = 'block';
        }
    } else {
        if (passportFields) {
            passportFields.style.display = 'none';
        }
        if (passportInput) {
            passportInput.removeAttribute('required');
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const residentialStatusSelect = document.getElementById('residential_status');
    if (residentialStatusSelect) {
        residentialStatusSelect.addEventListener('change', togglePassportField);
    }
    
    toggleUserTypeFields();
});
</script>
@endsection
