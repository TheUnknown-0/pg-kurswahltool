"""Baut die Präsentation für die App (Admin-Bereich, /admin/praesentation).

    python tools/praesentation/build.py      (braucht Pillow)

Schreibt nach templates/praesentation/:
  index.html  HTML ohne Inline-Skripte (CSP: script-src 'self'), Bilder aus bilder/ als data-URI,
              Voreinstellungen als <script type="application/json" id="praes-config">;
              Platzhalter __ASSET_BASE__ und __ADMIN_URL__ setzt der PraesentationController ein
  app.js      das Skript der Präsentation (in der Quelle <script data-build="app.js">)
  qrcode.js   eigener QR-Encoder (Selbsttest: qrtest.py)
"""
import base64, io, json, re, shutil
from pathlib import Path
from PIL import Image

HERE = Path(__file__).resolve().parent
OUT = HERE.parents[1] / "templates" / "praesentation"
IMGS = {"logo": ("bilder/logo.png", 560, "png"), "start": ("bilder/planer-start.png", 1200, "webp"), "assistent": ("bilder/planer-assistent.png", 1200, "webp"),
        "kennzahlen": ("bilder/planer-kennzahlen.png", 1100, "webp"), "meldungen": ("bilder/planer-meldungen.png", 1100, "webp")}


def uri(name):
    f, w, fmt = IMGS[name]
    im = Image.open(HERE / f)
    if im.width > w:
        im = im.resize((w, round(im.height * w / im.width)), Image.LANCZOS)
    b = io.BytesIO()
    if fmt == "png":
        im.save(b, "PNG", optimize=True)
    else:
        im.convert("RGB").save(b, "WEBP", quality=88, method=6)
    return f"data:image/{fmt};base64," + base64.b64encode(b.getvalue()).decode()


src = (HERE / "praesentation.src.html").read_text(encoding="utf-8")
cache = {}
src = re.sub(r'IMG:(\w+)', lambda m: cache.setdefault(m.group(1), uri(m.group(1))), src)
assert "IMG:" not in src

# Skript der Präsentation herauslösen
m = re.search(r'<script data-build="app\.js">\n(.*?)</script>\n', src, re.S)
assert m, "Skriptblock <script data-build=\"app.js\"> fehlt"
app_js = "/* Auf Kurs zum Abitur: Skript der Präsentation. Erzeugt von tools/praesentation/build.py, nicht von Hand ändern. */\n" + m.group(1)
src = src[:m.start()] + '<script src="__ASSET_BASE__app.js"></script>\n' + src[m.end():]
src = src.replace('<script src="qrcode.js"></script>', '<script src="__ASSET_BASE__qrcode.js"></script>')

# Voreinstellungen müssen gültiges JSON sein (der Controller ersetzt Teile davon)
cfg = re.search(r'<script id="praes-config" type="application/json">(.*?)</script>', src, re.S)
assert cfg, "Block praes-config fehlt"
json.loads(cfg.group(1))

# CSP-Prüfung: keine Inline-Skripte, keine Event-Attribute, keine javascript:-Links, keine fremden Skripte
for tag in re.findall(r'<script\b[^>]*>', src):
    assert re.search(r'\ssrc="__ASSET_BASE__\w+\.js"', tag) or 'type="application/json"' in tag, f"Skript nicht CSP-tauglich: {tag}"
bad = re.findall(r'<[a-zA-Z][^>]*\son[a-z]+\s*=', src) + re.findall(r'javascript:', src, re.I)
assert not bad, f"Inline-Ereignisse oder javascript:-Links: {bad[:3]}"

html = ('<!doctype html>\n<html lang="de">\n<head>\n<meta charset="utf-8">\n'
        '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">\n'
        '<meta name="robots" content="noindex">\n<link rel="icon" href="data:,">\n' + src + '\n</html>\n')
OUT.mkdir(parents=True, exist_ok=True)
(OUT / "index.html").write_text(html, encoding="utf-8", newline="\n")
(OUT / "app.js").write_text(app_js, encoding="utf-8", newline="\n")
shutil.copyfile(HERE / "qrcode.js", OUT / "qrcode.js")
print("ok", OUT, "index.html", len(html) // 1024, "KB, app.js", len(app_js) // 1024, "KB")
