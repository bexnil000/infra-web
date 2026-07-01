<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/session.php';

const REMEMBER_COOKIE = 'infra_web_remember';
const REMEMBER_DAYS = 30;

function remember_user(int $userId): void
{
    $selector = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));

    supabase_insert('remember_tokens', [
        'user_id' => $userId,
        'selector' => $selector,
        'token_hash' => hash('sha256', $validator),
        'expires_at' => (new DateTimeImmutable('+' . REMEMBER_DAYS . ' days'))->format(DateTimeInterface::ATOM),
    ]);

    setcookie(REMEMBER_COOKIE, $selector . ':' . $validator, [
        'expires' => time() + (REMEMBER_DAYS * 24 * 60 * 60),
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function login_from_remember_cookie(): bool
{
    if (is_authenticated() || empty($_COOKIE[REMEMBER_COOKIE])) {
        return is_authenticated();
    }

    $parts = explode(':', $_COOKIE[REMEMBER_COOKIE], 2);
    if (count($parts) !== 2) {
        forget_remembered_user();
        return false;
    }

    [$selector, $validator] = $parts;
    $token = supabase_select_one('remember_tokens', ['selector' => $selector]);

    if (!$token) {
        forget_remembered_user();
        return false;
    }

    $user = supabase_select_one(
        'users',
        ['id' => (string) $token['user_id']],
        'id,first_name,last_name,email,correo_verificado,is_admin'
    );

    $isExpired = strtotime($token['expires_at']) < time();
    $isValidToken = hash_equals($token['token_hash'], hash('sha256', $validator));
    $isVerified = $user && ($user['correo_verificado'] === true || (int) $user['correo_verificado'] === 1);
    $isAdmin = $user && ($user['is_admin'] === true || (int) $user['is_admin'] === 1);

    if ($isExpired || !$isValidToken || !$isVerified || !$isAdmin) {
        delete_remember_token($selector);
        forget_remembered_user();
        return false;
    }

    login_user($user);
    delete_remember_token($selector);
    remember_user((int) $user['id']);

    return true;
}

function delete_remember_token(string $selector): void
{
    supabase_delete('remember_tokens', ['selector' => $selector]);
}

function forget_remembered_user(): void
{
    if (!empty($_COOKIE[REMEMBER_COOKIE])) {
        $parts = explode(':', $_COOKIE[REMEMBER_COOKIE], 2);
        if (count($parts) === 2) {
            delete_remember_token($parts[0]);
        }
    }

    setcookie(REMEMBER_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
