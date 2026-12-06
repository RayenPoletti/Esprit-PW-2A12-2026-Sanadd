<?php
/**
 * Professionnels · Module 2 · Aziz Kouki
 * Variables : $resultats, $specialite, $ville, $q, $villes, $aPasseport, $appliquer, $exiges, $flash
 * Recherche dynamique : chaque frappe interroge ?page=api/professionnels (JSON) et met à jour la liste ET la carte.
 * Sans JavaScript, le formulaire reste utilisable (bouton « Rechercher »).
 */
$pageTitle   = 'Professionnels';
$currentPage = 'professionnels';
$avecCarte   = true;
$scriptsPage = ['recherche-pros'];
// Libellés des critères d'audit (module 1) ; vide si ce module n'est pas encore dans le dépôt
$libellesCriteres = class_exists('Audit') ? Audit::CRITERES : [];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>

<?php require_once __DIR__ . '/includes/spinner.php'; ?>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

  <main class="main" id="contenu">
    <div class="page-title">
      <div class="heading">
        <div class="container text-center">
          <h1>Trouver un <span class="sn-texte-degrade">cabinet accessible</span></h1>
          <p class="mb-0">Les critères viennent des audits des ambassadeurs, pas des déclarations des cabinets.</p>
          <span class="sanad-module">Module 2 · Aziz Kouki · Professionnel ↔ RendezVous</span>
        </div>
      </div>
    </div>

    <section class="section pt-2">
      <div class="container">
        <?= bandeauFlash($flash) ?>
        <form class="sanad-card mb-4" action="index.php" method="get" role="search" id="formRecherche">
          <input type="hidden" name="page" value="professionnels">
          <div class="row g-2 align-items-center">
            <div class="col-lg-5">
              <div class="sn-recherche" id="zoneRecherche">
                <i class="bi bi-search" aria-hidden="true"></i>
                <label class="visually-hidden" for="q">Rechercher un professionnel, une spécialité, une ville</label>
                <input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, spécialité, ville…" autocomplete="off" maxlength="60">
                <span class="sn-recherche-etat"><span class="sn-mini-spinner"></span></span>
              </div>
            </div>
            <div class="col-sm-6 col-lg-2"><label class="visually-hidden" for="specialite">Spécialité</label>
              <select class="form-select" id="specialite" name="specialite"><option value="">Toutes spécialités</option>
                <?php foreach (Professionnel::SPECIALITES as $s): ?><option <?= $s === $specialite ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
              </select></div>
            <div class="col-sm-6 col-lg-2"><label class="visually-hidden" for="ville">Ville</label>
              <select class="form-select" id="ville" name="ville"><option value="">Toutes les villes</option>
                <?php foreach ($villes as $v): ?><option <?= $v === $ville ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
              </select></div>
            <div class="col-lg-3 d-flex align-items-center gap-2">
              <?php if ($aPasseport): ?>
                <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" role="switch" id="monPasseport" name="passeport" value="1"<?= $appliquer ? ' checked' : '' ?>><label class="form-check-label" for="monPasseport">Selon mon passeport</label></div>
              <?php else: ?>
                <small class="text-body-secondary"><a href="index.php?page=passeport">Créez votre passeport</a> pour filtrer selon vos besoins.</small>
              <?php endif; ?>
              <noscript><button class="sn-btn sn-btn-primary sn-btn-sm" type="submit">Rechercher</button></noscript>
            </div>
          </div>
          <?php if ($appliquer && $exiges): ?>
            <p class="small text-body-secondary mt-2 mb-0" id="infoPasseport"><i class="bi bi-person-vcard"></i> Filtre passeport : <?= e(implode(', ', array_map(fn($c) => $libellesCriteres[$c] ?? $c, $exiges))) ?>.</p>
          <?php endif; ?>
        </form>

        <div class="row g-4">
          <div class="col-lg-6">
            <p class="small fw-semibold mb-2" id="compteurResultats" aria-live="polite"><?= count($resultats) ?> résultat<?= count($resultats) > 1 ? 's' : '' ?></p>
            <div class="sn-liste-pros d-grid gap-3" id="listePros">
              <?php foreach ($resultats as $r): $p = $r['pro']; ?>
                <article class="team-member sn-pro" data-id="<?= (int) $p->getId() ?>" tabindex="0">
                  <div class="sanad-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $p->getPrenom(), 0, 1) . mb_substr((string) $p->getNom(), 0, 1))) ?></div>
                  <div class="member-info flex-grow-1">
                    <h2 class="h5 mb-0"><?= e($p->getNomComplet()) ?></h2>
                    <span><?= e($p->getSpecialite()) ?> · <?= e($r['adresse']) ?></span>
                    <p class="small mb-1 mt-1"><?php if ($r['score'] !== null): ?><strong><i class="bi bi-star-fill text-warning"></i> <?= e(nombre($r['score'], 1)) ?> / 5</strong> · <?= (int) $r['nbAudits'] ?> audit(s)<?php else: ?><em>Pas encore audité</em><?php endif; ?></p>
                    <div class="d-flex flex-wrap gap-1">
                      <?php foreach ($r['criteres'] as $c): ?><span class="badge rounded-pill sanad-chip"><i class="bi bi-check2"></i> <?= e($libellesCriteres[$c] ?? $c) ?></span><?php endforeach; ?>
                    </div>
                    <div class="mt-2 d-flex flex-wrap gap-2">
                      <a href="index.php?page=rendezvous&amp;pro=<?= (int) $p->getId() ?>" class="sn-btn sn-btn-primary sn-btn-sm">Prendre rendez-vous</a>
                      <?php if (AuthController::hasRole('ambassadeur', 'admin')): ?><a href="index.php?page=audits&amp;lieu=<?= (int) $p->getLieuId() ?>" class="sn-btn sn-btn-light sn-btn-sm">Auditer ce lieu</a><?php endif; ?>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
            <p class="text-center text-body-secondary py-4" id="aucunResultat"<?= $resultats ? ' hidden' : '' ?>><i class="bi bi-search fs-3 d-block mb-2"></i>Aucun cabinet ne correspond. Les ambassadeurs auditent de nouveaux lieux chaque semaine.</p>
          </div>
          <div class="col-lg-6">
            <div class="sn-carte sticky-lg-top" style="top:110px" id="cartePros" aria-label="Carte des cabinets">
              <div class="sn-carte-vide">Chargement de la carte…</div>
            </div>
          </div>
        </div>

        <!-- Données de départ de la carte (lues par recherche-pros.js) -->
        <script type="application/json" id="donneesPros"><?= json_encode(array_map(fn($r) => [
            'id' => $r['pro']->getId(), 'nom' => $r['pro']->getNomComplet(), 'specialite' => $r['pro']->getSpecialite(),
            'adresse' => $r['adresse'], 'lat' => $r['lat'], 'lng' => $r['lng'], 'score' => $r['score'],
        ], $resultats), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
      </div>
    </section>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
