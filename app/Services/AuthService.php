<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;

/** Authentication, password policy and login rate limiting. */
final class AuthService
{
    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public static function hash(string $password): string
    {
        return defined('PASSWORD_ARGON2ID')
            ? password_hash($password, PASSWORD_ARGON2ID)
            : password_hash($password, PASSWORD_DEFAULT);
    }

    /** @return string|int|null */
    public static function algo()
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    /** Returns an error message or null when acceptable. */
    public static function passwordProblem(string $p): ?string
    {
        if (strlen($p) < 10) {
            return 'Password must be at least 10 characters.';
        }
        if (strlen($p) > 128) {
            return 'Password must be at most 128 characters.';
        }
        if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            return 'Password must contain at least one letter and one digit.';
        }
        return null;
    }

    /** Human-friendly random temporary password (no ambiguous characters). */
    public static function temporaryPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < 12; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return substr($out, 0, 4) . '-' . substr($out, 4, 4) . '-' . substr($out, 8, 4) . random_int(0, 9);
    }

    public function loadUser(int $uid): ?array
    {
        return $this->app->db->one(
            'SELECT u.user_id, u.username, u.role, u.first_name, u.last_name, u.must_change_password,
                    l.learner_id, l.lrn
               FROM users u LEFT JOIN learners l ON l.user_id = u.user_id
              WHERE u.user_id = ? AND u.is_active = 1',
            [$uid]
        );
    }

    public function isThrottled(string $identifier, string $ip): bool
    {
        $c = $this->app->config['login'];
        $since = gmdate('Y-m-d H:i:s', time() - $c['window_minutes'] * 60);
        $byId = (int) $this->app->db->value(
            'SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at >= ?',
            [$identifier, $since]
        );
        $byIp = (int) $this->app->db->value(
            'SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at >= ?',
            [$ip, $since]
        );
        return $byId >= $c['max_attempts'] || $byIp >= $c['max_attempts'] * 4;
    }

    /**
     * Verifies credentials. Learners sign in with their 12-digit LRN; staff with a username.
     * @return array{status:string,user?:array}  status: ok | invalid | throttled
     */
    public function attempt(string $identifier, string $password, string $ip): array
    {
        $identifier = mb_substr(strtolower(trim($identifier)), 0, 64);
        if ($identifier === '' || $password === '') {
            return ['status' => 'invalid'];
        }
        if ($this->isThrottled($identifier, $ip)) {
            return ['status' => 'throttled'];
        }

        if (preg_match('/^\d{12}$/', $identifier)) {
            $row = $this->app->db->one(
                'SELECT u.user_id, u.password_hash FROM learners l JOIN users u ON u.user_id = l.user_id
                  WHERE l.lrn = ? AND u.role = "learner" AND u.is_active = 1',
                [$identifier]
            );
        } else {
            $row = $this->app->db->one(
                'SELECT user_id, password_hash FROM users WHERE username = ? AND role <> "learner" AND is_active = 1',
                [$identifier]
            );
        }

        // Constant-ish time: verify against a dummy hash when the account is unknown.
        $hash = $row['password_hash'] ?? self::hash(bin2hex(random_bytes(8)));
        $valid = password_verify($password, $hash) && $row !== null;

        if (!$valid) {
            $this->app->db->exec(
                'INSERT INTO login_attempts (identifier, ip_address, attempted_at) VALUES (?, ?, UTC_TIMESTAMP())',
                [$identifier, $ip]
            );
            return ['status' => 'invalid'];
        }

        $uid = (int) $row['user_id'];
        if (password_needs_rehash($row['password_hash'], self::algo())) {
            $this->app->db->exec('UPDATE users SET password_hash = ? WHERE user_id = ?', [self::hash($password), $uid]);
        }
        $this->app->db->exec('DELETE FROM login_attempts WHERE identifier = ?', [$identifier]);
        $this->app->db->exec('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE user_id = ?', [$uid]);
        return ['status' => 'ok', 'user' => $this->loadUser($uid)];
    }

    /** @return array<string,string> field errors (empty on success) */
    public function changePassword(int $uid, string $current, string $new, string $confirm): array
    {
        $hash = (string) $this->app->db->value('SELECT password_hash FROM users WHERE user_id = ?', [$uid]);
        $errors = [];
        if (!password_verify($current, $hash)) {
            $errors['current_password'] = 'Current password is incorrect.';
        }
        if ($p = self::passwordProblem($new)) {
            $errors['new_password'] = $p;
        } elseif (password_verify($new, $hash)) {
            $errors['new_password'] = 'New password must be different from the current password.';
        }
        if (!hash_equals($new, $confirm)) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }
        if ($errors) {
            return $errors;
        }
        $this->app->db->exec(
            'UPDATE users SET password_hash = ?, must_change_password = 0 WHERE user_id = ?',
            [self::hash($new), $uid]
        );
        (new AuditService($this->app))->log($uid, 'user.password_change', 'user', $uid, null, null);
        return [];
    }
}
