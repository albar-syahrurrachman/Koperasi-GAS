import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:flutter_contacts/flutter_contacts.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/page/transfer_to_friend.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/utils/profile_avatar.dart';

class TransferGasPage extends StatefulWidget {
  const TransferGasPage({super.key});

  @override
  _TransferGasPageState createState() => _TransferGasPageState();
}

class _TransferGasPageState extends State<TransferGasPage> {
  final TextEditingController _searchController = TextEditingController();
  static const String _selfTransferErrorText =
      'Anda tidak bisa mengirim uang ke nomor Anda sendiri';
  List<Map<String, dynamic>> _contacts = [];
  List<Contact> _syncedContacts = [];
  List<Map<String, dynamic>> _filteredContacts = [];
  List<Contact> _filteredSyncedContacts = [];
  String? _newPhone;
  String? _errorMessage;
  bool _showNewResult = false;
  bool _isLoading = false;
  String? _newRecipientName;
  String? _newRecipientId;
  String? _newRecipientFotoUrl;
  bool _isFirstTransfer = true;
  bool _isLookingUp = false;
  Set<String> _allPastRecipientIds = {};
  Set<String> _allPastRecipientPhones = {};

  @override
  void initState() {
    super.initState();
    _filteredContacts = _contacts;
    _filteredSyncedContacts = _syncedContacts;
    _searchController.addListener(_filterContacts);
    _loadFrequentRecipients();
  }

  Future<void> _loadFrequentRecipients() async {
    try {
      final cuser = Get.find<CUser>();
      final id = cuser.user.id;
      if (id == null) return;
      final rec = await EventDB.getFrequentRecipients(id, limit: 1000);
      if (rec.isNotEmpty) {
        setState(() {
          _contacts = rec
              .take(10)
              .map(
                (r) => {
                  'name': (r['nama'] ?? r['id'] ?? 'Penerima').toString(),
                  'phone': (r['no_hp'] ?? r['id'] ?? '').toString(),
                  'foto': r['foto'],
                  'foto_url': r['foto_url'],
                  'id': r['id'],
                },
              )
              .toList();
          _filteredContacts = _contacts;
          _allPastRecipientIds = rec
              .map((r) => r['id']?.toString() ?? '')
              .where((s) => s.isNotEmpty)
              .toSet();
          _allPastRecipientPhones = rec
              .map(
                (r) => (r['no_hp'] ?? '').toString().replaceAll(
                  RegExp(r'[^0-9]'),
                  '',
                ),
              )
              .where((s) => s.isNotEmpty)
              .toSet();
        });
      }
    } catch (e) {
      if (kDebugMode) print('loadFrequentRecipients error: $e');
    }
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _filterContacts() {
    final rawQuery = _searchController.text.trim();
    final query = rawQuery.toLowerCase();
    final cleanQuery = normalizePhone(rawQuery);
    final selfTransferValidation = _validateSelfTransfer(rawQuery);
    final isNewPhone =
        _isValidPhone(rawQuery) &&
        !_isPhoneInContacts(rawQuery) &&
        !_isPhoneInSyncedContacts(rawQuery) &&
        cleanQuery.isNotEmpty;

    if (isNewPhone && selfTransferValidation.isNotEmpty) {
      setState(() {
        _errorMessage = selfTransferValidation;
        _showNewResult = false;
        _newPhone = null;
        _newRecipientName = null;
        _newRecipientId = null;
        _newRecipientFotoUrl = null;
        _isFirstTransfer = true;
        _isLookingUp = false;
        _filteredContacts = [];
        _filteredSyncedContacts = [];
      });
      return;
    }

    setState(() {
      if (isNewPhone) {
        _filteredContacts = [];
        _filteredSyncedContacts = [];
        _newPhone = rawQuery;
        _errorMessage = null;
        _showNewResult = true;
        _newRecipientName = null;
        _newRecipientId = null;
        _newRecipientFotoUrl = null;
        _isFirstTransfer = true;
      } else {
        _newPhone = null;
        _showNewResult = false;
        _errorMessage = selfTransferValidation.isNotEmpty
            ? selfTransferValidation
            : null;
        _newRecipientName = null;
        _newRecipientId = null;
        _newRecipientFotoUrl = null;
        _isFirstTransfer = true;
        _filteredContacts = _contacts
            .where(
              (contact) =>
                  contact['name'].toLowerCase().contains(query) ||
                  contact['phone'].contains(query),
            )
            .toList();
        _filteredSyncedContacts = _filterSyncedContacts(query);
      }
    });
    if (isNewPhone) {
      _lookupRecipient(rawQuery);
    }
  }

  Future<void> _lookupRecipient(String phone) async {
    final selfTransferValidation = _validateSelfTransfer(phone);
    if (selfTransferValidation.isNotEmpty) {
      setState(() {
        _errorMessage = selfTransferValidation;
        _showNewResult = false;
        _newPhone = null;
        _newRecipientName = null;
        _newRecipientId = null;
        _newRecipientFotoUrl = null;
        _isFirstTransfer = true;
        _isLookingUp = false;
      });
      return;
    }

    setState(() {
      _errorMessage = null;
      _isLookingUp = true;
    });
    try {
      final user = await EventDB.inspectUser(phone);
      if (_newPhone != phone) return;
      if (user != null) {
        final recipientId = user['id']?.toString() ?? '';
        final recipientName = user['nama']?.toString();
        final recipientFotoUrl = user['foto_url']?.toString();
        final cleanPhone = phone.replaceAll(RegExp(r'[^0-9]'), '');
        bool hasTransferredBefore = false;
        if (recipientId.isNotEmpty &&
            _allPastRecipientIds.contains(recipientId)) {
          hasTransferredBefore = true;
        }
        if (cleanPhone.isNotEmpty &&
            _allPastRecipientPhones.contains(cleanPhone)) {
          hasTransferredBefore = true;
        }
        setState(() {
          _newRecipientName = recipientName;
          _newRecipientId = recipientId;
          _newRecipientFotoUrl = recipientFotoUrl;
          _isFirstTransfer = !hasTransferredBefore;
          _isLookingUp = false;
        });
      } else {
        setState(() {
          _newRecipientName = null;
          _newRecipientId = null;
          _newRecipientFotoUrl = null;
          _isFirstTransfer = true;
          _isLookingUp = false;
        });
      }
    } catch (e) {
      if (kDebugMode) print('lookupRecipient error: $e');
      setState(() {
        _isLookingUp = false;
      });
    }
  }

  bool _isValidPhone(String phone) {
    final cleanPhone = phone.replaceAll(RegExp(r'[^0-9]'), '');
    return cleanPhone.length >= 10 && cleanPhone.length <= 13;
  }

  bool _isPhoneInContacts(String phone) {
    final cleanPhone = phone.replaceAll(RegExp(r'[^0-9]'), '');
    return _contacts.any(
      (c) => c['phone'].replaceAll(RegExp(r'[^0-9]'), '') == cleanPhone,
    );
  }

  bool _isPhoneInSyncedContacts(String phone) {
    final cleanPhone = _normalizePhoneForContactSearch(phone);
    return _syncedContacts.any((contact) {
      final phones = contact.phones;
      if (phones == null || phones.isEmpty) return false;
      return phones.any(
        (p) => _normalizePhoneForContactSearch(p.number) == cleanPhone,
      );
    });
  }

  String normalizePhone(String phone) {
    return phone.replaceAll(RegExp(r'[^0-9]'), '');
  }

  String _normalizePhoneForComparison(String phone) {
    final digits = normalizePhone(phone);
    if (digits.isEmpty) return '';
    if (digits.startsWith('62') && digits.length > 2) {
      return '0${digits.substring(2)}';
    }
    return digits;
  }

  String _normalizePhoneForContactSearch(String phone) {
    final cleaned = phone.replaceAll(RegExp(r'[^0-9+]'), '');
    if (cleaned.isEmpty) return '';
    if (cleaned.startsWith('+')) {
      return cleaned;
    }
    if (cleaned.startsWith('0')) {
      return '+62${cleaned.substring(1)}';
    }
    return '+$cleaned';
  }

  String _getCurrentUserPhoneNumber() {
    if (!Get.isRegistered<CUser>()) return '';
    final cuser = Get.find<CUser>();
    return cuser.user.no_hp?.toString() ?? '';
  }

  String _validateSelfTransfer(String recipientPhone) {
    final currentUserPhone = _normalizePhoneForComparison(
      _getCurrentUserPhoneNumber(),
    );
    final normalizedRecipient = _normalizePhoneForComparison(recipientPhone);
    if (currentUserPhone.isEmpty || normalizedRecipient.isEmpty) return '';
    if (normalizedRecipient == currentUserPhone) {
      return _selfTransferErrorText;
    }
    return '';
  }

  bool _isSelfTransferPhone(String recipientPhone) {
    return _validateSelfTransfer(recipientPhone).isNotEmpty;
  }

  void _showSelfTransferBlockedDialog() {
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Tidak Bisa Transfer'),
        content: const Text(_selfTransferErrorText),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('OK'),
          ),
        ],
      ),
    );
  }

  List<Contact> _filterSyncedContacts(String query) {
    if (query.isEmpty) return List<Contact>.from(_syncedContacts);
    final lower = query.toLowerCase();
    final cleanQuery = _normalizePhoneForContactSearch(query);
    return _syncedContacts.where((contact) {
      final name = (contact.displayName ?? '').toLowerCase();
      final phones = contact.phones ?? [];
      final phoneMatch = phones.any((p) {
        final value = p.number;
        return value.contains(query) ||
            _normalizePhoneForContactSearch(value).contains(cleanQuery);
      });
      return name.contains(lower) || phoneMatch;
    }).toList();
  }

  Future<void> _handleSyncContacts() async {
    final allow = await showDialog<bool>(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: Text(
            'Konfirmasi Akses Kontak',
            style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
          ),
          content: Text(
            'Aplikasi ingin mengakses kontak Anda untuk memudahkan transfer uang',
            style: GoogleFonts.roboto(fontSize: 13),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: const Text('Batal'),
            ),
            TextButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: const Text('Izinkan'),
            ),
          ],
        );
      },
    );
    if (allow == true) {
      await _syncContacts();
    }
  }

  Future<bool> _syncContacts() async {
    setState(() {
      _isLoading = true;
    });
    try {
      var status = await Permission.contacts.status;
      if (!status.isGranted) {
        status = await Permission.contacts.request();
      }
      if (status.isPermanentlyDenied) {
        await openAppSettings();
        return false;
      }
      if (!status.isGranted) {
        if (!mounted) return false;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Izin akses kontak ditolak')),
        );
        return false;
      }
      final contacts = await FlutterContacts.getAll(
        properties: {ContactProperty.phone},
      );
      if (!mounted) return false;
      setState(() {
        _syncedContacts = contacts;
        _filteredSyncedContacts = _filterSyncedContacts(_searchController.text);
      });
      return true;
    } catch (e) {
      if (kDebugMode) print('syncContacts error: $e');
      return false;
    } finally {
      if (!mounted) return false;
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _goToTransfer({
    required String phone,
    String? recipientName,
    String? recipientId,
    String? recipientFotoUrl,
    bool isFirstTransfer = true,
  }) async {
    if (_isSelfTransferPhone(phone)) {
      setState(() {
        _errorMessage = _selfTransferErrorText;
      });
      _showSelfTransferBlockedDialog();
      return;
    }

    // Always lookup the registered name from backend
    final user = await EventDB.inspectUser(phone);
    final actualRecipientName =
        user != null &&
            user['nama'] != null &&
            user['nama'].toString().isNotEmpty
        ? user['nama'].toString()
        : (recipientName ?? '');
    final actualRecipientId = user != null
        ? user['id']?.toString()
        : recipientId;
    final actualRecipientFotoUrl = user != null
        ? user['foto_url']?.toString()
        : recipientFotoUrl;

    final cuser = Get.find<CUser>();
    final userId = cuser.user.id?.toString() ?? '';
    if (kDebugMode) {
      debugPrint(
        'goToTransfer payload -> phone: $phone, recipientName: $actualRecipientName, recipientId: $actualRecipientId, recipientFotoUrl: $actualRecipientFotoUrl, isFirstTransfer: $isFirstTransfer',
      );
    }
    if (isFirstTransfer) {
      _showVerificationDialog(
        phone,
        recipientName: actualRecipientName,
        recipientId: actualRecipientId,
        recipientFotoUrl: actualRecipientFotoUrl,
        isFirstTransfer: isFirstTransfer,
      );
      return;
    }
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => TransferToFriendPage(
          userId: userId,
          phone: phone,
          recipientName: actualRecipientName,
          recipientId: actualRecipientId,
          recipientFotoUrl: actualRecipientFotoUrl,
          isFirstTransfer: isFirstTransfer,
        ),
      ),
    );
  }

  void _showVerificationDialog(
    String phone, {
    String? recipientName,
    String? recipientId,
    String? recipientFotoUrl,
    bool isFirstTransfer = true,
  }) async {
    final user = await EventDB.inspectUser(phone);
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return DraggableScrollableSheet(
          expand: false,
          initialChildSize: 0.4,
          minChildSize: 0.25,
          maxChildSize: 0.9,
          builder: (_, controller) {
            return Container(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
              decoration: BoxDecoration(
                color: Theme.of(context).scaffoldBackgroundColor,
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(20),
                ),
              ),
              child: ListView(
                controller: controller,
                children: [
                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                  Center(
                    child: Container(
                      width: ResponsiveHelper.wp(context, 10.7),
                      height: ResponsiveHelper.hp(context, 0.5),
                      decoration: BoxDecoration(
                        color: Colors.grey[300],
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.25)),
                  Center(
                    child: _buildAvatarWidget(
                      nama: user?['nama']?.toString() ?? phone,
                      fotoUrl:
                          user?['foto_url']?.toString() ?? recipientFotoUrl,
                      backgroundColor: const Color(0xFFFFF3E9),
                      textColor: const Color(0xFFFF6A00),
                      radius: ResponsiveHelper.wp(context, 11.7),
                      fontSize: ResponsiveHelper.sp(context, 28),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.25)),
                  Center(
                    child: Text(
                      user != null
                          ? 'Kirim ke ${user['nama']}'
                          : 'Tetap waspada saat kirim uang',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 16),
                        fontWeight: FontWeight.w700,
                        color: const Color(0xFF333333),
                      ),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  Center(
                    child: Text(
                      'Uang tidak bisa kembali kalau salah transfer. Pastikan kamu kenal sama penerimanya ya.',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        color: Theme.of(context).textTheme.bodySmall?.color,
                        height: 1.4,
                      ),
                      textAlign: TextAlign.center,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () => Navigator.of(context).pop(),
                          style: OutlinedButton.styleFrom(
                            side: BorderSide(color: Colors.grey.shade300),
                            padding: EdgeInsets.symmetric(
                              vertical: ResponsiveHelper.hp(context, 1.75),
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                          child: Text(
                            'CEK LAGI',
                            style: GoogleFonts.roboto(
                              color: Colors.black87,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                      Expanded(
                        child: ElevatedButton(
                          onPressed: () {
                            if (_isSelfTransferPhone(phone)) {
                              Navigator.of(context).pop();
                              setState(() {
                                _errorMessage = _selfTransferErrorText;
                              });
                              _showSelfTransferBlockedDialog();
                              return;
                            }
                            Navigator.of(context).pop();
                            final cuser = Get.find<CUser>();
                            final userId = cuser.user.id?.toString() ?? '';
                            Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => TransferToFriendPage(
                                  userId: userId,
                                  phone: phone,
                                  recipientName: user != null
                                      ? user['nama']
                                      : recipientName,
                                  recipientId: user != null
                                      ? user['id']?.toString()
                                      : recipientId,
                                  recipientFotoUrl:
                                      user?['foto_url']?.toString() ??
                                      recipientFotoUrl,
                                  isFirstTransfer: isFirstTransfer,
                                ),
                              ),
                            );
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFFF4C00),
                            padding: EdgeInsets.symmetric(
                              vertical: ResponsiveHelper.hp(context, 1.75),
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                          child: Text(
                            'YA, KENAL',
                            style: GoogleFonts.roboto(
                              color: Colors.white,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  Widget _buildAvatarWidget({
    required String nama,
    required Color backgroundColor,
    String? fotoUrl,
    Color textColor = Colors.white,
    double radius = 20,
    double? fontSize,
  }) {
    if (kDebugMode) {
      debugPrint('Avatar fotoUrl: $fotoUrl | nama: $nama');
    }
    return ProfileAvatar(
      imageUrl: fotoUrl,
      initialName: nama,
      radius: radius,
      backgroundColor: backgroundColor,
      textColor: textColor,
    );
  }

  Widget _buildCombinedContactList() {
    if (_isLoading) {
      return Center(
        child: Padding(
          padding: EdgeInsets.symmetric(
            vertical: ResponsiveHelper.hp(context, 3.0),
          ),
          child: CircularProgressIndicator(),
        ),
      );
    }

    List<Widget> items = [];

    // Section: Terakhir Ditransfer
    if (_filteredContacts.isNotEmpty) {
      items.add(
        Padding(
          padding: EdgeInsets.symmetric(
            horizontal: ResponsiveHelper.wp(context, 4.3),
            vertical: ResponsiveHelper.hp(context, 1.0),
          ),
          child: Text(
            'Terakhir Ditransfer',
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 14),
              fontWeight: FontWeight.w600,
              color: Color(0xFF333333),
            ),
          ),
        ),
      );
      for (int i = 0; i < _filteredContacts.length; i++) {
        final contact = _filteredContacts[i];
        final name = (contact['name'] ?? 'Unknown').toString();
        final phone = (contact['phone'] ?? '').toString();
        final isSelfTransfer = _isSelfTransferPhone(phone);
        items.add(
          ListTile(
            enabled: !isSelfTransfer,
            contentPadding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 1.1),
              vertical: ResponsiveHelper.hp(context, 0.25),
            ),
            leading: _buildAvatarWidget(
              nama: name,
              fotoUrl: contact['foto_url']?.toString(),
              backgroundColor: const Color(0xFFFFE4D6),
              textColor: const Color(0xFFFF6B2C),
              radius: ResponsiveHelper.wp(context, 5.3),
              fontSize: ResponsiveHelper.sp(context, 14),
            ),
            title: Text(
              name,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w600,
                color: Color(0xFF333333),
              ),
            ),
            subtitle: Text(
              isSelfTransfer ? '$phone • Nomor Anda' : phone,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 12),
                color: isSelfTransfer
                    ? Colors.red.shade700
                    : Theme.of(context).textTheme.bodySmall?.color,
              ),
            ),
            trailing: isSelfTransfer
                ? Icon(
                    Icons.lock,
                    size: ResponsiveHelper.sp(context, 18),
                    color: Colors.red,
                  )
                : null,
            onTap: isSelfTransfer
                ? null
                : () => _goToTransfer(
                    phone: phone,
                    recipientName: name,
                    recipientId: contact['id']?.toString(),
                    recipientFotoUrl: contact['foto_url']?.toString(),
                    isFirstTransfer: false,
                  ),
          ),
        );
        if (i < _filteredContacts.length - 1) {
          items.add(Divider(height: 1));
        }
      }
    }

    // Section: Kontak HP
    if (_filteredSyncedContacts.isNotEmpty) {
      if (items.isNotEmpty) {
        items.add(Divider(height: 1));
      }
      items.add(
        Padding(
          padding: EdgeInsets.symmetric(
            horizontal: ResponsiveHelper.wp(context, 4.3),
            vertical: ResponsiveHelper.hp(context, 1.0),
          ),
          child: Text(
            'Kontak HP',
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 14),
              fontWeight: FontWeight.w600,
              color: Color(0xFF333333),
            ),
          ),
        ),
      );
      for (int i = 0; i < _filteredSyncedContacts.length; i++) {
        final contact = _filteredSyncedContacts[i];
        final name = contact.displayName ?? 'Kontak';
        final rawPhone = (contact.phones != null && contact.phones!.isNotEmpty)
            ? contact.phones!.first.number
            : '';
        final firstPhone = rawPhone.trim().isEmpty ? '-' : rawPhone;
        final isSelfTransfer = _isSelfTransferPhone(firstPhone);
        final canTransfer = firstPhone != '-' && !isSelfTransfer;
        items.add(
          ListTile(
            enabled: canTransfer,
            contentPadding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 1.1),
              vertical: ResponsiveHelper.hp(context, 0.25),
            ),
            leading: _buildAvatarWidget(
              nama: name,
              fotoUrl: null,
              backgroundColor: const Color(0xFFFFE4D6),
              textColor: const Color(0xFFFF6A00),
              radius: ResponsiveHelper.wp(context, 5.3),
              fontSize: ResponsiveHelper.sp(context, 14),
            ),
            title: Text(
              name,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w600,
                color: Color(0xFF333333),
              ),
            ),
            subtitle: Text(
              isSelfTransfer ? '$firstPhone • Nomor Anda' : firstPhone,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 12),
                color: isSelfTransfer
                    ? Colors.red.shade700
                    : Theme.of(context).textTheme.bodySmall?.color,
              ),
            ),
            trailing: isSelfTransfer
                ? Icon(
                    Icons.lock,
                    size: ResponsiveHelper.sp(context, 18),
                    color: Colors.red,
                  )
                : null,
            onTap: canTransfer
                ? () => _goToTransfer(
                    phone: firstPhone,
                    recipientName: name,
                    isFirstTransfer: false,
                  )
                : null,
          ),
        );
        if (i < _filteredSyncedContacts.length - 1) {
          items.add(Divider(height: 1));
        }
      }
    }

    if (items.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.contact_page,
              size: ResponsiveHelper.sp(context, 80),
              color: Colors.grey,
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Text(
              'Belum ada kontak disinkronkan',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 13),
                color: Colors.grey,
              ),
            ),
          ],
        ),
      );
    }

    return ListView(children: items);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      appBar: OrangeHeader(title: 'Kirim Uang'),
      body: SafeArea(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.hp(context, 2.0),
                ResponsiveHelper.wp(context, 4.3),
                0,
              ),
              child: Text(
                'Kirim Cepat',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 16),
                  fontWeight: FontWeight.w600,
                  color: const Color(0xFF333333),
                ),
              ),
            ),
            Padding(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.hp(context, 1.0),
                ResponsiveHelper.wp(context, 4.3),
                0,
              ),
              child: Container(
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 3.2),
                  vertical: ResponsiveHelper.hp(context, 1.25),
                ),
                decoration: BoxDecoration(
                  color: const Color(0xFFF5F5F5),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: const Color(0xFFE0E0E0)),
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.search,
                      color: const Color(0xFF999999),
                      size: ResponsiveHelper.sp(context, 20),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Expanded(
                      child: TextField(
                        controller: _searchController,
                        keyboardType: TextInputType.phone,
                        decoration: InputDecoration(
                          border: InputBorder.none,
                          hintText: 'Masukkan nomor telepon',
                          hintStyle: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 14),
                            color: const Color(0xFF999999),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            if (_errorMessage != null)
              Padding(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 4.3),
                  ResponsiveHelper.hp(context, 1.0),
                  ResponsiveHelper.wp(context, 4.3),
                  0,
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(
                      Icons.warning_amber_rounded,
                      size: ResponsiveHelper.sp(context, 16),
                      color: Colors.red,
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                    Expanded(
                      child: Text(
                        _errorMessage!,
                        style: GoogleFonts.roboto(
                          fontSize: ResponsiveHelper.sp(context, 12),
                          color: Colors.red.shade700,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            Padding(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.hp(context, 2.0),
                ResponsiveHelper.wp(context, 4.3),
                0,
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'Semua Kontak',
                    style: GoogleFonts.roboto(
                      fontSize: ResponsiveHelper.sp(context, 16),
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF333333),
                    ),
                  ),
                  TextButton.icon(
                    onPressed: _isLoading ? null : _handleSyncContacts,
                    icon: Icon(
                      Icons.sync,
                      size: ResponsiveHelper.sp(context, 18),
                    ),
                    label: const Text('Sinkronkan'),
                  ),
                ],
              ),
            ),
            Expanded(
              child: Builder(
                builder: (context) {
                  if (_showNewResult && _newPhone != null) {
                    final isSelfTransfer = _isSelfTransferPhone(_newPhone!);
                    return Column(
                      children: [
                        GestureDetector(
                          onTap: isSelfTransfer
                              ? null
                              : () => _goToTransfer(
                                  phone: _newPhone!,
                                  recipientName: _newRecipientName,
                                  recipientId: _newRecipientId,
                                  recipientFotoUrl: _newRecipientFotoUrl,
                                  isFirstTransfer: _isFirstTransfer,
                                ),
                          child: Container(
                            width: double.infinity,
                            margin: EdgeInsets.symmetric(
                              vertical: ResponsiveHelper.hp(context, 1.0),
                            ),
                            padding: EdgeInsets.all(
                              ResponsiveHelper.wp(context, 3.2),
                            ),
                            decoration: BoxDecoration(
                              color: Theme.of(context).cardColor,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(
                                color: isSelfTransfer
                                    ? Colors.red.shade300
                                    : const Color(0xFFECECEC),
                              ),
                            ),
                            child: Row(
                              children: [
                                _buildAvatarWidget(
                                  nama:
                                      (_newRecipientName != null &&
                                          _newRecipientName!.isNotEmpty)
                                      ? _newRecipientName!
                                      : _newPhone!,
                                  fotoUrl: _newRecipientFotoUrl,
                                  backgroundColor: const Color(0xFFFFF3E9),
                                  textColor: const Color(0xFFFF6A00),
                                  radius: ResponsiveHelper.wp(context, 5.3),
                                  fontSize: ResponsiveHelper.sp(context, 14),
                                ),
                                SizedBox(
                                  width: ResponsiveHelper.wp(context, 3.2),
                                ),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        _isLookingUp
                                            ? _newPhone!
                                            : (_newRecipientName != null &&
                                                  _newRecipientName!.isNotEmpty)
                                            ? '$_newRecipientName ($_newPhone)'
                                            : _newPhone!,
                                        style: GoogleFonts.roboto(
                                          fontSize: ResponsiveHelper.sp(
                                            context,
                                            13,
                                          ),
                                          fontWeight: FontWeight.w600,
                                          color: const Color(0xFF333333),
                                        ),
                                      ),
                                      if (_newRecipientName != null &&
                                          _newRecipientName!.isNotEmpty &&
                                          _isFirstTransfer)
                                        SizedBox(
                                          height: ResponsiveHelper.hp(
                                            context,
                                            0.5,
                                          ),
                                        ),
                                      if (_newRecipientName != null &&
                                          _newRecipientName!.isNotEmpty &&
                                          _isFirstTransfer)
                                        Text(
                                          'Kamu baru pertama kali kirim ke nomor ini. Pastikan tujuannya sudah benar dan tepercaya.',
                                          style: GoogleFonts.roboto(
                                            fontSize: ResponsiveHelper.sp(
                                              context,
                                              11,
                                            ),
                                            color: Theme.of(
                                              context,
                                            ).textTheme.bodySmall?.color,
                                          ),
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                      if (isSelfTransfer)
                                        Padding(
                                          padding: EdgeInsets.only(
                                            top: ResponsiveHelper.hp(
                                              context,
                                              0.5,
                                            ),
                                          ),
                                          child: Row(
                                            children: [
                                              Icon(
                                                Icons.warning_amber_rounded,
                                                size: ResponsiveHelper.sp(
                                                  context,
                                                  14,
                                                ),
                                                color: Colors.red,
                                              ),
                                              SizedBox(
                                                width: ResponsiveHelper.wp(
                                                  context,
                                                  1.1,
                                                ),
                                              ),
                                              Expanded(
                                                child: Text(
                                                  _selfTransferErrorText,
                                                  style: GoogleFonts.roboto(
                                                    fontSize:
                                                        ResponsiveHelper.sp(
                                                          context,
                                                          11,
                                                        ),
                                                    color: Colors.red.shade700,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                    ],
                                  ),
                                ),
                                if (_isFirstTransfer)
                                  Container(
                                    padding: EdgeInsets.symmetric(
                                      horizontal: ResponsiveHelper.wp(
                                        context,
                                        1.6,
                                      ),
                                      vertical: ResponsiveHelper.hp(
                                        context,
                                        0.25,
                                      ),
                                    ),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFFFF3E9),
                                      borderRadius: BorderRadius.circular(4),
                                    ),
                                    child: Text(
                                      'BARU',
                                      style: GoogleFonts.roboto(
                                        fontSize: ResponsiveHelper.sp(
                                          context,
                                          10,
                                        ),
                                        fontWeight: FontWeight.w700,
                                        color: const Color(0xFFFF6A00),
                                      ),
                                    ),
                                  ),
                              ],
                            ),
                          ),
                        ),
                        Expanded(child: _buildCombinedContactList()),
                      ],
                    );
                  }

                  return _buildCombinedContactList();
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}
