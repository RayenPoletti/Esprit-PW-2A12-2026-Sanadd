<?php
/** Page d’accueil (Views/index.php, comme dans le workshop). Variables : $chiffres, $flash */
$pageTitle   = 'Accueil';
$currentPage = 'accueil';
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

    <!-- Héros -->
    <section class="sn-hero">
      <div class="container">
        <?= bandeauFlash($flash) ?>
        <div class="row align-items-center gy-5">
          <div class="col-lg-6 sn-hero-texte">
            <span class="sn-pill"><i class="bi bi-stars"></i> Santé et bien-être inclusifs</span>
            <h1 class="mt-3">Chaque lieu de soin,<br><span class="sn-texte-degrade">vérifié sur place.</span></h1>
            <p class="lead mt-3">Des patients ambassadeurs auditent l’accessibilité des cabinets. Votre passeport d’accessibilité est transmis au médecin avant chaque rendez-vous.</p>
            <div class="d-flex flex-wrap gap-2 mt-4">
              <a href="index.php?page=professionnels" class="sn-btn sn-btn-primary"><i class="bi bi-geo-alt"></i> Trouver un cabinet</a>
              <a href="index.php?page=inscription&amp;role=professionnel" class="sn-btn sn-btn-light"><i class="bi bi-hospital"></i> Je suis professionnel</a>
            </div>
            <div class="sn-stats">
              <div><strong data-compteur="<?= (int) $chiffres['pros'] ?>"><?= (int) $chiffres['pros'] ?></strong><span>professionnels vérifiés</span></div>
              <div><strong data-compteur="<?= (int) $chiffres['audits'] ?>"><?= (int) $chiffres['audits'] ?></strong><span>audits validés</span></div>
              <div><strong data-compteur="<?= (int) $chiffres['villes'] ?>"><?= (int) $chiffres['villes'] ?></strong><span>villes couvertes</span></div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="sn-hero-visuel" data-reveal>
              <img src="Views/assets/img/hero-carte.svg" alt="Carte des cabinets accessibles vérifiés par les ambassadeurs">
              <div class="sn-flottant f1"><i class="bi bi-patch-check"></i><div>Rampe et ascenseur<small>vérifiés par Amira, ambassadrice</small></div></div>
              <div class="sn-flottant f2"><i class="bi bi-calendar-check"></i><div>RDV confirmé<small>passeport transmis au cabinet</small></div></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Services en grille « bento » -->
    <section class="section">
      <div class="container">
        <div class="section-title">
          <h2>Tout pour se soigner <span class="sn-texte-degrade">sans obstacle</span></h2>
          <p>Six services pensés avec et pour les personnes en situation de handicap, leurs aidants et les soignants.</p>
        </div>
        <div class="sn-bento">
          <a href="index.php?page=professionnels" class="sn-card sn-card-hover large sn-degrade">
            <span class="sn-icone sn-icone-verre"><i class="bi bi-map"></i></span>
            <h3>Carte des cabinets accessibles</h3>
            <p>Recherche instantanée, carte interactive et filtre selon votre passeport : seuls les lieux qui répondent à vos besoins s’affichent.</p>
          </a>
          <a href="index.php?page=passeport" class="sn-card sn-card-hover">
            <span class="sn-icone"><i class="bi bi-person-vcard"></i></span>
            <h3>Passeport</h3>
            <p>Vos besoins déclarés une fois, envoyés au cabinet avant votre venue.</p>
          </a>
          <a href="index.php?page=audits" class="sn-card sn-card-hover haute sn-sombre">
            <span class="sn-icone"><i class="bi bi-clipboard2-check"></i></span>
            <h3>Ambassadeurs</h3>
            <p>Rampe, porte large, toilettes adaptées, accueil en langue des signes : vérifiés sur place. Chaque audit validé rapporte des points solidaires.</p>
            <span class="mt-auto sn-pill align-self-start">+50 points par audit</span>
          </a>
          <a href="index.php?page=programmes" class="sn-card sn-card-hover">
            <span class="sn-icone"><i class="bi bi-heart-pulse"></i></span>
            <h3>Programmes</h3>
            <p>Yoga sur chaise, gestion du stress… en audio, vidéo ou facile à lire.</p>
          </a>
          <a href="index.php?page=communaute" class="sn-card sn-card-hover">
            <span class="sn-icone"><i class="bi bi-chat-heart"></i></span>
            <h3>Communauté</h3>
            <p>Conseils et témoignages entre patients et aidants, modérés.</p>
          </a>
          <a href="index.php?page=boutique" class="sn-card sn-card-hover">
            <span class="sn-icone"><i class="bi bi-bag-heart"></i></span>
            <h3>Boutique solidaire</h3>
            <p>Matériel médical reconditionné ou donné, payable en dinars ou avec vos points solidaires.</p>
          </a>
        </div>
      </div>
    </section>

    <!-- Comment ça marche -->
    <section class="section pt-0">
      <div class="container">
        <div class="section-title">
          <h2>Comment ça marche ?</h2>
          <p>Trois étapes, sans paperasse.</p>
        </div>
        <div class="row gy-4 sn-etapes">
          <div class="col-md-4"><div class="sn-card sn-etape h-100"><h3 class="h5">Créez votre compte</h3><p class="text-body-secondary mb-0">En 30 secondes, avec votre e-mail ou votre compte Google. Activez Face ID pour vous reconnecter sans mot de passe.</p></div></div>
          <div class="col-md-4"><div class="sn-card sn-etape h-100"><h3 class="h5">Remplissez votre passeport</h3><p class="text-body-secondary mb-0">Fauteuil roulant, surdité, besoin d’un accompagnant : vous ne l’expliquerez plus à chaque fois.</p></div></div>
          <div class="col-md-4"><div class="sn-card sn-etape h-100"><h3 class="h5">Prenez rendez-vous</h3><p class="text-body-secondary mb-0">Le professionnel accepte votre demande depuis son espace et se prépare à votre venue.</p></div></div>
        </div>
      </div>
    </section>

    <!-- Appel aux professionnels -->
    <section class="section pt-0">
      <div class="container">
        <div class="sn-cta" data-reveal>
          <div class="row align-items-center gy-3">
            <div class="col-lg-8">
              <h2>Professionnel de santé ? Rejoignez Sanad.</h2>
              <p class="mb-0">Inscrivez-vous avec votre carte professionnelle, placez votre cabinet sur la carte et gérez vos rendez-vous, votre agenda, vos patients et vos tâches depuis votre espace.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
              <a href="index.php?page=inscription&amp;role=professionnel" class="sn-btn sn-btn-light">Créer mon espace pro <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>
        </div>
      </div>
    </section>

  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>
