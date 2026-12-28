import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:kargozar_accounting/main.dart' show accountingPrintFormat, bindAccountingServer, isValidPdfBytes;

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

  test('native HTML rendering accepts complete PDF files and rejects truncated or malformed payloads', () {
    final validPdf = List<int>.filled(100, 0)
      ..setRange(0, 5, const [0x25, 0x50, 0x44, 0x46, 0x2D])
      ..setRange(94, 99, const [0x25, 0x25, 0x45, 0x4F, 0x46]);
    expect(isValidPdfBytes(validPdf), isTrue);
    expect(isValidPdfBytes(const []), isFalse);
    expect(isValidPdfBytes(List<int>.filled(99, 0)
      ..setRange(0, 5, const [0x25, 0x50, 0x44, 0x46, 0x2D])), isFalse);
    expect(isValidPdfBytes(List<int>.filled(100, 0)
      ..setRange(0, 5, const [0x25, 0x50, 0x44, 0x46, 0x2D])), isFalse);
    expect(isValidPdfBytes(List<int>.filled(100, 0)
      ..setRange(0, 5, const [0x25, 0x50, 0x44, 0x46, 0x58])
      ..setRange(94, 99, const [0x25, 0x25, 0x45, 0x4F, 0x46])), isFalse);
  });

  test('accounting print formats preserve A4, A5 and thermal roll dimensions', () {
    final a4 = accountingPrintFormat('A4', 297);
    final a5 = accountingPrintFormat('A5', 210);
    final thermal = accountingPrintFormat('80mm auto', 1200);
    expect(a4.width, closeTo(595.28, 0.1));
    expect(a4.height, closeTo(841.89, 0.1));
    expect(a5.width, closeTo(419.53, 0.1));
    expect(a5.height, closeTo(595.28, 0.1));
    expect(thermal.width, closeTo(226.77, 0.1));
    expect(thermal.height, closeTo(3401.57, 0.2));
    expect(thermal.marginLeft, closeTo(5.67, 0.1));
    final bounded = accountingPrintFormat('80mm auto', 9000);
    expect(bounded.height, closeTo(14173.23, 0.5));
  });
}
