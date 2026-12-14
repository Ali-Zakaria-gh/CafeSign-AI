<?php
/**
 * CafeSign - Authentication Controller (AUTH-01, AUTH-02)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;

class AuthController extends Controller
{
    /**
     * Show staff/admin login page
     */
    public function showLogin(): void
    {
        $requestedRole = trim((string)Request::input('role', ''));

        // If already logged in, redirect to dashboard unless switching to a different role
        if (Auth::check()) {
            if ($requestedRole !== '' && Auth::role() !== $requestedRole) {
                Auth::logout();
            } else {
                $this->redirectRoleDashboard(Auth::role());
                return;
            }
        }

        $this->render('auth/login', [
            'pageTitle'     => __('login_title'),
            'requestedRole' => $requestedRole,
        ], 'customer');
    }

    /**
     * Process login form submission with CSRF protection
     */
    public function login(): void
    {
        $this->validateCsrf();

        $email    = (string)Request::input('email', '');
        $password = (string)Request::input('password', '');

        if (empty($email) || empty($password)) {
            Session::setFlash('error', __('invalid_credentials'));
            $this->redirect('/login');
            return;
        }

        $rateFile = $this->rateLimitFile($email);
        $attempts = $this->getRecentFailedAttempts($rateFile, 300);
        if (count($attempts) >= 5) {
            http_response_code(429);
            Session::setFlash('error', __('login_rate_limited'));
            $this->redirect('/login');
            return;
        }

        if (Auth::attempt($email, $password)) {
            @unlink($rateFile);
            $role = Auth::role();
            $this->redirectRoleDashboard($role);
            return;
        }

        $this->recordFailedAttempt($rateFile, $attempts);
        Session::setFlash('error', __('invalid_credentials'));
        $this->redirect('/login');
    }

    /**
     * Get rate limit storage file path for IP + email
     */
    private function rateLimitFile(string $email): string
    {
        $dir = __DIR__ . '/../../storage/rate_limits';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return $dir . '/' . hash('sha256', $ip . '|' . strtolower(trim($email))) . '.json';
    }

    /**
     * Load failed login timestamps within the sliding window
     */
    private function getRecentFailedAttempts(string $file, int $windowSeconds): array
    {
        if (!is_file($file)) {
            return [];
        }
        $raw = @file_get_contents($file);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            return [];
        }
        $cutoff = time() - $windowSeconds;
        return array_values(array_filter($data, static fn ($ts): bool => is_int($ts) && $ts >= $cutoff));
    }

    /**
     * Persist a failed login timestamp
     */
    private function recordFailedAttempt(string $file, array $existingAttempts): void
    {
        $existingAttempts[] = time();
        @file_put_contents($file, json_encode($existingAttempts), LOCK_EX);
    }

    /**
     * Log user out
     */
    public function logout(): void
    {
        Auth::logout();
        Session::setFlash('success', __('logged_out_success'));
        $this->redirect('/login');
    }

    /**
     * Helper to route authenticated user to their role-specific dashboard
     */
    private function redirectRoleDashboard(string $role): void
    {
        switch ($role) {
            case 'admin':
                $this->redirect('/admin');
                break;
            case 'cashier':
                $this->redirect('/staff/cashier');
                break;
            case 'kitchen':
                $this->redirect('/staff/kitchen');
                break;
            default:
                $this->redirect('/');
                break;
        }
    }

    /**
     * One-click Demo Role Switcher (active ONLY when DEMO_MODE = true)
     */
    public function demoLogin(): void
    {
        if (!is_demo_mode()) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => __('page_not_found')], null);
            exit;
        }

        $this->validateCsrf();

        $role = strtolower(trim((string)Request::input('role', '')));
        $roleMap = [
            'customer' => ['email' => 'customer@cafesign.local', 'redirect' => '/menu'],
            'cashier'  => ['email' => 'cashier@cafesign.local',  'redirect' => '/staff/cashier'],
            'kitchen'  => ['email' => 'kitchen@cafesign.local',  'redirect' => '/staff/kitchen'],
            'admin'    => ['email' => 'admin@cafesign.local',    'redirect' => '/admin'],
        ];

        if (!isset($roleMap[$role])) {
            http_response_code(403);
            View::render('errors/403', ['pageTitle' => __('forbidden_title')], null);
            exit;
        }

        $target = $roleMap[$role];
        @unlink($this->rateLimitFile($target['email']));

        if (!Auth::loginByEmail($target['email'])) {
            Session::setFlash('error', 'Demo account not found in database: ' . $target['email']);
            $this->redirect('/');
            return;
        }

        $this->redirect($target['redirect']);
    }

    /**
     * Exit demo role back to guest session (active ONLY when DEMO_MODE = true)
     */
    public function demoExit(): void
    {
        if (!is_demo_mode()) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => __('page_not_found')], null);
            exit;
        }

        $this->validateCsrf();
        Auth::logout();
        $this->redirect('/');
    }
}
