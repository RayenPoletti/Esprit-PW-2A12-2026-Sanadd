<?php
/**
 * Espace ambassadeur · Module 1 · Rayen Poletti · Lieu ↔ Audit
 * Variables : $lieux, $old, $criteres (critère => bool), $erreurs, $mesAudits (['audit' => Audit, 'lieu' => string]),
 *             $points, $prioritaires, $classement, $badges (Badge[]), $prochainBadge, $stats, $csrfToken, $flash
 */
$pageTitle   = 'Mes audits';
$currentPage = 'audits';
$notes = [1 => 'Très mauvais', 2 => 'Mauvais', 3 => 'Correct', 4 => 'Bon', 5 => 'Excellent'];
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
          <h1>Auditer un <span class="sn-texte-degrade">lieu de soin</span></h1>
          <p class="mb-0">Vérifiez sur place les <?= count(Audit::CRITERES) ?> critères d’accessibilité. Chaque audit validé rapporte <?= Audit::POINTS_AUDIT ?> points solidaires.</p>
          <span class="sanad-module">Module 1 · Rayen Poletti · Lieu ↔ Audit ↔ Intervention</span>
        </div>
      </div>
    </div>

    <section class="section pt-2">
      <div class="container">
        <?= bandeauFlash($flash) ?>
        <div class="row g-4">
          <!-- Formulaire d'audit -->
          <div class="col-lg-8">
            <form class="sanad-card" action="index.php?page=audits" method="post" enctype="multipart/form-data" data-validate novalidate id="formAudit">
              <?= champCsrf($csrfToken) ?>
              <?php if (isset($erreurs['_form'])): ?><?= bandeauFlash(['type' => 'danger', 'message' => $erreurs['_form']]) ?><?php endif; ?>
              <div class="row g-3">
                <div class="col-md-8">
                  <label class="form-label" for="lieuId">Lieu audité *</label>
                  <select class="form-select<?= invalide($erreurs, 'lieuId') ?>" id="lieuId" name="lieuId" data-label="Le lieu audité" data-required>
                    <option value="">Choisir…</option>
                    <?php foreach ($lieux as $id => $nom): ?><option value="<?= e($id) ?>"<?= ($old['lieuId'] ?? '') === (string) $id ? ' selected' : '' ?>><?= e($nom) ?></option><?php endforeach; ?>
                  </select>
                  <?= zoneErreur($erreurs, 'lieuId') ?>
                </div>
                <div class="col-md-4">
                  <label class="form-label" for="dateAudit">Date de la visite *</label>
                  <input type="date" class="form-control<?= invalide($erreurs, 'dateAudit') ?>" id="dateAudit" name="dateAudit" value="<?= e($old['dateAudit'] ?? '') ?>" max="<?= date('Y-m-d') ?>" data-label="La date de la visite" data-required data-rule="date-passee">
                  <?= zoneErreur($erreurs, 'dateAudit') ?>
                </div>
              </div>

              <!-- Grille de critères par catégorie -->
              <div class="d-flex justify-content-between align-items-end mt-4 mb-2">
                <h2 class="h5 mb-0">Ce que j’ai constaté</h2>
                <span class="sn-pill" id="scoreDirect" aria-live="polite">Score : — / 5</span>
              </div>
              <p class="small text-body-secondary">Cochez seulement ce que vous avez vérifié vous-même. ★ = indispensable (compte triple dans le score).</p>
              <?php foreach (Audit::CATEGORIES as $categorie => $criteresCat): ?>
                <fieldset class="sn-categorie mb-3">
                  <legend class="h6 mb-2"><?= e($categorie) ?></legend>
                  <div class="sn-criteres">
                    <?php foreach ($criteresCat as $cle => $libelle): ?>
                      <input type="checkbox" class="btn-check" name="criteres[]" value="<?= e($cle) ?>" id="c-<?= e($cle) ?>" data-poids="<?= (int) Audit::POIDS[$cle] ?>"<?= !empty($criteres[$cle]) ? ' checked' : '' ?>>
                      <label class="sn-critere" for="c-<?= e($cle) ?>"><i class="bi bi-check-lg"></i> <?= e($libelle) ?><?= Audit::POIDS[$cle] === 3 ? ' <span class="text-warning" title="Indispensable">★</span>' : '' ?></label>
                    <?php endforeach; ?>
                  </div>
                </fieldset>
              <?php endforeach; ?>

              <!-- Mesures -->
              <h2 class="h5 mt-4">Mesures sur place</h2>
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label" for="largeurPorte">Largeur de la porte (cm)</label>
                  <input type="number" class="form-control<?= invalide($erreurs, 'largeurPorte') ?>" id="largeurPorte" name="largeurPorte" value="<?= e($old['largeurPorte'] ?? '') ?>" min="40" max="250" placeholder="Ex. : 90" data-label="La largeur de la porte" data-rule="entier" data-min="40" data-max="250">
                  <?= zoneErreur($erreurs, 'largeurPorte') ?>
                </div>
                <div class="col-md-4">
                  <label class="form-label" for="nbMarches">Marches à l’entrée</label>
                  <input type="number" class="form-control<?= invalide($erreurs, 'nbMarches') ?>" id="nbMarches" name="nbMarches" value="<?= e($old['nbMarches'] ?? '') ?>" min="0" max="30" placeholder="0" data-label="Le nombre de marches" data-rule="entier" data-min="0" data-max="30">
                  <?= zoneErreur($erreurs, 'nbMarches') ?>
                </div>
                <div class="col-md-4">
                  <span class="form-label d-block">Qualité de l’accueil</span>
                  <div class="sn-etoiles" role="radiogroup" aria-label="Qualité de l’accueil">
                    <?php for ($n = 5; $n >= 1; $n--): ?>
                      <input type="radio" name="noteAccueil" id="note-<?= $n ?>" value="<?= $n ?>"<?= ($old['noteAccueil'] ?? '') === (string) $n ? ' checked' : '' ?>>
                      <label for="note-<?= $n ?>" title="<?= e($notes[$n]) ?>"><i class="bi bi-star-fill"></i><span class="visually-hidden"><?= $n ?> — <?= e($notes[$n]) ?></span></label>
                    <?php endfor; ?>
                  </div>
                  <?= zoneErreur($erreurs, 'noteAccueil') ?>
                </div>
              </div>
              <p class="small text-warning-emphasis mt-2 mb-0" id="alertePorte" hidden><i class="bi bi-exclamation-triangle"></i> Une porte de moins de <?= Audit::LARGEUR_PORTE_MIN ?> cm ne laisse pas passer un fauteuil : décochez « Porte de 90 cm ou plus ».</p>

              <div class="mt-3">
                <label class="form-label" for="commentaire">Commentaire *</label>
                <textarea class="form-control<?= invalide($erreurs, 'commentaire') ?>" id="commentaire" name="commentaire" rows="3" placeholder="Ce qui aide ou bloque une personne en fauteuil, malvoyante, sourde…" data-label="Le commentaire" data-required data-minlength="10" data-maxlength="1000"><?= e($old['commentaire'] ?? '') ?></textarea>
                <?= zoneErreur($erreurs, 'commentaire') ?>
              </div>

              <div class="mt-3">
                <span class="form-label d-block">Photo (facultative)</span>
                <div class="sn-photo">
                  <label class="sn-btn sn-btn-light sn-btn-sm mb-0" for="photo"><i class="bi bi-camera"></i> Ajouter une photo de l’entrée</label>
                  <input type="file" class="visually-hidden" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" data-label="La photo" data-rule="image">
                  <img id="apercuPhoto" alt="Aperçu de la photo" hidden>
                </div>
                <?= zoneErreur($erreurs, 'photo') ?>
              </div>

              <div class="mt-4 d-grid"><button type="submit">Envoyer l’audit</button></div>
            </form>
          </div>

          <!-- Colonne de droite -->
          <div class="col-lg-4">
            <div class="sanad-card mb-4 text-center">
              <span class="sn-icone mx-auto"><i class="bi bi-stars"></i></span>
              <strong class="d-block fs-2" data-compteur="<?= (int) $points ?>"><?= (int) $points ?></strong>
              <span class="text-body-secondary">points solidaires</span>
              <p class="small text-body-secondary mt-2 mb-0">Utilisables dans la <a href="index.php?page=boutique">boutique solidaire</a>.</p>
            </div>

            <div class="sanad-card mb-4">
              <h2 class="h6"><i class="bi bi-award text-primary"></i> Mes badges (<?= count($badges) ?>/<?= count(Badge::BADGES) ?>)</h2>
              <div class="d-flex flex-wrap gap-2">
                <?php foreach (Badge::BADGES as $code => [$icone, $nom, $description]): $gagne = in_array($code, array_map(fn($b) => $b->getCode(), $badges), true); ?>
                  <span class="sn-badge<?= $gagne ? ' gagne' : '' ?>" title="<?= e($nom . ' : ' . $description) ?>">
                    <i class="bi <?= e($icone) ?>" aria-hidden="true"></i><span class="visually-hidden"><?= e($nom) ?> — <?= $gagne ? 'obtenu' : 'pas encore obtenu' ?></span>
                  </span>
                <?php endforeach; ?>
              </div>
              <?php if ($prochainBadge): ?>
                <p class="small text-body-secondary mt-2 mb-0">Prochain : <strong><?= e($prochainBadge['badge']->getNom()) ?></strong> — <?= e(mb_strtolower($prochainBadge['badge']->getDescription())) ?> (encore <?= (int) $prochainBadge['manque'] ?>).</p>
              <?php endif; ?>
            </div>

            <div class="sanad-card mb-4">
              <h2 class="h6"><i class="bi bi-geo-alt text-warning"></i> À auditer en priorité</h2>
              <?php if (!$prioritaires): ?><p class="small text-body-secondary mb-0">Tous les lieux sont à jour. Merci !</p><?php endif; ?>
              <?php foreach (array_slice($prioritaires, 0, 5) as $p): ?>
                <a class="d-flex justify-content-between align-items-center py-2 border-bottom text-decoration-none" href="index.php?page=audits&amp;lieu=<?= (int) $p['id'] ?>#formAudit">
                  <span><?= e($p['nom']) ?> <small class="text-body-secondary">· <?= e($p['ville']) ?></small></span>
                  <span class="badge rounded-pill <?= ['travaux' => 'text-bg-warning', 'ancien' => 'text-bg-info', 'jamais' => 'text-bg-secondary'][$p['raison']] ?>"><?= e(['travaux' => 'Travaux à vérifier', 'ancien' => 'Audit de plus d’un an', 'jamais' => 'Jamais audité'][$p['raison']]) ?></span>
                </a>
              <?php endforeach; ?>
            </div>

            <div class="sanad-card">
              <h2 class="h6"><i class="bi bi-trophy text-warning"></i> Classement des ambassadeurs</h2>
              <?php if (!$classement): ?><p class="small text-body-secondary mb-0">Aucun audit validé pour l’instant.</p><?php endif; ?>
              <ol class="list-unstyled mb-0">
                <?php foreach ($classement as $rang => $c): ?>
                  <li class="d-flex align-items-center gap-2 py-1">
                    <span class="sanad-avatar sm" aria-hidden="true"><?= $rang + 1 ?></span>
                    <span class="flex-grow-1"><?= e($c['prenom'] . ' ' . $c['initiale'] . '.') ?>
                      <?php foreach ($c['badges'] as $b): ?><i class="bi <?= e($b->getIcone()) ?> text-warning ms-1" title="<?= e($b->getNom()) ?>" aria-label="<?= e($b->getNom()) ?>"></i><?php endforeach; ?></span>
                    <small class="text-body-secondary"><?= (int) $c['nb'] ?> audit(s)</small>
                  </li>
                <?php endforeach; ?>
              </ol>
            </div>
          </div>
        </div>

        <!-- Mes audits -->
        <div class="sanad-card mt-4">
          <h2 class="h5">Mes audits (<?= count($mesAudits) ?>)</h2>
          <?php if (!$mesAudits): ?><p class="text-body-secondary mb-0">Vous n’avez encore envoyé aucun audit.</p><?php endif; ?>
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <?php if ($mesAudits): ?><thead><tr><th scope="col">Lieu</th><th scope="col">Date</th><th scope="col">Score</th><th scope="col">Statut</th></tr></thead><?php endif; ?>
              <tbody>
                <?php foreach ($mesAudits as $m): $a = $m['audit']; ?>
                  <tr>
                    <td><a href="index.php?page=lieu&amp;id=<?= (int) $a->getLieuId() ?>"><?= e($m['lieu']) ?></a></td>
                    <td><?= e(dateFr($a->getDateAudit())) ?></td>
                    <td><?= e(nombre($a->score(), 1)) ?> / 5 <small class="text-body-secondary">(<?= (int) $a->nbCriteresOK() ?> critères)</small></td>
                    <td><span class="badge rounded-pill text-bg-<?= ['valide' => 'success', 'refuse' => 'danger'][$a->getStatut()] ?? 'warning' ?>"><?= e($a->getLibelleStatut()) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
