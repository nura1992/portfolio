<?php
/**
 * Authentication, authorization and login rate limiting.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

final class Auth
{
    private Database $db;
    private Security $security;
    private Session $session;
    private Request $request;

    /** @var array<string, mixed> */
    private array $config;

    private ?array $user = null;
    private bool $resolved = false;

    /** @var array<int, string>|null */
    private ?array $permissions = null;

    public function __construct(Database $db, Security $security, Session $session, Request $request, array $config)
    {
        $this->db = $db;
        $this->security = $security;
        $this->session = $session;
        $this->request = $request;
        $this->config = $config;
    }

    // -------------------------------------------------------------------
    // Attempts
    // -------------------------------------------------------------------

    /**
     * Attempt to log in. Returns the user on success, an error string otherwise.
     *
     * @return array<string, mixed>|string
     */
    public function attempt(string $email, string $password, bool $remember = false): array|string
    {
        $email = strtolower(trim($email));

        if ($limiterError = $this->checkRateLimit($email)) {
            return $limiterError;
        }

        $user = $this->db->first(
            'SELECT * FROM users WHERE email = ? LIMIT 1',
            [$email]
        );

        if ($user === null) {
            $this->recordAttempt($email, false);
            return 'These credentials do not match our records.';
        }

        if ((int) $user['is_active'] !== 1) {
            $this->recordAttempt($email, false);
            return 'This account has been deactivated. Please contact the administrator.';
        }

        if (!empty($user['locked_until']) && strtotime((string) $user['locked_until']) > time()) {
            return 'This account is temporarily locked. Try again later.';
        }

        if (!$this->security->verifyPassword($password, (string) $user['password_hash'])) {
            $this->recordAttempt($email, false);
            $this->registerFailedLogin($user);
            return 'These credentials do not match our records.';
        }

        // Upgrade hash if algorithm/cost changed
        if ($this->security->needsRehash((string) $user['password_hash'])) {
            $this->db->update('users', ['password_hash' => $this->security->hashPassword($password)], 'id = ?', [(int) $user['id']]);
        }

        $this->login($user, $remember);
        $this->recordAttempt($email, true);
        return $this->user() ?? $user;
    }

    public function login(array $user, bool $remember = false): void
    {
        $this->session->regenerate(true);
        $this->session->put('auth_user_id', (int) $user['id']);
        $this->session->put('auth_login_at', time());
        $this->session->regenerateCsrf();

        $this->db->update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $this->request->ip(),
            'failed_attempts' => 0,
            'locked_until' => null,
        ], 'id = ?', [(int) $user['id']]);

        if ($remember) {
            $this->issueRememberCookie((int) $user['id']);
        }

        $this->user = $user;
        $this->resolved = true;
        $this->permissions = null;
    }

    public function logout(): void
    {
        $userId = (int) $this->session->get('auth_user_id', 0);
        if ($userId > 0) {
            $this->db->delete('remember_tokens', 'user_id = ?', [$userId]);
        }
        $this->clearRememberCookie();
        $this->session->invalidate();
        $this->user = null;
        $this->resolved = true;
        $this->permissions = null;
    }

    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->user;
        }
        $this->resolved = true;

        $id = (int) $this->session->get('auth_user_id', 0);
        if ($id > 0) {
            $user = $this->db->first(
                'SELECT u.*, r.name AS role_name, r.slug AS role_slug FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.is_active = 1 LIMIT 1',
                [$id]
            );
            if ($user !== null) {
                return $this->user = $user;
            }
            $this->session->forget('auth_user_id');
        }

        // Cookie based "remember me"
        $cookie = $_COOKIE['nura_remember'] ?? '';
        if (is_string($cookie) && $cookie !== '') {
            $this->loginFromRememberCookie($cookie);
        }

        return $this->user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function id(): int
    {
        return (int) ($this->user()['id'] ?? 0);
    }

    public function isSuperAdmin(): bool
    {
        $user = $this->user();
        return $user !== null && (($user['role_slug'] ?? '') === 'super-admin' || (int) ($user['is_super_admin'] ?? 0) === 1);
    }

    /** @return array<int, string> */
    public function permissions(): array
    {
        if ($this->permissions !== null) {
            return $this->permissions;
        }
        $user = $this->user();
        if ($user === null) {
            return $this->permissions = [];
        }
        if ($this->isSuperAdmin()) {
            return $this->permissions = ['*'];
        }

        $rows = $this->db->select(
            'SELECT p.slug FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = ?',
            [(int) $user['role_id']]
        );
        $this->permissions = array_map(static fn ($row) => (string) $row['slug'], $rows);
        return $this->permissions;
    }

    public function can(string $permission): bool
    {
        if ($this->guest()) {
            return false;
        }
        $permissions = $this->permissions();
        if (in_array('*', $permissions, true)) {
            return true;
        }
        foreach ($permissions as $granted) {
            if ($granted === $permission) {
                return true;
            }
            if (str_ends_with($granted, '.*') && str_starts_with($permission, substr($granted, 0, -1))) {
                return true;
            }
        }
        return false;
    }

    public function requiresPasswordChange(): bool
    {
        $user = $this->user();
        return $user !== null && (int) ($user['must_change_password'] ?? 0) === 1;
    }

    // -------------------------------------------------------------------
    // Rate limiting
    // -------------------------------------------------------------------

    public function checkRateLimit(string $email): ?string
    {
        $max = (int) ($this->config['max_login_attempts'] ?? 5);
        $window = (int) ($this->config['lockout_minutes'] ?? 15) * 60;
        $ip = $this->request->ip();

        $since = date('Y-m-d H:i:s', time() - $window);
        $attempts = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM login_attempts WHERE (successful = 0) AND attempted_at >= ? AND (email = ? OR ip_address = ?)',
            [$since, $email, $ip],
            0
        );

        if ($attempts >= $max) {
            return 'Too many failed login attempts. Please wait ' . (int) ($this->config['lockout_minutes'] ?? 15) . ' minutes before trying again.';
        }
        return null;
    }

    private function recordAttempt(string $email, bool $success): void
    {
        $this->db->insert('login_attempts', [
            'email' => mb_substr($email, 0, 190),
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
            'successful' => $success ? 1 : 0,
            'attempted_at' => date('Y-m-d H:i:s'),
        ]);

        // Keep the table small
        if (random_int(1, 20) === 1) {
            $this->db->execute('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400 * 7)]);
        }
    }

    private function registerFailedLogin(array $user): void
    {
        $max = (int) ($this->config['max_login_attempts'] ?? 5);
        $failed = ((int) $user['failed_attempts']) + 1;
        $data = ['failed_attempts' => $failed];
        if ($failed >= $max) {
            $data['locked_until'] = date('Y-m-d H:i:s', time() + ((int) ($this->config['lockout_minutes'] ?? 15) * 60));
            $data['failed_attempts'] = 0;
        }
        $this->db->update('users', $data, 'id = ?', [(int) $user['id']]);
    }

    // -------------------------------------------------------------------
    // Remember me
    // -------------------------------------------------------------------

    private function issueRememberCookie(int $userId): void
    {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $this->db->insert('remember_tokens', [
            'user_id' => $userId,
            'selector' => $selector,
            'validator_hash' => hash('sha256', $validator),
            'expires_at' => date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->setRememberCookie($selector . ':' . $validator, time() + 60 * 60 * 24 * 30);
    }

    private function loginFromRememberCookie(string $cookie): void
    {
        $parts = explode(':', $cookie, 2);
        if (count($parts) !== 2) {
            return;
        }
        [$selector, $validator] = $parts;
        $row = $this->db->first('SELECT * FROM remember_tokens WHERE selector = ? LIMIT 1', [$selector]);
        if ($row === null) {
            $this->clearRememberCookie();
            return;
        }
        if (strtotime((string) $row['expires_at']) < time() || !hash_equals((string) $row['validator_hash'], hash('sha256', $validator))) {
            $this->db->delete('remember_tokens', 'selector = ?', [$selector]);
            $this->clearRememberCookie();
            return;
        }
        $user = $this->db->first('SELECT * FROM users WHERE id = ? AND is_active = 1 LIMIT 1', [(int) $row['user_id']]);
        if ($user === null) {
            return;
        }
        $this->session->regenerate(true);
        $this->session->put('auth_user_id', (int) $user['id']);
        $this->user = $user;
        $this->permissions = null;

        // Rotate the token to limit replay.
        $this->db->delete('remember_tokens', 'selector = ?', [$selector]);
        $this->issueRememberCookie((int) $user['id']);
    }

    private function setRememberCookie(string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie('nura_remember', $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $this->request->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearRememberCookie(): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie('nura_remember', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        unset($_COOKIE['nura_remember']);
    }
}
