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
        'active_members' => 'Anggota aktif',
        'pending_invitations' => 'Undangan menunggu',
        'recent' => 'Aktivitas terbaru',
        'all_activity' => 'Buka catatan audit',
    ],

    'navigation' => [
        'home' => 'Beranda',
        'members' => 'Anggota',
        'break_glass' => 'Akses darurat',
        'change' => 'Ganti perusahaan',
        'choose' => 'Pilih perusahaan',
        'invitations' => 'Undangan',
        'departments' => 'Departemen',
        'positions' => 'Jabatan',
        'audit' => 'Catatan audit',
    ],

    'members' => [
        'title' => 'Anggota',
        'intro' => 'Orang yang memiliki akses ke perusahaan ini.',
        'search' => 'Cari nama, email, atau nomor karyawan',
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
        'department' => 'Departemen',
        'position' => 'Jabatan',
        'account_status' => 'Status akun',
        'membership_status' => 'Status keanggotaan',
        'employment_status' => 'Status kepegawaian',
        'hired_on' => 'Tanggal mulai bekerja',
        'account_name' => 'Nama akun',
        'display_name' => 'Nama di perusahaan ini',
        'display_name_hint' => 'Kosongkan untuk memakai nama akun: :name.',
        'edit' => 'Ubah data',
        'edit_intro' => 'Perubahan hanya berlaku di perusahaan ini. Nama akun, email, dan kata sandi dikelola oleh orang itu sendiri.',
        'edit_roles' => 'Ubah peran',
        'roles_intro' => 'Seseorang dapat memiliki beberapa peran. Perubahan langsung berlaku.',
        'admin_role_note' => 'Orang ini juga administrator perusahaan. Hanya super admin yang dapat memberi atau mencabut peran itu.',
        'admin_role_hint' => 'Peran administrator hanya dapat diberikan oleh super admin.',
        'permissions' => 'Yang dapat dilakukan',
        'no_permissions' => 'Tidak ada izin.',
        'inactive_permissions' => 'Izin ini tidak berlaku selama keanggotaan tidak aktif.',
        'history' => 'Riwayat keanggotaan',
        'updated' => 'Data anggota disimpan.',
        'roles_updated' => 'Peran :name disimpan.',
        'reactivate_confirm' => 'Aktifkan kembali keanggotaan :name? Orang ini langsung mendapat akses ke :company lagi.',
        'no_results' => 'Tidak ada anggota yang cocok dengan pencarian atau filter ini.',
    ],

    'errors' => [
        'role_required' => 'Pilih paling sedikit satu peran.',
        'platform_account' => 'Akun pengelola platform tidak dapat menjadi anggota perusahaan.',
        'duplicate' => 'Orang ini sudah menjadi anggota perusahaan.',
        'last_admin' => 'Perusahaan harus memiliki paling sedikit satu administrator aktif.',
        'admin_role_reserved' => 'Hanya super admin yang dapat memberi, mencabut, menangguhkan, atau mengaktifkan administrator perusahaan.',
        'own_roles' => 'Anda tidak dapat mengubah peran sendiri.',
        'position_department' => 'Jabatan ini milik departemen lain. Pilih departemennya terlebih dahulu.',
        'archive_with_members' => 'Masih ada :count anggota di sini. Pindahkan mereka terlebih dahulu.',
        'archive_with_positions' => 'Masih ada jabatan aktif di departemen ini. Arsipkan atau pindahkan jabatannya terlebih dahulu.',
        'restore_department_first' => 'Departemen jabatan ini diarsipkan. Pulihkan departemennya terlebih dahulu.',
    ],

    'employment_status' => [
        'PERMANENT' => 'Tetap',
        'CONTRACT' => 'Kontrak',
        'PROBATION' => 'Masa percobaan',
        'INTERNSHIP' => 'Magang',
        'EXTERNAL' => 'Eksternal',
    ],

    'catalog_status' => [
        'ACTIVE' => 'Aktif',
        'ARCHIVED' => 'Diarsipkan',
    ],

    'account_status' => [
        'ACTIVE' => 'Aktif',
        'LOCKED' => 'Terkunci',
    ],

    'permissions' => [
        'VIEW_OWN_MEMBERSHIP' => 'Melihat data keanggotaan sendiri',
        'VIEW_MEMBERS' => 'Melihat daftar anggota',
        'MANAGE_MEMBERS' => 'Mengubah, menangguhkan, dan mengaktifkan anggota',
        'INVITE_MEMBERS' => 'Mengundang anggota',
        'ASSIGN_ROLES' => 'Memberi peran pelatih dan karyawan',
        'MANAGE_DEPARTMENTS' => 'Mengelola departemen',
        'MANAGE_POSITIONS' => 'Mengelola jabatan',
        'VIEW_AUDIT_LOG' => 'Membaca catatan audit',
        'DECIDE_BREAK_GLASS' => 'Memutuskan permintaan akses darurat',
    ],

    'catalog' => [
        'name' => 'Nama',
        'code' => 'Kode',
        'code_hint' => 'Huruf, angka, tanda hubung, atau garis bawah. Unik di perusahaan ini.',
        'description' => 'Deskripsi',
        'status' => 'Status',
        'members' => 'Anggota',
    ],

    'departments' => [
        'title' => 'Departemen',
        'create' => 'Tambah departemen',
        'edit' => 'Ubah departemen',
        'search' => 'Cari nama atau kode',
        'empty' => 'Belum ada departemen',
        'no_results' => 'Tidak ada departemen yang cocok.',
        'archive' => 'Arsipkan',
        'archive_confirm' => 'Arsipkan :name? Departemen ini tidak dapat dipilih lagi, tetapi riwayatnya tetap ada.',
        'restore' => 'Pulihkan',
        'restore_confirm' => 'Pulihkan :name? Departemen ini dapat dipilih lagi.',
        'flash' => [
            'created' => 'Departemen :name telah dibuat.',
            'updated' => 'Departemen :name disimpan.',
            'archived' => 'Departemen :name diarsipkan.',
            'restored' => 'Departemen :name dipulihkan.',
        ],
        'intro' => 'Bagian organisasi tempat anggota bekerja.',
        'empty_hint' => 'Tambahkan departemen agar anggota dapat dikelompokkan dan disaring.',
    ],

    'positions' => [
        'title' => 'Jabatan',
        'create' => 'Tambah jabatan',
        'edit' => 'Ubah jabatan',
        'search' => 'Cari nama atau kode',
        'empty' => 'Belum ada jabatan',
        'no_results' => 'Tidak ada jabatan yang cocok.',
        'archive' => 'Arsipkan',
        'archive_confirm' => 'Arsipkan :name? Jabatan ini tidak dapat dipilih lagi, tetapi riwayatnya tetap ada.',
        'restore' => 'Pulihkan',
        'restore_confirm' => 'Pulihkan :name? Jabatan ini dapat dipilih lagi.',
        'flash' => [
            'created' => 'Jabatan :name telah dibuat.',
            'updated' => 'Jabatan :name disimpan.',
            'archived' => 'Jabatan :name diarsipkan.',
            'restored' => 'Jabatan :name dipulihkan.',
        ],
        'intro' => 'Jabatan yang dapat diberikan kepada anggota.',
        'empty_hint' => 'Tambahkan jabatan, lalu pilih jabatan itu pada data anggota.',
        'department_hint' => 'Jika diisi, jabatan ini hanya untuk anggota departemen tersebut.',
    ],

];
