// ignore_for_file: library_private_types_in_public_api

import 'package:flutter/foundation.dart';
import 'dart:async';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:camera/camera.dart';
import 'package:image/image.dart' as img;
import 'package:image_picker/image_picker.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/login.dart';
import 'package:tabungan/page/aktivasi/aktivasiakun.dart';
import 'package:tabungan/page/orange_header.dart';

import 'package:tabungan/services/notification_service.dart';
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:tabungan/config/api.dart';

// Top-level function for background image processing
File? _processImageInBackground(String filePath) {
  try {
    final file = File(filePath);
    final bytes = file.readAsBytesSync();
    final decoded = img.decodeImage(bytes);
    if (decoded == null) return null;

    // Only apply EXIF rotation normalization - no flipping needed
    final oriented = img.bakeOrientation(decoded);

    // Encode based on file extension
    final lowerPath = filePath.toLowerCase();
    List<int> encoded;
    if (lowerPath.endsWith('.png')) {
      encoded = img.encodePng(oriented);
    } else if (lowerPath.endsWith('.gif')) {
      encoded = img.encodeGif(oriented);
    } else {
      encoded = img.encodeJpg(oriented);
    }

    file.writeAsBytesSync(encoded, flush: true);
    return file;
  } catch (_) {
    return null;
  }
}

class Register2Page extends StatefulWidget {
  const Register2Page({
    Key? key,
    this.reg1Data,
    this.isResubmit = false,
    this.idPengguna,
  }) : super(key: key);
  final Map<String, dynamic>? reg1Data;
  final bool isResubmit;
  final String? idPengguna;

  @override
  State<Register2Page> createState() => _Register2PageState();
}

class _Register2PageState extends State<Register2Page>
    with SingleTickerProviderStateMixin {
  final Color primaryOrange = const Color(0xFFFF4D00);
  // final GlobalKey<FormState> _formKey = GlobalKey<FormState>(); // Unused

  File? _fotoKTP;
  File? _fotoSelfie;
  String? _fotoKtpUrl;
  String? _fotoSelfieUrl;
  final ImagePicker _picker = ImagePicker();

  late AnimationController _fadeController;
  bool _isSubmitting = false;
  bool _isLoadingExistingPhotos = false;

  @override
  void initState() {
    super.initState();
    _fadeController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 350),
    );

    if (widget.isResubmit) {
      _loadExistingVerificationPhotos();
    }
  }

  @override
  void dispose() {
    _fadeController.dispose();
    super.dispose();
  }

  Future<void> _pickImage(bool isKTP, CameraLensDirection lensDirection) async {
    final XFile? image = await _picker.pickImage(
      source: ImageSource.camera,
      preferredCameraDevice: lensDirection == CameraLensDirection.front
          ? CameraDevice.front
          : CameraDevice.rear,
    );
    if (image != null) {
      final file = File(image.path);
      final fixedFile = lensDirection == CameraLensDirection.front
          ? await _unmirrorImageFile(file)
          : file;
      setState(() {
        if (isKTP) {
          _fotoKTP = fixedFile;
        } else {
          _fotoSelfie = fixedFile;
        }
      });
    }
  }

  Future<File> _unmirrorImageFile(File file) async {
    debugPrint('[_unmirrorImageFile] Starting for ${file.path}');
    try {
      final result = await compute(_processImageInBackground, file.path);
      debugPrint('[_unmirrorImageFile] Success');
      return result ?? file;
    } catch (error, stackTrace) {
      debugPrint('[_unmirrorImageFile] failed: $error');
      debugPrint('$stackTrace');
      return file;
    }
  }

  String? _resolveIdPengguna() {
    if (widget.idPengguna != null && widget.idPengguna!.trim().isNotEmpty) {
      return widget.idPengguna!.trim();
    }

    final reg1Data = widget.reg1Data ?? {};
    final id =
        reg1Data['id_pengguna']?.toString() ??
        reg1Data['pengguna_id']?.toString();
    if (id == null || id.trim().isEmpty) return null;
    return id.trim();
  }

  String? _resolveNoHp() {
    final reg1Data = widget.reg1Data ?? {};
    final noHp = reg1Data['no_hp']?.toString();
    if (noHp == null || noHp.trim().isEmpty) return null;
    return noHp.trim();
  }

  Future<bool> _confirmLeave() async {
    final result = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (context) {
        return AlertDialog(
          title: const Text('Tinggalkan pendaftaran?'),
          content: const Text(
            'Data pendaftaran akan tidak lengkap jika Anda meninggalkan halaman ini. '
            'Lanjutkan proses setelah mengunggah foto KTP dan selfie dengan KTP.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: const Text('Tetap di halaman'),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: primaryOrange),
              onPressed: () => Navigator.of(context).pop(true),
              child: const Text(
                'Tinggalkan',
                style: TextStyle(color: Colors.white),
              ),
            ),
          ],
        );
      },
    );

    return result == true;
  }

  void _onBackAttempt() async {
    if (await _confirmLeave()) {
      if (mounted) Navigator.of(context).pop();
    }
  }

  Future<String?> _submitReg1Data() async {
    final reg1Data = widget.reg1Data;
    if (reg1Data == null) {
      _showCustomBanner('Data pendaftaran tidak tersedia.');
      return null;
    }

    final endpoint = widget.isResubmit
        ? '${Api.baseUrl}/update_registration.php'
        : Api.registerTahap1;

    try {
      final body = reg1Data.map((key, value) => MapEntry(key, value?.toString() ?? ''));

      final response = await http
          .post(Uri.parse(endpoint), body: body)
          .timeout(const Duration(seconds: 30));

      if (response.statusCode != 200) {
        _showCustomBanner('Gagal menyimpan data akun (${response.statusCode}).');
        return null;
      }

      final parsed = jsonDecode(response.body);
      if (parsed is! Map) {
        _showCustomBanner('Respons server tidak valid.');
        return null;
      }

      final success = parsed['success'] == true || parsed['status'] == 'success';
      if (!success) {
        final message = parsed['message']?.toString() ??
            parsed['error']?.toString() ??
            'Pendaftaran tahap 1 gagal.';
        _showCustomBanner(message);
        return null;
      }

      String? idPengguna = parsed['id_pengguna']?.toString();
      if (idPengguna == null && parsed.containsKey('data') && parsed['data'] is Map) {
        final data = parsed['data'] as Map;
        idPengguna = data['id_pengguna']?.toString() ??
            data['pengguna_id']?.toString() ??
            data['id']?.toString();
      }

      if (idPengguna == null || idPengguna.trim().isEmpty) {
        _showCustomBanner('ID pengguna tidak diterima dari server.');
        return null;
      }

      if (widget.reg1Data != null) {
        widget.reg1Data!['id_pengguna'] = idPengguna;
        widget.reg1Data!['pengguna_id'] = idPengguna;
      }

      return idPengguna;
    } on TimeoutException {
      _showCustomBanner('Request timeout - Server tidak merespons.');
      return null;
    } on SocketException catch (e) {
      _showCustomBanner('Tidak dapat menjangkau server: ${e.message}');
      return null;
    } catch (e) {
      _showCustomBanner('Error saat mengirim data akun: $e');
      return null;
    }
  }

  Future<void> _loadExistingVerificationPhotos() async {
    final idPengguna = _resolveIdPengguna();
    if (idPengguna == null) return;

    if (mounted) setState(() => _isLoadingExistingPhotos = true);

    try {
      final response = await http
          .post(
            Uri.parse(Api.getFotoVerifikasi),
            body: {'id_pengguna': idPengguna},
          )
          .timeout(const Duration(seconds: 20));

      if (response.statusCode != 200) return;

      final parsed = jsonDecode(response.body);
      if (parsed is! Map) return;
      if (parsed['success'] != true) return;

      final ktpUrl = parsed['foto_ktp_url']?.toString();
      final selfieUrl = parsed['foto_selfie_url']?.toString();

      if (mounted) {
        setState(() {
          _fotoKtpUrl = (ktpUrl != null && ktpUrl.isNotEmpty) ? ktpUrl : null;
          _fotoSelfieUrl = (selfieUrl != null && selfieUrl.isNotEmpty)
              ? selfieUrl
              : null;
        });
      }
    } catch (_) {
      // Silent fail: user can still upload manually.
    } finally {
      if (mounted) setState(() => _isLoadingExistingPhotos = false);
    }
  }

  void _showCustomBanner(String message) {
    // Display success/error notification menggunakan NotificationService
    final lowerMessage = message.toLowerCase();
    final isSuccess = lowerMessage.contains('berhasil');
    final isInfo =
        lowerMessage.contains('tersimpan') || lowerMessage.contains('aktivasi');

    if (kDebugMode) {
      print('🎯 _showCustomBanner CALLED: isSuccess=$isSuccess');
      print('   Message: $message');
    }

    if (mounted) {
      if (isSuccess) {
        NotificationHelper.showSuccess(message);
      } else if (isInfo) {
        NotificationHelper.showWarningYellow(message);
      } else {
        NotificationHelper.showError(message);
      }
    }
  }

  /// Upload foto KTP dan Selfie via multipart/form-data
  /// Kirim ke: http://172.168.80.236/gas/gas_web/flutter_api/register_tahap2.php
  Future<bool> uploadAndSave({
    required File fotoKTP,
    required File fotoSelfie,
    required String idPengguna,
  }) async {
    final timestamp = DateTime.now().toIso8601String();

    try {
      if (kDebugMode) {
        print('\n' + ('=' * 80));
        print('[$timestamp] 📤 MULTIPART REQUEST (Register Tahap 2)');
        print('   URL: ${Api.registerTahap2}');
        print('   Method: POST (Multipart Form Data)');
        print('   Form Fields: id_pengguna=$idPengguna');
        print('   Files:');
        print('     - foto_ktp: ${fotoKTP.path}');
        print('     - foto_selfie: ${fotoSelfie.path}');
      }

      // Create multipart request
      var request = http.MultipartRequest(
        'POST',
        Uri.parse(Api.registerTahap2),
      );

      // Add form fields
      request.fields['id_pengguna'] = idPengguna;

      // Add file fields
      request.files.add(
        await http.MultipartFile.fromPath('foto_ktp', fotoKTP.path),
      );

      request.files.add(
        await http.MultipartFile.fromPath('foto_selfie', fotoSelfie.path),
      );

      if (kDebugMode) {
        print('   Timeout: 60s');
        print('   Sending...');
      }

      // Send request with timeout
      var response = await request.send().timeout(
        const Duration(seconds: 60),
        onTimeout: () {
          if (kDebugMode) {
            print('[$timestamp] ⏱️ TIMEOUT: Request timeout setelah 60s');
            print('=' * 80 + '\n');
          }
          throw TimeoutException('Request timeout - Server tidak merespons');
        },
      );

      if (kDebugMode) {
        print('\n📥 RESPONSE RECEIVED:');
        print('   Status Code: ${response.statusCode}');
        print('   Status Reason: ${response.reasonPhrase}');
        print('   Headers: ${response.headers}');
      }

      // Parse response
      var responseBody = await response.stream.bytesToString();

      if (kDebugMode) {
        print('   Body Length: ${responseBody.length} bytes');
        print(
          '   Body (Raw): ${responseBody.substring(0, responseBody.length > 500 ? 500 : responseBody.length)}',
        );
        if (responseBody.length > 500) {
          print('   ... (${responseBody.length - 500} more bytes)');
        }
      }

      // Try to parse JSON
      dynamic jsonResponse;
      try {
        jsonResponse = jsonDecode(responseBody);
        if (kDebugMode) {
          print('   Body (JSON): $jsonResponse');
        }
      } catch (e) {
        if (kDebugMode) {
          print('   ⚠️ JSON Parse Error: $e');
          print('   Raw response: $responseBody');
        }
        _showCustomBanner('❌ Server response bukan JSON valid');
        return false;
      }

      if (kDebugMode) {
        print('=' * 80 + '\n');
      }

      if (response.statusCode == 200 && jsonResponse['success'] == true) {
        return true;
      }

      // Handle error response
      final errorMessage = jsonResponse['message'] ?? 'Upload gagal';
      _showCustomBanner(errorMessage);
      return false;
    } on SocketException catch (e) {
      final errorMsg = '❌ SOCKET ERROR: ${e.message}';
      final details = 'code: ${e.osError?.errorCode ?? "unknown"}';
      if (kDebugMode) {
        print('[$timestamp] $errorMsg ($details)');
        print('=' * 80 + '\n');
      }
      _showCustomBanner('$errorMsg - Periksa koneksi jaringan Anda');
      return false;
    } on TimeoutException catch (e) {
      _showCustomBanner('⏱️ ${e.message}');
      return false;
    } catch (e) {
      if (kDebugMode) {
        print('[$timestamp] 💥 ERROR: ${e.runtimeType} - $e');
        print('=' * 80 + '\n');
      }
      _showCustomBanner('❌ Error: ${e.toString()}');
      return false;
    }
  }

  Future<bool> _uploadSinglePhoto({
    required File file,
    required String imageType,
    required String idPengguna,
  }) async {
    try {
      final bytes = await file.readAsBytes();
      final b64 = base64Encode(bytes);

      final resp = await http
          .post(
            Uri.parse(Api.uploadFoto),
            body: {
              'id_pengguna': idPengguna,
              'image_type': imageType,
              'image_data': b64,
            },
          )
          .timeout(const Duration(seconds: 60));

      if (resp.statusCode != 200) {
        _showCustomBanner(
          'Gagal upload foto $imageType (HTTP ${resp.statusCode})',
        );
        return false;
      }

      final parsed = jsonDecode(resp.body);
      if (parsed is Map && parsed['success'] == true) {
        return true;
      }

      final msg = (parsed is Map)
          ? (parsed['message']?.toString() ?? 'Upload foto $imageType gagal')
          : 'Upload foto $imageType gagal';
      _showCustomBanner(msg);
      return false;
    } catch (e) {
      _showCustomBanner('Error upload foto $imageType: $e');
      return false;
    }
  }

  // Kirim data ke API register-tahap2 (upload foto KTP & selfie)
  Future<void> _validateAndNext() async {
    if (kDebugMode) print('🚀 _validateAndNext() STARTED');

    final hasKtpLocal = _fotoKTP != null;
    final hasSelfieLocal = _fotoSelfie != null;
    final hasKtpNetwork = (_fotoKtpUrl ?? '').trim().isNotEmpty;
    final hasSelfieNetwork = (_fotoSelfieUrl ?? '').trim().isNotEmpty;

    final hasKtp = hasKtpLocal || hasKtpNetwork;
    final hasSelfie = hasSelfieLocal || hasSelfieNetwork;

    if (!hasKtp) {
      if (kDebugMode) print('   ❌ Foto KTP tidak ada (local + network kosong)');
      _showCustomBanner('Foto KTP wajib diunggah!');
      return;
    }

    if (!hasSelfie) {
      if (kDebugMode) print('   ❌ Foto Selfie tidak ada (local + network kosong)');
      _showCustomBanner('Foto selfie wajib diunggah!');
      return;
    }

    String? idPengguna = _resolveIdPengguna();
    if (idPengguna == null || idPengguna.isEmpty) {
      if (kDebugMode) print('   ℹ️ Men-submit data tahap 1 sebelum upload foto...');
      idPengguna = await _submitReg1Data();
      if (idPengguna == null || idPengguna.isEmpty) {
        if (kDebugMode) print('   ❌ Gagal submit data tahap 1, batalkan upload.');
        return;
      }
    }

    if (kDebugMode) print('   ✅ Validasi lokal passed, ID: $idPengguna');
    if (mounted) setState(() => _isSubmitting = true);

    try {
      bool uploadSuccess = true;

      if (hasKtpLocal && hasSelfieLocal) {
        if (kDebugMode) print('   📤 Upload full (KTP + selfie) dimulai...');
        uploadSuccess = await uploadAndSave(
          fotoKTP: _fotoKTP!,
          fotoSelfie: _fotoSelfie!,
          idPengguna: idPengguna,
        );
      } else if (hasKtpLocal || hasSelfieLocal) {
        if (kDebugMode) print('   📤 Upload parsial dimulai...');

        if (hasKtpLocal) {
          final okKtp = await _uploadSinglePhoto(
            file: _fotoKTP!,
            imageType: 'ktp',
            idPengguna: idPengguna,
          );
          if (!okKtp) uploadSuccess = false;
        }

        if (uploadSuccess && hasSelfieLocal) {
          final okSelfie = await _uploadSinglePhoto(
            file: _fotoSelfie!,
            imageType: 'selfie',
            idPengguna: idPengguna,
          );
          if (!okSelfie) uploadSuccess = false;
        }
      } else {
        if (kDebugMode) print('   ✅ Tidak ada foto baru, pakai foto lama dari server');
      }

      if (kDebugMode) print('   📥 Proses upload selesai, success=$uploadSuccess');
      if (!uploadSuccess) {
        if (kDebugMode) print('   ❌ Upload failed');
        return;
      }

      if (kDebugMode) print('   ✅ Upload SUCCESS! Menampilkan notifikasi...');

      if (mounted) {
        final message = widget.isResubmit
            ? 'Data verifikasi sudah tersimpan. Langkah terakhir: klik "Kirim Kode OTP via WhatsApp" untuk aktivasi ulang akun Anda.'
            : 'Verifikasi identitas berhasil. Silakan aktivasi akun Anda.';
        _showCustomBanner(message);

        if (kDebugMode) print('   ⏳ Waiting 200ms untuk overlay render...');
        await Future.delayed(const Duration(milliseconds: 200));

        if (kDebugMode) print('   ⏳ Waiting 2s untuk toast visible...');
        await Future.delayed(const Duration(seconds: 2));

        if (kDebugMode) print('   🔀 Navigate setelah submit...');
        if (mounted) {
          if (widget.isResubmit) {
            Navigator.pushReplacement(
              context,
              MaterialPageRoute(
                builder: (context) => AktivasiAkunPage(initialPhone: _resolveNoHp()),
              ),
            );
          } else {
            Navigator.pushReplacement(
              context,
              MaterialPageRoute(builder: (context) => const LoginPage()),
            );
          }
        }
      }
    } catch (e) {
      if (kDebugMode) print('   💥 Exception in _validateAndNext: $e');
      if (mounted) setState(() => _isSubmitting = false);
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  Widget _imagePreview(File? file, String? imageUrl, String placeholder) {
    Widget previewChild;

    if (file != null) {
      previewChild = ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: !kIsWeb
            ? Image.file(file, fit: BoxFit.cover, width: double.infinity)
            : Text(
                'Preview tidak tersedia pada web',
                style: GoogleFonts.kanit(color: Colors.grey),
              ),
      );
    } else if (imageUrl != null && imageUrl.isNotEmpty) {
      previewChild = ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: Image.network(
          imageUrl,
          fit: BoxFit.cover,
          width: double.infinity,
          loadingBuilder: (context, child, loadingProgress) {
            if (loadingProgress == null) return child;
            return const Center(child: CircularProgressIndicator());
          },
          errorBuilder: (_, __, ___) {
            return Text(
              placeholder,
              style: GoogleFonts.kanit(color: Colors.grey),
              textAlign: TextAlign.center,
            );
          },
        ),
      );
    } else {
      previewChild = Text(
        placeholder,
        style: GoogleFonts.kanit(color: Colors.grey),
        textAlign: TextAlign.center,
      );
    }

    return Container(
      height: ResponsiveHelper.hp(context, 22.0),
      width: double.infinity,
      decoration: BoxDecoration(
        border: Border.all(color: primaryOrange),
        borderRadius: BorderRadius.circular(10),
      ),
      alignment: Alignment.center,
      child: previewChild,
    );
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _confirmLeave,
      child: Scaffold(
        backgroundColor: Colors.white,
        appBar: OrangeHeader(
          title: "Daftar",
          onBackPressed: _onBackAttempt,
        ),
        body: SafeArea(
          child: Stack(
          children: [
            SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 6.4),
                ResponsiveHelper.hp(context, 2.5),
                ResponsiveHelper.wp(context, 6.4),
                ResponsiveHelper.hp(context, 15.0),
              ),
              child: Column(
                children: [
                  Center(
                    child: Text(
                      'Verifikasi Identitas',
                      style: GoogleFonts.poppins(
                        color: primaryOrange,
                        fontWeight: FontWeight.w600,
                        fontSize: ResponsiveHelper.sp(context, 20),
                      ),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                  _imagePreview(
                    _fotoKTP,
                    _fotoKtpUrl,
                    'Belum ada foto KTP yang diunggah',
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: ElevatedButton.icon(
                      onPressed: () =>
                          _pickImage(true, CameraLensDirection.back),
                      icon: const Icon(Icons.photo_camera, color: Colors.white),
                      label: Text(
                        'Upload Foto KTP',
                        style: GoogleFonts.kanit(color: Colors.white),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: primaryOrange,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                  _imagePreview(
                    _fotoSelfie,
                    _fotoSelfieUrl,
                    'Belum ada foto selfie dengan KTP',
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: ElevatedButton.icon(
                      onPressed: () =>
                          _pickImage(false, CameraLensDirection.front),
                      icon: const Icon(
                        Icons.camera_alt_outlined,
                        color: Colors.white,
                      ),
                      label: Text(
                        'Upload Foto Selfie dengan KTP',
                        style: GoogleFonts.kanit(color: Colors.white),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: primaryOrange,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ),
                  ),

                  if (_isLoadingExistingPhotos) ...[
                    SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          'Memuat foto verifikasi sebelumnya...',
                          style: GoogleFonts.kanit(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey.shade700,
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),

            // Tombol Lanjut
            Positioned(
              left: 0,
              right: 0,
              bottom: 0,
              child: Container(
                padding: EdgeInsets.only(
                  left: ResponsiveHelper.wp(context, 3.2),
                  right: ResponsiveHelper.wp(context, 3.2),
                  top: ResponsiveHelper.hp(context, 1.25),
                  bottom: ResponsiveHelper.hp(context, 1.25) + ResponsiveHelper.navigationBarHeight(context),
                ),
                color: Colors.white,
                child: SizedBox(
                  width: double.infinity,
                  height: ResponsiveHelper.hp(context, 5.6),
                  child: ElevatedButton(
                    onPressed: _validateAndNext,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: primaryOrange,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    child: Text(
                      'LANJUT',
                      style: GoogleFonts.poppins(
                        color: Colors.white,
                        fontWeight: FontWeight.w700,
                        fontSize: ResponsiveHelper.sp(context, 16),
                      ),
                    ),
                  ),
                ),
              ),
            ),

            if (_isSubmitting)
              Container(
                color: Colors.black38,
                child: const Center(
                  child: CircularProgressIndicator(color: Colors.white),
                ),
              ),
          ],
        ),
      ),
    ),
  );
}
}

