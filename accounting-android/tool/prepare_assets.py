#!/usr/bin/env python3
from pathlib import Path
import shutil
ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "accounting-preview"
TARGET = Path(__file__).resolve().parents[1] / "assets" / "accounting"
FILES = ["index.html", "engine.js", "manifest.webmanifest", "icon.svg", "icons/icon-192.png", "icons/icon-512.png"]
if TARGET.exists():
    shutil.rmtree(TARGET)
for relative in FILES:
    source = SOURCE / relative
    if not source.is_file():
        raise SystemExit(f"Required accounting asset is missing: {source}")
    destination = TARGET / relative
    destination.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(source, destination)
index = TARGET / "index.html"
html = index.read_text(encoding="utf-8")
registration = "if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('./sw.js',{scope:'./',updateViaCache:'none'}).catch(()=>{}));}"
if registration in html:
    index.write_text(html.replace(registration, "/* Android package uses versioned APK assets; PWA worker is disabled. */"), encoding="utf-8")
print(f"Prepared {len(FILES)} accounting web assets in {TARGET}")
