<?php

namespace App\Http\Requests\Auth;

use App\Support\Telephone;
use Illuminate\Foundation\Http\FormRequest;

/** POST /auth/code — le producteur demande un code par SMS. */
class DemanderCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['telephone' => Telephone::normaliser($this->input('telephone'))]);
    }

    public function rules(): array
    {
        return ['telephone' => ['required', 'string', 'regex:'.Telephone::REGEX]];
    }

    public function messages(): array
    {
        return ['telephone.regex' => __('Le numéro doit être un mobile camerounais (+2376XXXXXXXX).')];
    }
}
