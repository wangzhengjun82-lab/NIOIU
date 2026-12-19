import test from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, readFileSync, readdirSync } from 'node:fs';
import postcss from 'postcss';
import { compile } from './compile.mjs';

const assets = new URL('../../wp-content/themes/tenkinoko/assets/', import.meta.url);
const files = readdirSync(new URL('css/', assets))
  .filter(name => /^[\w-]+\.css$/.test(name)).map(name => 'css/' + name);

function tokens(css) {
  const result = [];
  postcss.parse(css).walk(node => {
    if (node.type === 'rule') result.push(node.selectors);
    if (node.type === 'atrule') result.push([node.name, node.params]);
    if (node.type === 'decl') {
      result.push([node.prop, node.value, Boolean(node.important)]);
    }
  });
  return result;
}

for (const file of files) {
  test(file + ' preserves ordered selectors, at-rules, values and priorities', () => {
    const source = readFileSync(new URL(file, assets), 'utf8');
    assert.doesNotMatch(source, /@font-face\b|url\([^)]*\.woff2?\b/i);
    const { css, skipped } = compile(source);
    assert.equal(skipped, 0);
    assert.deepEqual(tokens(css), tokens(source));
    assert.equal(compile(css).css, css);
  });
}

test('local images in theme stylesheets exist, including responsive and rainy variants', () => {
  for (const file of [...files, 'studio/studio.css']) {
    const url = new URL(file, assets);
    const css = readFileSync(url, 'utf8');
    for (const [, path] of css.matchAll(/url\(\s*['"]?(\.\.\/images\/[^'"\s)]+)/g)) {
      assert.ok(existsSync(new URL(path, url)), file + ' references missing ' + path);
    }
  }
});

test('index views keep shared, mixed and unknown selectors', () => {
  const shared = '.tk-entry:hover,.tk-news-sky{color:red}.tk-title-caption-extra{color:blue}';
  const news = '.is-raining .tk-news-sky{color:green}';
  const archive = '@media (max-width: 680px){.author .tk-collection-head{gap:1px}}';
  const input = news + shared + archive;
  assert.equal(compile(input, 'news').css, news + shared);
  assert.equal(compile(input, 'archive').css, shared + archive);
  assert.equal(compile(input, 'unknown').css, input);
});

test('viewer keeps dialog, zoom, hover and focus rules', () => {
  const source = readFileSync(new URL('css/cover.css', assets), 'utf8');
  const { css } = compile(source, 'viewer');
  assert.match(css, /\.tk-viewer\[open\]/);
  assert.match(css, /\.tk-viewer-canvas\.is-original/);
  assert.match(css, /\.tk-enlarge:focus-visible/);
  assert.match(css, /@media \(hover:hover\)/);
  assert.doesNotMatch(css, /\.tk-cover-panorama /);
});

test('article keeps dynamic contents, replies and generic sidebar styles', () => {
  const source = '.tk-interior:not(.single-post) .tk-reading-side{width:auto}' +
    '.tk-interior .tk-toc[hidden] + .tk-sidebar{margin:0}.tk-comments{display:block}';
  assert.equal(compile(source, 'article').css, source.slice(source.indexOf('}') + 1));
});
