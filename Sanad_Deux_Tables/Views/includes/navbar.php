<style>
.sanad-integration {
  position: sticky;
  top: .75rem;
  z-index: 1020;
  --bar-bg: var(--sn-surface);
  --bar-border: var(--sn-border);
  --bar-text: var(--sn-ink);
  --bar-grad: var(--sn-gradient);
  width: min(1620px, calc(100% - 2rem));
  margin: 1rem auto;
  padding: .7rem clamp(.8rem, 1.8vw, 1.65rem);
  min-height: 70px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: .55rem 1rem;
  flex-wrap: wrap;
  border: 1px solid var(--bar-border);
  border-radius: 44px;
  background: var(--bar-bg);
  color: var(--bar-text);
  box-shadow: 0 10px 30px rgba(15, 23, 42, .12);
}
.sanad-integration :is(a, button) {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 44px;
  padding: .45rem .75rem;
  border-radius: 24px;
  color: var(--bar-text);
  font-weight: 650;
  line-height: 1.25;
  text-decoration: none;
}
.sanad-integration .sanad-integration-brand {
  gap: .55rem;
  padding: 0;
  font-size: 1.4rem;
  font-weight: 800;
}
.sanad-integration-brand img { width: 37px; height: 37px; }
.sanad-integration-links,
.sanad-integration-account {
  display: flex;
  align-items: center;
  gap: .18rem;
  flex-wrap: wrap;
}
.sanad-integration-account form { margin: 0; }
.sanad-integration [aria-current="page"] {
  background: var(--bar-grad);
  color: #fff;
  padding-inline: 1rem;
}
.sanad-integration :is(a, button):hover { color: var(--bar-text); background-color: var(--sn-surface-2); }
.sanad-integration [aria-current="page"]:hover { color: #fff; }
.sanad-integration :is(a, button):focus-visible {
  outline: 2px solid #5eead4;
  outline-offset: 2px;
}
.sanad-integration button {
  background: transparent;
  border: 1px solid var(--bar-border);
  cursor: pointer;
  font: inherit;
}
.sanad-integration .sanad-theme-toggle { padding: 0; }
@media (max-width: 560px) {
  .sanad-integration { top: .5rem; border-radius: 22px; }
  .sanad-integration-links {
    order: 1;
    width: 100%;
    padding-top: .45rem;
    border-top: 1px solid var(--bar-border);
  }
  .sanad-integration { gap: .4rem; margin-block: .65rem; }
  .sanad-integration :is(a, button) { font-size: .88rem; }
  .sanad-integration .sanad-integration-brand { font-size: 1.25rem; }
}
</style>
<nav class="sanad-integration" aria-label="Navigation Sanad">
  <a class="sanad-integration-brand" href="index.php">
    <img src="Views/assets/img/sanad-icon.svg" alt=""> Sanad
  </a>
  <div class="sanad-integration-links">
    <a href="index.php?page=communaute"<?= ($currentPage ?? '') === 'communaute' ? ' aria-current="page"' : '' ?>>Communauté</a>
  </div>
  <div class="sanad-integration-account">
    <?php require __DIR__ . '/theme-toggle.php'; ?>
    <?php if (AuthController::isAdmin()): ?>
      <a href="index.php?page=admin/publications">Back Office</a>
    <?php endif; ?>
    <?php if (AuthController::isAuthenticated()): ?>
      <form method="post" action="index.php?page=deconnexion">
        <?= champCsrf((new AuthController())->getCsrfToken()) ?>
        <button type="submit">Se déconnecter</button>
      </form>
    <?php else: ?>
      <a href="index.php?page=connexion">Connexion</a>
    <?php endif; ?>
  </div>
</nav>
