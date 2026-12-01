<?php

namespace Xmke\Xnova\Common;

use Xmke\Xnova\Core\Database;

final class Authentication
{
    public const REMEMBER_COOKIE = 'xnovia_remember';
    public const REMEMBER_LIFETIME = 2592000;

    public static function hash(#[\SensitiveParameter] string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID);
    }

    public static function verify(#[\SensitiveParameter] string $password, string $hash): bool
    {
        if (preg_match('/^[a-f0-9]{32}$/D', $hash)) {
            return hash_equals($hash, md5($password));
        }
        return password_verify($password, $hash);
    }

    public static function startSession(array $user): void
    {
        session_regenerate_id(true);
        // A signed-in session starts its own lifetime (Security\Session).
        $_SESSION['started_at'] = $_SESSION['last_seen'] = time();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['password_version'] = hash('sha256', $user['password']);
        unset($_SESSION['csrf_token']);
    }

    public static function newToken(array $user, string $purpose, int $seconds): string
    {
        $token = bin2hex(random_bytes(32));
        $version = $user['password'];
        if ($purpose === 'email' || $purpose === 'reset') {
            $version .= "\0" . ($purpose === 'email' ? $user['email'] : $user['verified_email']);
        }
        $values = [hash('sha256', $token), hash('sha256', $version), time() + $seconds];
        Database::query(
            'INSERT INTO {{table}} (user_id, purpose, token_hash, password_version, expires_at)
             VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE token_hash = ?, password_version = ?, expires_at = ?',
            'auth_tokens', [$user['id'], $purpose, ...$values, ...$values]
        );
        return $token;
    }

    public static function validToken(#[\SensitiveParameter] mixed $token): bool
    {
        return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) === 1;
    }

    public static function allowLoginAttempt(string $username, string $address): bool
    {
        return \Xmke\Xnova\Security\RateLimit::hit([
            'account:' . mb_strtolower($username, 'UTF-8') => 15,
            'address:' . $address => 100,
        ]);
    }

    public static function mailCode(string $address, string $subject, string $instructions, #[\SensitiveParameter] string $code): bool
    {
        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $headers = ['Content-Type' => 'text/plain; charset=UTF-8'];
        $sender = getenv('XNOVA_MAIL_FROM');
        if (filter_var($sender, FILTER_VALIDATE_EMAIL)) {
            $headers['From'] = $sender;
        }
        return mail($address, $subject, $instructions . "\n\n" . $code, $headers);
    }

    public static function removeToken(string $purpose, #[\SensitiveParameter] string $token): void
    {
        Database::query('DELETE FROM {{table}} WHERE purpose = ? AND token_hash = ?', 'auth_tokens', [$purpose, hash('sha256', $token)]);
    }

    public static function setRememberCookie(#[\SensitiveParameter] string $token, int $expiry): void
    {
        $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/login.php'));
        setcookie(self::REMEMBER_COOKIE, $token, [
            'expires' => $expiry,
            'path' => rtrim($directory, '/') . '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
