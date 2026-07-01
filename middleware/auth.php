<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

/**
 * Middleware simple para páginas privadas.
 * Si no hay sesión activa, redirige al inicio de sesión.
 */
if (!login_from_remember_cookie() || !current_user_is_admin()) {
    header('Location: login.php');
    exit;
}
