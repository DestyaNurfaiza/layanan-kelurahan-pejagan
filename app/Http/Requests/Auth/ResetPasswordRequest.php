<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token'            => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'max:72'],
            'password_confirm' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required'            => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.',
            'password_confirm.same'     => 'Konfirmasi kata sandi tidak sama.',
            'password_confirm.required' => 'Konfirmasi kata sandi tidak sama.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        flash('error', $validator->errors()->first());
        $token = $this->input('token');
        $response = redirect(url('reset-password?token=' . urlencode((string) $token)));
        throw new ValidationException($validator, $response);
    }
}
