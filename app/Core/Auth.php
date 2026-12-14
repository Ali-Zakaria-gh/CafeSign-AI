<?php
/**
 * CafeSign - Role-Based Authentication & Authorization Guard (AUTH-01, AUTH-02, AUTH-03)
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

class Auth
{
    private const SESSION_USER_KEY = '_auth_user';

    /**
     * Attempt login with email and plain password
     */
    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail(trim($email));
        if (!$user) {
            return false;
        }

        if (password_verify($password, $user['password_hash'])) {
            // Rehash if newer algorithm/cost is available
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                User::updatePasswordHash((int)$user['id'], $newHash);
            }

            // Regenerate session to prevent session fixation attacks
            Session::regenerate();

            // Store safe user payload (omit password hash)
            unset($user['password_hash']);
            Session::set(self::SESSION_USER_KEY, $user);
            return true;
        }

        return false;
    }

    /**
     * Log in an existing active user by email (used by DEMO_MODE role switcher)
     */
    public static function loginByEmail(string $email): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
        $stmt->execute(['email' => strtolower(trim($email))]);
        $user = $stmt->fetch();

        if (!$user) {
            return false;
        }

        Session::regenerate();
        unset($user['password_hash']);
        Session::set(self::SESSION_USER_KEY, $user);
        return true;
    }

    /**
     * Check if a staff or customer is authenticated
     */
    public static function check(): bool
    {
        return Session::has(self::SESSION_USER_KEY);
    }

    /**
     * Get currently authenticated user data or guest profile
     */
    public static function user(): ?array
    {
        return Session::get(self::SESSION_USER_KEY);
    }

    /**
     * Get the active user's role ('customer', 'cashier', 'kitchen', 'admin', or 'guest')
     */
    public static function role(): string
    {
        $user = self::user();
        return $user['role'] ?? 'customer';
    }

    /**
     * Check if user is a guest (not authenticated via credentials)
     */
    public static function isGuest(): bool
    {
        return !self::check();
    }

    /**
     * Get or initialize guest customer context with demo balance (AUTH-03, PAY-01)
     */
    public static function guest(): array
    {
        $config = require __DIR__ . '/../../config/config.php';
        $defaultBalance = (float)($config['cafe']['demo_starting_balance'] ?? 100.00);

        return [
            'id'           => null,
            'name'         => __('role_customer') . ' (Guest)',
            'email'        => 'guest@cafesign.local',
            'role'         => 'customer',
            'demo_balance' => Session::get('_guest_demo_balance', $defaultBalance),
            'is_guest'     => true,
        ];
    }

    /**
     * Verify if user has one of the allowed roles
     */
    public static function hasRole(string|array $roles): bool
    {
        if (!self::check()) {
            return false;
        }

        $userRole = self::role();
        if (is_string($roles)) {
            return $userRole === $roles;
        }

        return in_array($userRole, $roles, true);
    }

    /**
     * Enforce role authorization or redirect / throw 403
     */
    public static function requireRole(string|array $roles, string $redirect = '/login'): void
    {
        if (!self::check()) {
            Session::setFlash('error', __('access_denied'));
            header('Location: ' . url($redirect));
            exit;
        }

        if (!self::hasRole($roles)) {
            http_response_code(403);
            require __DIR__ . '/../Views/errors/403.php';
            exit;
        }
    }

    /**
     * Terminate authenticated session
     */
    public static function logout(): void
    {
        Session::remove(self::SESSION_USER_KEY);
        Session::regenerate();
    }
}
