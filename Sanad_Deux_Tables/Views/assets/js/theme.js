(() => {
  const root = document.documentElement;
  const key = 'sanad-theme';
  const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
  const defaultTheme = () => systemDark.matches ? 'dark' : 'light';
  const isTheme = value => value === 'light' || value === 'dark';
  const buttons = () => document.querySelectorAll('[data-sanad-theme-toggle]');

  function apply(theme) {
    root.dataset.bsTheme = theme;
    for (const button of buttons()) {
      button.setAttribute('aria-pressed', String(theme === 'dark'));
      button.title = theme === 'dark' ? 'Passer au mode clair' : 'Passer au mode sombre';
    }
  }

  let preference;
  try { preference = localStorage.getItem(key); } catch {}
  apply(isTheme(preference) ? preference : defaultTheme());

  document.addEventListener('DOMContentLoaded', () => {
    apply(root.dataset.bsTheme);
    for (const button of buttons()) {
      button.hidden = false;
      button.addEventListener('click', () => {
        const theme = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
        apply(theme);
        try { localStorage.setItem(key, theme); } catch {}
      });
    }
  });

  window.addEventListener('storage', event => {
    if (event.key === key || event.key === null) {
      apply(isTheme(event.newValue) ? event.newValue : defaultTheme());
    }
  });
})();
