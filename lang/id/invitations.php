<?php

return [
    'title' => 'Undangan',
    'intro' => 'Undang orang ke perusahaan ini. Akun baru dibuat hanya setelah undangan diterima.',
    'create' => 'Undang orang',
    'create_intro' => 'Tautan dikirim ke alamat ini dan hanya dapat dipakai oleh pemilik alamat tersebut.',
    'search' => 'Cari alamat email',
    'empty' => 'Belum ada undangan',
    'empty_hint' => 'Undang orang pertama untuk mulai mengisi perusahaan ini.',
    'no_results' => 'Tidak ada undangan yang cocok.',
    'admin_only' => 'Dikelola super admin',
    'employment' => 'Data karyawan',
    'send' => 'Kirim undangan',
    'resend' => 'Kirim ulang',
    'resend_confirm' => 'Kirim tautan baru ke :email? Tautan lama tidak dapat dipakai lagi.',
    'revoke' => 'Cabut',
    'revoke_confirm' => 'Cabut undangan untuk :email? Tautannya langsung tidak dapat dipakai.',
    'days' => ':count hari',

    'states' => [
        'PENDING' => 'Menunggu',
        'EXPIRED' => 'Kedaluwarsa',
        'ACCEPTED' => 'Diterima',
        'REVOKED' => 'Dicabut',
    ],

    'fields' => [
        'email' => 'Alamat email',
        'roles' => 'Peran',
        'state' => 'Status',
        'sent_at' => 'Dikirim',
        'expires_at' => 'Berlaku sampai',
        'valid_days' => 'Masa berlaku',
        'invited_by' => 'Diundang oleh',
    ],

    'flash' => [
        'created' => 'Undangan untuk :email telah dibuat.',
        'resent' => 'Tautan baru untuk :email telah dibuat.',
        'revoked' => 'Undangan untuk :email telah dicabut.',
    ],

    'errors' => [
        'closed' => 'Undangan ini sudah diterima atau dicabut.',
        'company_inactive' => 'Perusahaan ini tidak aktif, jadi tidak ada yang dapat diundang.',
        'already_invited' => 'Alamat ini sudah memiliki undangan yang berlaku. Kirim ulang atau cabut undangan itu.',
        'platform_account' => 'Akun pengelola platform tidak dapat menjadi anggota perusahaan.',
        'suspended_member' => 'Keanggotaan orang ini ditangguhkan. Aktifkan kembali keanggotaannya.',
        'already_member' => 'Orang ini sudah menjadi anggota perusahaan.',
    ],

    'local_mail' => [
        'title' => 'Email belum dikirim ke luar',
        'text' => 'Server email belum diatur. Isi email hanya ditulis ke storage/logs/mail.log di komputer ini, termasuk tautan di dalamnya.',
    ],

    'accept' => [
        'title' => 'Undangan ke :company',
        'intro' => 'Undangan ini untuk :email.',
        'roles' => 'Peran Anda',
        'register' => 'Buat akun dan bergabung',
        'register_intro' => 'Tulis nama Anda dan pilih kata sandi. Alamat email sudah terverifikasi melalui undangan ini.',
        'sign_in' => 'Masuk untuk menerima',
        'sign_in_intro' => 'Alamat ini sudah memiliki akun. Masuk dengan akun itu, lalu terima undangannya.',
        'accept' => 'Terima undangan',
        'accept_intro' => 'Akun dan kata sandi Anda tidak berubah.',
        'done' => 'Selamat datang. Anda sekarang anggota perusahaan ini.',
        'other_account' => [
            'title' => 'Anda masuk dengan akun lain',
            'text' => 'Undangan ini untuk :email, sedangkan Anda masuk sebagai :current. Keluar, lalu buka lagi tautan di email undangan.',
        ],
        'states' => [
            'INVALID' => [
                'title' => 'Undangan tidak ditemukan',
                'text' => 'Tautan ini tidak lengkap atau sudah diganti dengan yang baru. Buka email undangan terakhir.',
            ],
            'EXPIRED' => [
                'title' => 'Undangan sudah kedaluwarsa',
                'text' => 'Minta administrator perusahaan mengirim undangan baru.',
            ],
            'REVOKED' => [
                'title' => 'Undangan telah dicabut',
                'text' => 'Hubungi administrator perusahaan jika menurut Anda ini keliru.',
            ],
            'ACCEPTED' => [
                'title' => 'Undangan sudah dipakai',
                'text' => 'Setiap undangan hanya dapat dipakai sekali. Masuk dengan akun Anda.',
            ],
            'INACTIVE' => [
                'title' => 'Perusahaan tidak aktif',
                'text' => 'Undangan ini belum dapat diterima. Hubungi administrator perusahaan.',
            ],
        ],
        'errors' => [
            'not_usable' => 'Undangan ini tidak dapat dipakai lagi. Buka email undangan terakhir atau minta undangan baru.',
            'company_inactive' => 'Perusahaan ini tidak aktif.',
            'account_exists' => 'Alamat ini sudah memiliki akun. Masuk untuk menerima undangan.',
            'other_account' => 'Undangan ini untuk alamat email lain.',
            'platform_account' => 'Akun pengelola platform tidak dapat menjadi anggota perusahaan.',
            'suspended_member' => 'Keanggotaan Anda ditangguhkan. Hubungi administrator perusahaan.',
        ],
    ],

];
