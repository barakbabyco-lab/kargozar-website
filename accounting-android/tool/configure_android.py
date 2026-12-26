#!/usr/bin/env python3
from pathlib import Path
import re
root = Path(__file__).resolve().parents[1]
manifest = root / "android" / "app" / "src" / "main" / "AndroidManifest.xml"
if not manifest.is_file():
    raise SystemExit("Flutter Android manifest was not generated.")
text = manifest.read_text(encoding="utf-8")
if "android.permission.INTERNET" not in text:
    text = text.replace("<manifest ", '<manifest xmlns:tools="http://schemas.android.com/tools" ', 1)
    text = text.replace("<application", '<uses-permission android:name="android.permission.INTERNET" />\n    <application', 1)
text = re.sub(r'android:label="[^"]*"', 'android:label="حسابداری کارگزار"', text, count=1)
text = re.sub(r'<application\b', '<application android:usesCleartextTraffic="true"', text, count=1)
manifest.write_text(text, encoding="utf-8")
print("Configured Android label, INTERNET permission and local WebView transport.")
