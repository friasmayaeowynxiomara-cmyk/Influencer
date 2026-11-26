<?php
/**
 * config/auth.php
 * Helpers de sesión y autenticación compartidos por login.php y admin.php
 */

declare(strict_types=1);

/** Inicia sesión con configuración segura (una sola vez por request) */
function sessionStart(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false,   // true en producción con HTTPS
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

/** Devuelve true si el usuario está autenticado */
function isLoggedIn(): bool
{
    sessionStart();
    return !empty($_SESSION['admin_id']);
}

/**
 * Exige autenticación; redirige al login si no hay sesión.
 * Llámalo al inicio de cada página protegida.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Regenera el ID de sesión (usar tras login exitoso para prevenir
 * session fixation).
 */
function regenerateSession(): void
{
    session_regenerate_id(true);
}

/** Destruye la sesión de forma segura */
function destroySession(): void
{
    sessionStart();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']
        );
    }
    session_destroy();
}
