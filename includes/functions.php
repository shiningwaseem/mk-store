<?php
declare(strict_types=1);
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(float|int|string $amount): string { return e(setting('currency', 'PKR')) . ' ' . number_format((float)$amount, 2); }
function setting(string $key, mixed $default = ''): mixed
{
    static $settings = null;
    if ($settings === null) { try { $settings = array_column(Database::all('SELECT setting_value, setting_key FROM settings'), 'setting_value', 'setting_key'); } catch (Throwable) { $settings = []; } }
    return $settings[$key] ?? $default;
}
function url(string $path = ''): string { return rtrim((string)($GLOBALS['config']['app']['url'] ?? ''), '/') . '/' . ltrim($path, '/'); }
function asset(string $path): string { return url('assets/' . ltrim($path, '/')); }
function redirect(string $path): never { header('Location: ' . url($path), true, 303); exit; }
function flash(string $key, ?string $value = null): ?string { if ($value !== null) { $_SESSION['_flash'][$key] = $value; return null; } $m = $_SESSION['_flash'][$key] ?? null; unset($_SESSION['_flash'][$key]); return $m; }
function slugify(string $value): string { $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value; $value = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $value) ?? '', '-')); return $value !== '' ? $value : bin2hex(random_bytes(4)); }
function json_response(array $data, int $status = 200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit; }
