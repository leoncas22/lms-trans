<?php

return [

    'roles' => [
        'COMPANY_ADMIN' => 'Administrator perusahaan',
        'TRAINER' => 'Pelatih',
        'EMPLOYEE' => 'Karyawan',
    ],

    'membership_status' => [
        'ACTIVE' => 'Aktif',
        'SUSPENDED' => 'Ditangguhkan',
        'ENDED' => 'Berakhir',
    ],

    'select' => [
        'title' => 'Pilih perusahaan',
        'intro' => 'Pilih perusahaan tempat Anda ingin bekerja sekarang. Anda dapat berpindah kapan saja.',
        'active' => 'Aktif',
    ],

    'none' => [
        'title' => 'Anda belum memiliki akses ke perusahaan',
        'text' => 'Hubungi administrator perusahaan Anda untuk mendapatkan akses.',
    ],

    'switch' => [
        'title' => 'Pindah perusahaan?',
        'question' => 'Anda sedang bekerja di :current. Pindah ke :target?',
        'question_none' => 'Halaman ini milik :target. Mulai bekerja di :target?',
        'confirm' => 'Pindah ke :company',
        'stay' => 'Tetap di :company',
        'choose' => 'Pilih perusahaan',
    ],

    'switched' => 'Anda sekarang bekerja di :company.',

    'home' => [
        'title' => 'Beranda',
        'welcome' => 'Halo, :name',
        'intro' => 'Kursus dan pelatihan akan tampil di sini pada tahap berikutnya.',
        'your_roles' => 'Peran Anda di perusahaan ini',
        'my_membership' => 'Lihat data keanggotaan saya',
        'grants_waiting' => 'Ada :count permintaan akses darurat yang menunggu tindakan Anda.',
        'open_grants' => 'Buka permintaan',
    ],

    'navigation' => [
        'home' => 'Beranda',
        'members' => 'Anggota',
        'break_glass' => 'Akses darurat',
        'change' => 'Ganti perusahaan',
        'choose' => 'Pilih perusahaan',
    ],

    'members' => [
        'title' => 'Anggota',
        'intro' => 'Orang yang memiliki akses ke perusahaan ini.',
        'search' => 'Cari nama, email, atau nomor karyawan',
        'no_results' => 'Tidak ada anggota yang cocok dengan pencarian ini.',
        'name' => 'Nama',
        'email' => 'Alamat email',
        'employee_number' => 'Nomor karyawan',
        'roles' => 'Peran',
        'status' => 'Status',
        'joined' => 'Bergabung',
        'expires' => 'Berlaku sampai',
        'actions' => 'Tindakan',
        'you' => 'Anda',
        'suspend' => 'Tangguhkan',
        'suspend_confirm' => 'Tangguhkan keanggotaan :name? Orang ini langsung kehilangan akses ke :company. Akses ke perusahaan lain tidak berubah.',
        'reactivate' => 'Aktifkan kembali',
        'suspended' => 'Keanggotaan :name ditangguhkan.',
        'reactivated' => 'Keanggotaan :name aktif kembali.',
        'detail' => 'Data keanggotaan',
    ],

    'errors' => [
        'role_required' => 'Pilih paling sedikit satu peran.',
        'platform_account' => 'Akun pengelola platform tidak dapat menjadi anggota perusahaan.',
        'duplicate' => 'Orang ini sudah menjadi anggota perusahaan.',
        'last_admin' => 'Perusahaan harus memiliki paling sedikit satu administrator aktif.',
    ],

];
