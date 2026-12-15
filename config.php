<?php
// config.php

define('TELEGRAM_BOT_TOKEN', '8613011178:AAGz9GRk8alMNxmyx1Yvj2Ff0GjBHlQ4zdI');
define('TELEGRAM_CHAT_ID', '8051121194');
define('EVENT_LOG_FILE', __DIR__ . '/events.log');
define('TELEGRAM_QUEUE_FILE', __DIR__ . '/telegram_queue.jsonl');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function getTrackingSessionId(): string {
    if (empty($_SESSION['track_sid'])) {
        $_SESSION['track_sid'] = substr(bin2hex(random_bytes(8)), 0, 12);
    }
    if (empty($_SESSION['step_count'])) {
        $_SESSION['step_count'] = 0;
    }
    return $_SESSION['track_sid'];
}

function nextSessionStepNumber(): int {
    getTrackingSessionId();
    $_SESSION['step_count'] = (int)$_SESSION['step_count'] + 1;
    return $_SESSION['step_count'];
}

function getClientContext(): array {
    return [
        'ip'         => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
    ];
}

function esc(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function writeEventLog(array $record): bool {
    $line = json_encode($record, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    if ($line === false) {
        return false;
    }

    $result = file_put_contents(EVENT_LOG_FILE, $line, FILE_APPEND | LOCK_EX);
    if ($result === false) {
        error_log("Failed to write to event log: " . EVENT_LOG_FILE);
        return false;
    }

    return true;
}

function queueTelegramMessage(string $message): bool {
    $entry = json_encode([
        'queued_at' => date('c'),
        'message'   => $message,
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;

    return file_put_contents(TELEGRAM_QUEUE_FILE, $entry, FILE_APPEND | LOCK_EX) !== false;
}

function sendToTelegram(string $message): bool {
    if (TELEGRAM_BOT_TOKEN === 'YOUR_BOT_TOKEN_HERE' || TELEGRAM_CHAT_ID === 'YOUR_CHAT_ID_HERE') {
        return false;
    }

    $url = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOKEN . "/sendMessage";

    $postFields = [
        'chat_id'    => TELEGRAM_CHAT_ID,
        'text'       => $message,
        'parse_mode' => 'HTML',
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error || $response === false) {
        error_log("Telegram cURL Error: " . $error);
        return false;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) && !empty($decoded['ok']);
}
