"""Selbsttest für qrcode.js: erzeugt QR-Codes für Texte aller Längen (Versionen 1 bis 10, alle acht Masken)
mit Node, rendert sie mit Pillow und liest sie mit OpenCV wieder aus.

python qrtest.py     (braucht node, Pillow und opencv-python)
"""
import json, subprocess, sys
from pathlib import Path
import cv2, numpy as np
from PIL import Image

HERE = Path(__file__).resolve().parent
base = "https://kurswahl.paulsen-gymnasium.de/hilfe?x="
texts = ["https://a.de", "HTTP://LOCALHOST:9102", "https://localhost:9102/hilfe", "Prüfung äöü ß"]
texts += [(base + "abcdefghijklmnopqrstuvwxyz0123456789" * 6)[:n] for n in (20, 26, 40, 60, 62, 80, 84, 100, 106, 122, 140, 152, 180, 213)]
js = ("const Q=require(process.argv[1]);const T=JSON.parse(require('fs').readFileSync(0,'utf8'));"
      "console.log(JSON.stringify(T.map(t=>[t,[0,1,2,3,4,5,6,7,undefined].map(k=>Q.matrix(t,k))])));")
out = subprocess.run(["node", "-e", js, str(HERE / "qrcode.js")], input=json.dumps(texts), capture_output=True, text=True, encoding="utf-8", check=True)
dets = [cv2.QRCodeDetector(), cv2.QRCodeDetectorAruco()]


def read(m):
    """Liest mit beiden OpenCV-Detektoren in mehreren Größen; ein falsch gelesener Text zählt sofort als Fehler."""
    a = np.pad(1 - np.array(m, dtype=np.uint8), 4, constant_values=1) * 255
    for scale in (8, 6, 11, 5):
        img = np.array(Image.fromarray(a).resize((a.shape[1] * scale, a.shape[0] * scale), Image.NEAREST))
        for d in dets:
            got, _, _ = d.detectAndDecode(img)
            if got:
                return got
    return ""


fails = 0
for text, mats in json.loads(out.stdout):
    for k, m in enumerate(mats):
        n = len(m)
        got = read(m)
        ok = got == text
        fails += not ok
        if not ok:
            print("FEHLER", f"Version {(n - 17) // 4}", f"Maske {k if k < 8 else 'auto'}", repr(text[:40]), "->", repr(got[:40]))
    print(f"ok  Version {(len(mats[0]) - 17) // 4:2d}  {len(text.encode()):3d} Bytes")
# zu lang muss scheitern
r = subprocess.run(["node", "-e", "const Q=require(process.argv[1]);try{Q.matrix('x'.repeat(214));console.log('kein Fehler')}catch(e){console.log('abgelehnt')}", str(HERE / "qrcode.js")], capture_output=True, text=True)
print("214 Bytes:", r.stdout.strip())
fails += r.stdout.strip() != "abgelehnt"
print("Ergebnis:", "alles gelesen" if not fails else f"{fails} Fehler")
sys.exit(1 if fails else 0)
