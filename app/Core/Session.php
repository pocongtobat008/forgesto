<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Thin wrapper around the PHP session superglobal with dot-free keys and
 * flash/old-input support.
 */
class Session
{
    public static function start(string $name = 'PHPSESSID'): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (PHP_SAPI !== 'cli') {
            // Production session hardening. The public service is HTTPS-only.
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', '1');
            ini_set('session.cookie_samesite', 'Lax');
            ini_set('session.sid_length', '48');
            ini_set('session.sid_bits_per_character', '6');

            session_name($name);
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function forget(string ...$keys): void
    {
        foreach ($keys as $key) {
            unset($_SESSION[$key]);
        }
    }

    public static function flush(): void
    {
        $_SESSION = [];
    }

    /**
     * Preserve the submitted input + validation errors for the next request.
     */
    public static function flashInput(array $input, array $errors = []): void
    {
        unset($input['_token'], $input['password'], $input['password_confirmation']);
        self::put('_old', $input);
        self::put('_errors', $errors);
    }

    public static function clearOldInput(): void
    {
        self::forget('_old', '_errors');
    }
}
