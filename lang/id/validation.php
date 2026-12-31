<?php

// Pesan validasi bahasa Indonesia (APP_LOCALE=id). Kunci yang tidak ada di sini memakai bahasa Inggris.
return [
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi.',
    'email' => 'Masukkan alamat email lengkap.',
    'unique' => ':Attribute sudah terdaftar.',
    'confirmed' => 'Kedua password belum sama.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'before_or_equal' => ':Attribute tidak boleh melebihi hari ini.',
    'image' => ':Attribute harus berupa gambar.',
    'mimes' => ':Attribute harus berformat :values.',
    'in' => 'Pilihan :attribute tidak valid.',
    'exists' => ':Attribute tidak ditemukan.',
    'digits_between' => ':Attribute hanya boleh angka, :min sampai :max digit.',
    'integer' => ':Attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak valid.',
    'string' => ':Attribute harus berupa teks.',
    'uploaded' => ':Attribute gagal diunggah. Coba foto yang lebih kecil.',
    'min' => [
        'string' => 'Gunakan minimal :min karakter.',
        'numeric' => ':Attribute minimal :min.',
    ],
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
        'file' => 'Ukuran :attribute melebihi :max KB.',
        'numeric' => ':Attribute maksimal :max.',
    ],

    'custom' => [
        'jenis' => ['required' => 'Pilih hilang atau ditemukan.'],
        'kategori' => ['required' => 'Pilih kategori barang.'],
        'foto' => ['max' => 'Ukuran foto melebihi 2 MB.'],
        'bukti_foto' => ['max' => 'Ukuran foto melebihi 2 MB.'],
        'password' => ['min' => 'Gunakan minimal 8 karakter.'],
    ],

    'attributes' => [
        'name' => 'nama lengkap', 'nim' => 'NIM', 'no_hp' => 'nomor HP', 'email' => 'email',
        'password' => 'password', 'role' => 'peran akun',
        'jenis' => 'jenis laporan', 'nama' => 'nama barang', 'kategori' => 'kategori', 'tanggal' => 'tanggal kejadian',
        'lokasi' => 'lokasi kejadian', 'posisi_barang' => 'posisi barang', 'deskripsi' => 'deskripsi',
        'foto' => 'foto barang', 'ciri_rahasia' => 'ciri rahasia',
        'nama_pemilik' => 'nama pemilik', 'bukti_teks' => 'ciri khusus', 'kontak' => 'kontak', 'bukti_foto' => 'foto bukti',
        'alasan' => 'alasan', 'topik' => 'topik', 'isi' => 'pesan', 'balasan' => 'balasan', 'lokasi_pengambilan' => 'lokasi pengambilan', 'jadwal_pengambilan' => 'jadwal pengambilan',
        'kontak_pengambilan' => 'kontak pengambilan', 'catatan_pengambilan' => 'catatan',
    ],
];
