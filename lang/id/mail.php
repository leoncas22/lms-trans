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

    'invitation' => [
        'subject' => 'Undangan ke :company',
        'greeting' => 'Halo,',
        'intro' => 'Anda diundang untuk bergabung dengan :company di :app.',
        'action' => 'Buka undangan',
        'expires' => 'Tautan ini berlaku sampai :date dan hanya dapat dipakai sekali.',
        'ignore' => 'Jika Anda tidak mengenali undangan ini, abaikan email ini.',
    ],

    'administrator_locked' => [
        'subject' => 'Penting: :company tidak memiliki administrator aktif',
        'greeting' => 'Halo,',
        'intro' => 'Demi keamanan, akun administrator aktif terakhir :company di :app telah dikunci.',
        'effect' => 'Anggota tetap dapat bekerja, tetapi untuk sementara tidak ada yang dapat mengelola anggota, undangan, atau departemen. Tidak ada data yang dihapus.',
        'next' => 'Tentukan siapa yang akan menggantikan administrator ini dan beri tahu kontak Anda di platform. Orang tersebut akan dikirimi undangan.',
    ],

    'new_email' => [
        'subject' => 'Konfirmasi alamat email baru',
        'intro' => 'Konfirmasikan bahwa alamat ini akan dipakai untuk akun Anda. Buka tautan ini di browser tempat Anda sudah masuk.',
        'action' => 'Konfirmasi alamat baru',
        'expires' => 'Tautan ini berlaku selama :minutes menit.',
        'ignore' => 'Jika Anda tidak memintanya, abaikan email ini.',
    ],

    'account_notice' => [
        'email_changed' => [
            'subject' => 'Alamat email akun Anda telah diganti',
            'intro' => 'Akun Anda sekarang memakai alamat email lain.',
        ],
        'password_changed' => [
            'subject' => 'Kata sandi Anda telah diganti',
            'intro' => 'Kata sandi akun Anda baru saja diganti dan semua perangkat lain dikeluarkan.',
        ],
        'unexpected' => 'Jika ini bukan Anda, segera hubungi administrator.',
    ],

];
