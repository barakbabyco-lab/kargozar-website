import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:kargozar_accounting/main.dart' show bindAccountingServer;

void main() {
  test('Android local server falls back when the preferred port is occupied', () async {
    final occupied = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
    HttpServer? fallback;
    try {
      fallback = await bindAccountingServer(preferredPort: occupied.port);
      expect(fallback.port, isNot(occupied.port));
      expect(fallback.address, InternetAddress.loopbackIPv4);
    } finally {
      await fallback?.close(force: true);
      await occupied.close(force: true);
    }
  });
}
