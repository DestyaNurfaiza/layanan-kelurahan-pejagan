<?php

namespace App\Http\Requests\Warga;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class ProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama'            => ['required', 'string', 'min:3', 'max:100'],
            'nik'             => ['required', 'regex:/^\d{16}$/'],
            'no_kk'           => ['required', 'regex:/^\d{16}$/'],
            'no_hp'           => ['required', 'regex:/^\+?\d{9,15}$/'],
            'tempat_lahir'    => ['required', 'string', 'max:60'],
            'tanggal_lahir'   => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'jenis_kelamin'   => ['required', 'in:Laki-laki,Perempuan'],
            'agama'           => ['required', 'in:Islam,Kristen,Katolik,Hindu,Buddha,Konghucu,Kepercayaan'],
            'status_kawin'    => ['required', 'in:Belum kawin,Kawin,Cerai hidup,Cerai mati'],
            'pekerjaan'       => ['required', 'string', 'max:60'],
            'kewarganegaraan' => ['nullable', 'string', 'in:WNI,WNA'],
            'alamat'          => ['required', 'string', 'min:5', 'max:255'],
            'rt'              => ['required'],
            'rw'              => ['required'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.min'               => 'Nama lengkap minimal 3 huruf.',
            'nama.required'          => 'Nama lengkap minimal 3 huruf.',
            'nik.regex'              => 'NIK harus 16 digit angka.',
            'nik.required'           => 'NIK harus 16 digit angka.',
            'no_kk.required'         => 'Nomor KK harus 16 digit angka.',
            'no_kk.regex'            => 'Nomor KK harus 16 digit angka.',
            'no_hp.regex'            => 'Nomor HP/WA tidak valid.',
            'no_hp.required'         => 'Nomor HP/WA tidak valid.',
            'tempat_lahir.required'  => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.*'        => 'Tanggal lahir tidak valid.',
            'jenis_kelamin.*'        => 'Pilih jenis kelamin.',
            'agama.*'                => 'Pilih agama.',
            'status_kawin.*'         => 'Pilih status perkawinan.',
            'pekerjaan.required'     => 'Pekerjaan wajib diisi.',
            'alamat.min'             => 'Alamat wajib diisi (nama jalan/dusun dan nomor rumah).',
            'alamat.required'        => 'Alamat wajib diisi (nama jalan/dusun dan nomor rumah).',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        flash('error', $validator->errors()->first());
        $lanjut = (int) $this->input('lanjut', 0);
        $response = redirect(url('warga/profil' . ($lanjut ? '?lanjut=' . $lanjut : '')))->withInput();
        throw new ValidationException($validator, $response);
    }
}
