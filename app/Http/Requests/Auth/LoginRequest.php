<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:72'],
            'peran'    => ['nullable', 'string', 'in:warga,pegawai'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => 'Isi email dan kata sandi dengan benar.',
            'email.email'       => 'Isi email dan kata sandi dengan benar.',
            'password.required' => 'Isi email dan kata sandi dengan benar.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        flash('error', $validator->errors()->first());
        $peran = $this->input('peran') === 'pegawai' ? 'pegawai' : 'warga';
        $response = redirect(url('login?peran=' . $peran))->withInput($this->only('email'));
        throw new ValidationException($validator, $response);
    }
}
