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

# Add an opt-in notification listener for bank transaction alerts.
package_dir = root / "android" / "app" / "src" / "main" / "kotlin" / "ir" / "kargozar" / "kargozar_accounting"
package_dir.mkdir(parents=True, exist_ok=True)
main_activity = package_dir / "MainActivity.kt"
main_activity.write_text("""package ir.kargozar.kargozar_accounting

import android.content.Intent
import android.provider.Settings
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import org.json.JSONArray

class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "kargozar/bank_notifications")
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "openSettings" -> {
                        startActivity(Intent(Settings.ACTION_NOTIFICATION_LISTENER_SETTINGS))
                        result.success(true)
                    }
                    "getPending" -> {
                        val raw = getSharedPreferences("kargozar_bank_sms", MODE_PRIVATE)
                            .getString("items", "[]") ?: "[]"
                        result.success(raw)
                    }
                    "clear" -> {
                        getSharedPreferences("kargozar_bank_sms", MODE_PRIVATE)
                            .edit().putString("items", JSONArray().toString()).apply()
                        result.success(true)
                    }
                    else -> result.notImplemented()
                }
            }
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "kargozar/printer_settings")
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "openSettings" -> {
                        try {
                            startActivity(Intent(Settings.ACTION_PRINT_SETTINGS))
                            result.success(true)
                        } catch (error: Exception) {
                            result.error("PRINT_SETTINGS_UNAVAILABLE", error.message, null)
                        }
                    }
                    else -> result.notImplemented()
                }
            }
    }
}
""", encoding="utf-8")
listener = package_dir / "BankNotificationListener.kt"
listener.write_text("""package ir.kargozar.kargozar_accounting

import android.app.Notification
import android.service.notification.NotificationListenerService
import android.service.notification.StatusBarNotification
import org.json.JSONArray
import org.json.JSONObject

class BankNotificationListener : NotificationListenerService() {
    override fun onNotificationPosted(sbn: StatusBarNotification) {
        val extras = sbn.notification.extras ?: return
        val title = extras.getCharSequence(Notification.EXTRA_TITLE)?.toString()?.trim().orEmpty()
        val text = (extras.getCharSequence(Notification.EXTRA_BIG_TEXT)
            ?: extras.getCharSequence(Notification.EXTRA_TEXT))?.toString()?.trim().orEmpty()
        val combined = "$title $text"
        if (combined.length < 5 || !Regex("واریز|برداشت|انتقال|تراکنش|مانده|خرید|پرداخت|deposit|withdraw|transaction", RegexOption.IGNORE_CASE).containsMatchIn(combined)) return
        val prefs = getSharedPreferences("kargozar_bank_sms", MODE_PRIVATE)
        val items = try { JSONArray(prefs.getString("items", "[]") ?: "[]") } catch (_: Exception) { JSONArray() }
        val fingerprint = "${sbn.packageName}|${sbn.postTime}|$combined"
        for (i in 0 until items.length()) if (items.optJSONObject(i)?.optString("fingerprint") == fingerprint) return
        val item = JSONObject()
            .put("id", "notification-\${sbn.postTime}")
            .put("fingerprint", fingerprint)
            .put("packageName", sbn.packageName)
            .put("title", title)
            .put("text", text)
            .put("receivedAt", sbn.postTime)
        val updated = JSONArray()
        updated.put(item)
        for (i in 0 until items.length()) if (updated.length() < 100) updated.put(items.getJSONObject(i))
        prefs.edit().putString("items", updated.toString()).apply()
    }
}
""", encoding="utf-8")
if 'BankNotificationListener' not in text:
    text = text.replace('</application>', '''<service
            android:name=".BankNotificationListener"
            android:label="دریافت اعلان تراکنش بانکی"
            android:permission="android.permission.BIND_NOTIFICATION_LISTENER_SERVICE"
            android:exported="true">
            <intent-filter>
                <action android:name="android.service.notification.NotificationListenerService" />
            </intent-filter>
        </service>
    </application>''')
manifest.write_text(text, encoding="utf-8")
print("Configured opt-in notification listener and Flutter bridge.")

# Use a private, persistent keystore for production releases when configured.
# CI/test builds without key.properties intentionally retain Flutter's debug signing.
gradle_file = root / "android" / "app" / "build.gradle.kts"
if not gradle_file.is_file():
    raise SystemExit("Generated Android Kotlin Gradle file is missing.")
gradle = gradle_file.read_text(encoding="utf-8")
if "import org.jetbrains.kotlin.gradle.dsl.JvmTarget" not in gradle:
    gradle = "import org.jetbrains.kotlin.gradle.dsl.JvmTarget\\n" + gradle
gradle, jvm_target_migrations = re.subn(
    r"kotlinOptions\\s*\\{\\s*jvmTarget\\s*=\\s*JavaVersion\\.VERSION_(\\d+)\\.toString\\(\\)\\s*\\}",
    lambda match: "compilerOptions {\\n        jvmTarget = JvmTarget.JVM_" + match.group(1) + "\\n    }",
    gradle,
)
if "kotlinOptions {" in gradle:
    raise SystemExit("Could not migrate generated Kotlin jvmTarget to compilerOptions.")
if jvm_target_migrations:
    print("Migrated deprecated Kotlin jvmTarget configuration to compilerOptions.")
if "keystorePropertiesFile" not in gradle:
    gradle = "import java.util.Properties\n\n" + gradle
    gradle = gradle.replace(
        "android {",
        """val keystoreProperties = Properties()
val keystorePropertiesFile = rootProject.file("key.properties")
if (keystorePropertiesFile.exists()) {
    keystorePropertiesFile.inputStream().use { keystoreProperties.load(it) }
}

android {""",
        1,
    )
    if "    buildTypes {" not in gradle:
        raise SystemExit("Generated Android Gradle buildTypes block is missing.")
    gradle = gradle.replace(
        "    buildTypes {",
        """    signingConfigs {
        create("release") {
            if (keystorePropertiesFile.exists()) {
                keyAlias = keystoreProperties["keyAlias"] as String
                keyPassword = keystoreProperties["keyPassword"] as String
                storeFile = rootProject.file(keystoreProperties["storeFile"] as String)
                storePassword = keystoreProperties["storePassword"] as String
            }
        }
    }

    buildTypes {""",
        1,
    )
    gradle = gradle.replace(
        'signingConfig = signingConfigs.getByName("debug")',
        'signingConfig = if (keystorePropertiesFile.exists()) signingConfigs.getByName("release") else signingConfigs.getByName("debug")',
        1,
    )
    if 'signingConfig = if (keystorePropertiesFile.exists())' not in gradle:
        raise SystemExit("Could not configure the Android release signing block.")
    gradle_file.write_text(gradle, encoding="utf-8")
    print("Configured persistent release signing when android/key.properties exists.")

