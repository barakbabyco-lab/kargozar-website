#!/usr/bin/env python3
from pathlib import Path
import shutil
import struct
from PIL import Image, ImageChops, ImageDraw
from urllib.request import Request, urlopen

ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "accounting-preview"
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

if TARGET.exists():
    shutil.rmtree(TARGET)

for relative in FILES:
    source = SOURCE / relative
    if not source.is_file():
        raise SystemExit(f"Required accounting asset is missing: {source}")
    destination = TARGET / relative
    destination.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(source, destination)

# Remove the connected near-white page background from the approved logo.
# Flood fill starts only at the four image corners, preserving enclosed white
# details that belong to the artwork itself.
with Image.open(logo_source) as source_image:
    rgba = source_image.convert("RGBA")
    rgb = rgba.convert("RGB")
    corners = [
        (0, 0),
        (rgb.width - 1, 0),
        (0, rgb.height - 1),
        (rgb.width - 1, rgb.height - 1),
    ]
    corner_colors = [rgb.getpixel(point) for point in corners]
    background = tuple(round(sum(pixel[channel] for pixel in corner_colors) / 4) for channel in range(3))
    if min(background) < 225:
        raise SystemExit(f"Expected a near-white logo background, found corner color {background}")
    marked = rgb.copy()
    marker = (255, 0, 255)
    for point in corners:
        ImageDraw.floodfill(marked, point, marker, thresh=36)
    pixels = marked.load()
    alpha = rgba.getchannel("A")
    alpha_pixels = alpha.load()
    for y in range(rgb.height):
        for x in range(rgb.width):
            if pixels[x, y] == marker:
                alpha_pixels[x, y] = 0
    transparent_logo = Image.new("RGBA", rgba.size, (0, 0, 0, 0))
    transparent_logo.paste(rgba, (0, 0))
    transparent_logo.putalpha(alpha)
    if alpha.getbbox() is None or alpha.getextrema() == (0, 0):
        raise SystemExit("Background removal produced an empty Kargozar logo")
    # Keep the web/PWA source asset transparent too; the dashboard loads it locally.
    transparent_logo.save(logo_source, format="PNG", optimize=True)
    transparent_logo_path = TARGET / "icons" / "kargozar-logo.png"
    transparent_logo_path.parent.mkdir(parents=True, exist_ok=True)
    transparent_logo.save(transparent_logo_path, format="PNG", optimize=True)

# All Android launcher artwork and the in-app logo use the same transparent master.
master = TARGET / "icons" / "app-icon-master-1024.png"
shutil.copy2(transparent_logo_path, master)
foreground = TARGET / "icons" / "android-adaptive-foreground.png"
shutil.copy2(transparent_logo_path, foreground)

# Android 13+ monochrome launcher artwork derives its mask from visible artwork.
with Image.open(transparent_logo_path) as source_image:
    rgba = source_image.convert("RGBA")
    alpha = rgba.getchannel("A")
    rgb = rgba.convert("RGB")
    luminance = ImageChops.invert(rgb.convert("L"))
    alpha = ImageChops.multiply(alpha, luminance)
    if alpha.getbbox() is None or alpha.getextrema()[0] == alpha.getextrema()[1]:
        raise SystemExit("Could not derive a non-empty transparent mask for the official monochrome launcher icon")
    monochrome = Image.new("RGBA", rgba.size, (255, 255, 255, 0))
    monochrome.putalpha(alpha)
    monochrome_path = TARGET / "icons" / "android-adaptive-monochrome.png"
    monochrome_path.parent.mkdir(parents=True, exist_ok=True)
    monochrome.save(monochrome_path, format="PNG", optimize=True)

index = TARGET / "index.html"
html = index.read_text(encoding="utf-8")
registration = "if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('./sw.js',{scope:'./',updateViaCache:'none'}).catch(()=>{}));}"
html = html.replace(registration, "/* Android package uses versioned APK assets; PWA worker is disabled. */")
index.write_text(html, encoding="utf-8")

print(f"Prepared {len(FILES) + 3} accounting assets; official logo {width}x{height} and its monochrome launcher mask are bundled locally in {TARGET}")
