<?php

// Builds www/php/config.php from environment variables during deployment.
$required = ['RECAPTCHA_SECRET', 'MAIL_RECIPIENT'];
foreach ($required as $name) {
    if (!getenv($name)) {
        fwrite(STDERR, "Missing GitHub Actions secret: $name\n");
        exit(1);
    }
}

$config = [
    'recaptcha_secret' => getenv('RECAPTCHA_SECRET'),
    'mail_recipient' => getenv('MAIL_RECIPIENT'),
    'mail_from' => 'noreply@danielmichalski.com',
    'allowed_hostnames' => ['danielmichalski.com', 'www.danielmichalski.com'],
];

$target = __DIR__ . '/../../www/php/config.php';
if (file_put_contents($target, "<?php\n\nreturn " . var_export($config, true) . ";\n") === false) {
    fwrite(STDERR, "Could not write $target\n");
    exit(1);
}
