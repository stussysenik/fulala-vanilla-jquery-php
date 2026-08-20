<?php
/**
 * Auth — Session-based authentication
 * Minimal: login, logout, check, user
 */

namespace Fulala\Core;

class Auth
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function login(string $email, string $password): bool
    {
        $user = $this->db->query(
            "SELECT * FROM users WHERE email = ?", [$email]
        )->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        session_regenerate_id(true);
        return true;
    }

    public function logout(): void
    {
        unset($_SESSION['user_id'], $_SESSION['user_agent']);
        session_destroy();
    }

    public function check(): bool
    {
        return isset($_SESSION['user_id']) && 
               ($_SESSION['user_agent'] ?? '') === ($_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    public function user(): ?array
    {
        if (!$this->check()) return null;
        return $this->db->query(
            "SELECT id, name, email, role, created_at FROM users WHERE id = ?",
            [$_SESSION['user_id']]
        )->fetch() ?: null;
    }

    public function requireAuth(): array
    {
        $user = $this->user();
        if (!$user) {
            http_response_code(401);
            header('Location: /?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
        return $user;
    }
}
