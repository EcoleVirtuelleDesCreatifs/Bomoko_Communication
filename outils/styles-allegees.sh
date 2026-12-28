#!/usr/bin/env bash
# Refait public/assets/css/vendor.min.css et public/assets/fonts/bomoko-icones.woff2 : la partie de Bootstrap et des icônes réellement utilisée par le site public.
# À relancer si une page utilise une nouvelle classe Bootstrap ou une nouvelle icône (les tests le signalent).
# Le tableau de bord garde les fichiers complets de public/vendor.
# Prérequis : Node.js, et « pip install fonttools brotli ». Depuis la racine du projet : bash outils/styles-allegees.sh
set -euo pipefail
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
cat > "$T/purge.cjs" <<'JS'
const { PurgeCSS } = require('purgecss');
new PurgeCSS().purge({
  content: ['resources/views/{pages,partials,layouts,errors}/**/*.blade.php', 'resources/views/components/*.blade.php', 'public/assets/js/bomoko.js',
            'app/Support/HtmlCleaner.php', 'database/seeders/**/*.php', 'vendor/laravel/framework/src/Illuminate/Pagination/resources/views/bootstrap-5.blade.php'],
  css: ['public/vendor/bootstrap/bootstrap.min.css'],
  defaultExtractor: c => c.match(/[A-Za-z0-9_-]+/g) || [],
  safelist: {
    // états ajoutés par le script de Bootstrap, et classes possibles dans le texte d'un article
    standard: ['show', 'showing', 'hiding', 'fade', 'active', 'disabled', 'collapsing', 'collapsed', 'was-validated', 'pointer-event',
      'table', 'table-responsive', 'table-striped', 'table-bordered', 'table-sm', 'lead', 'small', 'img-fluid', 'rounded', 'blockquote', 'blockquote-footer',
      'figure', 'figure-img', 'figure-caption', 'text-center', 'text-start', 'text-end', 'fw-bold', 'fst-italic', 'float-start', 'float-end', 'mx-auto', 'd-block',
      'ratio', 'ratio-1x1', 'ratio-4x3', 'ratio-16x9', 'ratio-21x9'],
    greedy: [/^modal/, /^carousel/, /^::/],
  },
}).then(r => require('fs').writeFileSync(process.argv[2], r[0].css));
JS
npm install --silent --no-audit --no-fund --prefix "$T" purgecss@7
node "$T/purge.cjs" "$T/b.css"
python3 - "$T" <<'PY'
import glob, hashlib, re, subprocess, sys
t = sys.argv[1]
files = [f for d in ('pages', 'partials', 'layouts', 'errors') for f in glob.glob(f'resources/views/{d}/**/*.blade.php', recursive=True)] \
      + ['public/assets/js/bomoko.js'] + glob.glob('database/seeders/**/*.php', recursive=True)
text = '\n'.join(open(f, encoding='utf8').read() for f in files)
used = set(re.findall(r'\bbi-([a-z0-9-]*[a-z0-9])', text)) | {'linkedin', 'facebook', 'twitter-x', 'instagram', 'youtube'}
css = open('public/vendor/bootstrap-icons/bootstrap-icons.min.css', encoding='utf8').read()
codes = dict(re.findall(r'\.bi-([a-z0-9-]+)::before\{content:"\\([0-9a-f]+)"\}', css))
used = sorted(u for u in used if u in codes)
subprocess.run(['python3', '-m', 'fontTools.subset', 'public/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2', '--flavor=woff2',
                '--unicodes=' + ','.join(codes[u] for u in used), '--output-file=public/assets/fonts/bomoko-icones.woff2'], check=True)
v = hashlib.md5(open('public/assets/fonts/bomoko-icones.woff2', 'rb').read()).hexdigest()[:8]
face = f'@font-face{{font-family:bootstrap-icons;font-display:block;src:url(../fonts/bomoko-icones.woff2?v={v}) format("woff2")}}'
base = re.search(r'\.bi::before,.*?\}', css, re.S).group(0)
out = '/* Fichier généré par outils/styles-allegees.sh : ne pas modifier à la main.\n   Bootstrap 5 et Bootstrap Icons, licence MIT (getbootstrap.com) */\n' + re.sub(r'/\*!.*?\*/', '', open(f'{t}/b.css', encoding='utf8').read(), flags=re.S).strip() + face + base \
    + ''.join(f'.bi-{u}::before{{content:"\\{codes[u]}"}}' for u in used)
open('public/assets/css/vendor.min.css', 'w', encoding='utf8').write(out)
print(len(used), 'icônes,', len(out) // 1024, 'Ko')
PY
