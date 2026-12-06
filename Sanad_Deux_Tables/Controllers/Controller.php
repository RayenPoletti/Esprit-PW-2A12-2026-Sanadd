<?php
/**
 * Contrôleur de base (commun au site et à l'administration).
 *   - view()   : page du site        → Views/{nom}.php (la vue inclut head, navbar, footer...)
 *   - render() : page d'administration → Views/admin_{nom}.php insérée dans Views/includes/admin_layout.php
 */
abstract class Controller
{
    /** Administration : clé de la page courante (élément actif de la sidebar) */
    protected string $page = 'dashboard';

    /** Administration : titre affiché dans <title> */
    protected string $title = 'Sanad · Administration';

    // ------------------------------------------------------------------ Site
    protected function view(string $name, array $data = []): void
    {
        $data['flash'] = $data['flash'] ?? AuthController::prendreFlash();
        extract($data);
        require __DIR__ . '/../Views/' . $name . '.php';
    }

    // ------------------------------------------------------------------ Administration
    protected function render(string $view, array $data = [], ?string $scriptsView = null): void
    {
        $content      = $this->capture(__DIR__ . '/../Views/admin_' . $view . '.php', $data);
        $extraScripts = $scriptsView
            ? $this->capture(__DIR__ . '/../Views/admin_' . $scriptsView . '.php', $data)
            : '';
        $title       = $this->title;
        $currentPage = $this->page;
        require_once __DIR__ . '/../Views/includes/admin_layout.php';
    }

    /** Exécute un fichier PHP et renvoie son HTML au lieu de l'afficher. */
    protected function capture(string $file, array $data = []): string
    {
        extract($data);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    // ------------------------------------------------------------------ Outils communs
    /** Vérifie qu'une action arrive en POST avec un jeton CSRF valide ; sinon message et retour. */
    protected function exigerPostValide(string $urlRetour): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !(new AuthController())->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('danger', 'Action refusée : requête invalide. Rechargez la page et réessayez.');
            $this->redirect($urlRetour);
        }
    }

    /** Valeurs saisies (pour réafficher le formulaire après une erreur). */
    protected function saisie(array $champs): array
    {
        $old = [];
        foreach ($champs as $champ) {
            $old[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : '';
        }
        return $old;
    }

    protected function csrf(): string
    {
        return (new AuthController())->getCsrfToken();
    }

    /** Réponse JSON (recherche dynamique, WebAuthn...). */
    protected function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Redirige vers une autre page puis arrête le script. */
    protected function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}
