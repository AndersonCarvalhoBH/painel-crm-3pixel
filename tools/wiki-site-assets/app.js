function normalizePath(p) {
  return String(p || '')
    .replaceAll('\\', '/')
    .replace(/^\.?\//, '')
    .replace(/\/{2,}/g, '/');
}

function getCurrentPageId() {
  const attr = document.body && document.body.getAttribute('data-page');
  if (attr) return normalizePath(attr);
  const parts = normalizePath(window.location.pathname);
  const idx = parts.lastIndexOf('/documentacao/site/');
  if (idx >= 0) return parts.slice(idx + '/documentacao/site/'.length);
  return parts.split('/').slice(-1)[0];
}

function highlightActiveLink() {
  const pageId = getCurrentPageId();
  const links = Array.from(document.querySelectorAll('.nav-link[href]'));
  let active = null;

  for (const a of links) {
    const href = a.getAttribute('href') || '';
    if (!href || href.startsWith('http:') || href.startsWith('https:') || href.startsWith('mailto:')) continue;
    const normHref = normalizePath(href.split('#')[0].split('?')[0]);
    const normPage = normalizePath(pageId.split('#')[0].split('?')[0]);
    if (!normHref) continue;

    // Handle relative paths: compare by filename + suffix match, since nav links are relative per page.
    if (normHref === normPage || normPage.endsWith('/' + normHref) || normHref.endsWith('/' + normPage)) {
      active = a;
      break;
    }
  }

  if (active) {
    active.classList.add('active');
    // Expand any parent <details> groups so the active page is visible.
    let el = active.parentElement;
    while (el) {
      if (el.tagName === 'DETAILS') el.open = true;
      el = el.parentElement;
    }
  }
}

function setupNavSearch() {
  const input = document.getElementById('navSearch');
  const meta = document.getElementById('navSearchMeta');
  if (!input) return;

  const links = Array.from(document.querySelectorAll('.nav-link[data-title]'));
  const groups = Array.from(document.querySelectorAll('.nav-group'));

  function updateMeta(visibleCount, total) {
    if (!meta) return;
    meta.textContent = visibleCount === total ? '' : `${visibleCount} de ${total}`;
  }

  function applyFilter(query) {
    const q = query.trim().toLowerCase();
    let visible = 0;

    for (const a of links) {
      const t = (a.getAttribute('data-title') || a.textContent || '').toLowerCase();
      const ok = !q || t.includes(q);
      a.style.display = ok ? '' : 'none';
      if (ok) visible++;
    }

    // Hide empty groups for a cleaner result.
    for (const d of groups) {
      const anyVisible = Array.from(d.querySelectorAll('.nav-link[data-title]')).some(
        (a) => a.style.display !== 'none'
      );
      d.style.display = anyVisible ? '' : 'none';
      if (q && anyVisible) d.open = true;
    }

    updateMeta(visible, links.length);
  }

  input.addEventListener('input', () => applyFilter(input.value));
  input.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') {
      input.value = '';
      applyFilter('');
    }
  });

  applyFilter('');
}

document.addEventListener('DOMContentLoaded', () => {
  highlightActiveLink();
  setupNavSearch();
});

