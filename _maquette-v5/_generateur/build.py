"""Génère le site BOMOKO (v4) dans ../bomoko-site."""
import os, re, shutil, datetime
from PIL import Image
from pages_c import PAGES
from layout import SITE

HERE = os.path.dirname(os.path.abspath(__file__))
# Le site est généré dans le dossier parent (…/bomoko-site) quand ce script est dans _generateur/
PARENT = os.path.dirname(HERE)
OUT = PARENT if os.path.isdir(os.path.join(PARENT, "assets")) else os.path.join(PARENT, "bomoko-site")

# Feuilles de style (lisible + minifiée)
for f in ("bomoko.css", "bomoko.min.css"):
    shutil.copy(os.path.join(HERE, f), f"{OUT}/assets/css/{f}")


_DIMS = {}
def _dims(path):
    """Largeur/hauteur réelles d'une image locale (évite les décalages de mise en page, CLS)."""
    if path not in _DIMS:
        full = os.path.join(OUT, path)
        try:
            if path.endswith(".svg"):
                _DIMS[path] = None
            else:
                with Image.open(full) as im:
                    _DIMS[path] = im.size
        except OSError:
            _DIMS[path] = None
    return _DIMS[path]


def add_dims(html):
    def rep(m):
        tag = m.group(0)
        if " width=" in tag:
            return tag
        d = _dims(m.group(1))
        return tag if not d else tag.replace("<img ", f'<img width="{d[0]}" height="{d[1]}" ', 1)
    return re.sub(r'<img [^>]*src="(assets/[^"]+)"[^>]*>', rep, html)


def tidy(html):
    html = re.sub(r' data-i18n="[^"]*"', "", html)
    html = html.replace('class="row g-5', 'class="row g-4 g-lg-5')          # pas de débordement mobile
    html = html.replace('<i style="visibility:hidden"></i>', '<i class="x"></i>')
    return add_dims(html)


problems = []
for slug, html in PAGES.items():
    html = tidy(html)
    t = re.search(r"<title>(.*?)</title>", html).group(1)
    d = re.search(r'<meta name="description" content="(.*?)">', html).group(1)
    if slug != "404" and not (10 <= len(t) <= 60): problems.append(f"{slug}: titre {len(t)} car.")
    if slug != "404" and not (70 <= len(d) <= 160): problems.append(f"{slug}: description {len(d)} car.")
    open(f"{OUT}/{slug}.html", "w").write(html)

# robots.txt + sitemap.xml
open(f"{OUT}/robots.txt", "w").write(f"User-agent: *\nAllow: /\nDisallow: /_generateur/\n\nSitemap: {SITE}/sitemap.xml\n")
TODAY = datetime.date.today().isoformat()
urls = "".join(f"  <url><loc>{SITE}/{'' if s == 'index' else s + '.html'}</loc><lastmod>{TODAY}</lastmod><changefreq>{'weekly' if s in ('index', 'analyses') else 'monthly'}</changefreq></url>\n"
               for s in sorted(PAGES) if s != "404")
open(f"{OUT}/sitemap.xml", "w").write(f'<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n{urls}</urlset>\n')

print(sorted(PAGES))
print("Contrôles titres/descriptions :", problems or "OK")
