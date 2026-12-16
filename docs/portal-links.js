(() => {
  const rawBase = String(window.EMS_PORTAL_BASE_URL || '').trim();
  const title = document.getElementById('ems-portal-status-title');
  const copy = document.getElementById('ems-portal-status-copy');
  const statusLink = document.getElementById('ems-portal-status-link');
  let base = null;

  if (rawBase) {
    try {
      const parsed = new URL(rawBase);
      const localHost = ['localhost', '127.0.0.1', '[::1]'].includes(parsed.hostname);
      if (parsed.protocol === 'https:' || (parsed.protocol === 'http:' && localHost)) {
        parsed.pathname = `${parsed.pathname.replace(/\/+$/, '')}/`;
        parsed.search = '';
        parsed.hash = '';
        base = parsed;
      }
    } catch (_) {
      // Keep the preview links safe and use the setup page when the URL is invalid.
    }
  }

  document.querySelectorAll('.ems-mobile-menu-panel a').forEach((link) => {
    link.addEventListener('click', () => {
      const menu = link.closest('details');
      if (menu) menu.open = false;
    });
  });

  if (!base) {
    if (rawBase && title && copy) {
      title.textContent = 'Portal link needs setup';
      copy.textContent = 'Use a valid HTTPS address for your PHP application, then refresh this preview.';
    }
    return;
  }

  document.querySelectorAll('[data-ems-portal-path]').forEach((link) => {
    const path = link.getAttribute('data-ems-portal-path');
    if (!path) return;
    link.href = new URL(path.replace(/^\/+/, ''), base).href;
    link.setAttribute('rel', 'noopener');
  });

  if (title) title.textContent = 'Portal destination configured';
  if (copy) copy.textContent = 'Sign-in and portal buttons open your PHP application. Confirm the live address is working before sharing it.';
  if (statusLink) {
    statusLink.href = new URL('Account/Login.php', base).href;
    statusLink.textContent = 'Open employee sign in →';
    statusLink.setAttribute('rel', 'noopener');
  }
})();
