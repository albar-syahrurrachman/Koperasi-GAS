import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:tabungan/utils/currency_format.dart';
import 'package:tabungan/utils/custom_toast.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/controller/notifikasi_helper.dart';
import 'dart:async';
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:tabungan/config/api.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class TabunganPage extends StatefulWidget {
  final VoidCallback? onBackToDashboard;

  const TabunganPage({Key? key, this.onBackToDashboard}) : super(key: key);

  @override
  State<TabunganPage> createState() => _TabunganPageState();
}

class _TabunganPageState extends State<TabunganPage>
    with WidgetsBindingObserver {
  final GlobalKey _jenisKey = GlobalKey();
  final GlobalKey _periodeKey = GlobalKey();

  Timer? _pollTimer;
  int _pollAttempts = 0;

  // =========================================================
  // Jenis yang TIDAK bisa dicairkan (simpanan wajib koperasi)
  // =========================================================
  static const _jenisNonCairable = {'Simpanan Pokok', 'Simpanan Wajib'};
static const List<String> _jenisFilterAllowedOrder = [
    'Tabungan Sukarela',
    'Dividen',
    'SHU',
    'Tabungan Pelajar',
    'Tabungan Lebaran',
    'Tabungan Qurban',
    'Tabungan Aqiqah',
    'Tabungan Umroh',
    'Tabungan Investasi',
    'Tabungan Daerah',
  ];

  bool _isExcludedFromUserSaldo(String jenis) =>
      _jenisNonCairable.contains(jenis);

  bool _isAllowedJenisFilter(String jenis) =>
      _jenisFilterAllowedOrder.contains(jenis.trim());

  int _getSaldoSukarelaFromTotals(Map<String, int> totalsByJenis) {
    return (totalsByJenis['Tabungan Sukarela'] ??
        totalsByJenis['Simpanan Sukarela'] ??
        totalsByJenis['Tabungan Reguler'] ??
        0);
  }

void _syncDashboardSaldoSukarela(Map<String, int> totalsByJenis) {
    final saldoSukarela = _getSaldoSukarelaFromTotals(totalsByJenis);
    final saldoDividen = totalsByJenis['Dividen'] ?? 0;
    final saldoSHU = totalsByJenis['SHU'] ?? 0;
    try {
      final cUser = Get.find<CUser>();
      cUser.setSaldoSukarela(saldoSukarela.toDouble());
      cUser.setSaldoDividen(saldoDividen.toDouble());
      cUser.setSaldoSHU(saldoSHU.toDouble());
    } catch (_) {
      // Dashboard controller might not be available in this route context.
    }
  }

  int _calculateUserTabunganTotal(Map<String, int> totalsByJenis) {
    var total = 0;
    totalsByJenis.forEach((jenis, value) {
      if (_isAllowedJenisFilter(jenis)) {
        total += value;
      }
    });
    return total;
  }

  List<String> _buildJenisFilterOptions() {
    final options = List<String>.from(_jenisFilterAllowedOrder);
    options.sort((a, b) => a.toLowerCase().compareTo(b.toLowerCase()));
    return options;
  }

  String formatTanggal(String? raw) {
    if (raw == null) return '-';
    try {
      final dt = DateTime.parse(raw);
      final d = dt.day.toString().padLeft(2, '0');
      final m = dt.month.toString().padLeft(2, '0');
      final y = dt.year.toString();
      final h = dt.hour.toString().padLeft(2, '0');
      final min = dt.minute.toString().padLeft(2, '0');
      final s = dt.second.toString().padLeft(2, '0');
      return '$d-$m-$y | $h:$min:$s';
    } catch (e) {
      return raw;
    }
  }

  List<Map<String, dynamic>> _sortRincianJenisList(
    List<Map<String, dynamic>> source,
  ) {
    final sorted = List<Map<String, dynamic>>.from(source);
    const pinnedOrder = {'Simpanan Pokok': 0, 'Simpanan Wajib': 1};

    sorted.sort((a, b) {
      final nameA = (a['nama'] ?? '').toString().trim();
      final nameB = (b['nama'] ?? '').toString().trim();
      final rankA = pinnedOrder[nameA] ?? 99;
      final rankB = pinnedOrder[nameB] ?? 99;

      if (rankA != rankB) return rankA.compareTo(rankB);
      return nameA.toLowerCase().compareTo(nameB.toLowerCase());
    });

    return sorted;
  }

  void _startShortPoll() {
    if (_pollTimer != null) return;
    _pollAttempts = 0;
    _pollTimer = Timer.periodic(const Duration(seconds: 5), (t) async {
      _pollAttempts++;
      if (_pollAttempts > 6) {
        _pollTimer?.cancel();
        _pollTimer = null;
        return;
      }
      await _loadServerData();
    });
  }

  void _stopPoll() {
    _pollTimer?.cancel();
    _pollTimer = null;
  }

  List<Map<String, dynamic>> _jenisList = [];

  final List<String> _periodeOptions = [
    'Semua Riwayat',
    '7 Hari Terakhir',
    '30 Hari Terakhir',
    'Bulan Ini',
    '3 Bulan Terakhir',
  ];

  int _totalTabungan = 0;

  // REVISI: default jenis sekarang 'Tabungan Sukarela' (bukan 'Tabungan Reguler')
  String _selectedJenis = 'Tabungan Sukarela';
  String _selectedPeriode = 'Semua Riwayat';
  Map<String, List<Map<String, dynamic>>> _historyByJenis = {};
  Map<String, int> _totalsByJenis = {};
  bool _loading = true;
  String _userName = '-';
  String _userRole = '';

  bool _simpananWajibSudahBayar = false;
  int _simpananWajibJumlah = 15000;
  String _simpananWajibLabelBulan = '';

  bool _simpananPokokSudahBayar = false;
  int _simpananPokokJumlah = 100000;

  int? selectedIdJenisTabungan;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _fetchSaldoUtama();
    _loadServerData();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _stopPoll();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _fetchSaldoUtama();
      _loadServerData();
    }
  }

  Future<void> _loadServerData() async {
    setState(() => _loading = true);
    try {
      final user = await EventPref.getUser();
      try {
        await EventDB.refreshSaldoForCurrentUser();
      } catch (e) {
        if (kDebugMode) print('refreshSaldo on load error: $e');
      }
      try {
        await _fetchSaldoUtama();
      } catch (e) {
        if (kDebugMode) print('fetchSaldoUtama on load error: $e');
      }

      final idTab = user?.id ?? user?.no_hp ?? '';
      if (idTab.isNotEmpty) {
        if (user != null) {
          _userName = user.nama ?? user.nama_lengkap ?? _userName;
          _userRole = user.status_akun ?? '';
          await _syncSimpananPokokStatus(user.id);
          await _syncSimpananWajibStatus(user.id);
        }

        final rinc = await EventDB.getRincianTabungan(idTab);
        final Map<String, int> totals = {};
        final List<Map<String, dynamic>> jenisFromServer = [];

        final masterJenis = await EventDB.getJenisMaster();

        for (var r in rinc) {
          final jenisName = (r['jenis'] ?? '').toString();
          int? idVal = r['id'] != null
              ? int.tryParse(r['id'].toString())
              : null;
          final total = int.tryParse((r['total'] ?? 0).toString()) ?? 0;

          if (idVal == null && jenisName.isNotEmpty && masterJenis.isNotEmpty) {
            final foundMaster = masterJenis.firstWhere(
              (m) =>
                  (m['nama'] ?? '').toString().toLowerCase() ==
                  jenisName.toLowerCase(),
              orElse: () => {},
            );
            if (foundMaster.containsKey('id')) {
              idVal = foundMaster['id'];
            }
          }

          if (jenisName.isNotEmpty) {
            totals[jenisName] = total;
            jenisFromServer.add({
              'id_jenis_tabungan': idVal,
              'nama': jenisName,
              'saldo': total,
            });
          }
        }
        _totalsByJenis = totals;
        _jenisList = _sortRincianJenisList(jenisFromServer);
        selectedIdJenisTabungan = _jenisList.firstWhere(
          (e) => e['nama'] == _selectedJenis,
          orElse: () => {'id_jenis_tabungan': null},
        )['id_jenis_tabungan'];

        if (totals.isNotEmpty) {
          _totalTabungan = _calculateUserTabunganTotal(totals);
          _syncDashboardSaldoSukarela(totals);
        } else {
          final tot = await EventDB.getTotalTabungan(idTab);
          if (tot != null) _totalTabungan = tot;
        }

        final filterJenisOptions = _buildJenisFilterOptions();
        if (!filterJenisOptions.contains(_selectedJenis) &&
            filterJenisOptions.isNotEmpty) {
          _selectedJenis = filterJenisOptions.first;
        }

        final apiPeriod = _mapPeriodeToParam(_selectedPeriode);
        final hist = await EventDB.getRiwayatTabungan(
          idTab,
          _selectedJenis,
          apiPeriod,
        );
        _historyByJenis[_selectedJenis] = hist.map((m) => m).toList();
      }
    } catch (e) {
      if (kDebugMode) print('Load server data error: $e');
    }
    setState(() => _loading = false);
    if (_pollTimer == null) _startShortPoll();
  }

  Future<void> _fetchSaldoUtama() async {
    try {
      final user = await EventPref.getUser();
      final idTab = user?.id ?? user?.no_hp ?? '';
      if (idTab.isEmpty) return;
      final resp = await EventDB.getSaldoTabungan(idTab);
      if (resp == null) return;
      if (resp['success'] == true && resp.containsKey('saldo')) {
        final saldo = int.tryParse((resp['saldo'] ?? 0).toString()) ?? 0;
        try {
          final cUser = Get.find<CUser>();
          cUser.setSaldoSukarela(saldo.toDouble());
        } catch (_) {
          // Dashboard controller might not be available in this route context.
        }
      }
    } catch (e) {
      if (kDebugMode) print('fetchSaldoUtama error: $e');
    }
  }

  Future<void> _refreshRincianAndSaldo() async {
    final user = await EventPref.getUser();
    final idTab = user?.id ?? user?.no_hp ?? '';
    if (idTab.isEmpty) return;
    await EventDB.refreshSaldoForCurrentUser();
    await _syncSimpananPokokStatus(user?.id);
    await _syncSimpananWajibStatus(user?.id);
    final rinc = await EventDB.getRincianTabungan(idTab);
    final Map<String, int> totals = {};
    final List<Map<String, dynamic>> jenisFromServer = [];
    final masterJenis = await EventDB.getJenisMaster();
    for (var r in rinc) {
      final jenisName = (r['jenis'] ?? '').toString();
      int? idVal = r['id'] != null ? int.tryParse(r['id'].toString()) : null;
      final total = int.tryParse((r['total'] ?? 0).toString()) ?? 0;
      if (idVal == null && jenisName.isNotEmpty && masterJenis.isNotEmpty) {
        final foundMaster = masterJenis.firstWhere(
          (m) =>
              (m['nama'] ?? '').toString().toLowerCase() ==
              jenisName.toLowerCase(),
          orElse: () => {},
        );
        if (foundMaster.containsKey('id')) {
          idVal = foundMaster['id'];
        }
      }
      if (jenisName.isNotEmpty) {
        totals[jenisName] = total;
        jenisFromServer.add({
          'id_jenis_tabungan': idVal,
          'nama': jenisName,
          'saldo': total,
        });
      }
    }

    final filterJenisOptions = _buildJenisFilterOptions();
    if (!filterJenisOptions.contains(_selectedJenis) &&
        filterJenisOptions.isNotEmpty) {
      _selectedJenis = filterJenisOptions.first;
    }

    final apiPeriod = _mapPeriodeToParam(_selectedPeriode);
    List<Map<String, dynamic>> histList = [];
    try {
      final hist = await EventDB.getRiwayatTabungan(
        idTab,
        _selectedJenis,
        apiPeriod,
      );
      histList = hist.map((m) => m).toList();
    } catch (e) {
      if (kDebugMode) print('refresh history error: $e');
    }

    setState(() {
      _totalsByJenis = totals;
      _jenisList = _sortRincianJenisList(jenisFromServer);
      selectedIdJenisTabungan = _jenisList.firstWhere(
        (e) => e['nama'] == _selectedJenis,
        orElse: () => {'id_jenis_tabungan': null},
      )['id_jenis_tabungan'];
      _historyByJenis[_selectedJenis] = histList;
    });

    if (totals.isNotEmpty) {
      setState(() => _totalTabungan = _calculateUserTabunganTotal(totals));
      _syncDashboardSaldoSukarela(totals);
    } else {
      final tot = await EventDB.getTotalTabungan(idTab);
      if (tot != null) setState(() => _totalTabungan = tot);
    }
    try {
      await _fetchSaldoUtama();
    } catch (e) {
      if (kDebugMode) print('fetchSaldoUtama after refresh error: $e');
    }
  }

  String? _mapPeriodeToParam(String p) {
    switch (p) {
      case 'Semua Riwayat':
        return null;
      case '7 Hari Terakhir':
        return '7';
      case '30 Hari Terakhir':
        return '30';
      case 'Bulan Ini':
        return DateTime.now().day.toString();
      case '3 Bulan Terakhir':
        return '90';
      default:
        return null;
    }
  }

  Future<void> _syncSimpananWajibStatus(dynamic rawUserId) async {
    final idPengguna = int.tryParse((rawUserId ?? '').toString());
    if (idPengguna == null || idPengguna <= 0) return;

    try {
      final res = await EventDB.checkSimpananWajib(idPengguna);
      if (res == null || res['success'] != true) return;

      if (!mounted) return;
      setState(() {
        _simpananWajibSudahBayar = (res['sudah_bayar'] == true);
        _simpananWajibJumlah =
            int.tryParse((res['jumlah'] ?? 15000).toString()) ?? 15000;
        _simpananWajibLabelBulan = (res['label_bulan'] ?? '').toString();
      });
    } catch (e) {
      if (kDebugMode) print('sync simpanan wajib status error: $e');
    }
  }

  Future<void> _syncSimpananPokokStatus(dynamic rawUserId) async {
    final idPengguna = int.tryParse((rawUserId ?? '').toString());
    if (idPengguna == null || idPengguna <= 0) return;

    try {
      final res = await EventDB.checkSimpananPokok(idPengguna);
      if (res == null || res['success'] != true) return;

      final rawStatus = (res['status'] ?? '').toString().toLowerCase().trim();
      final approvedByStatus = rawStatus == 'approved' || rawStatus == 'lunas';
      final sudahBayar = res['sudah_bayar'] == true || approvedByStatus;
      final nominal =
          int.tryParse((res['jumlah'] ?? 100000).toString()) ?? 100000;

      if (!mounted) return;
      setState(() {
        _simpananPokokSudahBayar = sudahBayar;
        _simpananPokokJumlah = nominal;
      });
    } catch (e) {
      if (kDebugMode) print('sync simpanan pokok status error: $e');
    }
  }

  Future<List<Map<String, dynamic>>> _fetchSimpananWajibHistory(
    int idPengguna,
  ) async {
    final uri = Uri.parse(
      '${Api.baseUrl}/get_simpanan_wajib_history.php?id_pengguna=$idPengguna',
    );
    final response = await http.get(uri).timeout(const Duration(seconds: 15));
    final body = json.decode(response.body);
    if (body is Map<String, dynamic> && body['success'] == true) {
      final data = body['data'];
      if (data is List) {
        return data.map<Map<String, dynamic>>((item) {
          if (item is Map<String, dynamic>) return item;
          if (item is Map) return Map<String, dynamic>.from(item);
          return <String, dynamic>{};
        }).toList();
      }
    }
    throw Exception(
      body is Map<String, dynamic> && body['message'] != null
          ? body['message']
          : 'Gagal memuat riwayat Simpanan Wajib',
    );
  }

  Future<void> _showSimpananWajibHistory() async {
    final user = await EventPref.getUser();
    final idPengguna = int.tryParse((user?.id ?? '').toString());
    if (idPengguna == null || idPengguna <= 0) {
      if (!mounted) return;
      CustomToast.error(context, 'User tidak valid');
      return;
    }

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(18)),
      ),
      builder: (context) {
        return SizedBox(
          height: MediaQuery.of(context).size.height * 0.72,
          child: Padding(
            padding: EdgeInsets.only(
                top: ResponsiveHelper.hp(context, 2.0),
                left: ResponsiveHelper.wp(context, 4.3),
                right: ResponsiveHelper.wp(context, 4.3),
                bottom: MediaQuery.of(context).viewInsets.bottom +
                  ResponsiveHelper.hp(context, 2.0) +
                  ResponsiveHelper.navigationBarHeight(context),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Container(
                  width: ResponsiveHelper.wp(context, 12.8),
                  height: ResponsiveHelper.hp(context, 0.5),
                  margin: EdgeInsets.only(
                    bottom: ResponsiveHelper.hp(context, 1.5),
                  ),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                Text(
                  'Riwayat Simpanan Wajib',
                  style: GoogleFonts.roboto(
                    fontSize: ResponsiveHelper.sp(context, 18),
                    fontWeight: FontWeight.w700,
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                Expanded(
                  child: FutureBuilder<List<Map<String, dynamic>>>(
                    future: _fetchSimpananWajibHistory(idPengguna),
                    builder: (context, snapshot) {
                      if (snapshot.connectionState != ConnectionState.done) {
                        return const Center(child: CircularProgressIndicator());
                      }
                      if (snapshot.hasError) {
                        return Center(
                          child: Text(
                            'Gagal memuat riwayat: ${snapshot.error}',
                            style: GoogleFonts.roboto(
                              color: Colors.red.shade700,
                            ),
                          ),
                        );
                      }

                      final history = snapshot.data ?? [];
                      final totalLunas = history
                          .where((item) => item['status'] == 'lunas')
                          .length;
                      final totalBelum = history.length - totalLunas;

                      return Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                '$totalLunas bulan lunas',
                                style: GoogleFonts.roboto(
                                  fontSize: ResponsiveHelper.sp(context, 14),
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              Text(
                                '$totalBelum belum bayar',
                                style: GoogleFonts.roboto(
                                  fontSize: ResponsiveHelper.sp(context, 14),
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                          Expanded(
                            child: history.isEmpty
                                ? Center(
                                    child: Text(
                                      'Belum ada data Simpanan Wajib.',
                                      style: GoogleFonts.roboto(
                                        color: Colors.grey.shade600,
                                      ),
                                    ),
                                  )
                                : ListView.separated(
                                    itemCount: history.length,
                                    separatorBuilder: (_, __) =>
                                        const Divider(),
                                    itemBuilder: (context, index) {
                                      final item = history[index];
                                      final status =
                                          item['status']?.toString() ?? '';
                                      final label =
                                          item['label']?.toString() ?? '';
                                      final tanggalBayar = item['tanggal_bayar']
                                          ?.toString();
                                      final jumlah =
                                          int.tryParse(
                                            (item['jumlah'] ?? 15000)
                                                .toString(),
                                          ) ??
                                          15000;
                                      return Padding(
                                        padding: EdgeInsets.symmetric(
                                          vertical: ResponsiveHelper.hp(context, 1.25),
                                        ),
                                        child: Row(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Expanded(
                                              child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  Text(
                                                    label,
                                                    style: GoogleFonts.roboto(
                                                      fontWeight:
                                                          FontWeight.w600,
                                                    ),
                                                  ),
                                                  SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                                                  Text(
                                                    status == 'lunas'
                                                        ? 'Dibayar: ${formatTanggal(tanggalBayar)}'
                                                        : 'Belum bayar',
                                                    style: GoogleFonts.roboto(
                                                      fontSize: ResponsiveHelper.sp(context, 12),
                                                      color: status == 'lunas'
                                                          ? Colors
                                                                .green
                                                                .shade700
                                                          : Colors.red.shade700,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                            Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.end,
                                              children: [
                                                Chip(
                                                  label: Text(
                                                    status == 'lunas'
                                                        ? 'Lunas'
                                                        : 'Belum Bayar',
                                                    style: GoogleFonts.roboto(
                                                      color: Colors.white,
                                                      fontSize: ResponsiveHelper.sp(context, 11),
                                                    ),
                                                  ),
                                                  backgroundColor:
                                                      status == 'lunas'
                                                      ? Colors.green.shade700
                                                      : Colors.red.shade700,
                                                ),
                                                SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                                                Text(
                                                  CurrencyFormat.toIdr(jumlah),
                                                  style: GoogleFonts.roboto(
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ],
                                        ),
                                      );
                                    },
                                  ),
                          ),
                        ],
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Future<void> _showBayarSimpananWajibDialog() async {
    final user = await EventPref.getUser();
    final idPengguna = int.tryParse((user?.id ?? '').toString());
    if (idPengguna == null || idPengguna <= 0) {
      if (mounted) CustomToast.error(context, 'User tidak valid');
      return;
    }

    // Cek saldo Tabungan Sukarela sebelum tampilkan dialog.
    final saldoSukarela =
        _totalsByJenis['Tabungan Sukarela'] ??
        _totalsByJenis['Simpanan Sukarela'] ??
        0;
    if (saldoSukarela < _simpananWajibJumlah) {
      if (!mounted) return;
      final selisih = _simpananWajibJumlah - saldoSukarela;
      showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          title: Row(
            children: [
              Icon(
                Icons.account_balance_wallet_outlined,
                color: Color(0xFFFF4C00),
                size: ResponsiveHelper.sp(context, 22),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
              Text(
                'Saldo Tidak Cukup',
                style: GoogleFonts.roboto(
                  fontWeight: FontWeight.w600,
                  fontSize: ResponsiveHelper.sp(context, 16),
                ),
              ),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Info saldo saat ini.
              Container(
                width: double.infinity,
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
                decoration: BoxDecoration(
                  color: const Color(0xFFFFF3EE),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: const Color(0xFFFF4C00).withOpacity(0.3),
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Saldo kamu',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey.shade600,
                          ),
                        ),
                        Text(
                          CurrencyFormat.toIdr(saldoSukarela),
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 13),
                            fontWeight: FontWeight.w600,
                            color: Colors.grey.shade800,
                          ),
                        ),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Simpanan Wajib',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey.shade600,
                          ),
                        ),
                        Text(
                          CurrencyFormat.toIdr(_simpananWajibJumlah),
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 13),
                            fontWeight: FontWeight.w600,
                            color: const Color(0xFFFF4C00),
                          ),
                        ),
                      ],
                    ),
                    Divider(height: ResponsiveHelper.hp(context, 2.0)),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Kurang',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            fontWeight: FontWeight.w600,
                            color: Colors.red.shade700,
                          ),
                        ),
                        Text(
                          CurrencyFormat.toIdr(selisih),
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 13),
                            fontWeight: FontWeight.w700,
                            color: Colors.red.shade700,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Text(
                'Tambah saldo dulu melalui Setoran Tabungan Sukarela, lalu kembali untuk membayar.',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  color: Colors.grey.shade700,
                  height: 1.4,
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: Text(
                'Tutup',
                style: GoogleFonts.roboto(color: Colors.grey.shade600),
              ),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFFF4C00),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
              onPressed: () {
                Navigator.of(ctx).pop();
                // Arahkan ke halaman Mulai Menabung untuk setor Tabungan Sukarela.
                Get.toNamed('/mulai_menabung');
              },
              child: Text(
                'Tambah Saldo',
                style: GoogleFonts.roboto(color: Colors.white),
              ),
            ),
          ],
        ),
      );
      return;
    }

    // Saldo cukup, tampilkan dialog bayar.
    final pinCtrl = TextEditingController();
    bool isSubmitting = false;
    String? errorText;

    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx2, setState2) {
            return AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
              ),
              title: Text(
                'Bayar Simpanan Wajib',
                style: GoogleFonts.roboto(fontWeight: FontWeight.w600),
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Info periode dan nominal.
                  Container(
                    width: double.infinity,
                    padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFF3EE),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: const Color(0xFFFF4C00).withOpacity(0.3),
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              'Periode',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 12),
                                color: Colors.grey.shade600,
                              ),
                            ),
                            Text(
                              _simpananWajibLabelBulan.isEmpty
                                  ? DateFormat(
                                      'MMMM yyyy',
                                      'id',
                                    ).format(DateTime.now())
                                  : _simpananWajibLabelBulan,
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              'Nominal',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 12),
                                color: Colors.grey.shade600,
                              ),
                            ),
                            Text(
                              CurrencyFormat.toIdr(_simpananWajibJumlah),
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                fontWeight: FontWeight.w700,
                                color: const Color(0xFFFF4C00),
                              ),
                            ),
                          ],
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              'Saldo kamu',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 12),
                                color: Colors.grey.shade600,
                              ),
                            ),
                            Text(
                              CurrencyFormat.toIdr(saldoSukarela),
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 12),
                                color: Colors.grey.shade700,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  // Input PIN.
                  TextField(
                    controller: pinCtrl,
                    keyboardType: TextInputType.number,
                    obscureText: true,
                    maxLength: 6,
                    inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                    decoration: InputDecoration(
                      labelText: 'PIN Transaksi',
                      hintText: 'Masukkan 6 digit PIN',
                      counterText: '',
                      errorText: errorText,
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                      focusedBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: const BorderSide(
                          color: Color(0xFFFF4C00),
                          width: 1.5,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: isSubmitting
                      ? null
                      : () async {
                          FocusScope.of(ctx).unfocus();
                          await Future.delayed(
                            const Duration(milliseconds: 80),
                          );
                          if (!Navigator.of(ctx, rootNavigator: true).canPop())
                            return;
                          Navigator.of(ctx, rootNavigator: true).pop();
                        },
                  child: Text(
                    'Batal',
                    style: GoogleFonts.roboto(color: Colors.grey.shade600),
                  ),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFFF4C00),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                  onPressed: isSubmitting
                      ? null
                      : () async {
                          final pin = pinCtrl.text.trim();
                          if (!RegExp(r'^\d{6}$').hasMatch(pin)) {
                            setState2(() => errorText = 'PIN harus 6 digit');
                            return;
                          }

                          setState2(() {
                            isSubmitting = true;
                            errorText = null;
                          });

                          final result = await EventDB.bayarSimpananWajib(
                            idPengguna: idPengguna,
                            pin: pin,
                          );

                          if (!mounted) return;

                          if (result['success'] == true) {
                            FocusScope.of(ctx).unfocus();
                            await Future.delayed(
                              const Duration(milliseconds: 80),
                            );
                            Navigator.of(ctx).pop();

                            // Suppress in-app banner; rely on push/inbox notification flow.
                            try {
                              final paidAmount =
                                  int.tryParse(
                                    (result['jumlah'] ?? _simpananWajibJumlah)
                                        .toString(),
                                  ) ??
                                  _simpananWajibJumlah;
                              final paidMonth =
                                  (result['label_bulan'] ??
                                          _simpananWajibLabelBulan)
                                      .toString()
                                      .trim();
                              final monthLabel = paidMonth.isEmpty
                                  ? DateFormat(
                                      'MMMM yyyy',
                                      'id',
                                    ).format(DateTime.now())
                                  : paidMonth;

                              await NotifikasiHelper.addLocalNotification(
                                type: 'simpanan_wajib_paid',
                                title: 'Simpanan Wajib Berhasil Dibayar',
                                message:
                                    'Pembayaran Simpanan Wajib $monthLabel sebesar ${CurrencyFormat.toIdr(paidAmount)} berhasil diproses.',
                                data: {
                                  'status': 'berhasil',
                                  'jenis_tabungan': 'Simpanan Wajib',
                                  'bulan': monthLabel,
                                  'jumlah': paidAmount,
                                },
                              );
                              await NotifikasiHelper.initializeNotifications();
                            } catch (e) {
                              if (kDebugMode) {
                                print('add simpanan wajib notif error: $e');
                              }
                            }

                            await _refreshRincianAndSaldo();
                            return;
                          }

                          setState2(() {
                            isSubmitting = false;
                            var message =
                                (result['message'] ?? 'Pembayaran gagal')
                                    .toString();
                            if (message.toLowerCase().contains(
                              'pin tidak valid',
                            )) {
                              message = 'PIN tidak sesuai';
                            }
                            if (message.toLowerCase().contains('saldo') &&
                                message.toLowerCase().contains('kurang')) {
                              message =
                                  'Saldo tidak cukup untuk pembayaran ini';
                            }
                            errorText = message;
                          });
                        },
                  child: isSubmitting
                        ? SizedBox(
                          width: ResponsiveHelper.wp(context, 4.3),
                          height: ResponsiveHelper.hp(context, 2.0),
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : Text(
                          'Bayar',
                          style: GoogleFonts.roboto(color: Colors.white),
                        ),
                ),
              ],
            );
          },
        );
      },
    );

    pinCtrl.dispose();
  }

  String _displayUserRole(String role) {
    if (role.trim().toLowerCase() == 'approved') return 'Disetujui';
    return role;
  }

  // =========================================================
  // CAIRKAN DIALOGS
  // =========================================================
  // PERUBAHAN 1: Skip modal pilih metode, langsung pakai tunai_kantor
  Future<void> _showCairkanDialog(
    String jenis,
    int available, {
    int? idJenis,
  }) async {
    final user = await EventPref.getUser();
    final idTab = user?.id ?? user?.no_hp ?? '';
    if (idTab.isEmpty) return;

    await _showWithdrawalAmountDialog(
      jenis,
      available,
      'tunai_kantor',
      idTab,
      idJenis: idJenis,
    );
  }

  Future<void> _showWithdrawalAmountDialog(
    String jenis,
    int available,
    String metode,
    String idTab, {
    int? idJenis,
  }) async {
    final TextEditingController nominalCtrl = TextEditingController(text: '0');
    final FocusNode nominalFocusNode = FocusNode();
    String error = '';
    bool isSubmitting = false;
    bool isFormatting = false;
    DateTime? selectedDate;

    try {
      await showDialog<void>(
        context: context,
        builder: (ctx) {
          return StatefulBuilder(
            builder: (ctx2, setState2) {
              return AlertDialog(
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(16),
                ),
                title: Text(
                  'Cairkan: $jenis',
                  style: GoogleFonts.roboto(
                    fontWeight: FontWeight.w600,
                    fontSize: ResponsiveHelper.sp(context, 18),
                  ),
                ),
                content: SingleChildScrollView(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Saldo tersedia: ${CurrencyFormat.toIdr(available)}',
                        style: GoogleFonts.roboto(
                          fontSize: ResponsiveHelper.sp(context, 14),
                          color: Colors.grey.shade700,
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                      // PERUBAHAN 2: Info kelipatan Rp 50.000
                      Text(
                        'Minimal pencairan kelipatan Rp 50.000',
                        style: GoogleFonts.roboto(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          color: Colors.orange.shade700,
                          fontStyle: FontStyle.italic,
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      Text(
                        'Jumlah Pencairan',
                        style: GoogleFonts.roboto(
                          fontWeight: FontWeight.w600,
                          fontSize: ResponsiveHelper.sp(context, 13),
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                      TextField(
                        controller: nominalCtrl,
                        focusNode: nominalFocusNode,
                        enabled: !isSubmitting,
                        keyboardType: TextInputType.number,
                        textInputAction: TextInputAction.done,
                        inputFormatters: [
                          FilteringTextInputFormatter.digitsOnly,
                        ],
                        decoration: InputDecoration(
                          prefixText: 'Rp ',
                          hintText: '0',
                          errorText: error.isNotEmpty ? error : null,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(8),
                          ),
                        ),
                        onChanged: (value) {
                          if (isFormatting) return;
                          isFormatting = true;
                          final digits = value.replaceAll(
                            RegExp(r'[^0-9]'),
                            '',
                          );
                          if (digits.isEmpty) {
                            nominalCtrl.text = '0';
                            nominalCtrl.selection =
                                const TextSelection.collapsed(offset: 1);
                            isFormatting = false;
                            return;
                          }
                          final parsed = int.tryParse(digits) ?? 0;
                          final formatted = NumberFormat.decimalPattern(
                            'id',
                          ).format(parsed);
                          nominalCtrl.text = formatted;
                          nominalCtrl.selection = TextSelection.collapsed(
                            offset: nominalCtrl.text.length,
                          );
                          isFormatting = false;
                        },
                      ),
                      if (metode == 'tunai_kantor') ...[
                        SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                        Text(
                          'Jadwal Pengambilan',
                          style: GoogleFonts.roboto(
                            fontWeight: FontWeight.w600,
                            fontSize: ResponsiveHelper.sp(context, 13),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                        GestureDetector(
                          onTap: isSubmitting
                              ? null
                              : () async {
                                  final tomorrow = DateTime.now().add(
                                    const Duration(days: 1),
                                  );
                                  final picked = await showDatePicker(
                                    context: ctx2,
                                    initialDate: selectedDate ?? tomorrow,
                                    firstDate: tomorrow,
                                    lastDate: DateTime.now().add(
                                      const Duration(days: 90),
                                    ),
                                    helpText: 'Pilih Tanggal Pengambilan',
                                  );
                                  if (picked != null)
                                    setState2(() => selectedDate = picked);
                                },
                          child: Container(
                            padding: EdgeInsets.symmetric(
                              horizontal: ResponsiveHelper.wp(context, 3.2),
                              vertical: ResponsiveHelper.hp(context, 1.75),
                            ),
                            decoration: BoxDecoration(
                              border: Border.all(color: Colors.grey.shade400),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    selectedDate != null
                                        ? DateFormat(
                                            'dd MMMM yyyy',
                                            'id',
                                          ).format(selectedDate!)
                                        : 'Pilih Tanggal',
                                    style: GoogleFonts.roboto(
                                      fontSize: ResponsiveHelper.sp(context, 14),
                                      color: selectedDate != null
                                          ? Colors.black87
                                          : Colors.grey,
                                    ),
                                  ),
                                ),
                                Icon(
                                  Icons.calendar_today,
                                  size: ResponsiveHelper.sp(context, 20),
                                  color: Colors.grey.shade600,
                                ),
                              ],
                            ),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        Text(
                          'Estimasi Proses: 1-3 hari kerja',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey.shade500,
                            fontStyle: FontStyle.italic,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                actions: [
                  TextButton(
                    onPressed: isSubmitting
                        ? null
                        : () => Navigator.of(ctx).pop(),
                    child: const Text('Batal'),
                  ),
                  ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFFFF4C00),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8),
                      ),
                    ),
                    onPressed: isSubmitting
                        ? null
                        : () async {
                            final val =
                                int.tryParse(
                                  nominalCtrl.text.replaceAll(
                                    RegExp(r'[^0-9]'),
                                    '',
                                  ),
                                ) ??
                                0;
                            if (val <= 0) {
                              setState2(
                                () => error = 'Masukkan nominal yang valid',
                              );
                              return;
                            }
                            if (val > available) {
                              setState2(
                                () => error = 'Nominal melebihi saldo tersedia',
                              );
                              return;
                            }
                            // PERUBAHAN 2: Validasi kelipatan Rp 50.000
                            if (val % 50000 != 0) {
                              setState2(
                                () =>
                                    error = 'Nominal harus kelipatan Rp 50.000',
                              );
                              return;
                            }
                            if (metode == 'tunai_kantor' &&
                                selectedDate == null) {
                              setState2(
                                () => error = 'Pilih jadwal pengambilan',
                              );
                              return;
                            }

                            setState2(() => isSubmitting = true);
                            FocusScope.of(ctx2).unfocus();
                            try {
                              await SystemChannels.textInput.invokeMethod(
                                'TextInput.hide',
                              );
                            } catch (_) {}
                            await Future.delayed(
                              const Duration(milliseconds: 100),
                            );
                            if (!mounted) return;
                            Navigator.of(ctx).pop();
                            await Future.delayed(
                              const Duration(milliseconds: 80),
                            );
                            if (!mounted) return;
                            await _showWithdrawalConfirmation(
                              jenis: jenis,
                              available: available,
                              metode: metode,
                              nominal: val,
                              scheduleDate: selectedDate,
                              idTab: idTab,
                              idJenis: idJenis,
                            );
                          },
                    child: const Text(
                      'Lanjutkan',
                      style: TextStyle(color: Colors.white),
                    ),
                  ),
                ],
              );
            },
          );
        },
      );
    } finally {
      nominalFocusNode.dispose();
      nominalCtrl.dispose();
    }
  }

  Future<void> _showWithdrawalConfirmation({
    required String jenis,
    required int available,
    required String metode,
    required int nominal,
    DateTime? scheduleDate,
    required String idTab,
    int? idJenis,
  }) async {
    bool isSubmitting = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx2, setState2) {
            final isTunai = metode == 'tunai_kantor';
            return AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
              ),
              title: Text(
                'Konfirmasi Pencairan',
                style: GoogleFonts.roboto(
                  fontWeight: FontWeight.w600,
                  fontSize: ResponsiveHelper.sp(context, 18),
                ),
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _confirmRow('Jenis Tabungan', jenis),
                  _confirmRow(
                    'Saldo Tersedia',
                    CurrencyFormat.toIdr(available),
                  ),
                  _confirmRow('Nominal', CurrencyFormat.toIdr(nominal)),
                  if (isTunai && scheduleDate != null)
                    _confirmRow(
                      'Jadwal Ambil',
                      DateFormat('dd MMMM yyyy', 'id').format(scheduleDate),
                    ),
                  if (isTunai) ...[
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    Text(
                      'Catatan: Penarikan tunai akan diproses dalam 1-3 hari kerja.',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        color: Colors.grey.shade600,
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                    Text(
                      'Biaya Admin: GRATIS',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        fontWeight: FontWeight.w600,
                        color: Colors.green.shade700,
                      ),
                    ),
                  ],
                ],
              ),
              actions: [
                TextButton(
                  onPressed: isSubmitting
                      ? null
                      : () => Navigator.of(ctx).pop(),
                  child: const Text('Batal'),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFFF4C00),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                  onPressed: isSubmitting
                      ? null
                      : () async {
                          setState2(() => isSubmitting = true);

                          int? idJenisTabungan =
                              idJenis ?? selectedIdJenisTabungan;
                          if (idJenisTabungan == null) {
                            if (mounted)
                              CustomToast.error(
                                context,
                                'Jenis tabungan belum tersedia. Silakan refresh.',
                              );
                            setState2(() => isSubmitting = false);
                            return;
                          }

                          final String? scheduleDateStr = scheduleDate != null
                              ? DateFormat('yyyy-MM-dd').format(scheduleDate)
                              : null;

                          final result = await _showWithdrawalPinDialog(
                            idTab: idTab,
                            jenis: jenis,
                            nominal: nominal,
                            idJenis: idJenisTabungan,
                            metode: metode,
                            scheduleDate: scheduleDateStr,
                          );

                          final ok = result?['ok'] == true;
                          if (ok) {
                            FocusScope.of(ctx2).unfocus();
                            try {
                              await SystemChannels.textInput.invokeMethod(
                                'TextInput.hide',
                              );
                            } catch (_) {}
                            Navigator.of(ctx).pop();
                            await Future.delayed(
                              const Duration(milliseconds: 80),
                            );
                            if (!mounted) return;
                            try {
                              await _refreshRincianAndSaldo();
                            } catch (e) {
                              if (kDebugMode)
                                print('refresh after cairkan error: $e');
                              await _loadServerData();
                            }
                          } else {
                            setState2(() => isSubmitting = false);
                          }
                        },
                  child: isSubmitting
                        ? SizedBox(
                          width: ResponsiveHelper.wp(context, 4.8),
                          height: ResponsiveHelper.hp(context, 2.25),
                          child: CircularProgressIndicator(
                            strokeWidth: 2.0,
                            color: Colors.white,
                          ),
                        )
                      : const Text(
                          'Konfirmasi',
                          style: TextStyle(color: Colors.white),
                        ),
                ),
              ],
            );
          },
        );
      },
    );
  }

  Future<Map<String, dynamic>?> _showWithdrawalPinDialog({
    required String idTab,
    required String jenis,
    required int nominal,
    required int idJenis,
    required String metode,
    String? scheduleDate,
  }) async {
    return await showDialog<Map<String, dynamic>>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) {
        return _WithdrawalPinDialog(
          idTab: idTab,
          jenis: jenis,
          nominal: nominal,
          idJenis: idJenis,
          metode: metode,
          scheduleDate: scheduleDate,
        );
      },
    );
  }

  Widget _confirmRow(String label, String value) {
    return Padding(
      padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.0)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: ResponsiveHelper.wp(context, 29.3),
            child: Text(
              label,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 13),
                color: Colors.grey.shade600,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _showCustomMenu(
    GlobalKey key,
    List<String> options,
    String current,
    ValueChanged<String> onSelected,
  ) async {
    final theme = Theme.of(context);
    final RenderBox box = key.currentContext!.findRenderObject() as RenderBox;
    final Offset topLeft = box.localToGlobal(Offset.zero);
    final RelativeRect position = RelativeRect.fromLTRB(
      topLeft.dx,
      topLeft.dy + box.size.height,
      topLeft.dx + box.size.width,
      0,
    );

    final result = await showMenu<String>(
      context: context,
      position: position,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      color: theme.cardColor,
      elevation: 8,
      items: options.map((opt) {
        final bool selected = opt == current;
        return PopupMenuItem<String>(
          value: opt,
          child: Container(
            width: box.size.width,
            padding: EdgeInsets.symmetric(
              vertical: ResponsiveHelper.hp(context, 1.25),
              horizontal: ResponsiveHelper.wp(context, 2.1),
            ),
            decoration: BoxDecoration(
              color: selected
                  ? theme.cardColor.withOpacity(0.7)
                  : theme.cardColor,
              borderRadius: BorderRadius.circular(6),
            ),
            child: Text(
              opt,
              style: GoogleFonts.roboto(
                color: selected
                    ? theme.textTheme.bodyLarge?.color
                    : theme.textTheme.bodyMedium?.color,
              ),
            ),
          ),
        );
      }).toList(),
    );

    if (result != null) onSelected(result);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final jenisFilterOptions = _buildJenisFilterOptions();
    final effectiveSelectedJenis = jenisFilterOptions.contains(_selectedJenis)
        ? _selectedJenis
        : (jenisFilterOptions.isNotEmpty
              ? jenisFilterOptions.first
              : 'Tabungan Sukarela');
    final displayedTotalTabungan = _totalTabungan;

    if (_selectedJenis != effectiveSelectedJenis) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        setState(() => _selectedJenis = effectiveSelectedJenis);
      });
    }

    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      appBar: AppBar(
        backgroundColor: const Color(0xFFFF4C00),
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () {
            if (widget.onBackToDashboard != null) {
              widget.onBackToDashboard!();
            } else {
              Navigator.of(context).pop();
            }
          },
        ),
        title: Text('Tabungan', style: GoogleFonts.roboto(color: Colors.white)),
        centerTitle: true,
      ),
      body: RefreshIndicator(
        onRefresh: _loadServerData,
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsets.only(bottom: ResponsiveHelper.navigationBarHeight(context)),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_loading)
                LinearProgressIndicator(
                  minHeight: ResponsiveHelper.hp(context, 0.375),
                ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
              Padding(
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                child: Row(
                  children: [
                    Container(
                      width: ResponsiveHelper.wp(context, 13.9),
                      height: ResponsiveHelper.hp(context, 6.5),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(Icons.person, color: Color(0xFFFF4C00)),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _userName,
                            style: GoogleFonts.roboto(
                              fontSize: ResponsiveHelper.sp(context, 16),
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          Text(
                            _userRole.isNotEmpty
                                ? _displayUserRole(_userRole)
                                : '',
                            style: GoogleFonts.roboto(
                              fontSize: ResponsiveHelper.sp(context, 12),
                              color: Colors.grey[600],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              // Total Tabungan card
              Padding(
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                child: Container(
                  padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.8)),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFF4C00),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Total Tabungan',
                        style: GoogleFonts.roboto(
                          color: Colors.white,
                          fontSize: ResponsiveHelper.sp(context, 12),
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                      Text(
                        CurrencyFormat.toIdr(displayedTotalTabungan),
                        style: GoogleFonts.roboto(
                          color: Colors.white,
                          fontSize: ResponsiveHelper.sp(context, 24),
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                      Text(
                        'Tidak termasuk Simpanan Pokok & Wajib',
                        style: GoogleFonts.roboto(
                          color: Colors.white70,
                          fontSize: ResponsiveHelper.sp(context, 11),
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                      Text(
                        DateFormat('MMMM yyyy', 'id').format(DateTime.now()),
                        style: GoogleFonts.roboto(
                          color: Colors.white70,
                          fontSize: ResponsiveHelper.sp(context, 12),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
              // Rincian tabungan
              Padding(
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                child: Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withOpacity(0.04),
                        blurRadius: 8,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Padding(
                        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                        child: Text(
                          'Rincian tabungan',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 16),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      Divider(height: ResponsiveHelper.hp(context, 0.125)),
                      Padding(
                        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                        child: Column(
                          children: _jenisList.map((item) {
                            final String name = (item['nama'] ?? '').toString();
                            final int? idVal = item['id_jenis_tabungan'] != null
                                ? int.tryParse(
                                    item['id_jenis_tabungan'].toString(),
                                  )
                                : null;
                            final bool isSimpananPokok =
                                name == 'Simpanan Pokok';
                            final baseTotal = _totalsByJenis[name] ?? 0;
                            final total =
                                isSimpananPokok && _simpananPokokSudahBayar
                                ? (baseTotal > 0
                                      ? baseTotal
                                      : _simpananPokokJumlah)
                                : baseTotal;
                            final bool isSimpananWajib =
                                name == 'Simpanan Wajib';
                            final bool canPaySimpananWajib =
                                isSimpananWajib && !_simpananWajibSudahBayar;

                            final bool isCairable = !_isExcludedFromUserSaldo(
                              name,
                            );

                            return Padding(
                              padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.25)),
                              child: () {
                                final String subtitle = name == 'Simpanan Pokok'
                                    ? '${CurrencyFormat.toIdr(_simpananPokokJumlah)} · Bayar sekali'
                                    : name == 'Simpanan Wajib'
                                    ? '${CurrencyFormat.toIdr(_simpananWajibJumlah)} · Per bulan'
                                    : '';
                                Widget statusWidget;

                                if (isCairable) {
                                  statusWidget = TextButton(
                                    style: TextButton.styleFrom(
                                      padding: EdgeInsets.zero,
                                      minimumSize: Size.zero,
                                      tapTargetSize:
                                          MaterialTapTargetSize.shrinkWrap,
                                      visualDensity: VisualDensity.compact,
                                    ),
                                    onPressed: total > 0
                                        ? () async {
                                            setState(() {
                                              selectedIdJenisTabungan = idVal;
                                            });
                                            _showCairkanDialog(name, total);
                                          }
                                        : null,
                                    child: const Text('Cairkan'),
                                  );
                                } else if (canPaySimpananWajib) {
                                  statusWidget = Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      TextButton(
                                        style: TextButton.styleFrom(
                                          padding: EdgeInsets.zero,
                                          minimumSize: Size.zero,
                                          tapTargetSize:
                                              MaterialTapTargetSize.shrinkWrap,
                                          visualDensity: VisualDensity.compact,
                                        ),
                                        onPressed: () async {
                                          await _showBayarSimpananWajibDialog();
                                        },
                                          child: Text(
                                          'Bayar',
                                            style: TextStyle(
                                              fontSize: ResponsiveHelper.sp(context, 12),
                                            ),
                                        ),
                                      ),
                                      IconButton(
                                        padding: EdgeInsets.zero,
                                        constraints: BoxConstraints(
                                          minWidth: ResponsiveHelper.wp(context, 8.5),
                                          minHeight: ResponsiveHelper.hp(context, 4.0),
                                        ),
                                        icon: Icon(
                                          Icons.chevron_right,
                                          size: ResponsiveHelper.sp(context, 18),
                                        ),
                                        onPressed: _showSimpananWajibHistory,
                                      ),
                                    ],
                                  );
                                } else if (isSimpananWajib) {
                                  statusWidget = TextButton(
                                    style: TextButton.styleFrom(
                                      padding: EdgeInsets.zero,
                                      minimumSize: Size.zero,
                                      tapTargetSize:
                                          MaterialTapTargetSize.shrinkWrap,
                                      visualDensity: VisualDensity.compact,
                                    ),
                                    onPressed: _showSimpananWajibHistory,
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      mainAxisAlignment:
                                          MainAxisAlignment.center,
                                      children: [
                                        Text(
                                          _simpananWajibSudahBayar
                                              ? 'Lunas'
                                              : 'Belum Bayar',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: GoogleFonts.roboto(
                                            fontSize: ResponsiveHelper.sp(context, 12),
                                            color: _simpananWajibSudahBayar
                                                ? Colors.green.shade700
                                                : Colors.red.shade700,
                                            fontWeight: FontWeight.w500,
                                          ),
                                        ),
                                        SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                                        Icon(
                                          Icons.chevron_right,
                                          size: ResponsiveHelper.sp(context, 18),
                                          color: _simpananWajibSudahBayar
                                              ? Colors.green.shade700
                                              : Colors.red.shade700,
                                        ),
                                      ],
                                    ),
                                  );
                                } else {
                                  statusWidget = Text(
                                    isSimpananPokok
                                        ? (_simpananPokokSudahBayar
                                              ? 'Lunas'
                                              : 'Tetap')
                                        : 'Tetap',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    textAlign: TextAlign.center,
                                    style: GoogleFonts.roboto(
                                      fontSize: ResponsiveHelper.sp(context, 12),
                                      color:
                                          (isSimpananPokok &&
                                              _simpananPokokSudahBayar)
                                          ? Colors.green.shade700
                                          : Colors.grey.shade500,
                                      fontWeight: FontWeight.w500,
                                    ),
                                  );
                                }

                                return Row(
                                  children: [
                                    Expanded(
                                      flex: 4,
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            name,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(
                                              fontSize: ResponsiveHelper.sp(context, 13),
                                              fontWeight: FontWeight.w500,
                                            ),
                                          ),
                                          if (subtitle.isNotEmpty)
                                            Text(
                                              subtitle,
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: TextStyle(
                                                fontSize: ResponsiveHelper.sp(context, 11),
                                                color: Colors.grey,
                                              ),
                                            ),
                                        ],
                                      ),
                                    ),
                                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                                    Expanded(
                                      flex: 3,
                                      child: Text(
                                        CurrencyFormat.toIdr(total),
                                        textAlign: TextAlign.right,
                                        style: TextStyle(fontSize: ResponsiveHelper.sp(context, 13)),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                                    Expanded(
                                      flex: 3,
                                      child: Padding(
                                        // ✅ FIX: left: 24 agar label sejajar
                                        padding: EdgeInsets.only(
                                          left: ResponsiveHelper.wp(context, 6.4),
                                        ),
                                        child: Align(
                                          alignment: Alignment.centerLeft,
                                          child: statusWidget,
                                        ),
                                      ),
                                    ),
                                  ],
                                );
                              }(),
                            );
                          }).toList(),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
              // Filter Jenis & Periode
              Padding(
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Jenis Tabungan',
                            style: GoogleFonts.roboto(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          GestureDetector(
                            key: _jenisKey,
                            onTap: () => _showCustomMenu(
                              _jenisKey,
                              jenisFilterOptions,
                              effectiveSelectedJenis,
                              (v) async {
                                setState(() => _selectedJenis = v);
                                final user = await EventPref.getUser();
                                final idTab = user?.id ?? user?.no_hp ?? '';
                                if (idTab.isNotEmpty) {
                                  setState(() => _loading = true);
                                  final apiPeriod = _mapPeriodeToParam(
                                    _selectedPeriode,
                                  );
                                  final hist = await EventDB.getRiwayatTabungan(
                                    idTab,
                                    v,
                                    apiPeriod,
                                  );
                                  setState(() {
                                    _historyByJenis[v] = hist
                                        .map((m) => m)
                                        .toList();
                                    _loading = false;
                                  });
                                  final found = _jenisList.firstWhere(
                                    (e) => e['nama'] == v,
                                    orElse: () => {'id_jenis_tabungan': null},
                                  );
                                  selectedIdJenisTabungan =
                                      found['id_jenis_tabungan'];
                                }
                              },
                            ),
                            child: Container(
                              padding: EdgeInsets.symmetric(
                                horizontal: ResponsiveHelper.wp(context, 3.2),
                                vertical: ResponsiveHelper.hp(context, 1.5),
                              ),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(8),
                                boxShadow: [
                                  BoxShadow(
                                    color: Colors.black.withOpacity(0.03),
                                    blurRadius: 8,
                                    offset: const Offset(0, 2),
                                  ),
                                ],
                              ),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      effectiveSelectedJenis,
                                      style: GoogleFonts.roboto(),
                                    ),
                                  ),
                                  SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                                  const Icon(Icons.arrow_drop_down),
                                ],
                              ),
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                        ],
                      ),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Periode Tanggal',
                            style: GoogleFonts.roboto(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          GestureDetector(
                            key: _periodeKey,
                            onTap: () => _showCustomMenu(
                              _periodeKey,
                              _periodeOptions,
                              _selectedPeriode,
                              (v) async {
                                setState(() => _selectedPeriode = v);
                                final user = await EventPref.getUser();
                                final idTab = user?.id ?? user?.no_hp ?? '';
                                if (idTab.isNotEmpty) {
                                  setState(() => _loading = true);
                                  final apiPeriod = _mapPeriodeToParam(v);
                                  final hist = await EventDB.getRiwayatTabungan(
                                    idTab,
                                    effectiveSelectedJenis,
                                    apiPeriod,
                                  );
                                  setState(() {
                                    _historyByJenis[effectiveSelectedJenis] =
                                        hist.map((m) => m).toList();
                                    _loading = false;
                                  });
                                }
                              },
                            ),
                            child: Container(
                              padding: EdgeInsets.symmetric(
                                horizontal: ResponsiveHelper.wp(context, 3.2),
                                vertical: ResponsiveHelper.hp(context, 1.5),
                              ),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(8),
                                boxShadow: [
                                  BoxShadow(
                                    color: Colors.black.withOpacity(0.03),
                                    blurRadius: 8,
                                    offset: const Offset(0, 2),
                                  ),
                                ],
                              ),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      _selectedPeriode,
                                      style: GoogleFonts.roboto(),
                                    ),
                                  ),
                                  SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                                  const Icon(Icons.arrow_drop_down),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              // Riwayat Tabungan
              Padding(
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                child: Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withOpacity(0.04),
                        blurRadius: 8,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Padding(
                        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                        child: Text(
                          'Riwayat Tabungan',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 16),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      Divider(height: ResponsiveHelper.hp(context, 0.125)),
                      Padding(
                        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                        child: Column(
                          children: [
                            if ((_historyByJenis[effectiveSelectedJenis] ?? [])
                                .isNotEmpty)
                              ...((_historyByJenis[effectiveSelectedJenis] ??
                                      [])
                                  .map((e) {
                                    final int amt = (e['jumlah'] is int)
                                        ? e['jumlah'] as int
                                        : int.tryParse('${e['jumlah']}') ?? 0;
                                    final String tanggal = e['tanggal'] ?? '-';
                                    final String jenisTitle =
                                        (e['jenis_tabungan'] ??
                                                e['jenis'] ??
                                                '-')
                                            .toString();
                                    final String tipe = (e['tipe'] ?? 'masuk')
                                        .toString();
                                    final String sumber = (e['sumber'] ?? '')
                                        .toString();
                                    final String keterangan =
                                        (e['keterangan'] ?? '').toString();
                                    final String metode = (e['metode'] ?? '')
                                        .toString();

                                    return Padding(
                                      padding: EdgeInsets.only(
                                        bottom: ResponsiveHelper.hp(context, 1.0),
                                      ),
                                      child: _buildRiwayatRow(
                                        tanggal,
                                        jenisTitle,
                                        amt,
                                        tipe: tipe,
                                        sumber: sumber,
                                        keterangan: keterangan,
                                        metode: metode,
                                      ),
                                    );
                                  })
                                  .toList())
                            else
                              Text(
                                'Belum ada riwayat untuk jenis ini',
                                style: GoogleFonts.roboto(),
                              ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 10.0)),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildRiwayatRow(
    String date,
    String title,
    int amount, {
    String tipe = 'masuk',
    String sumber = '',
    String keterangan = '',
    String metode = '',
  }) {
    final bool isKeluar = tipe == 'keluar';
    final String prefix = isKeluar ? '- ' : '+ ';
    final Color amountColor = isKeluar ? Colors.red : const Color(0xFF2E7D32);

    String label;
    if (!isKeluar) {
      final String ket = keterangan.toLowerCase();
      if (ket.contains('transfer dari')) {
        label = 'Terima Uang';
      } else {
        label = 'Setoran Tabungan';
      }
    } else {
      final String ket = keterangan.toLowerCase();
      final String met = metode.toLowerCase();
      if (ket.contains('transfer ke')) {
        label = 'Kirim Uang';
      } else if (ket.contains('simpanan wajib') ||
          ket.contains('pembayaran simpanan')) {
        label = 'Pembayaran Simpanan Wajib';
      } else if (met.contains('saldo_bebas') || met.contains('saldo bebas')) {
        label = 'Pencairan Tunai';
      } else {
        label = 'Pencairan Tunai';
      }
    }
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: GoogleFonts.roboto(fontWeight: FontWeight.w600),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
              Text(
                date,
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.grey,
                ),
              ),
            ],
          ),
        ),
        Text(
          '$prefix${CurrencyFormat.toIdr(amount)}',
          style: GoogleFonts.roboto(
            fontWeight: FontWeight.w600,
            color: amountColor,
          ),
        ),
      ],
    );
  }
}

// =========================================================
// PIN DIALOG
// =========================================================
class _WithdrawalPinDialog extends StatefulWidget {
  final String idTab;
  final String jenis;
  final int nominal;
  final int idJenis;
  final String metode;
  final String? scheduleDate;

  const _WithdrawalPinDialog({
    required this.idTab,
    required this.jenis,
    required this.nominal,
    required this.idJenis,
    required this.metode,
    this.scheduleDate,
  });

  @override
  State<_WithdrawalPinDialog> createState() => _WithdrawalPinDialogState();
}

class _WithdrawalPinDialogState extends State<_WithdrawalPinDialog> {
  late final TextEditingController _pinCtrl;
  late final FocusNode _pinFocusNode;
  bool _isSubmitting = false;
  String? _errorText;

  @override
  void initState() {
    super.initState();
    _pinCtrl = TextEditingController();
    _pinFocusNode = FocusNode();
  }

  @override
  void dispose() {
    _pinFocusNode.dispose();
    _pinCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_isSubmitting) return;
    FocusScope.of(context).unfocus();
    await Future.delayed(const Duration(milliseconds: 80));
    if (!mounted) return;

    final pin = _pinCtrl.text.trim();
    if (!RegExp(r'^\d{6}$').hasMatch(pin)) {
      setState(() => _errorText = 'Masukkan PIN 6 digit');
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorText = null;
    });

    try {
      final result = await EventDB.cairkanTabungan(
        widget.idTab,
        widget.jenis,
        widget.nominal,
        pin: pin,
        idJenis: widget.idJenis,
        metode: widget.metode,
        scheduleDate: widget.scheduleDate,
        showSuccessToast: false,
        showErrorToast: false,
      );

      if (!mounted) return;

      if (result['ok'] == true) {
        FocusScope.of(context).unfocus();
        try {
          await SystemChannels.textInput.invokeMethod('TextInput.hide');
        } catch (_) {}
        await Future.delayed(const Duration(milliseconds: 60));
        if (!mounted) return;
        Navigator.of(context, rootNavigator: true).pop(result);
        return;
      }

      setState(() {
        _isSubmitting = false;
        var message = (result['message'] ?? 'PIN Salah').toString();
        if (message.toLowerCase().contains('pin tidak valid')) {
          message = 'PIN tidak sesuai';
        }
        _errorText = message;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
        _errorText = 'Terjadi kesalahan. Coba lagi.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      title: Text(
        'Verifikasi PIN',
        style: GoogleFonts.roboto(
          fontWeight: FontWeight.w600,
          fontSize: ResponsiveHelper.sp(context, 18),
        ),
      ),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Masukkan PIN 6 digit untuk melanjutkan pencairan.',
            style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13)),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          TextField(
            controller: _pinCtrl,
            focusNode: _pinFocusNode,
            keyboardType: TextInputType.number,
            textInputAction: TextInputAction.done,
            obscureText: true,
            maxLength: 6,
            enabled: !_isSubmitting,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            decoration: InputDecoration(
              border: const OutlineInputBorder(),
              hintText: 'PIN 6 digit',
              errorText: _errorText,
              counterText: '',
            ),
            onSubmitted: (_) => _submit(),
            onChanged: (_) {
              if (_errorText != null) setState(() => _errorText = null);
            },
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: _isSubmitting
              ? null
              : () {
                  FocusScope.of(context).unfocus();
                  Navigator.of(context).pop();
                },
          child: const Text('Batal'),
        ),
        ElevatedButton(
          style: ElevatedButton.styleFrom(
            backgroundColor: const Color(0xFFFF4C00),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(8),
            ),
          ),
          onPressed: _isSubmitting ? null : _submit,
          child: _isSubmitting
                ? SizedBox(
                  width: ResponsiveHelper.wp(context, 4.8),
                  height: ResponsiveHelper.hp(context, 2.25),
                  child: CircularProgressIndicator(
                    strokeWidth: 2.0,
                    color: Colors.white,
                  ),
                )
              : const Text('Verifikasi', style: TextStyle(color: Colors.white)),
        ),
      ],
    );
  }
}
