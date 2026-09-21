import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:image_picker/image_picker.dart';
import 'dart:convert';
import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/config/api.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class PindaiPage extends StatefulWidget {
  const PindaiPage({super.key});

  @override
  State<PindaiPage> createState() => _PindaiPageState();
}

class _PindaiPageState extends State<PindaiPage> {
  final MobileScannerController _controller = MobileScannerController(
    formats: [BarcodeFormat.qrCode],
  );
  final ImagePicker _picker = ImagePicker();

  // Prevent multiple concurrent processing of the same scan
  bool _isProcessing = false;
  // Prevent double submission while calling the payment API
  bool _isSubmitting = false;
  bool _isTorchOn = false;

  // When a QR is detected we return its raw string value (no image decoding here).
  // This keeps the scanner lightweight and consistent across platforms.
  void _onDetect(BarcodeCapture capture) {
    final List<Barcode> barcodes = capture.barcodes;
    if (barcodes.isEmpty) return;
    final raw = barcodes.first.rawValue;
    if (raw != null && raw.isNotEmpty && !_isProcessing) {
      // Prevent duplicate processing and stop camera while we process
      _isProcessing = true;
      _controller.stop();

      // Process QR as a payment request (parses 'REQUEST|AMOUNT=xxxx' and optional CODE)
      _processScannedQr(raw).whenComplete(() {
        // Ensure we clear processing flag and resume scanning when done
        _isProcessing = false;
        if (mounted) _controller.start();
      });
    }
  }

  @override
  void initState() {
    super.initState();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _scanFromGallery() async {
    if (_isProcessing) return;

    final picked = await _picker.pickImage(source: ImageSource.gallery);
    if (picked == null) return;

    try {
      _isProcessing = true;
      await _controller.stop();

      final BarcodeCapture? capture = await _controller.analyzeImage(
        picked.path,
      );
      if (!mounted) return;

      if (capture == null || capture.barcodes.isEmpty) {
        NotificationHelper.showInfo(
          'QR tidak ditemukan pada gambar yang dipilih.',
        );
        return;
      }

      final String? raw = capture.barcodes.first.rawValue;
      if (raw == null || raw.isEmpty) {
        NotificationHelper.showInfo('Data QR tidak valid.');
        return;
      }

      await _processScannedQr(raw);
    } catch (_) {
      if (!mounted) return;
      NotificationHelper.showError(
        'Gagal membaca QR dari galeri. Coba pilih gambar lain.',
      );
    } finally {
      _isProcessing = false;
      if (mounted) {
        await _controller.start();
      }
    }
  }

  // Process a scanned QR payload as a payment request.
  // Expected payload format examples:
  //  - REQUEST|AMOUNT=5000
  //  - REQUEST|CODE=abc123|AMOUNT=5000
  // The method parses `amount` and optional `request_code`, then calls the
  // backend endpoint `pay_payment_request.php` sending: payer_user_id,
  // request_code (nullable), amount. It shows a success or error dialog
  // depending on the API response.
  Future<void> _processScannedQr(String raw) async {
    try {
      // Parse raw payload
      String? requestCode;
      int? amount;
      final parts = raw.split('|');
      for (var p in parts) {
        final segment = p.trim();
        if (segment.toUpperCase().startsWith('AMOUNT=')) {
          final val = segment.substring(segment.indexOf('=') + 1);
          amount = int.tryParse(val.replaceAll(RegExp(r'[^0-9]'), ''));
        }
        if (segment.toUpperCase().startsWith('CODE=')) {
          requestCode = segment.substring(segment.indexOf('=') + 1);
        }
        // also accept REQUEST_CODE=
        if (segment.toUpperCase().startsWith('REQUEST_CODE=')) {
          requestCode = segment.substring(segment.indexOf('=') + 1);
        }
      }

      if (amount == null || amount <= 0) {
        // Invalid QR for payment
        await showDialog(
          context: context,
          builder: (_) => AlertDialog(
            title: const Text('QR tidak valid'),
            content: const Text('Data jumlah tidak ditemukan pada QR.'),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('OK'),
              ),
            ],
          ),
        );
        return;
      }

      // Get current authenticated user (payer)
      final currentUser = await EventPref.getUser();
      if (currentUser == null || currentUser.id == null) {
        NotificationHelper.showError(
          'User tidak ditemukan. Silakan login ulang.',
        );
        return;
      }

      // Ask user to confirm the payment before calling backend
      final bool confirmed =
          await showDialog<bool>(
            context: context,
            barrierDismissible: false,
            builder: (_) => AlertDialog(
              title: const Text('Konfirmasi pembayaran?'),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Jumlah: Rp $amount'),
                  if (requestCode != null) ...[
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    Text('Kode permintaan: $requestCode'),
                  ],
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.of(context).pop(false),
                  child: const Text('BATAL'),
                ),
                ElevatedButton(
                  onPressed: () => Navigator.of(context).pop(true),
                  child: const Text('BAYAR'),
                ),
              ],
            ),
          ) ??
          false;

      if (!confirmed) {
        // user cancelled; simply return and scanning will resume
        return;
      }

      // Prevent double-submit if already calling API
      if (_isSubmitting) return;
      _isSubmitting = true;

      try {
        // Show progress dialog while calling backend
        showDialog(
          context: context,
          barrierDismissible: false,
          builder: (_) => AlertDialog(
            content: SizedBox(
              height: ResponsiveHelper.hp(context, 10.0),
              child: const Center(child: CircularProgressIndicator()),
            ),
          ),
        );

        // Build JSON payload according to backend contract
        final uri = Uri.parse(Api.payPaymentRequest);
        final payload = <String, dynamic>{
          'payer_user_id': currentUser.id,
          'amount': amount,
        };
        if (requestCode != null && requestCode.isNotEmpty) {
          payload['request_code'] = requestCode;
        }

        // Why POST? Payment actions change state and must not be done via GET.
        // We send JSON with Content-Type: application/json to keep payload explicit and avoid URL-size limits.
        // Why 10.0.2.2 vs LAN IP: the emulator maps host loopback to 10.0.2.2; physical devices need the dev machine LAN IP.
        // Change base URL in `lib/config/api.dart` or set `API_BASE_URL` in your .env to override.

        final resp = await http
            .post(
              uri,
              headers: {'Content-Type': 'application/json'},
              body: jsonEncode(payload),
            )
            .timeout(const Duration(seconds: 15));

        Navigator.of(context).pop(); // close progress dialog

        if (resp.statusCode == 200) {
          final Map<String, dynamic> jsonResp = jsonDecode(resp.body);
          if (jsonResp['success'] == true) {
            await showDialog(
              context: context,
              builder: (_) => AlertDialog(
                title: const Text('Pembayaran berhasil'),
                content: Text(
                  jsonResp['message'] ?? 'Pembayaran telah diproses.',
                ),
                actions: [
                  TextButton(
                    onPressed: () {
                      Navigator.of(context).pop();
                      // Optionally return a result to caller
                      Get.back(
                        result: {
                          'status': 'paid',
                          'amount': amount,
                          'request_code': requestCode,
                        },
                      );
                    },
                    child: const Text('OK'),
                  ),
                ],
              ),
            );
          } else {
            // API returned success=false with message
            await showDialog(
              context: context,
              builder: (_) => AlertDialog(
                title: const Text('Transaksi gagal'),
                content: Text(jsonResp['message'] ?? 'Pembayaran gagal.'),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.of(context).pop(),
                    child: const Text('OK'),
                  ),
                ],
              ),
            );
          }
        } else {
          // Non-200 HTTP response
          await showDialog(
            context: context,
            builder: (_) => AlertDialog(
              title: const Text('Kesalahan jaringan'),
              content: Text(
                'Gagal menghubungi server (status ${resp.statusCode})',
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.of(context).pop(),
                  child: const Text('OK'),
                ),
              ],
            ),
          );
        }
      } on TimeoutException catch (_) {
        try {
          Navigator.of(context).pop();
        } catch (_) {}
        await showDialog(
          context: context,
          builder: (_) => AlertDialog(
            title: const Text('Timeout'),
            content: const Text(
              'Permintaan melebihi waktu tunggu. Silakan coba lagi.',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('OK'),
              ),
            ],
          ),
        );
      } on Exception catch (e) {
        // Network or other exceptions
        try {
          Navigator.of(context).pop();
        } catch (_) {}
        await showDialog(
          context: context,
          builder: (_) => AlertDialog(
            title: const Text('Kesalahan jaringan'),
            content: Text(
              'Tidak dapat terhubung ke server. Periksa koneksi jaringan.\n${e.toString()}',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('OK'),
              ),
            ],
          ),
        );
      } catch (e) {
        try {
          Navigator.of(context).pop();
        } catch (_) {}
        await showDialog(
          context: context,
          builder: (_) => AlertDialog(
            title: const Text('Error'),
            content: Text('Terjadi kesalahan: $e'),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('OK'),
              ),
            ],
          ),
        );
      } finally {
        _isSubmitting = false;
      }
    } catch (e) {
      // Generic error
      await showDialog(
        context: context,
        builder: (_) => AlertDialog(
          title: const Text('Error'),
          content: Text('Terjadi kesalahan: $e'),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(),
              child: const Text('OK'),
            ),
          ],
        ),
      );
    }
  }

  Future<void> _showApiOverrideDialog() async {
    if (kReleaseMode) return; // hidden in production builds

    String? current = await Api.getOverride();
    String selected = current ?? 'auto';

    await showDialog<void>(
      context: context,
      builder: (_) => StatefulBuilder(
        builder: (context, setState) {
          return AlertDialog(
            title: const Text('Debug: API Base URL'),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                RadioListTile<String>(
                  title: const Text('Auto (env or default LAN)'),
                  value: 'auto',
                  groupValue: selected,
                  onChanged: (v) => setState(() => selected = v ?? 'auto'),
                ),
                RadioListTile<String>(
                  title: const Text('Emulator (10.0.2.2)'),
                  value: 'emulator',
                  groupValue: selected,
                  onChanged: (v) => setState(() => selected = v ?? 'emulator'),
                ),
                RadioListTile<String>(
                  title: const Text('LAN (172.168.80.236)'),
                  value: 'lan',
                  groupValue: selected,
                  onChanged: (v) => setState(() => selected = v ?? 'lan'),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                Text(
                  'Current effective base: ${Api.baseUrl}',
                  style: TextStyle(fontSize: ResponsiveHelper.sp(context, 12)),
                ),
              ],
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('BATAL'),
              ),
              ElevatedButton(
                onPressed: () async {
                  await Api.setOverride(
                    selected == 'auto' ? Api.overrideAuto : selected,
                  );
                  if (mounted) {
                    Navigator.of(context).pop();
                    NotificationHelper.showSuccess(
                      'API base set to: ${Api.baseUrl}',
                    );
                    setState(() {});
                  }
                },
                child: const Text('SIMPAN'),
              ),
            ],
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final double scanSize = ResponsiveHelper.wp(context, 80.0);

    return Scaffold(
      body: Stack(
        children: [
          Positioned.fill(
            child: MobileScanner(controller: _controller, onDetect: _onDetect),
          ),

          Positioned.fill(
            child: Container(color: Colors.black.withOpacity(0.45)),
          ),

          Positioned(
            top:
                MediaQuery.of(context).padding.top +
                ResponsiveHelper.hp(context, 2.25),
            left: ResponsiveHelper.wp(context, 2.67),
            right: ResponsiveHelper.wp(context, 2.67),
            child: Stack(
              children: [
                IconButton(
                  onPressed: () => Get.back(),
                  padding: EdgeInsets.zero,
                  iconSize: ResponsiveHelper.sp(context, 24),
                  icon: const Icon(
                    Icons.arrow_back_rounded,
                    color: Colors.white,
                  ),
                ),
                Center(
                  child: GestureDetector(
                    onLongPress: kReleaseMode ? null : _showApiOverrideDialog,
                    child: Text(
                      'Scan QRIS',
                      style: GoogleFonts.roboto(
                        color: Colors.white,
                        fontSize: ResponsiveHelper.sp(context, 32),
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),

          Positioned.fill(
            child: IgnorePointer(
              child: Center(
                child: SizedBox(
                  width: scanSize,
                  height: scanSize,
                  child: Container(color: Colors.white.withOpacity(0.12)),
                ),
              ),
            ),
          ),

          Center(
            child: SizedBox(
              width: scanSize,
              height: scanSize,
              child: Stack(
                children: [
                  Positioned(
                    top: 0,
                    left: 0,
                    child: Container(
                      width: ResponsiveHelper.wp(context, 8.0),
                      height: ResponsiveHelper.wp(context, 8.0),
                      decoration: const BoxDecoration(
                        border: Border(
                          top: BorderSide(color: Color(0xFFFF6A00), width: 4),
                          left: BorderSide(color: Color(0xFFFF6A00), width: 4),
                        ),
                      ),
                    ),
                  ),
                  Positioned(
                    top: 0,
                    right: 0,
                    child: Container(
                      width: ResponsiveHelper.wp(context, 8.0),
                      height: ResponsiveHelper.wp(context, 8.0),
                      decoration: const BoxDecoration(
                        border: Border(
                          top: BorderSide(color: Color(0xFFFF6A00), width: 4),
                          right: BorderSide(color: Color(0xFFFF6A00), width: 4),
                        ),
                      ),
                    ),
                  ),
                  Positioned(
                    bottom: 0,
                    left: 0,
                    child: Container(
                      width: ResponsiveHelper.wp(context, 8.0),
                      height: ResponsiveHelper.wp(context, 8.0),
                      decoration: const BoxDecoration(
                        border: Border(
                          bottom: BorderSide(
                            color: Color(0xFFFF6A00),
                            width: 4,
                          ),
                          left: BorderSide(color: Color(0xFFFF6A00), width: 4),
                        ),
                      ),
                    ),
                  ),
                  Positioned(
                    bottom: 0,
                    right: 0,
                    child: Container(
                      width: ResponsiveHelper.wp(context, 8.0),
                      height: ResponsiveHelper.wp(context, 8.0),
                      decoration: const BoxDecoration(
                        border: Border(
                          bottom: BorderSide(
                            color: Color(0xFFFF6A00),
                            width: 4,
                          ),
                          right: BorderSide(color: Color(0xFFFF6A00), width: 4),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),

          Positioned.fill(
            child: IgnorePointer(
              child: Center(
                child: Transform.translate(
                  offset: Offset(
                    0,
                    (scanSize / 2) + ResponsiveHelper.hp(context, 3.0),
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Image.asset(
                        'assets/qris.png',
                        width: ResponsiveHelper.wp(context, 15.47),
                        height: ResponsiveHelper.wp(context, 15.47),
                        fit: BoxFit.contain,
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                      Text(
                        'Scan Kode QRIS',
                        style: GoogleFonts.roboto(
                          color: Colors.white,
                          fontSize: ResponsiveHelper.sp(context, 29),
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),

          Positioned(
            bottom: 0,
            left: 0,
            right: 0,
            child: Container(
              padding: EdgeInsets.only(
                top: ResponsiveHelper.hp(context, 1.75),
                left: ResponsiveHelper.wp(context, 6.93),
                right: ResponsiveHelper.wp(context, 6.93),
                bottom:
                    MediaQuery.of(context).padding.bottom +
                    ResponsiveHelper.hp(context, 1.25),
              ),
              color: Colors.black87,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                children: [
                  InkWell(
                    onTap: () async {
                      await _controller.toggleTorch();
                      if (!mounted) return;
                      setState(() => _isTorchOn = !_isTorchOn);
                    },
                    borderRadius: BorderRadius.circular(22),
                    child: SizedBox(
                      width: ResponsiveHelper.wp(context, 19.73),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            _isTorchOn
                                ? Icons.flash_on_rounded
                                : Icons.flashlight_off_rounded,
                            color: Colors.white,
                            size: ResponsiveHelper.sp(context, 30),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                          Text(
                            'Flash',
                            style: GoogleFonts.roboto(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 15),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),

                  InkWell(
                    onTap: _scanFromGallery,
                    borderRadius: BorderRadius.circular(22),
                    child: SizedBox(
                      width: ResponsiveHelper.wp(context, 19.73),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.photo_library_outlined,
                            color: Colors.white,
                            size: ResponsiveHelper.sp(context, 30),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                          Text(
                            'Galeri',
                            style: GoogleFonts.roboto(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 15),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
