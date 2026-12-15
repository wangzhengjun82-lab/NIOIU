import { createHash } from 'node:crypto';
import { readFileSync, readdirSync, writeFileSync, renameSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { compile } from './compile.mjs';

const theme = new URL('../../wp-content/themes/tenkinoko/', import.meta.url);
const assets = new URL('assets/', theme);
const hash = data => createHash('sha256').update(data).digest('hex');
const manifest = {};
function publish(url, bytes) {
  // A rebuild must never truncate a file being served to another request.
  const tmp = new URL(url.href + '.tmp');
  writeFileSync(tmp, bytes);
  renameSync(tmp, url);
}

const reading = readFileSync(new URL('template-parts/reading.php', theme));
const sources = readdirSync(new URL('css/', assets))
  .filter(name => /^[\w-]+\.css$/.test(name))
  .map(name => 'css/' + name);
sources.push('fonts/article-serif/display.css');

for (const path of sources) {
  const source = readFileSync(new URL(path, assets));
  const entry = { source: hash(source) };
  const variants = ['full'];
  if (path === 'css/news.css') variants.push('news', 'archive');
  if (path === 'css/reading.css') variants.push('article');
  // Older versions also used the illustrated grid for posts. Keep their full sheet.
  if (path === 'css/cover.css' && reading.includes('<?php elseif ( $cover ) : ?>')
      && reading.includes('<?php if ( $cover && ! $is_post ) : ?>')) {
    entry.template = hash(reading);
    variants.push('viewer');
  }

  for (const variant of variants) {
    const { css, skipped } = compile(source.toString('utf8'), variant);
    const digest = hash(css).slice(0, 16);
    const name = path.replace(/\.css$/, '.' + digest + '.min.css');
    const gzip = gzipSync(css, { level: 9 });
    publish(new URL(name, assets), css);
    publish(new URL(name + '.gz', assets), gzip);
    entry[variant] = digest;
    console.log(path, variant, source.length, Buffer.byteLength(css), gzip.length, 'omitted rules:', skipped);
  }
  manifest[path] = entry;
}

// Publish last. Old HTML can still use previously hashed files.
publish(new URL('css-manifest.json', assets), JSON.stringify(manifest, null, 2) + '\n');
