<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class DaftarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'             => ['required', 'string', 'min:3', 'max:100'],
            'nik'              => ['required', 'regex:/^\d{16}$/'],
            'email'            => ['required', 'string', 'email', 'max:150'],
            'password'         => ['required', 'string', 'min:8', 'max:72'],
            'password_confirm' => ['required', 'same:password'],
            'setuju'           => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.min'                  => 'Nama lengkap minimal 3 huruf.',
            'nama.max'                  => 'Nama lengkap maksimal 100 huruf.',
            'nama.required'             => 'Nama lengkap minimal 3 huruf.',
            'nik.regex'                 => 'NIK harus 16 digit angka, sesuai KTP.',
            'nik.required'              => 'NIK harus 16 digit angka, sesuai KTP.',
            'email.email'               => 'Format email tidak valid.',
            'email.required'            => 'Format email tidak valid.',
            'email.max'                 => 'Format email tidak valid.',
            'password_confirm.same'     => 'Konfirmasi kata sandi tidak sama.',
            'password_confirm.required' => 'Konfirmasi kata sandi tidak sama.',
            'setuju.accepted'           => 'Centang persetujuan penggunaan data terlebih dahulu.',
            'setuju.required'           => 'Centang persetujuan penggunaan data terlebih dahulu.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        flash('error', $validator->errors()->first());
        $response = redirect(url('daftar'))->withInput($this->except(['password', 'password_confirm']));
        throw new ValidationException($validator, $response);
    }
}
