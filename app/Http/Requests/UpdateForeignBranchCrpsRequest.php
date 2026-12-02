<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesCrpsRegistrationNumber;
use App\Identity\Runtime\ForeignBranchCrpsEditor;
use App\Identity\Validation\CrpsIdentifierValidator;
use App\Rules\AcceptsCrpsRegistrationNumber;
use App\Rules\ValidCrps;
use Illuminate\Foundation\Http\FormRequest;

class UpdateForeignBranchCrpsRequest extends FormRequest
{
    use NormalizesCrpsRegistrationNumber;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && app(ForeignBranchCrpsEditor::class)->canUpdate($user);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeCrpsRegistrationNumber();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'crps_number' => [
                'bail',
                'required',
                'string',
                new AcceptsCrpsRegistrationNumber,
                new ValidCrps(
                    CrpsIdentifierValidator::MARK_FOREIGN_BRANCH,
                    'CRPS registracioni broj ne odgovara dijelu stranog privrednog društva.'
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'crps_number.required' => 'Unesite CRPS registracioni broj.',
        ];
    }
}
