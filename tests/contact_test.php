<?php

// Run with: php tests/contact_test.php
require __DIR__ . '/../www/php/contact-lib.php';

$failures = 0;
function check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'ok   ' : 'FAIL ') . $name . "\n";
    $failures += $condition ? 0 : 1;
}

$config = [
    'recaptcha_secret' => 'test-secret',
    'mail_recipient' => 'owner@example.com',
    'mail_from' => 'noreply@example.com',
    'allowed_hostnames' => ['example.com'],
];
$valid = ['name' => 'Jan', 'email' => 'jan@example.org', 'subject' => 'Hi', 'message' => 'Hello', 'token' => 't'];
$human = ['success' => true, 'action' => 'contact', 'score' => 0.9, 'hostname' => 'example.com'];

function run(array $post, array $config, ?array $captcha, bool $sendResult = true): array
{
    $sent = null;
    $response = handleContactRequest(
        $post,
        $config,
        function () use ($captcha) {
            return $captcha;
        },
        function ($to, $subject, $body, $headers) use (&$sent, $sendResult) {
            $sent = compact('to', 'subject', 'body', 'headers');
            return $sendResult;
        }
    );

    return [$response[0], $sent];
}

[$status, $sent] = run($valid, $config, $human);
check('valid message is sent', $status === 200 && $sent['to'] === 'owner@example.com');
check('From uses own domain', strpos($sent['headers'], 'From: Personal website <noreply@example.com>') !== false);
check('visitor is Reply-To', strpos($sent['headers'], 'Reply-To: jan@example.org') !== false);

[$status, $sent] = run(['name' => "Eve\r\nBcc: x@evil.test"] + $valid, $config, $human);
check('name cannot inject headers', $status === 200 && strpos($sent['headers'], 'Bcc') === false);

[$status, $sent] = run(['subject' => "Hi\r\nBcc: x@evil.test"] + $valid, $config, $human);
check('subject cannot inject headers', preg_match('/^Bcc:/mi', $sent['subject']) === 0);

[$status, $sent] = run(['email' => "jan@example.org\r\nBcc: x@evil.test"] + $valid, $config, $human);
check('email with line break is rejected', $status === 422 && $sent === null);

[, $sent] = run(['message' => "Zażółć = gęślą\njaźń"] + $valid, $config, $human);
check('body survives quoted-printable', strpos(quoted_printable_decode($sent['body']), "Zażółć = gęślą\r\njaźń") !== false);

foreach (['name', 'email', 'message'] as $required) {
    check("empty $required is rejected", run([$required => ''] + $valid, $config, $human)[0] === 422);
}
check('array value is rejected', run(['name' => ['x']] + $valid, $config, $human)[0] === 422);
check('too long message is rejected', run(['message' => str_repeat('a', 1001)] + $valid, $config, $human)[0] === 422);
check('1000 Polish letters are accepted', run(['message' => str_repeat('ż', 1000)] + $valid, $config, $human)[0] === 200);
check('honeypot blocks sending', run(['hp_field' => 'spam'] + $valid, $config, $human)[1] === null);
check('missing token is rejected', run(['token' => ''] + $valid, $config, $human)[0] === 400);
check('captcha outage is reported', run($valid, $config, null)[0] === 502);
check('low score is rejected', run($valid, $config, ['score' => 0.1] + $human)[0] === 400);
check('wrong action is rejected', run($valid, $config, ['action' => 'login'] + $human)[0] === 400);
check('wrong hostname is rejected', run($valid, $config, ['hostname' => 'evil.test'] + $human)[0] === 400);
check('failed response without score is rejected', run($valid, $config, ['success' => false])[0] === 400);
check('mail failure is reported', run($valid, $config, $human, false)[0] === 500);
check('incomplete config is detected', !isCompleteConfig(['recaptcha_secret' => 'x']) && isCompleteConfig($config));

exit($failures === 0 ? 0 : 1);
