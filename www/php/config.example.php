<?php

// Copy this file to config.php and fill in the values. config.php must never be committed.
// In production it is generated from GitHub Actions secrets (.github/scripts/write-config.php).
return [
    'recaptcha_secret' => 'your-recaptcha-v3-secret-key',
    'mail_recipient' => 'you@example.com',
    'mail_from' => 'noreply@danielmichalski.com',
    'allowed_hostnames' => ['danielmichalski.com', 'www.danielmichalski.com', 'localhost'],
];
