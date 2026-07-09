/* eslint-disable no-console */
// Build a static HTML site from markdown files in documentacao/wiki.
//
// Usage:
//   node tools/build-wiki-site.js
//   node tools/build-wiki-site.js --clean
//
// Output:
//   documentacao/site/index.html + converted pages mirroring the wiki tree.

const fs = require('fs');
const path = require('path');
const { marked } = require('marked');

const ROOT = path.resolve(__dirname, '..');
const INPUT_DIR = path.join(ROOT, 'documentacao', 'wiki');
const OUTPUT_DIR = path.join(ROOT, 'documentacao', 'site');
const ASSETS_DIR = path.join(OUTPUT_DIR, 'assets');

const args = new Set(process.argv.slice(2));

function posixPath(p) {
  return p.split(path.sep).join('/');
}

function ensureDir(dirPath) {
  fs.mkdirSync(dirPath, { recursive: true });
}

function rimrafSafe(dirPath) {
  if (!fs.existsSync(dirPath)) return;
  fs.rmSync(dirPath, { recursive: true, force: true });
}

function escapeHtml(s) {
  return String(s)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

function readUtf8(filePath) {
  return fs.readFileSync(filePath, 'utf8');
}

function listFilesRecursive(dirPath) {
  const out = [];
  const entries = fs.readdirSync(dirPath, { withFileTypes: true });
  for (const ent of entries) {
    const full = path.join(dirPath, ent.name);
    if (ent.isDirectory()) {
      out.push(...listFilesRecursive(full));
    } else if (ent.isFile()) {
      out.push(full);
    }
  }
  return out;
}

function extractTitleFromMarkdown(md, fallback) {
  // First H1 wins.
  const m = md.match(/^\s*#\s+(.+?)\s*$/m);
  if (m && m[1]) return m[1].trim();
  return fallback;
}

function stripMdExtension(p) {
  return p.replace(/\.md$/i, '');
}

function mdToHtml(md) {
  // Convert relative .md links to .html links.
  const renderer = new marked.Renderer();
  const origLink = renderer.link;
  renderer.link = function (href, title, text) {
    let nextHref = href || '';
    nextHref = nextHref.replace(/\.md(?=([#?].*)?$)/i, '.html');
    return origLink.call(this, nextHref, title, text);
  };

  // Keep code blocks as-is; styling handled by CSS.
  marked.setOptions({
    gfm: true,
    breaks: false,
    headerIds: true,
    mangle: false,
    renderer,
  });

  return marked.parse(md);
}

function buildTree(pages) {
  // pages: [{srcRel, outRel, title}]
  const root = { type: 'dir', name: '', path: '', children: new Map(), page: null };

  for (const p of pages) {
    const parts = p.srcRel.split('/'); // already posix
    let node = root;
    for (let i = 0; i < parts.length; i++) {
      const part = parts[i];
      const isLast = i === parts.length - 1;
      if (isLast) {
        node.children.set(part, { type: 'page', name: part, path: parts.slice(0, i + 1).join('/'), page: p });
      } else {
        if (!node.children.has(part)) {
          node.children.set(part, {
            type: 'dir',
            name: part,
            path: parts.slice(0, i + 1).join('/'),
            children: new Map(),
            page: null,
          });
        }
        node = node.children.get(part);
      }
    }
  }

  return root;
}

function sortChildren(map) {
  const arr = Array.from(map.values());
  arr.sort((a, b) => {
    // Directories before pages, then case-insensitive name.
    if (a.type !== b.type) return a.type === 'dir' ? -1 : 1;
    return a.name.toLowerCase().localeCompare(b.name.toLowerCase());
  });
  return arr;
}

function renderNavHtml(treeRoot, currentOutAbs) {
  const currentOutDir = path.dirname(currentOutAbs);

  function hrefTo(targetOutAbs) {
    const rel = path.relative(currentOutDir, targetOutAbs);
    return posixPath(rel || '.');
  }

  function renderNode(node, depth) {
    if (node.type === 'page') {
      const targetAbs = path.join(OUTPUT_DIR, node.page.outRel);
      const href = hrefTo(targetAbs);
      const label = node.page.title || stripMdExtension(node.name);
      const safeLabel = escapeHtml(label);
      const safeHref = escapeHtml(href);
      return `<a class="nav-link" href="${safeHref}" data-title="${safeLabel}">${safeLabel}</a>`;
    }

    // Directory
    const name = node.name || 'Wiki';
    const label = escapeHtml(name.replaceAll('-', ' '));
    const children = sortChildren(node.children).map((c) => renderNode(c, depth + 1)).join('\n');

    // Keep top-level groups open by default for usability.
    const openAttr = depth <= 1 ? ' open' : '';
    return `
<details class="nav-group"${openAttr}>
  <summary class="nav-group-title">${label}</summary>
  <div class="nav-group-items">
    ${children}
  </div>
</details>`.trim();
  }

  const rootChildren = sortChildren(treeRoot.children)
    .map((c) => renderNode(c, 1))
    .join('\n');

  // Add quick links.
  const homeAbs = path.join(OUTPUT_DIR, 'Home.html');
  const indexAbs = path.join(OUTPUT_DIR, 'index.html');
  const quick = `
<div class="nav-quick">
  <a class="nav-link nav-link-quick" href="${escapeHtml(hrefTo(indexAbs))}">Início</a>
  <a class="nav-link nav-link-quick" href="${escapeHtml(hrefTo(homeAbs))}">Home (Wiki)</a>
</div>`.trim();

  return `
<nav class="nav">
  ${quick}
  ${rootChildren}
</nav>`.trim();
}

function renderPageTemplate({ title, navHtml, contentHtml, relToRoot, pageId, breadcrumbsHtml }) {
  const safeTitle = escapeHtml(title);
  const safeRelToRoot = escapeHtml(relToRoot);
  const safePageId = escapeHtml(pageId);

  return `<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>${safeTitle} | Wiki Painel CRM 3 Pixel</title>
  <link rel="stylesheet" href="${safeRelToRoot}assets/style.css">
  <script defer src="${safeRelToRoot}assets/app.js"></script>
</head>
<body data-page="${safePageId}">
  <div class="layout">
    <aside class="sidebar">
      <div class="brand">
        <div class="brand-title">Painel CRM 3 Pixel</div>
        <div class="brand-sub">Documentação (Wiki)</div>
      </div>
      <div class="search">
        <input id="navSearch" class="search-input" type="search" placeholder="Buscar na navegação..." autocomplete="off">
        <div id="navSearchMeta" class="search-meta"></div>
      </div>
      ${navHtml}
    </aside>
    <main class="main">
      <header class="topbar">
        <div class="breadcrumbs">${breadcrumbsHtml}</div>
      </header>
      <article class="doc">
        ${contentHtml}
      </article>
      <footer class="footer">
        <div>Gerado automaticamente a partir de <code>documentacao/wiki</code>.</div>
      </footer>
    </main>
  </div>
</body>
</html>`;
}

function breadcrumbsFromSrcRel(srcRel) {
  const parts = srcRel.split('/');
  const crumbs = [];
  let acc = '';
  for (const part of parts) {
    acc = acc ? `${acc}/${part}` : part;
    crumbs.push({ label: part.replace(/\.md$/i, ''), path: acc });
  }
  const items = crumbs
    .map((c, idx) => {
      const label = escapeHtml(c.label.replaceAll('-', ' '));
      if (idx === crumbs.length - 1) return `<span class="crumb current">${label}</span>`;
      return `<span class="crumb">${label}</span>`;
    })
    .join('<span class="sep">/</span>');
  return items;
}

function writeAssets() {
  ensureDir(ASSETS_DIR);
  fs.writeFileSync(
    path.join(ASSETS_DIR, 'style.css'),
    readUtf8(path.join(ROOT, 'tools', 'wiki-site-assets', 'style.css')),
    'utf8'
  );
  fs.writeFileSync(
    path.join(ASSETS_DIR, 'app.js'),
    readUtf8(path.join(ROOT, 'tools', 'wiki-site-assets', 'app.js')),
    'utf8'
  );
}

function computeRelToRoot(outRel) {
  const depth = outRel.split('/').length - 1;
  if (depth <= 0) return './';
  return '../'.repeat(depth);
}

function main() {
  if (!fs.existsSync(INPUT_DIR)) {
    console.error(`Input dir not found: ${INPUT_DIR}`);
    process.exit(1);
  }

  if (args.has('--clean')) {
    rimrafSafe(OUTPUT_DIR);
    console.log(`Cleaned: ${OUTPUT_DIR}`);
    return;
  }

  ensureDir(OUTPUT_DIR);

  const mdFilesAbs = listFilesRecursive(INPUT_DIR).filter((p) => p.toLowerCase().endsWith('.md'));
  const pages = mdFilesAbs.map((abs) => {
    const srcRel = posixPath(path.relative(INPUT_DIR, abs));
    const outRel = stripMdExtension(srcRel) + '.html';
    const md = readUtf8(abs);
    const fallbackTitle = stripMdExtension(path.basename(srcRel));
    const title = extractTitleFromMarkdown(md, fallbackTitle);
    return { abs, srcRel, outRel, title };
  });

  const tree = buildTree(pages);

  // Assets are stored under tools/wiki-site-assets and copied into documentacao/site/assets.
  writeAssets();

  // Convert each markdown file to an HTML page with a consistent layout.
  for (const p of pages) {
    const outAbs = path.join(OUTPUT_DIR, p.outRel);
    ensureDir(path.dirname(outAbs));

    const md = readUtf8(p.abs);
    const contentHtml = `<div class="markdown">${mdToHtml(md)}</div>`;

    const navHtml = renderNavHtml(tree, outAbs);
    const relToRoot = computeRelToRoot(p.outRel);
    const pageId = p.outRel;
    const breadcrumbsHtml = breadcrumbsFromSrcRel(p.srcRel);

    const html = renderPageTemplate({
      title: p.title,
      navHtml,
      contentHtml,
      relToRoot,
      pageId,
      breadcrumbsHtml,
    });

    fs.writeFileSync(outAbs, html, 'utf8');
  }

  // index.html -> Home.html (if present), else first page.
  const home = pages.find((p) => p.srcRel.toLowerCase() === 'home.md') || pages[0];
  const indexHtml = `<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta http-equiv="refresh" content="0; url=${escapeHtml(home ? home.outRel : 'Home.html')}">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Wiki Painel CRM 3 Pixel</title>
</head>
<body>
  <p>Redirecionando...</p>
</body>
</html>`;
  fs.writeFileSync(path.join(OUTPUT_DIR, 'index.html'), indexHtml, 'utf8');

  console.log(`Built ${pages.length} pages -> ${OUTPUT_DIR}`);
  console.log(`Open: ${path.join(OUTPUT_DIR, 'index.html')}`);
}

main();

