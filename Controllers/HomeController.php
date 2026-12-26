<?php
require_once __DIR__ . '/Controller.php';

/** Page d'accueil : quelques chiffres réels tirés de la base. */
class HomeController extends Controller
{
    public function index(): void
    {
        $db = Database::getConnexion();
        $chiffres = [
            'pros'    => (int) $db->query('SELECT COUNT(*) FROM professionnel WHERE valide = 1')->fetchColumn(),
            'audits'  => (int) $db->query("SELECT COUNT(*) FROM audit WHERE statut = 'valide'")->fetchColumn(),
            'membres' => (int) $db->query("SELECT COUNT(*) FROM utilisateur WHERE statut = 'actif'")->fetchColumn(),
            'villes'  => (int) $db->query('SELECT COUNT(DISTINCT l.ville) FROM lieu l INNER JOIN professionnel p ON p.lieuId = l.id WHERE p.valide = 1')->fetchColumn(),
        ];
        $this->view('index', ['chiffres' => $chiffres]);
    }

    /** Page introuvable (Views/404.php). */
    public function introuvable(): void
    {
        http_response_code(404);
        $this->view('404');
    }
}
