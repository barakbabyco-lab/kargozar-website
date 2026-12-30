import 'dart:convert';
import 'dart:io';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:share_plus/share_plus.dart';
import 'package:printing/printing.dart';
import 'package:pdf/pdf.dart';
import 'package:webview_flutter/webview_flutter.dart';

bool isValidPdfBytes(List<int> bytes) {
  if (bytes.length < 100 || bytes[0] != 0x25 || bytes[1] != 0x50 ||
      bytes[2] != 0x44 || bytes[3] != 0x46 || bytes[4] != 0x2D) {
    return false;
  }
  final tailStart = bytes.length > 1024 ? bytes.length - 1024 : 0;
  return String.fromCharCodes(bytes.sublist(tailStart)).contains('%%EOF');
}

PdfPageFormat accountingPrintFormat(String paper, double heightMm) {
  if (paper == 'A5-Landscape') return PdfPageFormat.a5.landscape;
  if (paper == 'A4-Landscape') return PdfPageFormat.a4.landscape;
  if (paper == 'A5') return PdfPageFormat.a5;
  if (paper == '80mm auto') {
    final safeHeight = heightMm.clamp(100.0, 5000.0).toDouble();
    return PdfPageFormat(80 * PdfPageFormat.mm, safeHeight * PdfPageFormat.mm,
      marginAll: 2 * PdfPageFormat.mm);
  }
  return PdfPageFormat.a4;
}

Future<HttpServer> bindAccountingServer({int preferredPort = 17654}) async {
  try {
    return await HttpServer.bind(InternetAddress.loopbackIPv4, preferredPort);
  } on SocketException {
    return HttpServer.bind(InternetAddress.loopbackIPv4, 0);
  }
}

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(
    statusBarColor: Color(0xFF090A0D), statusBarIconBrightness: Brightness.light,
    systemNavigationBarColor: Color(0xFF090A0D), systemNavigationBarIconBrightness: Brightness.light));
  runApp(const KargozarAccountingApp());
}
class KargozarAccountingApp extends StatelessWidget {
  const KargozarAccountingApp({super.key});
  @override Widget build(BuildContext context) => MaterialApp(
    debugShowCheckedModeBanner: false, title: 'حسابداری کارگزار',
    theme: ThemeData(brightness: Brightness.dark, scaffoldBackgroundColor: const Color(0xFF090A0D),
      colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFFE30613), brightness: Brightness.dark)),
    home: const AccountingHome());
}
class AccountingHome extends StatefulWidget {
  const AccountingHome({super.key});
  @override State<AccountingHome> createState() => _AccountingHomeState();
}
class _AccountingHomeState extends State<AccountingHome> with WidgetsBindingObserver {
  HttpServer? _server;
  WebViewController? _webView;
  String? _error;
  bool _ready = false;
  DateTime? _lastBackPress;
  bool _backHandling = false;
  static const _exitBackWindow = Duration(seconds: 2);
  static const _localPort = 17654;
  static const _assetFiles = <String, String>{
    'index.html': 'text/html; charset=utf-8', 'engine.js': 'text/javascript; charset=utf-8',
    'manifest.webmanifest': 'application/manifest+json', 'icon.svg': 'image/svg+xml',
    'icons/kargozar-logo.png': 'image/png',
    'fonts/IranianSansWeb-Regular.woff': 'font/woff',
    'fonts/IranianSansWeb-Bold.woff': 'font/woff'};
  @override void initState() { super.initState(); WidgetsBinding.instance.addObserver(this); _start(); }
  @override void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && _webView != null) _syncBankNotifications(_webView!);
  }

  Future<void> _start() async {
    try {
      final server = await bindAccountingServer(preferredPort: _localPort);
      _server = server;
      server.listen(_serveAsset, onError: (Object error) {});
      final controller = WebViewController();
      await controller.setJavaScriptMode(JavaScriptMode.unrestricted);
      await controller.setBackgroundColor(const Color(0xFF090A0D));
      await controller.addJavaScriptChannel('KargozarAndroid',
        onMessageReceived: (message) => _handleBridge(message.message));
      await controller.setNavigationDelegate(NavigationDelegate(
        onNavigationRequest: (request) {
          final uri = Uri.tryParse(request.url);
          if (uri != null && (uri.host == '127.0.0.1' || uri.host == 'localhost')) return NavigationDecision.navigate;
          return NavigationDecision.prevent;
        },
        onPageFinished: (_) => _installAndroidBridge(controller),
        onWebResourceError: (error) {
          if (error.isForMainFrame == true && mounted) setState(() => _error = 'بارگذاری برنامه ناموفق بود: ${error.description}');
        }));
      if (mounted) setState(() => _webView = controller);
      await controller.loadRequest(Uri(scheme: 'http', host: '127.0.0.1', port: server.port, path: '/index.html'));
      if (mounted) setState(() => _ready = true);
    } catch (error) {
      if (mounted) setState(() => _error = 'راه‌اندازی برنامه ناموفق بود: $error');
    }
  }

  Future<void> _serveAsset(HttpRequest request) async {
    final path = request.uri.pathSegments.join('/');
    final asset = _assetFiles[path];
    if (asset == null) { request.response.statusCode = HttpStatus.notFound; await request.response.close(); return; }
    try {
      final data = await rootBundle.load('assets/accounting/$path');
      request.response.headers.contentType = ContentType.parse(asset);
      request.response.headers.set(HttpHeaders.cacheControlHeader, 'no-store');
      request.response.headers.set('X-Content-Type-Options', 'nosniff');
      request.response.add(data.buffer.asUint8List(data.offsetInBytes, data.lengthInBytes));
    } catch (_) { request.response.statusCode = HttpStatus.notFound; }
    await request.response.close();
  }

  static const MethodChannel _bankNotificationChannel = MethodChannel('kargozar/bank_notifications');
  static const MethodChannel _printerSettingsChannel = MethodChannel('kargozar/printer_settings');

  Future<void> _syncBankNotifications(WebViewController controller) async {
    try {
      final raw = await _bankNotificationChannel.invokeMethod<String>('getPending');
      if (raw == null || raw.isEmpty) return;
      final items = jsonDecode(raw);
      await controller.runJavaScript('window.__kargozarImportBankNotifications && window.__kargozarImportBankNotifications(${jsonEncode(items)});');
    } catch (_) {}
  }

  Future<void> _installAndroidBridge(WebViewController controller) async {
    const script = r"""
      (() => {
        if (window.__kargozarAndroidBridgeInstalled) return;
        window.__kargozarAndroidBridgeInstalled = true;
        document.addEventListener('click', event => {
          const input = event.target.closest && event.target.closest('input[type="file"]');
          if (input) { event.preventDefault(); event.stopImmediatePropagation(); KargozarAndroid.postMessage(JSON.stringify({type:'pickBackup'})); return; }
          const anchor = event.target.closest && event.target.closest('a[download]');
          if (anchor && anchor.href && anchor.href.startsWith('blob:')) {
            event.preventDefault(); event.stopImmediatePropagation();
            fetch(anchor.href).then(response => response.blob()).then(blob => {
              const reader = new FileReader();
              reader.onload = () => KargozarAndroid.postMessage(JSON.stringify({
                type:'saveBackup', name:anchor.download || 'kargozar-backup.json',
                mime:blob.type || 'application/json', data:String(reader.result).split(',')[1] || ''
              }));
              reader.readAsDataURL(blob);
            }).catch(() => alert('آماده‌سازی فایل پشتیبان ناموفق بود.'));
          }
        }, true);
        Object.defineProperty(navigator, 'canShare', {configurable:true, value:payload => !!(payload && payload.files && payload.files.length)});
        Object.defineProperty(navigator, 'share', {configurable:true, value:async payload => {
          const file = payload.files && payload.files[0];
          if (!file) throw new Error('فایل پشتیبان انتخاب نشده است.');
          const bytes = new Uint8Array(await file.arrayBuffer());
          let binary = '';
          for (let offset=0; offset<bytes.length; offset+=32768) binary += String.fromCharCode(...bytes.subarray(offset, offset+32768));
          KargozarAndroid.postMessage(JSON.stringify({type:'shareBackup', name:file.name || 'kargozar-backup.json', mime:file.type || 'application/octet-stream', text:payload.text || 'فایل حسابداری کارگزار', data:btoa(binary)}));
        }});
        window.__kargozarReceiveBackup = (name, encoded) => {
          const input = document.getElementById('backupFile');
          if (!input) { alert('فرم بازیابی هنوز آماده نیست. دوباره تلاش کنید.'); return; }
          const raw = atob(encoded), bytes = new Uint8Array(raw.length);
          for (let i=0; i<raw.length; i++) bytes[i] = raw.charCodeAt(i);
          const transfer = new DataTransfer(); transfer.items.add(new File([bytes], name, {type:'application/json'}));
          input.files = transfer.files; input.dispatchEvent(new Event('change', {bubbles:true}));
        };
        window.__kargozarAndroidBack = () => {
          const workbench = document.getElementById('workbench');
          if (workbench && !workbench.hidden) {
            // The workbench is a full-screen layer over the current module.
            // Its own Back control restores that underlying screen; never
            // remove arbitrary DOM children, which can destroy the active form.
            const backButton = workbench.querySelector('#wclose');
            if (backButton) backButton.click();
            else { workbench.hidden = true; workbench.replaceChildren(); }
            return true;
          }
          const wizard = document.getElementById('wizard');
          if (wizard && !wizard.classList.contains('hidden')) {
            if (typeof wizardStep !== 'undefined' && wizardStep > 1) {
              wizardStep--;
              drawWizard();
            } else {
              wizard.classList.add('hidden');
            }
            return true;
          }
          const detail = document.getElementById('detailPage');
          if (detail && !detail.classList.contains('hidden')) {
            document.getElementById('detailBack')?.click();
            return true;
          }
          const section = document.getElementById('sectionPage');
          if (section && !section.classList.contains('hidden')) {
            document.getElementById('homeBack')?.click();
            return true;
          }
          return false;
        };
      })();
    """;
    try { await controller.runJavaScript(script); await _syncBankNotifications(controller); } catch (_) {}
  }

  Future<void> _handleBridge(String raw) async {
    try {
      final message = jsonDecode(raw) as Map<String, dynamic>;
      final type = message['type'];
      if (type == 'openPrinterSettings') {
        await _printerSettingsChannel.invokeMethod<bool>('openSettings');
      } else if (type == 'enableBankNotificationAccess') {
        await _bankNotificationChannel.invokeMethod<bool>('openSettings');
      } else if (type == 'syncBankNotifications') {
        final controller = _webView;
        if (controller != null) await _syncBankNotifications(controller);
      } else if (type == 'pickBackup') {
        final result = await FilePicker.platform.pickFiles(type: FileType.custom, allowedExtensions: const ['json'], withData: true);
        if (result == null || result.files.isEmpty) return;
        final file = result.files.single;
        final bytes = file.bytes;
        if (bytes == null) throw Exception('خواندن فایل انتخاب‌شده ناموفق بود.');
        final js = 'window.__kargozarReceiveBackup(${jsonEncode(file.name)},${jsonEncode(base64Encode(bytes))});';
        await _webView?.runJavaScript(js);
      } else if (type == 'saveBackup') {
        final bytes = base64Decode(message['data'] as String);
        final name = (message['name'] as String?) ?? 'kargozar-backup.json';
        final saved = await FilePicker.platform.saveFile(dialogTitle: 'ذخیره نسخه پشتیبان حسابداری',
          fileName: name, type: FileType.custom, allowedExtensions: const ['json'], bytes: Uint8List.fromList(bytes));
        if (saved != null && mounted) {
          ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('فایل پشتیبان ذخیره شد.')));
        }
      } else if (type == 'renderHtmlPdf') {
        final id = message['id'] as String;
        try {
          final html = message['html'] as String;
          final paper = (message['paper'] as String?) ?? 'A4';
          final heightMm = (message['heightMm'] as num?)?.toDouble() ?? 297.0;
          final format = accountingPrintFormat(paper, heightMm);
          final port = _server?.port ?? _localPort;
          // Keep the native HTML renderer for CSS-grid, custom-font and RTL fidelity; migrate only after a parity-tested replacement exists.
          // ignore: deprecated_member_use
          final bytes = await Printing.convertHtml(
            html: html,
            baseUrl: 'http://127.0.0.1:$port/',
            format: format,
          );
          if (!isValidPdfBytes(bytes)) {
            throw Exception('خروجی موتور چاپ، PDF معتبر نیست.');
          }
          await _webView?.runJavaScript(
            'window.__kargozarPdfResponse?.(${jsonEncode(id)}, ${jsonEncode(base64Encode(bytes))}, null);');
        } catch (error) {
          await _webView?.runJavaScript(
            'window.__kargozarPdfResponse?.(${jsonEncode(id)}, null, ${jsonEncode(error.toString())});');
          rethrow;
        }
      } else if (type == 'printFile') {
        final bytes = base64Decode(message['data'] as String);
        final name = (message['name'] as String?) ?? 'kargozar-document.pdf';
        await Printing.layoutPdf(name: name, onLayout: (_) async => Uint8List.fromList(bytes));
      } else if (type == 'shareBackup') {
        final bytes = base64Decode(message['data'] as String);
        final name = (message['name'] as String?) ?? 'kargozar-backup.json';
        await Share.shareXFiles([XFile.fromData(Uint8List.fromList(bytes), name: name, mimeType: (message['mime'] as String?) ?? 'application/octet-stream')],
          text: (message['text'] as String?) ?? 'فایل حسابداری کارگزار');
      }
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('عملیات فایل انجام نشد: $error')));
    }
  }

  Future<bool> _handleBack() async {
    // Prevent overlapping asynchronous WebView bridge calls from consuming
    // one physical Back press more than once.
    if (_backHandling) return false;
    _backHandling = true;
    try {
      final controller = _webView;
      if (controller != null) {
        try {
          final handled = await controller.runJavaScriptReturningResult(
            'window.__kargozarAndroidBack ? window.__kargozarAndroidBack() : false');
          if (handled == true || handled.toString() == 'true') {
            _lastBackPress = null;
            if (mounted) ScaffoldMessenger.of(context).hideCurrentSnackBar();
            return false;
          }
        } catch (_) {
          // A failed bridge must never fall through to WebView/browser history:
          // this app has a single local page and history navigation can close it.
        }
      }
      if (!mounted) return false;
      final now = DateTime.now();
      final last = _lastBackPress;
      if (last != null && now.difference(last) <= _exitBackWindow) {
        _lastBackPress = null;
        ScaffoldMessenger.of(context).hideCurrentSnackBar();
        return true;
      }
      _lastBackPress = now;
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(const SnackBar(
          content: Text('برای خروج از برنامه، کلید بازگشت را دوباره فشار دهید.'),
          duration: _exitBackWindow,
          behavior: SnackBarBehavior.floating,
        ));
      return false;
    } finally {
      _backHandling = false;
    }
  }
  @override void dispose() { WidgetsBinding.instance.removeObserver(this); _server?.close(force: true); super.dispose(); }

  @override Widget build(BuildContext context) {
    if (_error != null) {
      return Scaffold(body: Center(child: Padding(padding: const EdgeInsets.all(24),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          const Icon(Icons.error_outline, size: 44), const SizedBox(height: 16),
          Text(_error!, textAlign: TextAlign.center), const SizedBox(height: 16),
          FilledButton(onPressed: () { _server?.close(force: true); setState(() { _error = null; _ready = false; }); _start(); }, child: const Text('تلاش دوباره'))]))));
    }
    if (!_ready || _webView == null) {
      return const Scaffold(body: Center(child: CircularProgressIndicator(color: Color(0xFFE30613))));
    }
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (didPop) return;
        _handleBack().then((shouldPop) {
          if (shouldPop && mounted) SystemNavigator.pop();
        });
      },
      child: Scaffold(
        body: Padding(
          padding: EdgeInsets.only(top: MediaQuery.of(context).viewPadding.top),
          child: WebViewWidget(controller: _webView!),
        ),
      ),
    );
  }
}
