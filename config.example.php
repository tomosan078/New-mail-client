<?php
return [
    'app_name' => 'CoreMail Studio',
    'timezone' => 'Asia/Tokyo',
    'session_name' => 'coremail_session',
    // 本番では `php -r "echo bin2hex(random_bytes(32));"` の出力に必ず変更してください。
    'app_key' => 'change-this-to-a-random-64-character-secret-before-production',
    'data_file' => __DIR__ . '/data/app.json',
    'directadmin' => [
        'url' => 'https://example.com:2222',
        'username' => 'your-directadmin-user',
        'password' => 'your-login-key',
        'domain' => 'example.com',
        'enabled' => false,
    ],
    'mail' => [
        'imap_host' => 'mail.example.com',
        'imap_port' => 993,
        'imap_flags' => '/imap/ssl',
        'smtp_host' => 'mail.example.com',
        'smtp_port' => 465,
        'smtp_encryption' => 'ssl',
    ],
];
