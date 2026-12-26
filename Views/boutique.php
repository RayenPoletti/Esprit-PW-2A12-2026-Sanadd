<?php
/**
 * Boutique solidaire · Module 5 · Karim Bousetta
 * Variables : $produits (Produit[]) lus dans la base par BoutiqueController — ajoutés depuis le Back Office ;
 *             $q, $etat, $tri (filtres), $csrfToken, $nbPanier, $flash
 * boutique.js : recherche et filtres instantanés, favoris (gardés dans le navigateur), messages discrets.
 */
$pageTitle   = 'Boutique solidaire';
$currentPage = 'boutique';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body class="starter-page-page">

<?php require_once __DIR__ . '/includes/spinner.php'; ?>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

  <main class="main">
    <!-- Page Title -->
    <div class="page-title">
      <div class="heading">
        <div class="container">
          <div class="row d-flex justify-content-center text-center">
            <div class="col-lg-8">
              <h1>Boutique solidaire</h1>
              <p class="mb-0">Du matériel adapté vérifié, désinfecté et remis en circulation. Payez en dinars ou avec vos points solidaires.</p>
            </div>
          </div>
        </div>
      </div>
    </div><!-- End Page Title -->

    <section id="shop" class="section">
    <div class="container section-title" data-aos="fade-up">
      <h2>Matériel adapté</h2>
      <p>10 points solidaires = 1 DT. Les dons sont gratuits.</p>
      <span class="badge rounded-pill sanad-module">Module 5 · Karim Bousetta · Produit ↔ Commande</span>
    </div>
      <div class="container">
        <?= bandeauFlash($flash) ?>
        <?php if ($nbPanier > 0): ?>
          <div class="alert alert-info d-flex justify-content-between align-items-center"><span><?= (int) $nbPanier ?> article(s) dans votre panier.</span><a class="btn btn-sm sanad-btn" href="index.php?page=panier">Voir mon panier</a></div>
        <?php endif; ?>
        <form class="sanad-card mb-4" method="get" action="index.php" role="search" id="filtresBoutique">
          <input type="hidden" name="page" value="boutique">
          <div class="row g-2 align-items-center">
            <div class="col-md-5">
              <label class="visually-hidden" for="rechercheProduit">Rechercher un produit</label>
              <input type="search" class="form-control" id="rechercheProduit" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Rechercher : fauteuil, loupe…" autocomplete="off">
            </div>
            <div class="col-6 col-md-2">
              <label class="visually-hidden" for="filtreEtat">Catégorie</label>
              <select class="form-select" id="filtreEtat" name="etat">
                <option value="">Tout</option>
                <?php foreach (Produit::ETATS as $e): ?><option value="<?= e($e) ?>"<?= $etat === $e ? ' selected' : '' ?>><?= e($e) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-md-3">
              <label class="visually-hidden" for="triProduits">Trier</label>
              <select class="form-select" id="triProduits" name="tri">
                <?php foreach (Produit::TRIS as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $tri === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
              <button type="submit" class="btn sanad-btn flex-grow-1">Filtrer</button>
              <button type="button" class="btn btn-outline-secondary" id="filtreFavoris" aria-pressed="false" title="Afficher mes favoris" hidden>♡</button>
            </div>
          </div>
        </form>
        <p class="small fw-semibold" id="compteurProduits" aria-live="polite"><?= count($produits) ?> produit(s)</p>
        <div class="row gy-4" id="listeProduits">
          <?php if (empty($produits)): ?>
            <p class="text-center"><?= $q !== '' || $etat !== '' ? 'Aucun produit ne correspond à votre recherche.' : 'Aucun produit disponible pour le moment.' ?></p>
          <?php endif; ?>
          <p class="text-center text-body-secondary" id="aucunProduit" hidden>Aucun produit ne correspond à votre recherche.</p>
          <?php foreach ($produits as $p): ?>
            <div class="col-lg-4 col-md-6 sn-produit" data-id="<?= (int) $p->getId() ?>" data-etat="<?= e($p->getEtat()) ?>"
                 data-recherche="<?= e($p->getNom() . ' ' . $p->getDescription()) ?>">
              <div class="sanad-card h-100 d-flex flex-column">
                <div class="sn-produit-photo mb-3">
                  <?php if ($p->aPhoto()): ?>
                    <img src="index.php?page=photo-produit&amp;id=<?= (int) $p->getId() ?>" alt="<?= e($p->getNom()) ?>" width="800" height="500" loading="lazy">
                  <?php else: ?>
                    <span aria-hidden="true">♻</span>
                  <?php endif; ?>
                  <button type="button" class="sn-favori" data-favori="<?= (int) $p->getId() ?>" aria-pressed="false" aria-label="Ajouter « <?= e($p->getNom()) ?> » à mes favoris" hidden>♡</button>
                </div>
                <span class="badge rounded-pill <?= $p->estDon() ? 'text-bg-warning' : 'sanad-chip' ?> align-self-start"><?= e($p->getEtat()) ?></span>
                <h3 class="h5 mt-3"><?= e($p->getNom()) ?></h3>
                <p class="small"><?= e($p->getDescription()) ?></p>
                <?php if ($p->estDon()): ?>
                  <p class="fs-4 fw-bold mb-0">Gratuit</p>
                  <p class="text-muted small">Réservé aux membres</p>
                <?php else: ?>
                  <p class="fs-4 fw-bold mb-0"><?= e(rtrim(rtrim(number_format((float) $p->getPrix(), 2, ',', ' '), '0'), ',')) ?> DT</p>
                  <p class="text-muted small">ou <?= e(number_format($p->getPrixPoints(), 0, ',', ' ')) ?> points</p>
                <?php endif; ?>
                <p class="small text-body-secondary mb-2"><?= (int) $p->getStock() > 0 ? 'Stock : ' . (int) $p->getStock() : 'Épuisé' ?></p>
                <?php if ((int) $p->getStock() > 0): ?>
                  <form class="mt-auto" action="index.php?page=panier-ajouter" method="post">
                    <?= champCsrf($csrfToken) ?><input type="hidden" name="id" value="<?= (int) $p->getId() ?>">
                    <button type="submit" class="btn sanad-btn w-100"><?= $p->estDon() ? 'Réserver ce don' : 'Ajouter au panier' ?></button>
                  </form>
                <?php else: ?>
                  <button type="button" class="btn btn-outline-secondary mt-auto" disabled>Épuisé</button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
