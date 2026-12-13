<?php
/**
 * Flash Notification & Format Helper
 */

declare(strict_types=1);

function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type' => $type, // success | error | warning | info
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function fmt_num(float $value, int $decimals = 4): string
{
    return number_format($value, $decimals, ',', '.');
}

function fmt_pct(float $value, int $decimals = 2): string
{
    return number_format($value * 100, $decimals, ',', '.') . '%';
}

function fmt_score(float $value, string $skala): string
{
    if (str_contains($skala, '4')) {
        return number_format($value, 2, ',', '.');
    }
    return number_format($value, 2, ',', '.');
}
