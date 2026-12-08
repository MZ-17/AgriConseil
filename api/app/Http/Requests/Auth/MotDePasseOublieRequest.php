<?php

namespace App\Http\Requests\Auth;

use App\Support\Telephone;
use Illuminate\Foundation\Http\FormRequest;

class MotDePasseOublieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $id = trim((string) $this->input('identifiant'));
        $this->merge(['identifiant' => str_contains($id, '@') ? mb_strtolower($id) : Telephone::normaliser($id)]);
    }

    public function rules(): array
    {
        return ['identifiant' => ['required', 'string', 'max:150']];
    }
}
