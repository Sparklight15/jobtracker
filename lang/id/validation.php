<?php

return [

    'accepted' => ':Attribute harus diterima.',
    'array' => ':Attribute harus berupa array.',
    'between' => [
        'numeric' => ':Attribute harus di antara :min dan :max.',
        'file' => 'Ukuran :attribute harus di antara :min dan :max kilobyte.',
        'string' => ':Attribute harus di antara :min dan :max karakter.',
        'array' => ':Attribute harus memiliki :min sampai :max item.',
    ],
    'boolean' => ':Attribute harus bernilai benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'date_format' => ':Attribute tidak cocok dengan format :format.',
    'digits' => ':Attribute harus terdiri dari :digits digit.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'exists' => ':Attribute yang dipilih tidak valid.',
    'file' => ':Attribute harus berupa file.',
    'gte' => [
        'numeric' => ':Attribute harus lebih besar atau sama dengan :value.',
    ],
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'max' => [
        'numeric' => ':Attribute tidak boleh lebih besar dari :max.',
        'file' => 'Ukuran :attribute tidak boleh lebih dari :max kilobyte.',
        'string' => ':Attribute tidak boleh lebih dari :max karakter.',
        'array' => ':Attribute tidak boleh memiliki lebih dari :max item.',
    ],
    'mimes' => ':Attribute harus berupa file bertipe: :values.',
    'mimetypes' => ':Attribute harus berupa file bertipe: :values.',
    'min' => [
        'numeric' => ':Attribute minimal :min.',
        'file' => 'Ukuran :attribute minimal :min kilobyte.',
        'string' => ':Attribute minimal :min karakter.',
        'array' => ':Attribute minimal memiliki :min item.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'password' => [
        'letters' => ':Attribute harus mengandung setidaknya satu huruf.',
        'mixed' => ':Attribute harus mengandung huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus mengandung setidaknya satu angka.',
        'symbols' => ':Attribute harus mengandung setidaknya satu simbol.',
        'uncompromised' => ':Attribute ini pernah bocor di internet. Pilih :attribute yang lain.',
    ],
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute ini sudah terdaftar.',
    'uploaded' => ':Attribute gagal diunggah.',
    'url' => 'Format :attribute tidak valid.',

    'custom' => [
        //
    ],

    'attributes' => [
        'email' => 'email',
        'password' => 'password',
        'password_confirmation' => 'konfirmasi password',
    ],

];
