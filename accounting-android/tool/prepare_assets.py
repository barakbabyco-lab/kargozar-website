#!/usr/bin/env python3
from pathlib import Path
import shutil
import struct
from urllib.request import Request, urlopen

ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "accounting-preview"
BRAND = ROOT / "mobile" / "assets" / "brand"
TARGET = Path(__file__).resolve().parents[1] / "assets" / "accounting"
LOGO_URL = "https://kargozarr.ir/wp-content/uploads/2026/12/file_0000000054e49210b51d9eef8aa71eeb.png"

# The Android package receives a local copy; it never depends on WordPress at runtime.
logo_source = SOURCE / "icons" / "kargozar-logo.png"
if not logo_source.is_file() or logo_source.stat().st_size < 100_000:
    logo_source.parent.mkdir(parents=True, exist_ok=True)
    request = Request(LOGO_URL, headers={"User-Agent": "Kargozar-Accounting-Asset-Builder/1.0"})
    with urlopen(request, timeout=60) as response:
        payload = response.read(12 * 1024 * 1024 + 1)
    if len(payload) > 12 * 1024 * 1024:
        raise SystemExit("Official Kargozar logo exceeds the 12 MiB asset limit")
    logo_source.write_bytes(payload)

data = logo_source.read_bytes()
if len(data) < 100_000 or data[:8] != b"\x89PNG\r\n\x1a\n":
    raise SystemExit("Official Kargozar logo is not a valid complete PNG")
width, height = struct.unpack(">II", data[16:24])
if width < 1000 or height < 1000 or width != height:
    raise SystemExit(f"Official Kargozar logo must be a square of at least 1000px; got {width}x{height}")

FILES = [
    "index.html",
    "engine.js",
    "manifest.webmanifest",
    "icon.svg",
    "icons/kargozar-logo.png",
    "fonts/IranianSansWeb-Regular.woff",
    "fonts/IranianSansWeb-Bold.woff",
]
BRAND_FILES = {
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

# Use the newly approved WordPress logo as the launcher master image as well.
master = TARGET / "icons" / "app-icon-master-1024.png"
master.parent.mkdir(parents=True, exist_ok=True)
shutil.copy2(logo_source, master)
foreground = TARGET / "icons" / "android-adaptive-foreground.png"
foreground.parent.mkdir(parents=True, exist_ok=True)
shutil.copy2(logo_source, foreground)

for relative, destination_relative in BRAND_FILES.items():
    source = BRAND / relative
    if not source.is_file():
        raise SystemExit(f"Required official Kargozar adaptive icon asset is missing: {source}")
    destination = TARGET / destination_relative
    destination.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(source, destination)

index = TARGET / "index.html"
html = index.read_text(encoding="utf-8")
registration = "if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('./sw.js',{scope:'./',updateViaCache:'none'}).catch(()=>{}));}"
html = html.replace(registration, "/* Android package uses versioned APK assets; PWA worker is disabled. */")
index.write_text(html, encoding="utf-8")

print(f"Prepared {len(FILES) + len(BRAND_FILES) + 1} accounting assets; official logo {width}x{height} is bundled locally in {TARGET}")
