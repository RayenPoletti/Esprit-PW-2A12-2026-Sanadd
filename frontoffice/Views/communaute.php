<?php
/**
 * Communauté d'entraide · Module 4 · Houssem Hafsi · Publication ◆— Commentaire
 */
$pageTitle   = 'Communauté';
$currentPage = 'communaute';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
  <link rel="stylesheet" href="Views/assets/css/communaute.css">
</head>

<body class="starter-page-page">

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

  <main class="main">
    <section id="community" class="section sanad-community" aria-label="Publications">
      <div class="sanad-fil">
        <header class="sanad-fil-entete<?= $moi ? ' sanad-fil-entete-connecte' : '' ?>">
          <h1>Communauté Sanad</h1>
          <?php if ($moi): ?>
            <?php require __DIR__ . '/includes/publication-formulaire.php'; ?>
          <?php else: ?>
            <a class="btn sanad-btn" href="index.php?page=connexion">Se connecter</a>
          <?php endif; ?>
        </header>
        <?= bandeauFlash($flash) ?>

        <form class="sanad-card sanad-recherche-auteur sanad-recherche-barre" method="get" action="index.php" role="search" aria-label="Rechercher par auteur et filtrer">
          <input type="hidden" name="page" value="communaute">
          <label class="visually-hidden" for="recherche-auteur">Rechercher par auteur</label>
          <input class="form-control" type="search" id="recherche-auteur" name="auteur" maxlength="100"
                 value="<?= e($nomRecherche) ?>" placeholder="Rechercher par auteur" autocomplete="off">
          <details class="sanad-filtres-options">
            <summary class="btn btn-outline-secondary">
              Filtres
              <?php $nombreFiltres = (int) ($categorie !== '') + (int) $sansReponse; ?>
              <?php if ($nombreFiltres): ?>
                <span class="sanad-commentaires-total" aria-label="<?= $nombreFiltres ?> actifs"><?= $nombreFiltres ?></span>
              <?php endif; ?>
              <span class="sanad-commentaires-chevron" aria-hidden="true"></span>
            </summary>
            <div class="sanad-filtres-champs">
              <div>
                <label class="form-label fw-semibold" for="filtre-categorie">Catégorie</label>
                <select id="filtre-categorie" name="categorie" class="form-select">
                  <option value="">Toutes les catégories</option>
                  <?php foreach (Publication::CATEGORIES as $code => $libelle): ?>
                    <option value="<?= e($code) ?>"<?= $categorie === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-check sanad-filtre-sans-reponse">
                <input id="sans-reponse" type="checkbox" class="form-check-input" name="sans_reponse" value="1"<?= $sansReponse ? ' checked' : '' ?>>
                <label for="sans-reponse" class="form-check-label">Sans réponse</label>
              </div>
              <button class="btn btn-outline-secondary" type="submit">Appliquer les filtres</button>
            </div>
          </details>
          <button class="btn sanad-btn" type="submit">Rechercher</button>
        </form>
        <section class="sanad-fil-publications" aria-labelledby="titre-publications">
          <div class="sanad-resultats">
            <h2 id="titre-publications" class="h5 mb-0"><?= $filtresActifs ? 'Résultats de recherche' : 'Dernières publications' ?></h2>
            <?php if ($filtresActifs): ?>
              <div class="d-flex flex-wrap align-items-center gap-2">
                <p class="small text-muted mb-0">
                  <?= $nomRecherche !== '' ? 'Auteur : ' . e($nomRecherche) : '' ?>
                  <?= $nomRecherche !== '' && $categorie !== '' ? ' · ' : '' ?>
                  <?= $categorie !== '' ? e(Publication::CATEGORIES[$categorie]) : '' ?>
                  <?= $sansReponse ? ($nomRecherche !== '' || $categorie !== '' ? ' · ' : '') . 'Sans réponse' : '' ?>
                </p>
                <a class="btn btn-outline-secondary btn-sm" href="index.php?page=communaute">Effacer les filtres</a>
              </div>
            <?php endif; ?>
          </div>
          <?php if (!$publications): ?>
            <p class="sanad-card sanad-fil-vide text-center text-muted">
              <?= $filtresActifs ? 'Aucune publication ne correspond à ces filtres.' : 'Aucune publication pour le moment.' ?>
            </p>
          <?php endif; ?>
          <?php foreach ($publications as $l): $p = $l['publication']; $pid = (int) $p->getId(); $solutionId = $l['solutionId']; ?>
            <article class="sanad-card sanad-publication" id="pub-<?= $pid ?>">
              <div class="sanad-publication-auteur d-flex align-items-center gap-3">
                <div class="sanad-avatar sm" aria-hidden="true"><?= e($l['initiale']) ?></div>
                <div class="sanad-auteur-nom"><strong><?= e($l['auteur']) ?></strong><br><small class="text-muted"><?= e(dateFr($p->getDatePublication(), true)) ?></small></div>
                <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 ms-auto">
                  <?php if ($solutionId): ?><span class="sanad-resolu-badge">✓ Résolu</span><?php endif; ?>
                  <?php if ($p->getStatut() === 'signale'): ?>
                    <span class="badge rounded-pill text-bg-warning">En modération</span>
                  <?php endif; ?>
                  <?php
                  $peutSupprimer = $moi && (int) $p->getUtilisateurId() === $moi;
                  $peutSignaler = $moi && (int) $p->getUtilisateurId() !== $moi && $p->getStatut() === 'publie';
                  ?>
                  <?php if ($peutSupprimer || $peutSignaler): ?>
                    <details class="sanad-publication-options">
                      <summary aria-label="Options de la publication">⋯</summary>
                      <div class="sanad-publication-menu">
                        <?php if ($peutSupprimer): ?>
                          <a class="btn btn-sm" href="index.php?page=communaute-modifier&amp;id=<?= $pid ?>">Modifier ma publication</a>
                        <?php endif; ?>
                        <form action="index.php?page=<?= $peutSupprimer ? 'communaute-supprimer' : 'communaute-signaler' ?>" method="post"
                              data-confirm="<?= $peutSupprimer ? 'Supprimer votre publication et les éléments associés ?' : 'Signaler ce message à la modération ?' ?>">
                          <?= champCsrf($csrfToken) ?>
                          <input type="hidden" name="type" value="publication">
                          <input type="hidden" name="id" value="<?= $pid ?>">
                          <button class="btn btn-sm<?= $peutSupprimer ? ' text-danger' : '' ?>" type="submit">
                            <?= $peutSupprimer ? 'Supprimer ma publication' : 'Signaler ce message' ?>
                          </button>
                        </form>
                      </div>
                    </details>
                  <?php endif; ?>
                </div>
              </div>
              <div class="sanad-publication-entete">
                <h3 class="sanad-publication-titre mb-0"><?= e($p->getTitre() !== '' ? $p->getTitre() : 'Publication sans titre') ?></h3>
                <a class="sanad-categorie" href="<?= e('index.php?' . http_build_query(['page' => 'communaute', 'categorie' => $p->getCategorie()])) ?>">
                  <?= e($p->getLibelleCategorie()) ?>
                </a>
              </div>
              <?php if ($p->getContenu() !== ''): ?>
                <p class="sanad-publication-texte"><?= nl2br(e($p->getContenu())) ?></p>
              <?php endif; ?>
              <?php if ($l['typeMedia']): ?>
                <div class="sanad-publication-media">
                  <?php $typeMedia = $l['typeMedia']; $idMedia = $pid; require __DIR__ . '/../../communaute/Views/publication-media.php'; ?>
                </div>
              <?php endif; ?>
              <?php if ($solutionId): ?>
                <div class="sanad-solution">
                  <?php if ($l['solution']): ?>
                    <strong>✓ Réponse qui a résolu la question</strong>
                    <p class="mb-1"><?= nl2br(e($l['solution']['commentaire']->getContenu())) ?></p>
                    <div class="sanad-solution-auteur">
                      <span class="sanad-avatar sanad-avatar-commentaire" aria-hidden="true"><?= e($l['solution']['initiale']) ?></span>
                      <small><?= e($l['solution']['auteur']) ?></small>
                    </div>
                  <?php else: ?>
                    <strong>Réponse retenue indisponible</strong>
                  <?php endif; ?>
                  <p class="small text-muted mb-0 mt-2">Discussion fermée aux nouveaux commentaires et réponses.</p>
                </div>
              <?php endif; ?>
              <?php $nbCommentaires = $l['nbCommentaires']; ?>
              <?php if ($moi || !empty($compteurs[$pid]) || $nbCommentaires): ?>
                <div class="sanad-publication-pied">
                  <?php if ($moi || !empty($compteurs[$pid])): ?>
                    <div class="sanad-publication-actions">
                      <div class="sanad-reactions" role="group" aria-label="Réactions à la publication">
                        <?php foreach ($reactions as $type => $libelle): ?>
                          <?php
                          $total = $compteurs[$pid][$type] ?? 0;
                          $selectionnee = ($mesReactions[$pid] ?? null) === $type;
                          ?>
                          <?php if ($moi): ?>
                            <form action="index.php?page=communaute-reagir" method="post">
                              <?= champCsrf($csrfToken) ?>
                              <input type="hidden" name="publicationId" value="<?= $pid ?>">
                              <input type="hidden" name="typeReaction" value="<?= e($type) ?>">
                              <input type="hidden" name="actionReaction" value="<?= $selectionnee ? 'retirer' : 'choisir' ?>">
                              <button class="btn sanad-reaction sanad-reaction-<?= e($type) ?>" type="submit" aria-pressed="<?= $selectionnee ? 'true' : 'false' ?>"
                                      aria-label="<?= e($libelle . ' · ' . $total) ?>">
                                <?= iconeCommunaute($type) ?>
                                <?= e($libelle) ?><span class="sanad-reaction-total"><?= $total ?></span>
                              </button>
                            </form>
                          <?php elseif ($total > 0): ?>
                            <span class="sanad-reaction sanad-reaction-<?= e($type) ?>">
                              <?= iconeCommunaute($type) ?>
                              <?= e($libelle) ?><span class="sanad-reaction-total"><?= $total ?></span>
                            </span>
                          <?php endif; ?>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  <?php endif; ?>
                  <?php if ($moi || $nbCommentaires): ?>
                    <details id="discussion-<?= $pid ?>" class="sanad-commentaires"<?= $discussionOuverte === $pid ? ' open' : '' ?>>
                      <summary class="sanad-lien-commentaires">
                        <?= iconeCommunaute('commenter') ?>
                        <?= $moi && !$solutionId ? 'Commenter' : 'Commentaires' ?>
                        <?php if ($nbCommentaires): ?>
                          <span class="sanad-commentaires-total" aria-label="<?= $nbCommentaires ?> <?= $nbCommentaires === 1 ? 'commentaire' : 'commentaires' ?>"><?= $nbCommentaires ?></span>
                        <?php endif; ?>
                        <span class="sanad-commentaires-chevron" aria-hidden="true"></span>
                      </summary>
                      <?php if ($nbCommentaires): ?>
                        <ul class="sanad-discussion">
                          <?php foreach ($l['commentaires'] as $cl): ?>
                            <?php $c = $cl['commentaire']; $parentId = $cid = (int) $c->getId(); ?>
                            <li>
                              <?php require __DIR__ . '/includes/commentaire-bulle.php'; ?>
                              <?php if ($moi && !$solutionId): ?>
                                <details class="sanad-repondre"<?= isset($erreurs['reponse_' . $parentId]) ? ' open' : '' ?>>
                                  <summary class="sanad-commentaire-action"><?= iconeCommunaute('repondre') ?> Répondre</summary>
                                  <?php require __DIR__ . '/includes/commentaire-formulaire.php'; ?>
                                </details>
                              <?php endif; ?>
                              <?php if (!empty($reponses[$parentId])): ?>
                                <ul class="sanad-reponses" aria-label="Réponses">
                                  <?php foreach ($reponses[$parentId] as $cl): ?>
                                    <?php $c = $cl['commentaire']; $cid = (int) $c->getId(); ?>
                                    <li><?php require __DIR__ . '/includes/commentaire-bulle.php'; ?></li>
                                  <?php endforeach; ?>
                                </ul>
                              <?php endif; ?>
                            </li>
                          <?php endforeach; ?>
                        </ul>
                      <?php endif; ?>
                      <?php if ($moi && !$solutionId): ?>
                        <?php $parentId = null; require __DIR__ . '/includes/commentaire-formulaire.php'; ?>
                      <?php endif; ?>
                    </details>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
          <?php if ($filtresActifs && ($pageRecherche > 1 || $pageSuivante)): ?>
            <nav class="d-flex flex-wrap justify-content-center align-items-center gap-3" aria-label="Pages des résultats">
              <?php $lienRecherche = 'index.php?' . http_build_query(['page' => 'communaute', 'auteur' => $nomRecherche, 'categorie' => $categorie, 'sans_reponse' => $sansReponse ? '1' : null]); ?>
              <?php if ($pageRecherche > 1): ?>
                <a class="btn btn-outline-secondary" href="<?= e($lienRecherche . '&resultats=' . ($pageRecherche - 1)) ?>">Précédente</a>
              <?php endif; ?>
              <span>Page <?= $pageRecherche ?></span>
              <?php if ($pageSuivante): ?>
                <a class="btn btn-outline-secondary" href="<?= e($lienRecherche . '&resultats=' . ($pageRecherche + 1)) ?>">Suivante</a>
              <?php endif; ?>
            </nav>
          <?php endif; ?>
        </section>
      </div>
    </section>

  </main>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<?php if ($moi): ?><script src="Views/assets/js/communaute.js"></script><?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
</body>

</html>
