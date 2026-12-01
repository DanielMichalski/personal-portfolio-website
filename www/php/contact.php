<?php

// Warnings go to the server log only: printed into the response they would break the JSON.
ini_set('display_errors', '0');

require __DIR__ . '/contact-lib.php';

function respond(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $status === 200, 'message' => $message]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, 'Method not allowed.');
    exit;
}

// config.php is not in the repository. See config.example.php.
$configFile = __DIR__ . '/config.php';
$config = is_file($configFile) ? require $configFile : null;

if (!isCompleteConfig($config)) {
    error_log('Contact form: php/config.php is missing or incomplete.');
    respond(500, 'The contact form is not configured. Please use email instead.');
    exit;
}

[$status, $message] = handleContactRequest($_POST, $config, 'verifyRecaptcha', 'mail');
respond($status, $message);
