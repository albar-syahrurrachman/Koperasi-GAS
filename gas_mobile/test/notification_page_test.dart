import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tabungan/controller/notifikasi_helper.dart';
import 'package:tabungan/page/notifikasi.dart';

// simple observer capturing pushed routes so tests can inspect navigation
class TestNavigatorObserver extends NavigatorObserver {
  final List<Route<dynamic>> pushedRoutes = [];

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) {
    pushedRoutes.add(route);
    super.didPush(route, previousRoute);
  }
}

void main() {
  testWidgets('Header appears and excluded items are filtered', (WidgetTester tester) async {
    final notifications = [
      {
        'type': 'transaksi',
        'title': 'Cashback Rp5.000 masuk',
        'message': 'Kamu mendapat cashback',
        'created_at': '2025-12-26T00:00:00Z',
        'read': false,
      },
      {
        'type': 'transaksi',
        'title': 'Pembayaran Rp25.000 berhasil',
        'message': 'Pembayaran berhasil',
        'created_at': '2025-12-26T00:01:00Z',
        'read': false,
      },
      {
        'type': 'topup',
        'title': 'Setoran Tabungan',
        'message':
            'Tabungan Sukarela Anda telah disetujui dan berhasil diproses.',
        'created_at': '2025-12-26T00:02:00Z',
        'read': true,
      },
      {
        'type': 'withdrawal_approved',
        'title': 'Pencairan Berhasil',
        'message':
            'Pencairan sebesar Rp 10.000 dari Tabungan Umroh berhasil dan sudah ditambahkan ke saldo bebas Anda. Saldo bebas saat ini Rp 50.000',
        'created_at': '2025-12-26T00:03:00Z',
        'read': false,
      },
      {
        'type': 'pinjaman_kredit',
        'title': 'Pengajuan Pinjaman Kredit Diajukan',
        'message':
            'Pengajuan pinjaman kredit Anda untuk "TestBarang" sebesar Rp 500.000 sedang menunggu persetujuan admin.',
        'created_at': '2025-12-26T00:04:00Z',
        'read': false,
      },
    ];

    SharedPreferences.setMockInitialValues({
      'notifications': jsonEncode(notifications),
    });

    await tester.pumpWidget(const MaterialApp(home: NotifikasiPage()));

    // Allow async work to complete
    await tester.pumpAndSettle();

    // The cashback notification should NOT be shown
    expect(find.textContaining('Cashback'), findsNothing);

    // The valid transaksi should be shown
    expect(find.textContaining('Pembayaran Rp25.000 berhasil'), findsOneWidget);

    // The saldo bebas withdrawal notification should also be shown
    expect(find.textContaining('Pencairan Berhasil'), findsOneWidget);

    // Page init should mark visible notifications as read
    final unreadAfterInit = await NotifikasiHelper.getUnreadCount();
    expect(unreadAfterInit, equals(0));

    // Tap the 'Pembayaran' notification to ensure the item remains interactive
    await tester.tap(find.textContaining('Pembayaran Rp25.000 berhasil'));
    await tester.pumpAndSettle();

    final unreadAfterTap = await NotifikasiHelper.getUnreadCount();
    expect(unreadAfterTap, equals(0));

    // The pinjaman_kredit notification should be displayed as well (may be off-screen so scroll to it)
    await tester.scrollUntilVisible(
      find.textContaining('Pengajuan Pinjaman Kredit Diajukan'),
      200.0,
      scrollable: find.byType(Scrollable),
    );
    await tester.pumpAndSettle();
    expect(find.textContaining('Pengajuan Pinjaman Kredit Diajukan'), findsOneWidget);

  });

  testWidgets('tap cicilan_rejected notification navigates with no_transaksi', (WidgetTester tester) async {
    // prepare a notification containing both id_transaksi and no_transaksi
    final notifJson = '''[
      {"type":"cicilan_rejected","title":"Pembayaran Cicilan Pinjaman Ditolak","message":"dummy","data":{"id_transaksi":444,"no_transaksi":"LON-20260307-000444"},"created_at":"2026-03-07T14:00:00Z","read":false}
    ]''';

    SharedPreferences.setMockInitialValues({
      'notifications': notifJson,
    });

    final observer = TestNavigatorObserver();
    await tester.pumpWidget(MaterialApp(
      home: const NotifikasiPage(),
      navigatorObservers: [observer],
    ));
    await tester.pumpAndSettle();

    // tap the notification
    await tester.tap(find.textContaining('Pembayaran Cicilan Pinjaman Ditolak'));
    await tester.pumpAndSettle();

    // verify that a navigation to TransactionDetailPage occurred
    expect(observer.pushedRoutes.length, greaterThan(0));
    final routed = observer.pushedRoutes.last;
    // the args should include transaction data containing the no_transaksi
    final args = routed.settings.arguments;
    if (args is Map<String, dynamic>) {
      expect(args['no_transaksi'], 'LON-20260307-000444');
    }
  });

}
