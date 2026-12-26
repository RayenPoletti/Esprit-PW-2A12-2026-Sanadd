<?php
// $currentPage doit être défini dans la page appelante (ex : $currentPage = 'accueil';)
if (!isset($currentPage)) {
    $currentPage = '';
}
// navActive() est définie dans helpers.php
$initiales = mb_strtoupper(mb_substr((string) ($_SESSION['prenom'] ?? ''), 0, 1) . mb_substr((string) ($_SESSION['nom'] ?? ''), 0, 1));
?>
<header id="header" class="sn-header">
  <div class="container">
    <nav class="sn-nav" aria-label="Navigation principale">
      <a href="index.php?page=accueil" class="sn-logo">
        <img src="Views/assets/img/sanad-icon.svg" alt="">
        <span>Sanad</span>
      </a>

      <ul class="sn-menu" id="navmenu">
        <li><a href="index.php?page=accueil" class="<?= navActive('accueil', $currentPage) ?>">Accueil</a></li>
        <li><a href="index.php?page=professionnels" class="<?= navActive('professionnels', $currentPage) ?>">Professionnels</a></li>
        <li><a href="index.php?page=lieux" class="<?= navActive('lieux', $currentPage) ?>">Lieux</a></li>
        <li><a href="index.php?page=programmes" class="<?= navActive('programmes', $currentPage) ?>">Programmes</a></li>
        <li><a href="index.php?page=communaute" class="<?= navActive('communaute', $currentPage) ?>">Communauté</a></li>
        <li><a href="index.php?page=boutique" class="<?= navActive('boutique', $currentPage) ?>">Boutique</a></li>
        <?php if (AuthController::hasRole('ambassadeur', 'admin')): ?>
          <li><a href="index.php?page=audits" class="<?= navActive('audits', $currentPage) ?>">Audits</a></li>
        <?php endif; ?>
        <?php if (AuthController::hasRole('professionnel')): ?>
          <li><a href="index.php?page=pro/tableau" class="sn-menu-pro <?= str_starts_with($currentPage, 'pro') ? 'active' : '' ?>"><i class="bi bi-hospital"></i> Espace pro</a></li>
        <?php endif; ?>
      </ul>

      <div class="sn-actions">
        <button type="button" class="sn-icon-btn" id="themeToggle" aria-label="Basculer le thème clair / sombre" title="Thème clair / sombre">
          <i class="bi bi-moon-stars"></i>
        </button>
        <?php if (AuthController::isAuthenticated()): ?>
          <!-- Menu selon la session : prénom, rôle, liens autorisés -->
          <div class="dropdown">
            <button class="sn-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <span class="sn-user-avatar" aria-hidden="true"><?= e($initiales) ?></span>
              <span class="d-none d-md-inline"><?= e($_SESSION['prenom'] ?? '') ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end sn-dropdown">
              <li class="px-3 pt-2 pb-1">
                <div class="fw-semibold"><?= e(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?></div>
                <div class="small text-body-secondary"><?= e(Utilisateur::LIBELLES_ROLES[$_SESSION['role'] ?? ''] ?? '') ?></div>
              </li>
              <li><hr class="dropdown-divider"></li>
              <?php if (AuthController::hasRole('professionnel')): ?>
                <li><a class="dropdown-item" href="index.php?page=pro/tableau"><i class="bi bi-speedometer2"></i> Tableau de bord pro</a></li>
                <li><a class="dropdown-item" href="index.php?page=pro/rendezvous"><i class="bi bi-calendar-check"></i> Rendez-vous à traiter</a></li>
                <li><hr class="dropdown-divider"></li>
              <?php endif; ?>
              <?php if (AuthController::hasRole('admin')): ?>
                <li><a class="dropdown-item" href="index.php?page=admin/dashboard"><i class="bi bi-shield-lock"></i> Administration</a></li>
                <li><hr class="dropdown-divider"></li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="index.php?page=compte"><i class="bi bi-person"></i> Mon compte</a></li>
              <li><a class="dropdown-item" href="index.php?page=securite"><i class="bi bi-fingerprint"></i> Sécurité et Face ID</a></li>
              <li><a class="dropdown-item" href="index.php?page=passeport"><i class="bi bi-person-vcard"></i> Mon passeport</a></li>
              <li><a class="dropdown-item" href="index.php?page=fiche"><i class="bi bi-file-medical"></i> Ma fiche médicale</a></li>
              <li><a class="dropdown-item" href="index.php?page=rendezvous"><i class="bi bi-calendar-heart"></i> Mes rendez-vous</a></li>
              <li><a class="dropdown-item" href="index.php?page=panier"><i class="bi bi-bag"></i> Panier et commandes<?= !empty($_SESSION['panier']) ? ' <span class="badge rounded-pill text-bg-primary">' . (int) array_sum($_SESSION['panier']) . '</span>' : '' ?></a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="index.php?page=deconnexion"><i class="bi bi-box-arrow-right"></i> Se déconnecter</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a class="sn-btn sn-btn-ghost d-none d-sm-inline-flex" href="index.php?page=connexion">Connexion</a>
          <a class="sn-btn sn-btn-primary" href="index.php?page=inscription">S’inscrire</a>
        <?php endif; ?>
        <button type="button" class="sn-icon-btn sn-burger d-xl-none mobile-nav-toggle" aria-label="Ouvrir ou fermer le menu" aria-controls="navmenu" aria-expanded="false">
          <i class="bi bi-list"></i>
        </button>
      </div>
    </nav>
  </div>
</header>
