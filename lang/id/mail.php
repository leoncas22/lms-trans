<?php

return [

    'greeting' => 'Halo :name,',
    'salutation' => 'Terima kasih.',

    'reset' => [
        'subject' => 'Buat kata sandi baru',
        'intro' => 'Kami menerima permintaan untuk mengganti kata sandi akun Anda.',
        'action' => 'Buat kata sandi baru',
        'expires' => 'Tautan ini berlaku selama :minutes menit.',
        'ignore' => 'Jika Anda tidak memintanya, abaikan email ini. Kata sandi Anda tidak berubah.',
    ],

    'verify' => [
        'subject' => 'Verifikasi alamat email Anda',
        'intro' => 'Pastikan bahwa alamat email ini milik Anda.',
        'action' => 'Verifikasi alamat email',
        'expires' => 'Tautan ini berlaku selama :minutes menit.',
        'ignore' => 'Jika Anda tidak mengenali email ini, Anda tidak perlu melakukan apa pun.',
    ],

    'break_glass' => [
        'subject' => 'Akses darurat ke data :company',
        'requested' => 'Pengelola platform meminta akses sementara untuk membaca data :company. Baca alasannya, lalu setujui atau tolak.',
        'emergency' => 'Pengelola platform memulai akses baca ke data :company karena insiden keamanan. Akses ini berlangsung paling lama 30 menit. Anda dapat langsung mencabutnya.',
        'started' => 'Akses baca yang disetujui ke data :company telah dimulai.',
        'approved' => 'Permintaan akses Anda ke data :company telah disetujui. Mulailah dalam 24 jam.',
        'rejected' => 'Permintaan akses Anda ke data :company telah ditolak.',
        'ended' => 'Akses baca ke data :company telah berakhir.',
        'revoked' => 'Akses baca ke data :company telah dicabut.',
        'expired' => 'Akses baca ke data :company telah habis waktunya.',
        'action' => 'Lihat detail',
    ],

];
