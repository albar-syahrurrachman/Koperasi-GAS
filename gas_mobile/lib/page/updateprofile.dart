import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:tabungan/src/file_io.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/utils/custom_toast.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/model/user.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:tabungan/helper/responsive_helper.dart';

const _orange    = Color(0xFFFF5C00);
const _orangeBg  = Color(0xFFFFF4EE);
const _textPri   = Color(0xFF1A1A1A);
const _textSec   = Color(0xFF6B7280);
const _textMuted = Color(0xFFB0B8C1);
const _divider   = Color(0xFFF0F2F5);
const _pageBg    = Color(0xFFFFFFFF);
const _inputBg   = Color(0xFFF8F9FA);

TextStyle _ts(BuildContext context, double size, FontWeight w, Color c, {double? height, double? ls}) =>
  GoogleFonts.dmSans(fontSize: ResponsiveHelper.sp(context, size), fontWeight: w, color: c, height: height, letterSpacing: ls);

class EditProfilePage extends StatefulWidget {
  const EditProfilePage({super.key});

  @override
  State<EditProfilePage> createState() => _EditProfilePageState();
}

class _EditProfilePageState extends State<EditProfilePage> {
  final _formKey = GlobalKey<FormState>();
  final _namaController       = TextEditingController();
  final _noHpController       = TextEditingController();
  final _alamatController     = TextEditingController();
  final _tanggalLahirController = TextEditingController();

  bool _loading = true;
  bool _saving  = false;
  User? _user;
  File? _imageFile;

  static const int _maxPhotoSizeBytes = 10 * 1024 * 1024;

  // ── Image ────────────────────────────────────────────────────────────────────

  Future<void> _pickImage() async {
    final picker = ImagePicker();
    final picked = await picker.pickImage(source: ImageSource.gallery);
    if (picked == null) return;
    final file = File(picked.path);
    if (await file.length() > _maxPhotoSizeBytes) {
      if (mounted) CustomToast.error(context, 'Ukuran foto maksimal 10MB.');
      return;
    }
    setState(() => _imageFile = file);
  }

  Future<void> _uploadPhoto() async {
    if (_imageFile == null || _user == null) return;
    final url = await EventDB.uploadFotoProfil(_user!.id ?? '', _imageFile!, showToast: false);
    if (url == null) throw Exception('Gagal mengunggah foto');
    try {
      final fresh = await EventDB.getProfilLengkap(_user!.id ?? '');
      if (fresh != null) {
        _user = fresh;
        await EventPref.saveUser(fresh);
        try { Get.find<CUser>().setUser(fresh); } catch (_) {}
      }
    } catch (_) {}
  }

  // ── Date ─────────────────────────────────────────────────────────────────────

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: DateTime(2000),
      firstDate: DateTime(1950),
      lastDate: DateTime(now.year, now.month, now.day),
      helpText: 'Pilih Tanggal Lahir',
      cancelText: 'Batal',
      confirmText: 'Pilih',
      builder: (ctx, child) => Theme(
        data: Theme.of(ctx).copyWith(
          colorScheme: const ColorScheme.light(primary: _orange),
        ),
        child: child!,
      ),
    );
    if (picked != null) {
      setState(() {
        _tanggalLahirController.text =
            DateFormat('d MMMM yyyy', 'id').format(picked);
      });
    }
  }

  // ── Init ─────────────────────────────────────────────────────────────────────

  @override
  void initState() {
    super.initState();
    _loadUser();
  }

  Future<void> _loadUser() async {
    final user = await EventPref.getUser();
    if (user != null) {
      String tgl = user.tanggal_lahir ?? '';
      if (tgl.isNotEmpty) {
        try { tgl = DateFormat('d MMMM yyyy', 'id').format(DateTime.parse(tgl)); }
        catch (_) {}
      }
      setState(() {
        _user = user;
        _namaController.text   = user.nama ?? user.nama_lengkap ?? '';
        _noHpController.text   = user.no_hp ?? '';
        _alamatController.text = user.alamat ?? '';
        _tanggalLahirController.text = tgl;
        _loading = false;
      });
      _refreshFromServer(user.id ?? '');
    } else {
      setState(() => _loading = false);
    }
  }

  Future<void> _refreshFromServer(String id) async {
    if (id.isEmpty) return;
    try {
      final fresh = await EventDB.getProfilLengkap(id);
      if (fresh != null && mounted) {
        await EventPref.saveUser(fresh);
        try { Get.find<CUser>().setUser(fresh); } catch (_) {}
        setState(() => _user = fresh);
      }
    } catch (_) {}
  }

  // ── Save ─────────────────────────────────────────────────────────────────────

  Future<void> _simpan() async {
    if (!_formKey.currentState!.validate()) return;
    if (_user == null) { CustomToast.error(context, 'User tidak ditemukan'); return; }

    setState(() => _saving = true);
    try {
      if (_imageFile != null) await _uploadPhoto();

      String tglDB = _tanggalLahirController.text.trim();
      try {
        tglDB = DateFormat('yyyy-MM-dd')
            .format(DateFormat('d MMMM yyyy', 'id').parse(tglDB));
      } catch (_) {}

      final ok = await EventDB.updateBiodata(
        _user!.id ?? '', '',
        _namaController.text.trim(), '',
        tglDB, '',
        _alamatController.text.trim(),
        _noHpController.text.trim(),
        '', '', '', '', '', '', '',
        showToast: false,
      );

      if (!ok) {
        if (mounted) CustomToast.error(context, 'Gagal memperbarui data profil');
        return;
      }

      final updated = await EventDB.getProfilLengkap(_user!.id ?? '');
      if (updated != null) {
        await EventPref.saveUser(updated);
        try { Get.find<CUser>().setUser(updated); } catch (_) {}
        setState(() => _user = updated);
      }

      if (mounted) CustomToast.success(context, 'Profil berhasil diperbarui');
      await Future.delayed(const Duration(milliseconds: 500));
      if (mounted) Navigator.of(context).pop();
    } catch (_) {
      if (mounted) CustomToast.error(context, 'Gagal memperbarui profil');
    } finally {
      setState(() => _saving = false);
    }
  }

  // ── Build ─────────────────────────────────────────────────────────────────────

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _pageBg,
      appBar: OrangeHeader(title: 'Edit Profil'),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: _orange))
          : Form(
              key: _formKey,
              child: Column(
                children: [
                  Expanded(
                    child: ListView(
                      padding: EdgeInsets.only(
                        bottom: ResponsiveHelper.navigationBarHeight(context),
                      ),
                      children: [

                        // ── Avatar section ────────────────────────────────
                        Container(
                          color: _pageBg,
                            padding: EdgeInsets.symmetric(
                              vertical: ResponsiveHelper.hp(context, 3.5)),
                          child: Center(
                            child: GestureDetector(
                              onTap: _pickImage,
                              child: Column(
                                children: [
                                  Stack(
                                    children: [
                                      Container(
                                        width: ResponsiveHelper.wp(context, 21.3),
                                        height: ResponsiveHelper.hp(context, 10.0),
                                        decoration: const BoxDecoration(
                                          shape: BoxShape.circle,
                                          color: _orangeBg,
                                        ),
                                        clipBehavior: Clip.antiAlias,
                                        child: _buildAvatarContent(context),
                                      ),
                                      Positioned(
                                        bottom: ResponsiveHelper.hp(context, 0.25),
                                        right: ResponsiveHelper.wp(context, 0.5),
                                        child: Container(
                                          width: ResponsiveHelper.wp(context, 5.9),
                                          height: ResponsiveHelper.hp(context, 2.75),
                                          decoration: BoxDecoration(
                                            color: _orange,
                                            shape: BoxShape.circle,
                                            border: Border.all(color: Colors.white, width: 2),
                                          ),
                                            child: Icon(Icons.camera_alt,
                                              size: ResponsiveHelper.sp(context, 10),
                                              color: Colors.white),
                                        ),
                                      ),
                                    ],
                                  ),
                                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                                  Text('Ganti foto', style: _ts(context, 12, FontWeight.w500, _orange)),
                                ],
                              ),
                            ),
                          ),
                        ),

                        // ── Divider ───────────────────────────────────────
                        const Divider(height: 1, color: _divider),

                        // ── Fields ────────────────────────────────────────
                        _flatField(
                          context: context,
                          label: 'Nama Lengkap',
                          controller: _namaController,
                          icon: Icons.person_outline_rounded,
                          hint: '-',
                          readOnly: true,
                          locked: true,
                        ),
                        const Divider(height: 1, color: _divider),

                        _flatField(
                          context: context,
                          label: 'Nomor HP',
                          controller: _noHpController,
                          icon: Icons.phone_outlined,
                          hint: '08xxxxxxxxxx',
                          keyboard: TextInputType.phone,
                          validator: (v) => v!.isEmpty ? 'Nomor HP tidak boleh kosong' : null,
                        ),
                        const Divider(height: 1, color: _divider),

                        _flatField(
                          context: context,
                          label: 'Alamat Domisili',
                          controller: _alamatController,
                          icon: Icons.location_on_outlined,
                          hint: 'Masukkan alamat domisili',
                          maxLines: 3,
                          validator: (v) => v!.isEmpty ? 'Alamat tidak boleh kosong' : null,
                        ),
                        const Divider(height: 1, color: _divider),

                        _flatField(
                          context: context,
                          label: 'Tanggal Lahir',
                          controller: _tanggalLahirController,
                          icon: Icons.cake_outlined,
                          hint: '-',
                          readOnly: true,
                          locked: true,
                        ),
                        const Divider(height: 1, color: _divider),

                        // ── Info locked fields ────────────────────────────
                        Padding(
                          padding: EdgeInsets.fromLTRB(
                            ResponsiveHelper.wp(context, 5.3),
                            0,
                            ResponsiveHelper.wp(context, 5.3),
                            ResponsiveHelper.hp(context, 2.0),
                          ),
                          child: Row(
                            children: [
                                Icon(Icons.info_outline_rounded,
                                  size: ResponsiveHelper.sp(context, 13), color: _textMuted),
                                SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                              Expanded(
                                child: Text(
                                  'Nama lengkap dan tanggal lahir tidak dapat diubah karena harus sesuai dengan data KTP.',
                                  style: _ts(context, 11, FontWeight.w400, _textMuted, height: 1.5),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),

                  // ── Tombol Simpan (sticky di bawah) ──────────────────────
                  Container(
                    color: _pageBg,
                    padding: EdgeInsets.fromLTRB(
                        ResponsiveHelper.wp(context, 4.3),
                        ResponsiveHelper.hp(context, 1.5),
                        ResponsiveHelper.wp(context, 4.3),
                        ResponsiveHelper.hp(context, 3.5) +
                          MediaQuery.of(context).viewPadding.bottom,
                    ),
                    child: SizedBox(
                      height: ResponsiveHelper.hp(context, 6.5),
                      width: double.infinity,
                      child: ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _orange,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14)),
                        ),
                        onPressed: _saving ? null : _simpan,
                        child: _saving
                            ? const SizedBox(
                                width: 20, height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation(Colors.white),
                                ),
                              )
                            : Text('Simpan Perubahan',
                                style: _ts(context, 15, FontWeight.w700, Colors.white)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
    );
  }

  // ── Helpers ───────────────────────────────────────────────────────────────────

  Widget _buildAvatarContent(BuildContext context) {
    if (_imageFile != null) {
      return Image.file(_imageFile!, fit: BoxFit.cover);
    }
    if (_user?.foto != null && _user!.foto!.isNotEmpty) {
      String url = _user!.foto!.startsWith('http')
          ? _user!.foto!
          : 'https://koperasi.coglinetech.com/gas_storage/foto_profil/${_user!.id}/${_user!.foto!}';
      final ts = _user!.fotoUpdatedAt ??
          (DateTime.now().millisecondsSinceEpoch ~/ 1000);
      url = url.contains('?') ? '$url&t=$ts' : '$url?t=$ts';
      return Image.network(
        url, key: ValueKey(url), fit: BoxFit.cover, gaplessPlayback: true,
        errorBuilder: (_, __, ___) => _avatarPlaceholder(context),
      );
    }
    return _avatarPlaceholder(context);
  }

  Widget _avatarPlaceholder(BuildContext context) {
    return Container(
      color: _orangeBg,
      alignment: Alignment.center,
        child: Icon(Icons.person_outline_rounded,
          size: ResponsiveHelper.sp(context, 34), color: _orange),
    );
  }

  /// Field gaya flat — label di atas, tidak ada border/card
  Widget _flatField({
    required BuildContext context,
    required String label,
    required TextEditingController controller,
    required IconData icon,
    required String hint,
    String? Function(String?)? validator,
    TextInputType? keyboard,
    int maxLines = 1,
    bool readOnly = false,
    bool locked = false,
    Widget? suffix,
  }) {
    final Color iconColor = locked ? _textMuted : _orange;
    final Color textColor = locked ? _textMuted : _textPri;

    return Padding(
      padding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 5.3),
        vertical: ResponsiveHelper.hp(context, 1.75),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(label, style: _ts(context, 11, FontWeight.w600, _textMuted, ls: 0.4)),
              if (locked) ...[
                SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                Icon(Icons.lock_outline_rounded,
                    size: ResponsiveHelper.sp(context, 11), color: _textMuted),
              ],
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              SizedBox(
                height: ResponsiveHelper.hp(context, 3.0),
                child: Icon(icon,
                    size: ResponsiveHelper.sp(context, 18), color: iconColor),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
              Expanded(
                child: TextFormField(
                  controller: controller,
                  readOnly: readOnly,
                  maxLines: maxLines,
                  keyboardType: keyboard,
                  style: _ts(context, 15, locked ? FontWeight.w400 : FontWeight.w500, textColor),
                  validator: validator,
                  decoration: InputDecoration(
                    hintText: hint,
                    hintStyle: _ts(context, 14, FontWeight.w400, _textMuted),
                    border: InputBorder.none,
                    isDense: true,
                    contentPadding: EdgeInsets.zero,
                    suffixIcon: suffix,
                    errorStyle: _ts(context, 11, FontWeight.w400, Colors.red),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}