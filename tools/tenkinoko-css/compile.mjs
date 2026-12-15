import postcss from 'postcss';

// Positive matches only. Unknown, mixed and dynamic rules stay in the stylesheet.
const archiveOnly = /^(?:\.(?:tag|author|date|archive) |\.tk-archive-description(?![\w-])|\.tk-collection:not\(\.tk-collection-news\) )/;
const newsOnly = /^(?:\.tk-interior\.blog|(?:\.tk-interior )?\.tk-collection-news|(?:\.is-raining )?\.tk-news-sky|\.tk-title-caption)(?![\w-])/;
const otherReading = /^\.tk-interior(?::not\(\.single-post\)|:is\(\.page:not\(\.home\),\.attachment\)) /;
const illustrated = /^(?:\.tk-interior )?(?:\.tk-illustrated|\.tk-cover-(?:compact|upright|panorama)|:is\(\.tk-cover-upright,\.tk-cover-compact\))(?![\w-])/;

const omit = {
  news: archiveOnly,
  archive: newsOnly,
  article: otherReading,
  viewer: illustrated,
};

export function compile(source, variant = 'full') {
  const root = postcss.parse(source);
  let skipped = 0;
  const exclude = omit[variant];
  if (exclude) {
    root.walkRules(rule => {
      if (rule.selectors.every(selector => exclude.test(selector))) {
        rule.remove();
        skipped++;
      }
    });
  }
  root.walkComments(comment => {
    if (!comment.text.startsWith('!')) comment.remove();
  });

  // Leave selector tokens, calc operators, fallbacks, strings and data URIs intact.
  root.walk(node => {
    node.raws.before = '';
    if (node.type === 'decl') {
      node.raws.between = ':';
      if (node.prop === 'unicode-range' && /^[Uu+0-9a-fA-F?,\s-]+$/.test(node.value)) {
        node.value = node.value.replace(/,\s+/g, ',');
      }
    } else if (node.nodes) {
      node.raws.between = '';
      node.raws.after = '';
      node.raws.semicolon = false;
      if (node.type === 'atrule' && node.name === 'media' && !node.nodes.length) node.remove();
    }
  });
  root.raws.after = '';
  return { css: root.toString(), skipped };
}
