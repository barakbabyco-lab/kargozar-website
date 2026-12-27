#!/usr/bin/env python3
from pathlib import Path
import shutil

ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "accounting-preview"
BRAND = ROOT / "mobile" / "assets" / "brand"
TARGET = Path(__file__).resolve().parents[1] / "assets" / "accounting"

FILES = [
    "index.html",
    "engine.js",
    "manifest.webmanifest",
    "icon.svg",
    "icons/kargozar-logo.svg",
]
BRAND_FILES = {
    "app-icon-master-1024.png": "icons/app-icon-master-1024.png",
    "android-adaptive-foreground.png": "icons/android-adaptive-foreground.png",
    "android-adaptive-monochrome.png": "icons/android-adaptive-monochrome.png",
}

if TARGET.exists():
    shutil.rmtree(TARGET)

for relative in FILES:
    source = SOURCE / relative
    if not source.is_file():
        raise SystemExit(f"Required accounting asset is missing: {source}")
    destination = TARGET / relative
    destination.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(source, destination)

for relative, destination_relative in BRAND_FILES.items():
    source = BRAND / relative
    if not source.is_file():
        raise SystemExit(f"Required official Kargozar brand asset is missing: {source}")
    destination = TARGET / destination_relative
    destination.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(source, destination)

index = TARGET / "index.html"
html = index.read_text(encoding="utf-8")
registration = "if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('./sw.js',{scope:'./',updateViaCache:'none'}).catch(()=>{}));}"
if registration in html:
    index.write_text(
        html.replace(registration, "/* Android package uses versioned APK assets; PWA worker is disabled. */"),
        encoding="utf-8",
    )

print(f"Prepared {len(FILES) + len(BRAND_FILES)} accounting web and official brand assets in {TARGET}")
