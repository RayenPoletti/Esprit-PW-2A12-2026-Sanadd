<?php

final class AuthController extends Controller
{
    public static function isAuthenticated(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function isAdmin(): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? '') === 'admin';
    }

    public function getCsrfToken(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public function verifyCsrfToken(mixed $token): bool
    {
        return is_string($token) && hash_equals($this->getCsrfToken(), $token);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function prendreFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    public function connexion(): void
    {
        if (self::isAuthenticated()) {
            $this->redirect('index.php?page=communaute');
        }

        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigerPostValide('index.php?page=connexion');
            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            $password = $_POST['password'] ?? null;

            $user = false;
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && is_string($password)) {
                $query = Database::getConnexion()->prepare(
                    "SELECT id, role, motDePasse FROM sanad_comptes.utilisateur WHERE email = :email AND statut = 'actif'"
                );
                $query->execute(['email' => $email]);
                $user = $query->fetch();
            }
            if ($user && password_verify($password, $user['motDePasse'])) {
                session_regenerate_id(true);
                $_SESSION = ['user_id' => (int) $user['id'], 'role' => $user['role']];
                $this->redirect('index.php?page=communaute');
            }
            self::flash('danger', 'Adresse e-mail ou mot de passe incorrect.');
        }

        $this->view('connexion', ['email' => $email, 'csrfToken' => $this->getCsrfToken()]);
    }

    public function deconnexion(): void
    {
        $this->exigerPostValide('index.php?page=communaute');
        $_SESSION = [];
        session_regenerate_id(true);
        $this->redirect('index.php?page=communaute');
    }
}
