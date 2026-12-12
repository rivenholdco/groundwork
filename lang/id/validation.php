<?php

/*
| Only the rules this app uses. Anything else falls back to English.
*/

return [

    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi salah.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'enum' => ':Attribute yang dipilih tidak valid.',
    'file' => ':Attribute harus berupa file.',
    'max' => [
        'file' => ':Attribute maksimal :max kilobyte.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'mimes' => ':Attribute harus berupa file: :values.',
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
    ],
    'password' => [
        'letters' => ':Attribute harus memuat huruf.',
        'mixed' => ':Attribute harus memuat huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus memuat angka.',
        'symbols' => ':Attribute harus memuat simbol.',
        'uncompromised' => ':Attribute ini pernah bocor di internet. Pilih yang lain.',
    ],
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah dipakai.',
    'uploaded' => ':Attribute gagal diunggah.',

    'attributes' => [
        'answer' => 'jawaban',
        'name' => 'nama',
        'password' => 'kata sandi',
        'pdf' => 'PDF',
        'question' => 'pertanyaan',
        'text' => 'teks',
        'title' => 'judul',
    ],

];
