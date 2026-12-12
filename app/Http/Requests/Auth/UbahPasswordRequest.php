<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class UbahPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password_lama'    => [\Illuminate\Validation\Rule::requiredIf(fn () => (bool) $this->user()?->password_hash), 'nullable', 'string'],
            'password'         => ['required', 'string', 'min:8', 'max:72'],
            'password_confirm' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'password_lama.required'    => 'Kata sandi saat ini wajib diisi.',
            'password_confirm.same'     => 'Konfirmasi kata sandi baru tidak sama.',
            'password_confirm.required' => 'Konfirmasi kata sandi baru tidak sama.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        flash('error', $validator->errors()->first());
        $response = redirect(url('ubah-password'));
        throw new ValidationException($validator, $response);
    }
}
