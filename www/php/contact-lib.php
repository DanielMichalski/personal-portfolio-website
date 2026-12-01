<?php

const FIELD_LIMITS = ['name' => 50, 'email' => 100, 'subject' => 70, 'message' => 1000];
const RECAPTCHA_VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';
const RECAPTCHA_ACTION = 'contact';
const RECAPTCHA_MIN_SCORE = 0.5;
const HONEYPOT_FIELD = 'hp_field';

function readField(array $post, string $key): string
{
    $value = isset($post[$key]) && is_string($post[$key]) ? $post[$key] : '';

    return trim(str_replace(["\r\n", "\r"], "\n", $value));
}

/** Removes line breaks and other control characters, so a value is safe inside a mail header. */
function singleLine(string $value): string
{
    return trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value));
}

function readContactFields(array $post): array
{
    return [
        'name' => singleLine(readField($post, 'name')),
        'email' => singleLine(readField($post, 'email')),
        'subject' => singleLine(readField($post, 'subject')),
        'message' => readField($post, 'message'),
    ];
}

/** Returns an error message, or null when the fields are valid. */
function validateContactFields(array $fields): ?string
{
    foreach (FIELD_LIMITS as $key => $limit) {
        if (!mb_check_encoding($fields[$key], 'UTF-8')) {
            return 'The form contains invalid characters.';
        }
        if (mb_strlen($fields[$key], 'UTF-8') > $limit) {
            return "The $key is too long (maximum $limit characters).";
        }
    }

    if ($fields['name'] === '') {
        return 'Please enter your name.';
    }
    if (filter_var($fields['email'], FILTER_VALIDATE_EMAIL) === false) {
        return 'Please enter a valid email address.';
    }
    if ($fields['message'] === '') {
        return 'Please enter your message.';
    }

    return null;
}

/** Calls Google. Returns the decoded response, or null when Google cannot be reached. */
function verifyRecaptcha(string $token, string $secret): ?array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query(['secret' => $secret, 'response' => $token], '', '&'),
            'timeout' => 10,
        ],
    ]);
    $response = file_get_contents(RECAPTCHA_VERIFY_URL, false, $context);
    if ($response === false) {
        return null;
    }
    $decoded = json_decode($response, true);

    return is_array($decoded) ? $decoded : null;
}

function isHumanCaptchaResult(array $result, array $allowedHostnames): bool
{
    return ($result['success'] ?? false) === true
        && ($result['action'] ?? '') === RECAPTCHA_ACTION
        && ($result['score'] ?? 0) >= RECAPTCHA_MIN_SCORE
        && in_array($result['hostname'] ?? '', $allowedHostnames, true);
}

/**
 * The From address is always our own domain, so that SPF and DMARC checks pass.
 * The visitor's address goes to Reply-To only.
 */
function buildMail(array $fields, array $config): array
{
    mb_internal_encoding('UTF-8');

    $subject = $fields['subject'] !== '' ? $fields['subject'] : '(no subject)';
    $body = "Message from: {$fields['name']} <{$fields['email']}>\n\n{$fields['message']}";

    $headers = [
        "From: Personal website <{$config['mail_from']}>",
        "Reply-To: {$fields['email']}",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        'Content-Transfer-Encoding: quoted-printable',
    ];

    return [
        'to' => $config['mail_recipient'],
        'subject' => mb_encode_mimeheader("Personal website message: $subject", 'UTF-8', 'B', "\r\n"),
        'body' => quoted_printable_encode(str_replace("\n", "\r\n", $body)),
        'headers' => implode("\r\n", $headers),
    ];
}

function isCompleteConfig($config): bool
{
    return is_array($config)
        && !empty($config['recaptcha_secret'])
        && !empty($config['mail_recipient'])
        && !empty($config['mail_from'])
        && !empty($config['allowed_hostnames'])
        && is_array($config['allowed_hostnames']);
}

/**
 * @param callable $verify fn(string $token, string $secret): ?array
 * @param callable $send   fn(string $to, string $subject, string $body, string $headers): bool
 * @return array{0: int, 1: string} HTTP status and a message for the visitor
 */
function handleContactRequest(array $post, array $config, callable $verify, callable $send): array
{
    if (readField($post, HONEYPOT_FIELD) !== '') {
        return [400, 'Your message could not be sent.'];
    }

    $fields = readContactFields($post);
    $error = validateContactFields($fields);
    if ($error !== null) {
        return [422, $error];
    }

    $token = readField($post, 'token');
    if ($token === '') {
        return [400, 'Captcha verification failed. Please try again.'];
    }

    $result = $verify($token, $config['recaptcha_secret']);
    if ($result === null) {
        return [502, 'Captcha verification is unavailable. Please try again later.'];
    }
    if (!isHumanCaptchaResult($result, $config['allowed_hostnames'])) {
        return [400, 'Captcha verification failed. Please try again.'];
    }

    $mail = buildMail($fields, $config);
    if (!$send($mail['to'], $mail['subject'], $mail['body'], $mail['headers'])) {
        return [500, 'Your message could not be sent. Please try again later.'];
    }

    return [200, 'Thank you, your message has been sent.'];
}
