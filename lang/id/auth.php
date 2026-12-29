<?php

return [

    'failed' => 'Email atau kata sandi salah.',
    'password' => 'Kata sandi salah.',
    'throttle' => 'Terlalu banyak percobaan. Coba lagi dalam :seconds detik.',

    'panel' => [
        'title' => 'Pelatihan yang jelas, untuk setiap perusahaan.',
        'text' => 'Satu akun untuk semua perusahaan tempat Anda bekerja. Data setiap perusahaan tetap terpisah.',
    ],

    'fields' => [
        'email' => 'Alamat email',
        'password' => 'Kata sandi',
        'new_password' => 'Kata sandi baru',
        'password_confirmation' => 'Ulangi kata sandi baru',
        'repeat_password' => 'Ulangi kata sandi',
        'password_hint' => 'Paling sedikit 12 karakter. Beberapa kata yang mudah Anda ingat lebih aman daripada satu kata yang rumit.',
        'code' => 'Kode 6 angka',
        'recovery_code' => 'Kode pemulihan',
        'show_password' => 'Tampilkan kata sandi',
        'hide_password' => 'Sembunyikan kata sandi',
    ],

    'login' => [
        'title' => 'Masuk',
        'intro' => 'Gunakan akun yang diberikan oleh administrator perusahaan Anda.',
        'submit' => 'Masuk',
        'forgot' => 'Lupa kata sandi?',
        'no_account' => 'Belum punya akun? Hubungi administrator perusahaan Anda.',
    ],

    'forgot' => [
        'title' => 'Lupa kata sandi',
        'intro' => 'Tulis alamat email Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.',
        'submit' => 'Kirim tautan',
        'back' => 'Kembali ke halaman masuk',
    ],

    'reset' => [
        'not_the_old_one' => 'Pilih kata sandi yang belum pernah dipakai untuk akun ini.',
        'title' => 'Buat kata sandi baru',
        'intro' => 'Setelah kata sandi diganti, Anda akan keluar dari semua perangkat.',
        'submit' => 'Simpan kata sandi',
        'request_new' => 'Minta tautan baru',
    ],

    'verify' => [
        'title' => 'Periksa email Anda',
        'intro' => 'Buka tautan yang kami kirim ke :email untuk memastikan alamat ini milik Anda.',
        'help' => 'Belum menerima email? Periksa folder spam atau minta tautan baru.',
        'submit' => 'Kirim ulang tautan',
        'sent' => 'Tautan baru telah dikirim. Tautan berlaku selama 60 menit.',
    ],

    'confirm' => [
        'title' => 'Konfirmasi kata sandi',
        'intro' => 'Tulis kata sandi Anda sekali lagi sebelum membuka pengaturan keamanan.',
        'submit' => 'Konfirmasi',
    ],

    'challenge' => [
        'title' => 'Verifikasi dua langkah',
        'intro' => 'Buka aplikasi autentikator Anda, lalu tulis kode yang ditampilkan.',
        'submit' => 'Verifikasi',
        'use_recovery' => 'Gunakan kode pemulihan',
        'invalid' => 'Kode salah atau sudah tidak berlaku. Tunggu kode berikutnya, lalu coba lagi.',
        'back' => 'Kembali ke halaman masuk',
    ],

    'recovery' => [
        'title' => 'Masuk dengan kode pemulihan',
        'intro' => 'Tulis salah satu kode pemulihan yang Anda simpan. Setiap kode hanya dapat dipakai sekali.',
        'submit' => 'Masuk',
        'use_code' => 'Gunakan kode dari aplikasi',
        'invalid' => 'Kode pemulihan salah atau sudah pernah dipakai.',
    ],

    'expired' => [
        'title' => 'Sesi Anda telah berakhir',
        'intro' => 'Demi keamanan, Anda dikeluarkan setelah beberapa waktu tanpa aktivitas. Masuk lagi untuk melanjutkan.',
        'submit' => 'Masuk lagi',
    ],

    'logout' => 'Keluar',

];
