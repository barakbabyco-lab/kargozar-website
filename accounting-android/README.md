# اپلیکیشن اندروید حسابداری کارگزار
این بسته مستقل، نسخه اندرویدی برنامه حسابداری جامع را از همان رابط و موتور موجود در `accounting-preview/` اجرا می‌کند. اپلیکیشن خدمات مشتریان در پوشه `mobile/` دست‌نخورده باقی می‌ماند.
## معماری
- Flutter پوسته بومی اندروید، WebView و پل فایل را فراهم می‌کند.
- فایل‌های `index.html` و `engine.js` در زمان CI مستقیماً از `accounting-preview/` کپی می‌شوند؛ منطق حسابداری دوشاخه نمی‌شود.
- برنامه وب داخل سرور HTTP محلی loopback اجرا می‌شود تا IndexedDB و Web Crypto در secure context قابل‌اعتماد در دسترس باشند. هیچ سرور حسابداری یا همگام‌سازی ابری استفاده نمی‌شود.
- داده‌های عملیاتی در IndexedDB محلی WebView ذخیره می‌شوند.
- انتخاب فایل پشتیبان و ذخیره آن از طریق انتخابگر بومی اندروید انجام می‌شود.
- PWA service worker در بسته بومی غیرفعال است تا فایل‌های نسخه قبلی پس از به‌روزرسانی APK کش نشوند.
## ساخت محلی
```bash
python3 accounting-android/tool/prepare_assets.py
cd accounting-android
flutter create --platforms=android --project-name=kargozar_accounting --org=ir.kargozar --no-pub .
python3 tool/configure_android.py
flutter pub get
flutter analyze lib
flutter test
flutter build apk --debug
```
خروجی آزمایشی: `build/app/outputs/flutter-apk/app-debug.apk`.
## انتشار
نسخه آزمایشی APK با CI ساخته می‌شود. انتشار نهایی با امضای دائمی تا زمان تهیه و پیکربندی کلید اختصاصی امضا انجام نمی‌شود. تست بازیابی فایل و ماندگاری IndexedDB روی گوشی فیزیکی نیز دروازه لازم پیش از تحویل نهایی است.
