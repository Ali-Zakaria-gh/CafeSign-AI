<?php
/**
 * CafeSign - User Model (AUTH-01, AUTH-02)
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    /**
     * Find user record by email
     */
    public static function findByEmail(string $email): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Find user by primary ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, name, email, role, demo_balance, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Update user password hash
     */
    public static function updatePasswordHash(int $id, string $newHash): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id');
        return $stmt->execute(['hash' => $newHash, 'id' => $id]);
    }

    /**
     * Update user simulated demo balance (PAY-01)
     */
    public static function updateDemoBalance(int $id, float $newBalance): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('UPDATE users SET demo_balance = :balance, updated_at = NOW() WHERE id = :id');
        return $stmt->execute(['balance' => $newBalance, 'id' => $id]);
    }
}
