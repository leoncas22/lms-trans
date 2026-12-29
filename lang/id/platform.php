<?php

return [

    'name' => 'Pengelolaan platform',

    'navigation' => [
        'home' => 'Ringkasan',
        'accounts' => 'Status akun',
        'break_glass' => 'Akses darurat',
    ],

    'home' => [
        'title' => 'Ringkasan platform',
        'intro' => 'Anda tidak memiliki akses ke data perusahaan. Ajukan akses darurat jika benar-benar diperlukan.',
        'companies' => 'Perusahaan aktif',
        'accounts' => 'Akun aktif',
    ],

    'accounts' => [
        'title' => 'Status akun',
        'intro' => 'Kunci akun jika kata sandinya mungkin diketahui orang lain. Akun yang terkunci tidak dapat masuk ke perusahaan mana pun.',
        'find' => 'Cari akun',
        'not_found' => 'Tidak ada akun dengan alamat email ini.',
        'active' => 'Aktif',
        'is_locked' => 'Terkunci',
        'last_login' => 'Terakhir masuk',
        'lock' => 'Kunci akun',
        'lock_confirm' => 'Kunci akun :name? Orang ini langsung keluar dari semua perangkat dan tidak dapat masuk ke perusahaan mana pun.',
        'unlock' => 'Buka kunci akun',
        'locked' => 'Akun telah dikunci dan semua sesinya diakhiri.',
        'unlocked' => 'Akun dapat digunakan lagi.',
        'own_account' => 'Anda tidak dapat mengunci akun sendiri.',
    ],

    'create_admin' => [
        'intro' => 'Buat akun pengelola platform (super admin). Kata sandi tidak tampil saat diketik.',
        'name' => 'Nama lengkap',
        'email' => 'Alamat email',
        'password' => 'Kata sandi (paling sedikit 12 karakter)',
        'password_confirmation' => 'Ulangi kata sandi',
        'done' => 'Akun telah dibuat. Masuk melalui browser, lalu aktifkan verifikasi dua langkah.',
    ],

    'break_glass' => [
        'title' => 'Akses darurat',
        'intro' => 'Akses sementara untuk membaca data satu perusahaan. Setiap langkah dicatat dan dapat dilihat oleh perusahaan.',
        'company_intro' => 'Pengelola platform tidak dapat melihat data Anda tanpa akses darurat. Di sini Anda melihat siapa yang meminta akses, kapan, dan mengapa.',
        'empty' => 'Belum ada permintaan akses.',
        'new' => 'Ajukan akses',
        'read_only' => 'Hanya baca',
        'emergency' => 'Insiden keamanan',
        'open' => 'Lihat detail',
        'refused' => 'Akses ini tidak aktif atau tidak mencakup bagian data tersebut.',

        'categories' => [
            'SUPPORT' => 'Permintaan bantuan',
            'SECURITY_INCIDENT' => 'Insiden keamanan',
            'LEGAL' => 'Kewajiban hukum',
            'DATA_INVESTIGATION' => 'Pemeriksaan data',
        ],

        'areas' => [
            'PEOPLE' => 'Anggota',
            'AUDIT' => 'Catatan audit',
        ],

        'states' => [
            'REQUESTED' => 'Menunggu persetujuan',
            'APPROVED' => 'Disetujui, belum dimulai',
            'REJECTED' => 'Ditolak',
            'LAPSED' => 'Tidak digunakan',
            'ACTIVE' => 'Sedang berlangsung',
            'EXPIRED' => 'Waktu habis',
            'REVOKED' => 'Dicabut',
            'ENDED' => 'Selesai',
        ],

        'fields' => [
            'company' => 'Perusahaan',
            'company_placeholder' => 'Pilih perusahaan',
            'requester' => 'Diminta oleh',
            'category' => 'Alasan',
            'reason' => 'Penjelasan',
            'reason_hint' => 'Perusahaan akan membaca penjelasan ini. Tulis paling sedikit 20 karakter.',
            'reference' => 'Nomor tiket',
            'areas' => 'Bagian data',
            'duration' => 'Durasi dalam menit',
            'duration_hint' => 'Paling lama 60 menit, atau 30 menit untuk insiden keamanan. Tidak dapat diperpanjang.',
            'emergency' => 'Insiden keamanan yang tidak dapat menunggu',
            'emergency_hint' => 'Akses langsung dimulai tanpa persetujuan. Administrator perusahaan segera diberi tahu dan akses ini harus ditinjau setelahnya.',
            'requested_at' => 'Diminta',
            'expires_at' => 'Berakhir',
            'ended_at' => 'Diakhiri',
            'review' => 'Tinjauan',
            'review_note' => 'Catatan tinjauan',
            'status' => 'Status',
        ],

        'confirm_identity' => 'Konfirmasi identitas Anda',
        'code_label' => 'Kode dari aplikasi autentikator atau kode pemulihan',

        'actions' => [
            'submit' => 'Kirim permintaan',
            'approve' => 'Setujui',
            'reject' => 'Tolak',
            'start' => 'Mulai akses',
            'end' => 'Akhiri akses',
            'revoke' => 'Cabut akses',
            'review' => 'Simpan tinjauan',
        ],

        'waiting_for_company' => 'Menunggu keputusan administrator perusahaan. Permintaan yang tidak dijawab gugur setelah 24 jam.',
        'waiting_for_colleague' => 'Perusahaan ini tidak memiliki administrator aktif. Super admin lain harus memutuskan.',
        'needs_review' => 'Akses insiden ini belum ditinjau.',
        'banner' => 'Anda membaca data :company. Akses berakhir pukul :time.',

        'flash' => [
            'requested' => 'Permintaan dikirim ke perusahaan.',
            'started' => 'Akses telah dimulai. Perusahaan sudah diberi tahu.',
            'approved' => 'Permintaan disetujui.',
            'rejected' => 'Permintaan ditolak.',
            'ended' => 'Akses telah diakhiri.',
            'revoked' => 'Akses telah dicabut.',
            'reviewed' => 'Tinjauan disimpan.',
        ],

        'errors' => [
            'emergency_category' => 'Akses tanpa persetujuan hanya untuk insiden keamanan. Pilih alasan "Insiden keamanan" atau hapus tanda ini.',
            'emergency_duration' => 'Akses insiden keamanan paling lama 30 menit.',
            'emergency_unreviewed' => 'Akses insiden sebelumnya untuk perusahaan ini belum ditinjau. Ajukan permintaan biasa.',
        ],
    ],

    'audit' => [
        'time' => 'Waktu',
        'event' => 'Kejadian',
        'actor' => 'Oleh',
        'system' => 'Sistem',
        'empty' => 'Belum ada catatan.',
    ],

];
