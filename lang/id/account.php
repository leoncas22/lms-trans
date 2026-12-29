<?php

return [

    'security' => [
        'title' => 'Keamanan akun',
        'intro' => 'Pengaturan ini berlaku untuk akun Anda di semua perusahaan.',
    ],

    'two_factor' => [
        'title' => 'Verifikasi dua langkah',
        'intro' => 'Selain kata sandi, Anda memerlukan kode dari aplikasi autentikator di ponsel saat masuk.',
        'enabled' => 'Aktif',
        'disabled' => 'Tidak aktif',
        'required_notice' => 'Peran Anda mewajibkan verifikasi dua langkah. Aktifkan sebelum melanjutkan.',
        'required' => 'Wajib untuk peran Anda dan tidak dapat dimatikan.',
        'enable' => 'Aktifkan verifikasi dua langkah',
        'replace' => 'Ganti perangkat',
        'disable' => 'Matikan',
        'regenerate' => 'Buat kode pemulihan baru',
        'manage_intro' => 'Tulis kode dari aplikasi autentikator Anda atau satu kode pemulihan, lalu pilih tindakan.',
        'manage_code' => 'Kode saat ini atau kode pemulihan',
        'scan' => 'Pindai kode QR ini dengan aplikasi autentikator.',
        'qr_label' => 'Kode QR untuk aplikasi autentikator',
        'manual' => 'Tidak dapat memindai? Tulis kunci ini di aplikasi:',
        'confirm_intro' => 'Tulis kode 6 angka yang ditampilkan aplikasi untuk menyelesaikan pengaturan.',
        'confirm' => 'Selesaikan pengaturan',
        'recovery_title' => 'Simpan kode pemulihan Anda sekarang',
        'recovery_intro' => 'Kode ini hanya ditampilkan sekali. Simpan di tempat yang aman. Setiap kode dapat dipakai sekali jika ponsel Anda hilang.',
    ],

    'sessions' => [
        'title' => 'Sesi aktif',
        'intro' => 'Perangkat yang sedang masuk ke akun Anda.',
        'device' => ':browser di :system',
        'unknown' => 'tidak dikenal',
        'current' => 'Perangkat ini',
        'last_active' => 'Aktif :time',
        'revoke' => 'Keluarkan semua perangkat lain',
        'revoked' => 'Semua perangkat lain telah dikeluarkan.',
    ],

];
