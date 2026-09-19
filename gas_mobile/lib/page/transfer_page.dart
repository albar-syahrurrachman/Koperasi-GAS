import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/page/transfer_gas.dart';
import 'package:tabungan/page/transfer_to_friend.dart';
import 'package:tabungan/utils/profile_avatar.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class TransferPage extends StatefulWidget {
  const TransferPage({super.key});

  @override
  _TransferPageState createState() => _TransferPageState();
}

class _TransferPageState extends State<TransferPage> {
  List<Map<String, dynamic>> _freqRecipients = [];

  @override
  void initState() {
    super.initState();
    _loadFrequentRecipients();
  }

  Future<void> _loadFrequentRecipients() async {
    try {
      final cuser = Get.find<CUser>();
      final id = cuser.user.id;
      if (id == null) return;

      final rec = await EventDB.getFrequentRecipients(id, limit: 6);
      if (rec.isEmpty) return;

      // Untuk setiap recipient, ambil foto profil dari get_profil
      final List<Map<String, dynamic>> enriched = [];
      for (final r in rec) {
        String? fotoUrl = r['foto_url']?.toString();

        // Kalau foto_url kosong, coba ambil dari getProfilLengkap
        if (fotoUrl == null || fotoUrl.trim().isEmpty) {
          final recipientId = r['id']?.toString() ?? '';
          if (recipientId.isNotEmpty) {
            try {
              final profil = await EventDB.getProfilLengkap(recipientId);
              if (profil != null && profil.foto != null && profil.foto!.isNotEmpty) {
                fotoUrl = profil.foto;
              }
            } catch (_) {}
          }
        }

        enriched.add({
          'id':       r['id'],
          'name':     (r['nama'] ?? r['id'] ?? '').toString(),
          'phone':    (r['no_hp'] ?? r['id'] ?? '').toString(),
          'foto':     r['foto'],
          'foto_url': fotoUrl,
        });
      }

      if (mounted) {
        setState(() => _freqRecipients = enriched);
      }
    } catch (e) {
      debugPrint('loadFrequentRecipients error: $e');
    }
  }

  void _onSelectOption(String key) {
    if (key == 'banks') {
      NotificationHelper.showWarning('Fitur transfer ke bank belum tersedia');
      return;
    }
    if (key == 'ewallet') {
      NotificationHelper.showWarning('Fitur transfer ke E-Wallet belum tersedia');
      return;
    }
  }

  Widget _buildTransferOption(BuildContext context, String label, IconData icon) {
    return Container(
      padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 2.0)),
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFFE0E0E0)),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: const Color(0xFFFF4C00), size: ResponsiveHelper.sp(context, 24)),
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          Text(
            label,
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 12),
              fontWeight: FontWeight.w500,
              color: const Color(0xFF333333),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAvatarWidget({
    required String nama,
    required Color backgroundColor,
    String? fotoUrl,
    Color textColor = Colors.white,
    double radius = 24,
    double? fontSize,
  }) {
    return ProfileAvatar(
      imageUrl: fotoUrl,
      initialName: nama,
      radius: radius,
      backgroundColor: backgroundColor,
      textColor: textColor,
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      appBar: OrangeHeader(title: 'Kirim Uang'),
      body: SingleChildScrollView(
        padding: EdgeInsets.only(bottom: ResponsiveHelper.navigationBarHeight(context)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // ── Bank & E-wallet ─────────────────────────────────────────
            Container(
              margin: EdgeInsets.symmetric(
                horizontal: ResponsiveHelper.wp(context, 4.3),
                vertical: ResponsiveHelper.hp(context, 2.0),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Tambah bank dan e-wallet',
                    style: GoogleFonts.roboto(
                      fontSize: ResponsiveHelper.sp(context, 16),
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF333333),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                  Text(
                    'Kamu bisa terima transfer langsung ke',
                    style: GoogleFonts.roboto(
                      fontSize: ResponsiveHelper.sp(context, 14),
                      color: const Color(0xFF666666),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                  Row(
                    children: [
                      Expanded(
                        child: GestureDetector(
                          onTap: () => _onSelectOption('banks'),
                          child: _buildTransferOption(context, 'Bank', Icons.account_balance),
                        ),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                      Expanded(
                        child: GestureDetector(
                          onTap: () => _onSelectOption('ewallet'),
                          child: _buildTransferOption(context, 'E-wallet', Icons.account_balance_wallet),
                        ),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                      Expanded(
                        child: GestureDetector(
                          onTap: () => Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => const TransferGasPage()),
                          ),
                          child: _buildTransferOption(context, 'GAS', Icons.swap_horiz),
                        ),
                      ),
                    ],
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                ],
              ),
            ),

            const Divider(height: 8, thickness: 8, color: Color(0xFFF5F5F5)),

            // ── Kirim Cepat ─────────────────────────────────────────────
            Container(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Kirim Cepat',
                    style: GoogleFonts.roboto(
                      fontSize: ResponsiveHelper.sp(context, 16),
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF333333),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                  if (_freqRecipients.isEmpty)
                    Container(
                      height: ResponsiveHelper.hp(context, 27.5),
                      alignment: Alignment.center,
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Container(
                            width: ResponsiveHelper.wp(context, 17.1),
                            height: ResponsiveHelper.hp(context, 8.0),
                            decoration: const BoxDecoration(
                              color: Color(0xFFFFE4D6),
                              shape: BoxShape.circle,
                            ),
                            child: Center(
                              child: Image.asset(
                                'assets/profile_placeholder.png',
                                width: ResponsiveHelper.wp(context, 10.7),
                                height: ResponsiveHelper.hp(context, 5.0),
                                errorBuilder: (_, __, ___) => Icon(
                                  Icons.person,
                                  size: ResponsiveHelper.sp(context, 40),
                                  color: Color(0xFFFF4C00),
                                ),
                              ),
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                          Text(
                            'Belum ada kontak disinkronkan',
                            style: GoogleFonts.roboto(
                              fontSize: ResponsiveHelper.sp(context, 15),
                              fontWeight: FontWeight.w600,
                              color: const Color(0xFF333333),
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          Text(
                            'Kontak yang sering kamu transfer akan muncul di sini',
                            style: GoogleFonts.roboto(
                              fontSize: ResponsiveHelper.sp(context, 12),
                              color: const Color(0xFF666666),
                            ),
                            textAlign: TextAlign.center,
                          ),
                        ],
                      ),
                    )
                  else
                    SingleChildScrollView(
                      scrollDirection: Axis.horizontal,
                      child: Row(
                        children: _freqRecipients.take(5).map((r) {
                          return Padding(
                            padding: EdgeInsets.only(right: ResponsiveHelper.wp(context, 4.3)),
                            child: GestureDetector(
                              onTap: () => Navigator.of(context).push(
                                MaterialPageRoute(
                                  builder: (_) => TransferToFriendPage(
                                    userId: Get.find<CUser>().user.id?.toString() ?? '',
                                    phone: r['phone'] ?? '',
                                    recipientName: r['name'],
                                    recipientId: r['id']?.toString(),
                                    recipientFotoUrl: r['foto_url']?.toString(),
                                    isFirstTransfer: false,
                                  ),
                                ),
                              ),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  _buildAvatarWidget(
                                    nama: (r['name'] ?? r['phone'] ?? '').toString(),
                                    fotoUrl: r['foto_url']?.toString(),
                                    backgroundColor: const Color(0xFFFFE4D6),
                                    textColor: const Color(0xFFFF4C00),
                                    radius: ResponsiveHelper.wp(context, 6.4),
                                  ),
                                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                                  SizedBox(
                                    width: ResponsiveHelper.wp(context, 19.2),
                                    child: Text(
                                      r['name'] ?? r['phone'] ?? '',
                                      textAlign: TextAlign.center,
                                      style: GoogleFonts.roboto(
                                        fontSize: ResponsiveHelper.sp(context, 12),
                                        fontWeight: FontWeight.w500,
                                        color: const Color(0xFF333333),
                                      ),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          );
                        }).toList(),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}