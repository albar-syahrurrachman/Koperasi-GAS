import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:tabungan/src/file_io.dart';
import 'package:flutter/material.dart';
import 'package:tabungan/model/transfer.dart';
import 'package:flutter/foundation.dart';
import 'package:get/get.dart';
import 'package:tabungan/config/api.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/utils/currency_format.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/model/user.dart';
import 'package:tabungan/model/tabungan.dart';
import 'package:tabungan/model/tabungan2.dart';
import 'package:tabungan/model/masuk.dart';
import 'package:tabungan/model/penarikan.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'package:tabungan/login.dart';

// import 'package:tabungan/widget/info.dart'; // unused
class EventDB {
  // Notification helpers – delegate to NotificationService (no context needed).
  static void _showSuccess(String message, [BuildContext? ctx]) =>
      NotificationHelper.showSuccess(message);

  // Change password (user initiated)
  static Future<bool> changePassword(
    String idPengguna,
    String kataLama,
    String kataBaru,
    String konfirmasi, {
    bool showSuccessToast = true,
  }) async {
    try {
      var response = await http
          .post(
            Uri.parse('${Api.changePassword}'),
            body: {
              'id_pengguna': idPengguna,
              'kata_sandi_lama': kataLama,
              'kata_sandi_baru': kataBaru,
              'konfirmasi': konfirmasi,
            },
          )
          .timeout(const Duration(seconds: 30));

      // CRITICAL: Print RAW response body BEFORE jsonDecode
      if (kDebugMode) {
        debugPrint('📋 RAW RESPONSE (changePassword): ${response.body}');
      }

      var responseBody = jsonDecode(response.body);
      final ok =
          responseBody['status'] == true || responseBody['success'] == true;
      final message =
          responseBody['message']?.toString() ?? 'Tidak ada pesan dari server';

      if (ok) {
        if (showSuccessToast) _showSuccess(message);
        return true;
      } else {
        _showError(message);
        return false;
      }
    } catch (e) {
      if (e.toString().contains('timeout')) {
        _showError('⏱️ Request timeout - Server tidak merespons');
      } else {
        _showError('Error: ${e.toString()}');
      }
      if (kDebugMode) debugPrint(e.toString());
    }
    return false;
  }

  // Change PIN (user initiated)
  static Future<bool> changePin(
    String idPengguna,
    String pinLama,
    String pinBaru,
    String konfirmasi, {
    bool showSuccessToast = true,
    BuildContext? ctx,
  }) async {
    try {
      var response = await http
          .post(
            Uri.parse('${Api.changePin}'),
            body: {
              'id_pengguna': idPengguna,
              'pin_lama': pinLama,
              'pin_baru': pinBaru,
              'konfirmasi': konfirmasi,
            },
          )
          .timeout(const Duration(seconds: 30));

      if (kDebugMode) {
        debugPrint('📋 RAW RESPONSE (changePin): ${response.body}');
      }

      if (response.statusCode == 200) {
        final body = _handleApiResponse(
          response,
          context: 'changePin',
          showToast: false,
          ctx: ctx,
        );
        if (body == null) return false; // 401 handled by _handleApiResponse

        final ok = body['success'] == true;
        final message =
            body['message']?.toString() ?? 'Tidak ada pesan dari server';
        if (ok) {
          if (showSuccessToast) _showSuccess(message, ctx);
          return true;
        } else {
          _showError(message, ctx);
          return false;
        }
      } else {
        // Use centralized error handling for non-200 responses
        final body = _handleApiResponse(
          response,
          context: 'changePin',
          showToast: true,
          ctx: ctx,
        );
        if (body == null) return false; // 401 handled by _handleApiResponse
        return false;
      }
    } catch (e) {
      if (e.toString().contains('timeout')) {
        _showError('⏱️ Request timeout - Server tidak merespons', ctx);
      } else {
        _showError('❌ Error: ${e.toString()}', ctx);
      }
      if (kDebugMode) debugPrint('Error: $e');
    }
    return false;
  }

  // Delete user (pengguna)
  static Future<bool> deleteUser(String idPengguna, {bool soft = false}) async {
    try {
      final body = <String, String>{'id_pengguna': idPengguna};
      if (soft) body['soft'] = '1';

      var response = await http
          .post(Uri.parse('${Api.deleteUser}'), body: body)
          .timeout(const Duration(seconds: 30));

      var responseBody = jsonDecode(response.body);
      final ok =
          responseBody['success'] == true || responseBody['status'] == true;
      final message = (responseBody['message']?.toString().isNotEmpty == true)
          ? responseBody['message'].toString()
          : 'Akun Anda telah berhasil dihapus';

      if (ok) {
        _showSuccess(message);
        return true;
      } else {
        _showError(message);
        return false;
      }
    } catch (e) {
      if (e.toString().contains('timeout')) {
        _showError('⏱️ Request timeout - Server tidak merespons');
      } else {
        _showError('Error: ${e.toString()}');
      }
      if (kDebugMode) debugPrint(e.toString());
    }
    return false;
  }

  static void _showError(String message, [BuildContext? ctx]) =>
      NotificationHelper.showError(message);

  static void _showInfo(String message, [BuildContext? ctx]) =>
      NotificationHelper.showInfo(message);

  static void _showWarning(String message, [BuildContext? ctx]) =>
      NotificationHelper.showWarning(message);

  // Helper: safely parse JSON response and avoid FormatException
  static dynamic _parseJsonSafeFromResponse(
    http.Response response, {
    String context = '',
    bool showToast = true,
  }) {
    try {
      if (response.body.isEmpty) return null;
      return jsonDecode(response.body);
    } catch (e) {
      if (kDebugMode)
        debugPrint('Invalid JSON response in $context: ${response.body}');
      if (showToast) _showError('Invalid response from server');
      return null;
    }
  }

  // Helper: handle API response with 401 relogin logic
  static dynamic _handleApiResponse(
    http.Response response, {
    String context = '',
    bool showToast = true,
    BuildContext? ctx,
  }) {
    // Check for 401 Unauthorized with require_relogin flag
    if (response.statusCode == 401) {
      try {
        final body = jsonDecode(response.body);
        if (body['require_relogin'] == true) {
          final message =
              body['message']?.toString() ??
              'Sesi kamu telah berakhir. Silakan login kembali untuk melanjutkan.';

          if (showToast) {
            _showError(message, ctx);
          }

          // Clear stored token and redirect to login
          EventPref.clear();

          // Use a slight delay to allow the error message to be shown
          Future.delayed(const Duration(seconds: 2), () {
            Get.offAll(() => const LoginPage());
          });

          return null;
        }
      } catch (e) {
        // If JSON parsing fails, fall back to regular error handling
        if (kDebugMode) debugPrint('Failed to parse 401 response: $e');
      }
    }

    // For non-401 responses, use the regular parsing
    return _parseJsonSafeFromResponse(
      response,
      context: context,
      showToast: showToast,
    );
  }

  // Login
  // Login returns a Map with keys: 'user' (User), 'needs_set_pin' (bool), 'next_page' (string)
  static Future<Map<String, dynamic>?> login(
    String nohp,
    String pass, {
    bool showSuccessToast = true,
    BuildContext? ctx,
  }) async {
    Map<String, dynamic>? result;
    try {
      if (kDebugMode) {
        debugPrint('🔍 Login URL: ${Api.login}');
      }

      var response = await http
          .post(
            Uri.parse(Api.login),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
            },
            body: jsonEncode({'no_hp': nohp, 'password': pass}),
          )
          .timeout(const Duration(seconds: 15));
      debugPrint(
        'LOGIN RAW RESPONSE: ${response.statusCode} - ${response.body}',
      );

      if (response.statusCode == 200) {
        final responseBody = jsonDecode(response.body);
        final success = responseBody['success'] == true;
        final message = responseBody['message']?.toString();

        if (success && responseBody['user'] != null) {
          final Map<String, dynamic> userJson = Map<String, dynamic>.from(
            responseBody['user'],
          );
          String? apiToken = responseBody['api_token']?.toString();
          if (apiToken != null && apiToken.isNotEmpty)
            await EventPref.saveToken(apiToken);
          bool needsSetPin;
          if (userJson.containsKey('pin')) {
            needsSetPin = (userJson['pin']?.toString() ?? '').isEmpty;
          } else {
            needsSetPin = responseBody['needs_set_pin'] == true;
          }
          final user = User.fromJson(userJson);
          await EventPref.saveUser(user);
          if (showSuccessToast) _showSuccess(message ?? 'Login Berhasil', ctx);
          result = {
            'user': user,
            'needs_set_pin': needsSetPin,
            'force_password_change':
                responseBody['force_password_change'] == true,
            'next_page': responseBody['next_page'] ?? 'dashboard',
          };
        } else {
          result = {
            'error': true,
            'message': message ?? 'Nomor ponsel atau kata sandi salah.',
            'notif_type': 'error',
          };
        }
      } else {
        final parsed = _handleApiResponse(
          response,
          context: 'login',
          showToast: false,
          ctx: ctx,
        );
        if (parsed == null) {
          // 401 handled by _handleApiResponse, return error result
          result = {
            'error': true,
            'message':
                'Sesi kamu telah berakhir. Silakan login kembali untuk melanjutkan.',
            'notif_type': 'error',
          };
        } else {
          result = {
            'error': true,
            'message': (parsed != null && parsed['message'] != null)
                ? parsed['message'].toString()
                : 'Terjadi kesalahan pada server. Silakan coba lagi.',
            'notif_type': parsed?['notif_type']?.toString(),
            // Pass status dan user_data untuk handle rejected di login.dart
            'status': parsed?['status']?.toString(),
            'rejection_reason': parsed?['rejection_reason']?.toString() ?? '',
            'user_data': parsed?['user_data'] as Map<String, dynamic>?,
          };
        }
      }
    } on TimeoutException catch (_) {
      result = {
        'error': true,
        'message':
            'Koneksi ke server terlalu lama. Periksa koneksi internet Anda.',
        'notif_type': 'error',
      };
    } on SocketException catch (_) {
      result = {
        'error': true,
        'message':
            'Tidak dapat terhubung ke server. Pastikan Anda terhubung ke internet.',
        'notif_type': 'error',
      };
    } catch (e) {
      result = {
        'error': true,
        'message': 'Terjadi kesalahan. Silakan coba lagi.',
        'notif_type': 'error',
      };
      if (kDebugMode) debugPrint('Login error: $e');
    }
    return result;
  }

  //Biodata Siswa Berdasarkan ID
  static Future<List<User>> getID(String id_tabungan) async {
    List<User> listID = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getUsers}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var users = responseBody['user'];
          users.forEach((user) {
            listID.add(User.fromJson(user));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listID;
  }

  // Check whether current user needs to set PIN or missing tabungan (used to guard dashboard)
  static Future<Map<String, dynamic>?> checkPin({
    String? id,
    String? nohp,
  }) async {
    try {
      final body = <String, String>{};
      if (id != null) body['id'] = id;
      if (nohp != null) body['no_hp'] = nohp;
      var response = await http
          .post(Uri.parse(Api.checkPin), body: body)
          .timeout(const Duration(seconds: 10));
      if (response.statusCode == 200) {
        final resp = jsonDecode(response.body);
        if (resp['success'] == true) {
          return {
            'needs_set_pin': resp['needs_set_pin'] == true,
            'next_page': resp['next_page'] ?? 'dashboard',
          };
        }
      }
    } catch (e) {
      if (kDebugMode) debugPrint('checkPin error: $e');
    }
    return null;
  }

  //Tambah Siswa
  static Future<String> addSiswa(
    String id_tabungan,
    String nama,
    String no_wa,
    String role,
    String username,
    String password2,
  ) async {
    String reason;
    try {
      var response = await http.post(
        Uri.parse('${Api.addUser}'),
        body: {
          'id_tabungan': id_tabungan,
          'nama': nama,
          'no_wa': no_wa,
          'role': role,
          'username': username,
          'password2': password2,
        },
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          reason = 'Berhasil Tambah $role';
        } else {
          reason = responseBody['reason'];
        }
      } else {
        reason = 'Request Gagal';
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
      reason = e.toString();
    }
    return reason;
  }

  //Update Akun Berdasarkan ID
  static Future<void> updateUser(
    String id_tabungan,
    String username,
    String password2,
    String role,
  ) async {
    try {
      var response = await http.post(
        Uri.parse('${Api.updateUser}'),
        body: {
          'id_tabungan': id_tabungan,
          'username': username,
          'password2': password2,
          'role': role,
        },
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          _showSuccess('Berhasil Update Akun');
          EventPref.clear();
          Get.offAll(LoginPage());
        } else {
          _showError('Gagal Update Akun');
        }
      } else {
        _showError('Request Gagal');
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
  }

  //Update Biodata Berdasarkan ID
  static Future<bool> updateBiodata(
    String id_tabungan,
    String role,
    String nama,
    String jk,
    String tanggal_lahir,
    String tempat_lahir,
    String alamat,
    String no_wa,
    String kelas,
    String tanda_pengenal,
    String no_pengenal,
    String email,
    String nama_ibu,
    String nama_ayah,
    String no_ortu, {
    bool showToast = true,
  }) async {
    try {
      var response = await http.post(
        Uri.parse('${Api.updateBiodata}'),
        body: {
          'id_tabungan': id_tabungan,
          'role': role,
          'nama': nama,
          'jk': jk,
          'tanggal_lahir': tanggal_lahir,
          'tempat_lahir': tempat_lahir,
          'alamat': alamat,
          'no_wa': no_wa,
          'kelas': kelas,
          'tanda_pengenal': tanda_pengenal,
          'no_pengenal': no_pengenal,
          'email': email,
          'nama_ibu': nama_ibu,
          'nama_ayah': nama_ayah,
          'no_ortu': no_ortu,
        },
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success'] == true) {
          if (showToast) _showSuccess('Berhasil Update Biodata');

          // Update stored user in SharedPreferences so app stays logged in
          try {
            final current = await EventPref.getUser();
            if (current != null) {
              final updated = User(
                id: current.id,
                no_hp: no_wa.isNotEmpty ? no_wa : current.no_hp,
                nama: nama.isNotEmpty ? nama : current.nama,
                nama_lengkap: nama.isNotEmpty ? nama : current.nama_lengkap,
                alamat: alamat.isNotEmpty ? alamat : current.alamat,
                tanggal_lahir: tanggal_lahir.isNotEmpty
                    ? tanggal_lahir
                    : current.tanggal_lahir,
                status_akun: current.status_akun,
                created_at: current.created_at,
                saldo: current.saldo,
                foto: current.foto,
                fotoUpdatedAt: current.fotoUpdatedAt,
              );
              await EventPref.saveUser(updated);
              try {
                // Update in-memory controller so UI updates immediately
                final c = Get.find<CUser>();
                c.setUser(updated);
              } catch (_) {}
            }
          } catch (e) {
            if (kDebugMode)
              debugPrint(
                'Failed to update local pref after biodata update: $e',
              );
          }
          return true;
        } else {
          final errorMsg = responseBody['message'] ?? 'Gagal Update Biodata';
          if (showToast) _showError(errorMsg);
          if (kDebugMode) debugPrint('updateBiodata server error: $errorMsg');
          return false;
        }
      } else {
        if (showToast) _showError('Request Gagal (${response.statusCode})');
        if (kDebugMode)
          debugPrint(
            'updateBiodata HTTP error: ${response.statusCode} ${response.body}',
          );
        return false;
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('updateBiodata exception: $e');
      }
      if (showToast) _showError('Gagal Update Biodata: $e');
      return false;
    }
  }

  // Daftar Siswa
  static Future<List<User>> getUser(String role) async {
    List<User> listUser = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getUsers}'),
        body: {'role': role},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var users = responseBody['user'];
          users.forEach((user) {
            listUser.add(User.fromJson(user));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listUser;
  }

  //Daftar Tabungan Berdasarkan ID
  static Future<List<Tabungan>> getTabungan(String id_tabungan) async {
    List<Tabungan> listTabungan = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getTabungan}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var tabunganku = responseBody['tabungan'];
          tabunganku.forEach((tabungan) {
            listTabungan.add(Tabungan.fromJson(tabungan));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listTabungan;
  }

  //Daftar Tabungan Berdasarkan ID
  static Future<List<Tabungan2>> getTabungan2(String id_tabungan) async {
    List<Tabungan2> listTabungan2 = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getTabungan2}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var tabunganku2 = responseBody['tabungan2'];
          tabunganku2.forEach((tabungan2) {
            listTabungan2.add(Tabungan2.fromJson(tabungan2));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listTabungan2;
  }

  //Daftar Tabungan Harian Berdasarkan ID
  static Future<List<Tabungan>> getTabungantoday(String id_tabungan) async {
    List<Tabungan> listTabungantoday = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getTabunganToday}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var tabungan = responseBody['tabungan'];
          tabungan.forEach((tabungan) {
            listTabungantoday.add(Tabungan.fromJson(tabungan));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listTabungantoday;
  }

  //Daftar Tabungan Limit 5 Berdasarkan ID
  static Future<List<Tabungan>> getTabungan5(String id_tabungan) async {
    List<Tabungan> listTabungan5 = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getTabungan5}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var tabungan = responseBody['tabungan'];
          tabungan.forEach((tabungan) {
            listTabungan5.add(Tabungan.fromJson(tabungan));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listTabungan5;
  }

  //Daftar Tabungan Jumlah Harian Berdasarkan ID
  static Future<List<Tabungan2>> getjumTabungantoday(String id_tabungan) async {
    List<Tabungan2> listjumTabungan = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getJumlahTabunganToday}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var tabungan = responseBody['tabungan'];
          tabungan.forEach((tabungan) {
            listjumTabungan.add(Tabungan2.fromJson(tabungan));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listjumTabungan;
  }

  //Daftar Tabungan Jumlah Minggu Berdasarkan ID
  static Future<List<Tabungan2>> getjumTabunganminggu(
    String id_tabungan,
  ) async {
    List<Tabungan2> listjumTabunganweek = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getJumlahTabunganMinggu}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var tabungan = responseBody['tabungan'];
          tabungan.forEach((tabungan) {
            listjumTabunganweek.add(Tabungan2.fromJson(tabungan));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listjumTabunganweek;
  }

  //Daftar Tabungan Jumlah Bulan Berdasarkan ID
  static Future<List<Tabungan2>> getjumTabunganbulan(String id_tabungan) async {
    List<Tabungan2> listjumTabunganmon = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getJumlahTabunganBulan}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var tabungan = responseBody['tabungan'];
          tabungan.forEach((tabungan) {
            listjumTabunganmon.add(Tabungan2.fromJson(tabungan));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listjumTabunganmon;
  }

  //Daftar Tabungan Jumlah Bulan Berdasarkan ID
  static Future<List<Tabungan2>> getjumTabunganall(String id_tabungan) async {
    List<Tabungan2> listjumTabunganall = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getJumlahTabunganAll}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var tabungan = responseBody['tabungan'];
          tabungan.forEach((tabungan) {
            listjumTabunganall.add(Tabungan2.fromJson(tabungan));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listjumTabunganall;
  }

  // New: Get balances grouped by jenis (returns list of maps {jenis, balance, total_masuk, total_keluar})
  static Future<List<Map<String, dynamic>>> getSummaryByJenis(
    String id_tabungan,
  ) async {
    // Backwards-compatible: returns just the list of jenis items
    List<Map<String, dynamic>> out = [];
    try {
      var response = await http
          .post(
            Uri.parse('${Api.getSummaryByJenis}'),
            body: {'id_tabungan': id_tabungan},
          )
          .timeout(const Duration(seconds: 10));
      if (kDebugMode)
        debugPrint(
          'getSummaryByJenis HTTP ${response.statusCode}: ${response.body}',
        );
      // Raw response debug
      print('DEBUG RAW SUMMARY RESPONSE: ${response.body}');
      final body = _handleApiResponse(
        response,
        context: 'getSummaryByJenis',
        showToast: false,
      );
      if (body == null) return out; // 401 handled by _handleApiResponse
      if (body != null && body['success'] == true && body['data'] != null) {
        for (var item in body['data']) {
          final m = Map<String, dynamic>.from(item);
          // normalize id into id_jenis_tabungan for client convenience
          m['id_jenis_tabungan'] = item['id_jenis_tabungan'] ?? item['id'];
          out.add(m);
        }
      }
    } catch (e) {
      if (kDebugMode) debugPrint('getSummaryByJenis error: $e');
    }
    return out;
  }

  // New: returns summary plus metadata (total_tabungan and jenis_list)
  static Future<Map<String, dynamic>?> getSummaryWithMeta(
    String id_tabungan,
  ) async {
    try {
      var response = await http
          .post(
            Uri.parse('${Api.getSummaryByJenis}'),
            body: {'id_tabungan': id_tabungan},
          )
          .timeout(const Duration(seconds: 10));
      if (kDebugMode)
        debugPrint(
          'getSummaryWithMeta HTTP ${response.statusCode}: ${response.body}',
        );
      final body = _handleApiResponse(
        response,
        context: 'getSummaryWithMeta',
        showToast: false,
      );
      if (body == null) return null; // 401 handled by _handleApiResponse
      if (body != null && body['success'] == true) {
        // Prefer meta.total when provided by server, otherwise keep total_tabungan
        final meta = body['meta'] as Map<String, dynamic>?;
        final totalFromMeta = meta != null && meta['total'] != null
            ? int.tryParse(meta['total'].toString())
            : null;
        final totalFallback = body['total_tabungan'] ?? 0;
        return {
          'data': (body['data'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e))
              .toList(),
          'total_tabungan':
              totalFromMeta ?? int.tryParse(totalFallback.toString()) ?? 0,
          'jenis_list': (body['jenis_list'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e))
              .toList(),
          'meta':
              meta ??
              {
                'total':
                    totalFromMeta ??
                    int.tryParse(totalFallback.toString()) ??
                    0,
              },
        };
      }
    } catch (e) {
      if (kDebugMode) debugPrint('getSummaryWithMeta error: $e');
    }
    return null;
  }

  // New: Get transaction history filtered by jenis (jenis can be id or name). Returns list of maps {date, title, amount, type}
  static Future<List<Map<String, dynamic>>> getHistoryByJenis(
    String id_tabungan,
    String jenis, {
    String periode = '30',
    int limit = 200,
  }) async {
    List<Map<String, dynamic>> out = [];
    try {
      var bodyParams = {
        'id_tabungan': id_tabungan,
        'jenis': jenis,
        'periode': periode,
        'limit': limit.toString(),
      };
      var response = await http
          .post(Uri.parse('${Api.getHistoryByJenis}'), body: bodyParams)
          .timeout(const Duration(seconds: 10));
      if (kDebugMode)
        debugPrint(
          'getHistoryByJenis HTTP ${response.statusCode}: ${response.body}',
        );
      final body = _handleApiResponse(
        response,
        context: 'getHistoryByJenis',
        showToast: false,
      );
      if (body == null) return out; // 401 handled by _handleApiResponse
      if (body != null && body['success'] == true && body['data'] != null) {
        for (var item in body['data']) {
          out.add(Map<String, dynamic>.from(item));
        }
      }
    } catch (e) {
      if (kDebugMode) debugPrint('getHistoryByJenis error: $e');
    }
    return out;
  }

  static Future<String?> uploadProfilePhoto(
    String id_tabungan,
    File imageFile,
  ) async {
    try {
      final uri = Uri.parse('${Api.updateFoto}');
      final request = http.MultipartRequest('POST', uri);
      request.fields['username'] = id_tabungan;
      // generate filename preserving extension
      final parts = imageFile.path.split('.');
      final ext = parts.length > 1 ? parts.last : 'jpg';
      final filename =
          'user_${id_tabungan}_${DateTime.now().millisecondsSinceEpoch}.$ext';
      request.files.add(
        await http.MultipartFile.fromPath(
          'image',
          imageFile.path,
          filename: filename,
        ),
      );

      final streamed = await request.send();
      final response = await http.Response.fromStream(streamed);

      if (kDebugMode) {
        debugPrint('📤 Upload URL: $uri');
        debugPrint(
          '📥 Upload response: ${response.statusCode} ${response.body}',
        );
      }

      if (response.statusCode == 200) {
        try {
          final body = jsonDecode(response.body);
          if (body != null &&
              (body['value'] == 'OK' || body['success'] == true)) {
            if (body.containsKey('url')) return body['url'].toString();
            return '';
          }
        } catch (e) {
          if (kDebugMode) debugPrint('Upload: failed parse response: $e');
        }
      }
    } catch (e) {
      if (kDebugMode) debugPrint('Upload error: $e');
    }
    return null;
  }

  // Get notifications for a user from server - dengan SSL bypass untuk ngrok
  static Future<List<Map<String, dynamic>>> getNotifications(
    String idPengguna,
  ) async {
    try {
      final url = '${Api.getNotifications}?id_pengguna=$idPengguna';
      if (kDebugMode) debugPrint('📬 getNotifications REQUEST URL: $url');

      // ✅ SOLUSI: Gunakan HttpClient dengan SSL bypass untuk ngrok development
      final httpClient = HttpClient();
      // Disable SSL certificate verification (for ngrok development)
      // WARNING: Jangan pakai di production!
      httpClient.badCertificateCallback = (cert, host, port) => true;

      final request = await httpClient.getUrl(Uri.parse(url));
      final response = await request.close().timeout(
        const Duration(seconds: 20),
      );

      if (kDebugMode)
        debugPrint('📬 getNotifications RESPONSE CODE: ${response.statusCode}');

      // Baca response body
      final body = await response.transform(utf8.decoder).join();
      if (kDebugMode) debugPrint('📬 getNotifications RESPONSE BODY: $body');

      if (response.statusCode == 200) {
        try {
          final json = jsonDecode(body);
          if (json != null &&
              (json['success'] == true) &&
              json['data'] is List) {
            final List list = json['data'];
            if (kDebugMode)
              debugPrint('📬 getNotifications SUCCESS: ${list.length} items');
            return list.map((e) => Map<String, dynamic>.from(e)).toList();
          } else {
            if (kDebugMode)
              debugPrint(
                '📬 getNotifications: success=false or data is not List',
              );
          }
        } catch (e) {
          if (kDebugMode)
            debugPrint('📬 getNotifications JSON parse error: $e');
        }
      } else {
        if (kDebugMode)
          debugPrint('📬 getNotifications: HTTP ${response.statusCode}');
      }
    } catch (e) {
      if (kDebugMode) debugPrint('📬 getNotifications ERROR: $e');
    }
    return [];
  }

  //Daftar Masuk Berdasarkan ID
  static Future<List<Masuk>> getSetoran(String id_tabungan) async {
    List<Masuk> listMasuk = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getSetoran}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var masukku = responseBody['setoran'];
          masukku.forEach((masuk) {
            listMasuk.add(Masuk.fromJson(masuk));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listMasuk;
  }

  //Daftar Penarikan Berdasarkan ID
  static Future<List<Penarikan>> getPenarikan(String id_tabungan) async {
    List<Penarikan> listPenarikan = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getPenarikan}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var penarikanku = responseBody['penarikan'];
          penarikanku.forEach((penarikan) {
            listPenarikan.add(Penarikan.fromJson(penarikan));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listPenarikan;
  }

  //Daftar Transfer Berdasarkan ID
  static Future<List<Transfer>> getTransfer(String id_tabungan) async {
    List<Transfer> listTransfer = [];
    try {
      var response = await http.post(
        Uri.parse('${Api.getTransfer}'),
        body: {'id_tabungan': id_tabungan},
      );
      if (response.statusCode == 200) {
        var responseBody = jsonDecode(response.body);
        if (responseBody['success']) {
          var transferku = responseBody['transfer'];
          transferku.forEach((transfer) {
            listTransfer.add(Transfer.fromJson(transfer));
          });
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint(e.toString());
      }
    }
    return listTransfer;
  }

  // Get frequently transferred recipients for the given user
  static Map<String, dynamic> _normalizeRecipientPhotoMap(
    Map<String, dynamic> source,
  ) {
    final map = Map<String, dynamic>.from(source);

    final rawFoto = (map['foto'] ?? map['foto_profil'])?.toString();
    final foto = rawFoto != null && rawFoto.trim().isNotEmpty
        ? rawFoto.trim()
        : null;

    final rawFotoUrl =
        (map['foto_url'] ?? map['foto_profil_url'] ?? map['profile_picture'])
            ?.toString();
    var fotoUrl = rawFotoUrl != null && rawFotoUrl.trim().isNotEmpty
        ? rawFotoUrl.trim()
        : null;

    if (fotoUrl == null && foto != null) {
      final lower = foto.toLowerCase();
      if (lower.startsWith('http://') || lower.startsWith('https://')) {
        fotoUrl = foto;
      }
    }

    map['foto'] = foto;
    map['foto_url'] = fotoUrl;
    return map;
  }

  static Future<List<Map<String, dynamic>>> getFrequentRecipients(
    String idPengirim, {
    int limit = 10,
  }) async {
    try {
      var response = await http
          .post(
            Uri.parse('${Api.getFrequentRecipients}'),
            body: {'id_pengirim': idPengirim, 'limit': limit.toString()},
          )
          .timeout(const Duration(seconds: 30));

      final body = _handleApiResponse(
        response,
        context: 'getFrequentRecipients',
        showToast: false,
      );
      if (body == null) return []; // 401 handled by _handleApiResponse
      if (body != null &&
          body['success'] == true &&
          body['recipients'] != null) {
        final rows = List<Map<String, dynamic>>.from(body['recipients']);
        return rows.map((row) => _normalizeRecipientPhotoMap(row)).toList();
      }
    } catch (e) {
      if (kDebugMode) debugPrint('getFrequentRecipients error: $e');
    }
    return [];
  }

  // Find which phone numbers correspond to registered users
  static Future<List<Map<String, dynamic>>> findContacts(
    List<String> phones,
  ) async {
    try {
      var payload = jsonEncode({'phones': phones});
      var response = await http
          .post(
            Uri.parse('${Api.findContacts}'),
            headers: {'Content-Type': 'application/json'},
            body: payload,
          )
          .timeout(const Duration(seconds: 30));

      final body = _handleApiResponse(
        response,
        context: 'findContacts',
        showToast: false,
      );
      if (body == null) return []; // 401 handled by _handleApiResponse
      if (body != null && body['success'] == true && body['matched'] != null) {
        return List<Map<String, dynamic>>.from(body['matched']);
      }
    } catch (e) {
      if (kDebugMode) debugPrint('findContacts error: $e');
    }
    return [];
  }

  /// Returns a Map with keys: 'message' (String), 'success' (bool), 'id_transaksi' (int?)
  static Future<Map<String, dynamic>> addTransfer(
    String id_tabungan,
    String id_target,
    String pin,
    String ket,
    String nominal,
  ) async {
    String reason = 'Transfer Gagal';
    bool success = false;
    int? idTransaksi;

    try {
      final token = await EventPref.getToken();
      final headers = <String, String>{};
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }

      var response = await http.post(
        Uri.parse('${Api.addTransfer}'),
        headers: headers,
        body: {
          'id_tabungan': id_tabungan,
          'id_target': id_target,
          'pin': pin,
          'ket': ket,
          'nominal': nominal,
        },
      );

      if (kDebugMode) {
        debugPrint('Status Code: ${response.statusCode}');
        debugPrint('Response Body: ${response.body}');
      }

      if (response.statusCode == 200) {
        try {
          var responseBody = jsonDecode(response.body);

          if (responseBody['success'] == true && responseBody['data'] != null) {
            // Server reports success
            reason = 'Transfer Berhasil';
            success = true;

            // Extract id_transaksi from response
            final data = responseBody['data'];
            if (data is Map && data.containsKey('id_transaksi')) {
              idTransaksi = int.tryParse(data['id_transaksi'].toString());
            }

            // Update local cached user saldo if server returns the new balance
            try {
              if (data is Map && data.containsKey('saldo_baru')) {
                final sb =
                    double.tryParse(data['saldo_baru'].toString()) ?? 0.0;
                final localUser = await EventPref.getUser();
                if (localUser != null) {
                  localUser.saldo = sb;
                  await EventPref.saveUser(localUser);
                  try {
                    Get.find<CUser>().setUser(localUser);
                  } catch (_) {}
                }
              }
            } catch (_) {}
          } else if (responseBody.containsKey('message')) {
            // Backend uses 'message' for errors
            reason = responseBody['message'];
          } else if (responseBody.containsKey('reason')) {
            reason = responseBody['reason'];
          } else if (responseBody.containsKey('error')) {
            reason = responseBody['error'];
          }
        } catch (e) {
          reason = 'Gagal membaca respon dari server.';
          if (kDebugMode) {
            debugPrint('JSON parsing error: $e');
          }
        }
      } else if (response.statusCode == 401) {
        reason =
            'Sesi kamu telah berakhir. Silakan keluar dan masuk kembali untuk melanjutkan.';
      } else {
        reason = 'Koneksi ke server gagal (${response.statusCode})';
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('Exception: $e');
      }
      reason = 'Terjadi kesalahan: ${e.toString()}';
    }

    return {'message': reason, 'success': success, 'id_transaksi': idTransaksi};
  }

  /// =========================================================================
  /// FUNGSI: Upload Foto Profil ke Endpoint update_foto_profil.php
  /// =========================================================================
  static Future<String?> uploadFotoProfil(
    String idPengguna,
    File imageFile, {
    bool showToast = true,
  }) async {
    try {
      if (idPengguna.isEmpty) {
        _showError('ID pengguna tidak valid');
        return null;
      }

      if (!await imageFile.exists()) {
        _showError('File gambar tidak ditemukan');
        return null;
      }

      final uploadUrl = '${Api.baseUrl}/update_foto_profil.php';
      final request = http.MultipartRequest('POST', Uri.parse(uploadUrl));
      request.fields['id_pengguna'] = idPengguna;

      final fileExt = imageFile.path.split('.').last.toLowerCase();
      final timestamp = DateTime.now().millisecondsSinceEpoch ~/ 1000;
      final tempFilename = '${idPengguna}_$timestamp.$fileExt';
      final multipartFile = await http.MultipartFile.fromPath(
        'foto_profil',
        imageFile.path,
      );
      request.files.add(multipartFile);

      if (kDebugMode) {
        debugPrint('📤 Upload Foto Profil');
        debugPrint('   URL: $uploadUrl');
        debugPrint('   ID: $idPengguna');
        debugPrint('   File: ${imageFile.path}');
      }

      final streamedResponse = await request.send().timeout(
        const Duration(seconds: 60),
        onTimeout: () {
          throw TimeoutException('Upload timeout setelah 60 detik');
        },
      );

      final response = await http.Response.fromStream(streamedResponse);

      if (kDebugMode) {
        debugPrint('📥 Response Status: ${response.statusCode}');
        debugPrint('📥 Response Body: ${response.body}');
      }

      if (response.statusCode != 200) {
        try {
          final errorBody = jsonDecode(response.body);
          final errorMsg =
              errorBody['message'] ?? 'Upload gagal (${response.statusCode})';
          _showError(errorMsg);
        } catch (_) {
          _showError('Upload gagal dengan status ${response.statusCode}');
        }
        return null;
      }

      Map<String, dynamic> responseBody;
      try {
        responseBody = jsonDecode(response.body);
      } on FormatException catch (_) {
        if (kDebugMode)
          debugPrint('Invalid JSON from upload: ${response.body}');
        _showError('Respon server tidak valid');
        return null;
      }

      if (responseBody['status'] != true) {
        final errorMsg = responseBody['message'] ?? 'Upload gagal';
        _showError(errorMsg);
        return null;
      }

      final tempFotoUrl =
          responseBody['foto_profil_url'] ?? responseBody['foto_profil'];
      final int? tempFotoUpdatedAt =
          responseBody['foto_profil_updated_at'] != null
          ? int.tryParse(responseBody['foto_profil_updated_at'].toString())
          : null;
      if (kDebugMode)
        debugPrint(
          '⚠️ tempFotoUrl chosen: $tempFotoUrl  (updated_at: $tempFotoUpdatedAt)',
        );

      String? fotoProfilUrl = tempFotoUrl;
      int? fotoUpdatedAt = tempFotoUpdatedAt;
      try {
        final fresh = await getProfilLengkap(idPengguna);
        if (fresh != null) {
          if (fresh.foto != null && fresh.foto!.isNotEmpty)
            fotoProfilUrl = fresh.foto;
          if (fresh.fotoUpdatedAt != null) fotoUpdatedAt = fresh.fotoUpdatedAt;
        }
      } catch (e) {
        if (kDebugMode)
          debugPrint('⚠️ getProfilLengkap failed after upload: $e');
      }

      Uri? parsed;
      try {
        parsed = fotoProfilUrl != null ? Uri.parse(fotoProfilUrl) : null;
      } catch (_) {
        parsed = null;
      }
      if (parsed == null || parsed.scheme == '' || parsed.host == '') {
        if (kDebugMode)
          debugPrint('❌ Invalid foto URL received: $fotoProfilUrl');
        fotoProfilUrl = null;
      }

      if (fotoProfilUrl == null || fotoProfilUrl.toString().isEmpty) {
        _showError('URL foto tidak diterima dari server');
        return null;
      }

      final currentUser = await EventPref.getUser();

      if (currentUser != null) {
        final updatedUser = User(
          id: currentUser.id,
          no_hp: currentUser.no_hp,
          nama: currentUser.nama,
          nama_lengkap: currentUser.nama_lengkap,
          alamat: currentUser.alamat,
          tanggal_lahir: currentUser.tanggal_lahir,
          status_akun: currentUser.status_akun,
          created_at: currentUser.created_at,
          saldo: currentUser.saldo,
          foto: fotoProfilUrl,
          fotoUpdatedAt: fotoUpdatedAt,
        );

        await EventPref.saveUser(updatedUser);

        if (kDebugMode) {
          debugPrint('✅ User data updated di SharedPreferences (refreshed)');
        }

        try {
          final c = Get.find<CUser>();
          c.setUser(updatedUser);
        } catch (_) {
          if (kDebugMode) debugPrint('⚠️ CUser controller tidak ditemukan');
        }
      }

      if (showToast) _showSuccess('Foto profil berhasil diperbarui');

      if (kDebugMode) {
        debugPrint('✅ Upload Foto Profil Sukses');
        debugPrint('   URL: $fotoProfilUrl');
      }

      return fotoProfilUrl;
    } on TimeoutException catch (e) {
      if (kDebugMode) debugPrint('⏱️ Timeout: $e');
      _showError('Koneksi timeout. Periksa internet Anda');
      return null;
    } catch (e) {
      if (kDebugMode) debugPrint('❌ Upload Error: $e');
      _showError('Gagal upload foto: ${e.toString()}');
      return null;
    }
  }

  /// =========================================================================
  /// FUNGSI: Get Profil Lengkap Pengguna
  /// =========================================================================
  static Future<User?> getProfilLengkap(String idPengguna) async {
    try {
      final response = await http
          .get(Uri.parse(Api.getProfilLengkap + '?id_pengguna=$idPengguna'))
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 200) {
        final json = jsonDecode(response.body);
        if (json['success'] == true && json['data'] != null) {
          return User.fromJson(Map<String, dynamic>.from(json['data']));
        }
      }
      return null;
    } catch (e) {
      if (kDebugMode) {
        debugPrint('getProfilLengkap error: $e');
      }
      return null;
    }
  }

  /// Inspect user by phone or id. Returns a Map with user details or null.
  /// FIXED: Added Authorization header so auth_middleware.php doesn't block the request.
  static Future<Map<String, dynamic>?> inspectUser(String query) async {
    if (query.isEmpty) return null;
    try {
      // Ambil token login yang tersimpan
      final token = await EventPref.getToken();
      final headers = <String, String>{};
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }

      final response = await http
          .post(
            Uri.parse(Api.inspectUser),
            headers: headers,
            body: {'phone': query},
          )
          .timeout(const Duration(seconds: 10));

      if (kDebugMode) {
        debugPrint('inspectUser status: ${response.statusCode}');
        debugPrint('inspectUser response: ${response.body}');
      }

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        if (body['success'] == true && body['user'] != null) {
          final user = Map<String, dynamic>.from(body['user']);
          return _normalizeRecipientPhotoMap(user);
        }
      }
    } catch (e) {
      if (kDebugMode) debugPrint('inspectUser error: $e');
    }
    return null;
  }

  /// Get only the current saldo for a user (useful as fallback)
  static Future<double?> getSaldo(String idPengguna) async {
    try {
      if (idPengguna.isEmpty) return null;
      final url = '${Api.baseUrl}/get_saldo.php';
      final response = await http
          .post(Uri.parse(url), body: {'id_pengguna': idPengguna})
          .timeout(const Duration(seconds: 10));
      if (response.statusCode != 200) return null;
      final resp = _handleApiResponse(
        response,
        context: 'getSaldo',
        showToast: false,
      );
      if (resp == null) return null; // 401 handled by _handleApiResponse
      if (resp == null || resp['success'] != true) return null;
      double? found;
      if (resp.containsKey('saldo')) {
        final sTop = resp['saldo'];
        found = double.tryParse(sTop.toString());
      } else if (resp['data'] != null) {
        final data = resp['data'];
        final saldo =
            data['saldo'] ?? data['saldo_calculated'] ?? data['saldo_db'];
        if (saldo != null) found = double.tryParse(saldo.toString());
      }
      if (found == null) return null;
      return found;
    } catch (e) {
      if (kDebugMode) debugPrint('getSaldo error: $e');
      return null;
    }
  }

  /// Refresh only the stored saldo for the current user and update UI + prefs
  static Future<void> refreshSaldoForCurrentUser({String? idPengguna}) async {
    try {
      final local = await EventPref.getUser();
      final idToUse = idPengguna ?? local?.id ?? local?.no_hp ?? '';
      if (idToUse.isEmpty) return;
      final s = await getSaldo(idToUse);
      if (s == null) return;
      final c = Get.find<CUser>();
      final existing = c.user;
      final updated = User(
        id: existing.id,
        no_hp: existing.no_hp,
        nama: existing.nama,
        nama_lengkap: existing.nama_lengkap,
        alamat: existing.alamat,
        tanggal_lahir: existing.tanggal_lahir,
        status_akun: existing.status_akun,
        created_at: existing.created_at,
        saldo: s,
        foto: existing.foto,
      );
      c.setUser(updated);
      await EventPref.saveUser(updated);
    } catch (e) {
      if (kDebugMode) debugPrint('refreshSaldoForCurrentUser error: $e');
    }
  }

  /// Get saldo for a tabungan id (calls get_saldo_tabungan.php?id_tabungan=...)
  static Future<Map<String, dynamic>?> getSaldoTabungan(
    String idTabungan,
  ) async {
    try {
      if (idTabungan.isEmpty) return null;
      final url =
          '${Api.getSaldoTabungan}?id_tabungan=${Uri.encodeComponent(idTabungan)}';
      final response = await http
          .get(Uri.parse(url))
          .timeout(const Duration(seconds: 10));
      if (response.statusCode != 200) return null;
      final body = _handleApiResponse(
        response,
        context: 'getSaldoTabungan',
        showToast: false,
      );
      if (body == null) return null; // 401 handled by _handleApiResponse
      if (body == null) return null;
      if (body is Map<String, dynamic>) return body;
      return Map<String, dynamic>.from(body);
    } catch (e) {
      if (kDebugMode) debugPrint('getSaldoTabungan error: $e');
      return null;
    }
  }

  /// Wrapper: return saldo int from get_saldo_tabungan.php
  static Future<int?> getSaldoUser(String idTabungan) async {
    try {
      final body = await getSaldoTabungan(idTabungan);
      if (body == null) return null;
      if (body['success'] != true) return null;
      if (body.containsKey('saldo'))
        return int.tryParse(body['saldo'].toString()) ?? 0;
      if (body['data'] != null && body['data']['saldo'] != null)
        return int.tryParse(body['data']['saldo'].toString()) ?? 0;
      return 0;
    } catch (e) {
      if (kDebugMode) debugPrint('getSaldoUser error: $e');
      return null;
    }
  }

  /// Get rincian (per-jenis totals) as List of maps with all static jenis
  static Future<List<Map<String, dynamic>>> getRincianTabungan(
    String idTabungan,
  ) async {
    try {
      if (idTabungan.isEmpty) return [];
      final url = '${Api.getRincianTabungan}';
      final response = await http
          .post(Uri.parse(url), body: {'id_tabungan': idTabungan})
          .timeout(const Duration(seconds: 10));
      if (response.statusCode != 200) return [];
      print("DEBUG RAW TABUNGAN RESPONSE: ${response.body}");

      final body = _handleApiResponse(
        response,
        context: 'getRincianTabungan',
        showToast: false,
      );
      if (body == null) return []; // 401 handled by _handleApiResponse
      if (body == null || body['success'] != true) return [];
      final List<dynamic> data = List<dynamic>.from(body['data'] ?? []);
      final out = <Map<String, dynamic>>[];
      for (var r in data) {
        out.add({
          'id': r['id_jenis_tabungan'] ?? r['id'],
          'jenis': (r['jenis'] ?? '').toString(),
          'total': int.tryParse((r['total'] ?? 0).toString()) ?? 0,
        });
      }
      return out;
    } catch (e) {
      if (kDebugMode) debugPrint('getRincianTabungan error: $e');
      return [];
    }
  }

  /// Fetch master jenis tabungan (fallback) from tmp_list_jenis.php
  static Future<List<Map<String, dynamic>>> getJenisMaster() async {
    try {
      final base = Api.baseUrl.replaceFirst('/flutter_api', '');
      final url = '$base/tmp_list_jenis.php';
      final response = await http
          .get(Uri.parse(url))
          .timeout(const Duration(seconds: 10));

      print("DEBUG RAW JENIS LIST RESPONSE: ${response.body}");

      if (response.statusCode != 200) return [];
      final List<dynamic> data = jsonDecode(response.body);
      final out = <Map<String, dynamic>>[];
      for (var r in data) {
        final name = (r['nama'] ?? r['nama_jenis'] ?? r['jenis'] ?? '')
            .toString();
        final id = r['id'] != null ? int.tryParse(r['id'].toString()) : null;
        out.add({'id': id, 'nama': name});
      }
      return out;
    } catch (e) {
      if (kDebugMode) debugPrint('getJenisMaster error: $e');
      return [];
    }
  }

  /// Get total tabungan (sum of jumlah where status='berhasil')
  static Future<int?> getTotalTabungan(String idTabungan) async {
    try {
      if (idTabungan.isEmpty) return null;
      final url = '${Api.getTotalTabungan}';
      final response = await http
          .post(Uri.parse(url), body: {'id_tabungan': idTabungan})
          .timeout(const Duration(seconds: 10));
      if (response.statusCode != 200) return null;
      final body = _handleApiResponse(
        response,
        context: 'getTotalTabungan',
        showToast: false,
      );
      if (body == null) return null; // 401 handled by _handleApiResponse
      if (body == null || body['success'] != true) return null;
      return int.tryParse((body['total_tabungan'] ?? 0).toString()) ?? 0;
    } catch (e) {
      if (kDebugMode) debugPrint('getTotalTabungan error: $e');
      return null;
    }
  }

  /// Withdraw (cairkan) from tabungan.
  static Future<Map<String, dynamic>> cairkanTabungan(
    String idTabungan,
    String jenis,
    int jumlah, {
    String keterangan = '',
    String? pin,
    int? idJenis,
    String metode = 'saldo_bebas',
    String? scheduleDate,
    bool showSuccessToast = true,
    bool showErrorToast = true,
  }) async {
    try {
      if (idTabungan.isEmpty) {
        _showError('Parameter id_pengguna kosong');
        return {'ok': false};
      }

      final url = '${Api.cairkanTabungan}';
      final bodyMap = <String, String>{
        'id_pengguna': idTabungan,
        'nominal': jumlah.toString(),
        'metode': metode,
      };
      if (keterangan.isNotEmpty) bodyMap['keterangan'] = keterangan;
      if (pin != null && pin.isNotEmpty) bodyMap['pin'] = pin;
      if (scheduleDate != null && scheduleDate.isNotEmpty) {
        bodyMap['schedule_date'] = scheduleDate;
      }

      if (idJenis != null) {
        bodyMap['id_jenis_tabungan'] = idJenis.toString();
        try {
          final rinc = await getRincianTabungan(idTabungan);
          String norm(String s) => s
              .toString()
              .toLowerCase()
              .replaceAll(RegExp(r"\btabungan\b", caseSensitive: false), '')
              .trim();
          final found = rinc.firstWhere(
            (r) => norm((r['jenis'] ?? '').toString()) == norm(jenis),
            orElse: () => {},
          );
          if (found != null &&
              (found is Map<String, dynamic>) &&
              found.containsKey('id') &&
              found['id'] != null) {
            final matchedId =
                int.tryParse((found['id'] ?? '').toString()) ?? -1;
            if (matchedId > 0 && matchedId.toString() != idJenis.toString()) {
              if (kDebugMode)
                debugPrint(
                  'cairkanTabungan: provided idJenis=$idJenis does not match server-resolved id=$matchedId for jenis="$jenis"; using $matchedId',
                );
              bodyMap['id_jenis_tabungan'] = matchedId.toString();
            }
          }
        } catch (_) {}
      } else {
        try {
          final rinc = await getRincianTabungan(idTabungan);
          final found = rinc.firstWhere(
            (r) =>
                (r['jenis'] ?? '').toString().toLowerCase() ==
                jenis.toLowerCase(),
            orElse: () => {},
          );
          if (found != null &&
              (found is Map<String, dynamic>) &&
              found.containsKey('id') &&
              found['id'] != null) {
            bodyMap['id_jenis_tabungan'] = (found['id'] ?? '').toString();
          } else {
            _showError(
              'Jenis tabungan tidak valid atau id tidak ditemukan. Silakan refresh dan coba lagi.',
            );
            return {'ok': false};
          }
        } catch (_) {
          _showError(
            'Gagal memetakan jenis ke id. Silakan refresh dan coba lagi.',
          );
          return {'ok': false};
        }
      }

      final body = bodyMap;
      print("REQUEST BODY: ${jsonEncode(body)}");

      final token = await EventPref.getToken();
      final headers = <String, String>{'Content-Type': 'application/json'};
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }

      final response = await http
          .post(Uri.parse(url), headers: headers, body: jsonEncode(body))
          .timeout(const Duration(seconds: 15));

      print("RESPONSE BODY: ${response.body}");
      if (kDebugMode)
        debugPrint('cairkanTabungan RAW RESPONSE: ${response.body}');

      if (response.statusCode == 200) {
        try {
          final Map<String, dynamic> body = jsonDecode(response.body);
          final ok = body['status'] == true || body['success'] == true;
          final message =
              body['message']?.toString() ?? 'Tidak ada pesan dari server';

          if (ok) {
            final resMetode = body['metode']?.toString() ?? metode;
            if (showSuccessToast) {
              if (resMetode == 'tunai_kantor') {
                final sd = body['schedule_date']?.toString() ?? '';
                _showSuccess(
                  'Pengajuan penarikan tunai berhasil dikirim. Admin akan memproses pengajuan Anda.${sd.isNotEmpty ? '\nJadwal Ambil: $sd' : ''}',
                );
              } else {
                _showSuccess(
                  'Pencairan berhasil. Dana sudah ditambahkan ke saldo bebas Anda.',
                );
              }
            }

            try {
              final s = body['saldo'];
              if (s != null) {
                double newSaldo = 0.0;
                if (s is num) {
                  newSaldo = s.toDouble();
                } else {
                  newSaldo = double.tryParse(s.toString()) ?? 0.0;
                }
                final currentUser = await EventPref.getUser();
                if (currentUser != null) {
                  currentUser.saldo = newSaldo;
                  await EventPref.saveUser(currentUser);
                  try {
                    final c = Get.find<CUser>();
                    c.setUser(currentUser);
                  } catch (_) {
                    if (kDebugMode)
                      debugPrint(
                        '⚠️ CUser controller tidak ditemukan saat update saldo',
                      );
                  }
                }
              }
            } catch (e) {
              if (kDebugMode) debugPrint('Error updating local saldo: $e');
            }

            try {
              await refreshSaldoForCurrentUser();
              await getRincianTabungan(idTabungan);
              await getTabungan(idTabungan);
            } catch (e) {
              if (kDebugMode) debugPrint('post-cairkan refresh error: $e');
            }

            return {
              'ok': true,
              'message': message,
              'metode': body['metode'] ?? metode,
              'nominal': body['nominal'] ?? jumlah,
              'notification_title': body['notification_title'],
              'notification_message': body['notification_message'],
              'schedule_date': body['schedule_date'],
              'available': body['available'],
              'saldo': body['saldo'],
              'approval_required': body['approval_required'] ?? true,
            };
          } else {
            try {
              final av = body['available'];
              if (av != null) {
                final intAv = int.tryParse(av.toString()) ?? 0;
                final errorMessage =
                    '$message (Tersedia: ${CurrencyFormat.toIdr(intAv)})';
                if (showErrorToast) {
                  _showError(errorMessage);
                }
                return {'ok': false, 'message': errorMessage};
              }
            } catch (_) {}

            if (showErrorToast) {
              _showError(message);
            }
            return {'ok': false, 'message': message};
          }
        } catch (e) {
          if (kDebugMode) debugPrint('cairkanTabungan parse error: $e');
          if (showErrorToast) {
            _showError('Invalid response dari server');
          }
          return {'ok': false, 'message': 'Invalid response dari server'};
        }
      } else {
        try {
          final parsed = jsonDecode(response.body);
          if (parsed is Map<String, dynamic>) {
            final message =
                parsed['message']?.toString() ??
                'Server Error: ${response.statusCode}';
            if (showErrorToast) {
              _showError(message);
            }
            return {'ok': false, 'message': message};
          }
        } catch (_) {
          final message = 'Server Error: ${response.statusCode}';
          if (showErrorToast) {
            _showError(message);
          }
          return {'ok': false, 'message': message};
        }
        return {'ok': false, 'message': 'Server Error: ${response.statusCode}'};
      }
    } catch (e) {
      if (e.toString().contains('timeout')) {
        if (showErrorToast) {
          _showError('⏱️ Request timeout - Server tidak merespons');
        }
        return {
          'ok': false,
          'message': '⏱️ Request timeout - Server tidak merespons',
        };
      } else {
        final message = 'Error: ${e.toString()}';
        if (showErrorToast) {
          _showError(message);
        }
        if (kDebugMode) debugPrint('cairkanTabungan error: $e');
        return {'ok': false, 'message': message};
      }
    }
  }

  /// Get riwayat (list of maps) for a jenis and periode (days)
  static Future<List<Map<String, dynamic>>> getRiwayatTabungan(
    String idTabungan,
    String jenis, [
    String? periode,
  ]) async {
    try {
      if (idTabungan.isEmpty || jenis.isEmpty) return [];
      final queryParams = <String, String>{
        'id_tabungan': idTabungan,
        'jenis_tabungan': jenis,
      };
      final parsedPenggunaId = int.tryParse(idTabungan);
      if (parsedPenggunaId != null && parsedPenggunaId > 0) {
        queryParams['id_pengguna'] = parsedPenggunaId.toString();
      }
      if (periode != null && periode.trim().isNotEmpty) {
        queryParams['periode'] = periode.trim();
      }
      final uri = Uri.parse(
        Api.getRiwayatTabungan,
      ).replace(queryParameters: queryParams);
      final response = await http.get(uri).timeout(const Duration(seconds: 10));
      if (response.statusCode != 200) return [];
      final body = _handleApiResponse(
        response,
        context: 'getRiwayatTabungan',
        showToast: false,
      );
      if (body == null) return []; // 401 handled by _handleApiResponse
      if (body == null || body['success'] != true) return [];
      final List<dynamic> data = List<dynamic>.from(body['data'] ?? []);
      final List<Map<String, dynamic>> out = [];
      for (var r in data) {
        final rawJenis =
            (r['nama_jenis_tabungan'] ??
                    r['jenis_tabungan'] ??
                    r['jenis'] ??
                    '')
                .toString()
                .trim();
        final jenisLabel = rawJenis.isEmpty
            ? ''
            : (rawJenis.toLowerCase().contains('tabungan')
                  ? rawJenis
                  : 'Tabungan $rawJenis');
        out.add({
          'tanggal': r['tanggal'] ?? '',
          'jenis_tabungan': jenisLabel,
          'jumlah': int.tryParse((r['jumlah'] ?? 0).toString()) ?? 0,
          'tipe': (r['tipe'] ?? 'masuk').toString(),
          'status': (r['status'] ?? '').toString(),
          'sumber': (r['sumber'] ?? '').toString(),
          'keterangan': (r['keterangan'] ?? r['ket'] ?? '').toString(),
          'metode': (r['metode'] ?? '').toString(),
        });
      }
      return out;
    } catch (e) {
      if (kDebugMode) debugPrint('getRiwayatTabungan error: $e');
      return [];
    }
  }

  // Get riwayat transaksi (setoran + pencairan) untuk seorang pengguna
  static Future<List<Map<String, dynamic>>> getRiwayatTransaksi(
    String idPengguna,
  ) async {
    try {
      final url = '${Api.getRiwayatTransaksi}?id_pengguna=$idPengguna';
      if (kDebugMode) debugPrint('📋 getRiwayatTransaksi REQUEST URL: $url');

      var response = await http
          .get(Uri.parse(url))
          .timeout(const Duration(seconds: 20));

      if (kDebugMode)
        debugPrint(
          '📋 getRiwayatTransaksi RESPONSE CODE: ${response.statusCode}',
        );

      if (response.statusCode == 200) {
        final body = _handleApiResponse(
          response,
          context: 'getRiwayatTransaksi',
          showToast: false,
        );
        if (body == null) return []; // 401 handled by _handleApiResponse

        if (body != null && (body['success'] == true) && body['data'] is List) {
          final List list = body['data'];
          if (kDebugMode)
            debugPrint('📋 getRiwayatTransaksi SUCCESS: ${list.length} items');
          return list.map((e) => Map<String, dynamic>.from(e)).toList();
        }
      }
    } catch (e) {
      if (kDebugMode) debugPrint('📋 getRiwayatTransaksi ERROR: $e');
    }
    return [];
  }

  // =========================================================================
  // SIMPANAN POKOK & WAJIB
  // =========================================================================

  static Future<Map<String, dynamic>?> checkSimpananPokok(
    int idPengguna,
  ) async {
    try {
      final response = await http.get(
        Uri.parse(
          '${Api.baseUrl}/check_simpanan_pokok.php?id_pengguna=$idPengguna',
        ),
      );
      return json.decode(response.body);
    } catch (e) {
      return null;
    }
  }

  static Future<Map<String, dynamic>> submitSimpananPokokManual({
    required int idPengguna,
    required XFile buktiTransfer,
    String? catatan,
  }) async {
    try {
      final uri = Uri.parse('${Api.baseUrl}/submit_simpanan_pokok.php');
      final req = http.MultipartRequest('POST', uri)
        ..fields['id_pengguna'] = idPengguna.toString();

      if ((catatan ?? '').trim().isNotEmpty) {
        req.fields['catatan'] = catatan!.trim();
      }

      final bytes = await buktiTransfer.readAsBytes();
      req.files.add(
        http.MultipartFile.fromBytes(
          'bukti_transfer',
          bytes,
          filename: buktiTransfer.name,
        ),
      );

      final streamed = await req.send().timeout(const Duration(seconds: 45));
      final resp = await http.Response.fromStream(streamed);

      final body = jsonDecode(resp.body);
      if (body is Map<String, dynamic>) {
        return body;
      }

      return {'success': false, 'message': 'Respon server tidak valid'};
    } on TimeoutException {
      return {'success': false, 'message': 'Upload timeout. Coba lagi.'};
    } catch (e) {
      return {'success': false, 'message': 'Gagal mengirim bukti transfer'};
    }
  }

  static Future<Map<String, dynamic>> bayarSimpananPokok({
    required int idPengguna,
    required String pin,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('${Api.baseUrl}/bayar_simpanan_pokok.php'),
        headers: {'Content-Type': 'application/json'},
        body: json.encode({'id_pengguna': idPengguna, 'pin': pin}),
      );
      return json.decode(response.body);
    } catch (e) {
      return {'success': false, 'message': 'Terjadi kesalahan jaringan'};
    }
  }

  static Future<Map<String, dynamic>?> checkSimpananWajib(
    int idPengguna,
  ) async {
    try {
      final now = DateTime.now();
      final response = await http.get(
        Uri.parse(
          '${Api.baseUrl}/check_simpanan_wajib.php?id_pengguna=$idPengguna&bulan=${now.month}&tahun=${now.year}',
        ),
      );
      return json.decode(response.body);
    } catch (e) {
      return null;
    }
  }

  static Future<Map<String, dynamic>> bayarSimpananWajib({
    required int idPengguna,
    required String pin,
    int? bulan,
    int? tahun,
  }) async {
    try {
      final now = DateTime.now();
      final response = await http.post(
        Uri.parse('${Api.baseUrl}/bayar_simpanan_wajib.php'),
        headers: {'Content-Type': 'application/json'},
        body: json.encode({
          'id_pengguna': idPengguna,
          'pin': pin,
          'bulan': bulan ?? now.month,
          'tahun': tahun ?? now.year,
        }),
      );
      return json.decode(response.body);
    } catch (e) {
      return {'success': false, 'message': 'Terjadi kesalahan jaringan'};
    }
  }
}
