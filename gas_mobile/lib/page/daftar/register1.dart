// ignore_for_file: library_private_types_in_public_api
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/daftar/register2.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/utils/custom_toast.dart';

class DateInputFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    String digits = newValue.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.length > 8) digits = digits.substring(0, 8);
    String formatted = '';
    if (digits.isEmpty) {
      formatted = '';
    } else if (digits.length <= 2) {
      formatted = digits;
      if (digits.length == 2) formatted += '/';
    } else if (digits.length <= 4) {
      formatted = digits.substring(0, 2) + '/' + digits.substring(2);
      if (digits.length == 4) formatted += '/';
    } else {
      final day = digits.substring(0, 2);
      final month = digits.substring(2, 4);
      final year = digits.substring(4);
      formatted = '$day/$month/$year';
    }
    return TextEditingValue(
      text: formatted,
      selection: TextSelection.collapsed(offset: formatted.length),
    );
  }
}

String convertToYMD(String input) {
  try {
    final parts = input.split('/');
    final day = parts[0].padLeft(2, '0');
    final month = parts[1].padLeft(2, '0');
    final year = parts[2];
    return "$year-$month-$day";
  } catch (e) {
    return "";
  }
}

class Register1Page extends StatefulWidget {
  final Map<String, dynamic>? prefillData;
  final bool isResubmit;

  const Register1Page({
    Key? key,
    this.prefillData,
    this.isResubmit = false,
  }) : super(key: key);

  @override
  _Register1PageState createState() => _Register1PageState();
}

class _Register1PageState extends State<Register1Page> {
  final Color primaryOrange = const Color(0xFFFF4D00);

  final _formKey = GlobalKey<FormState>();
  final TextEditingController _phoneCtrl = TextEditingController();
  final TextEditingController _passCtrl = TextEditingController();
  final TextEditingController _confirmPassCtrl = TextEditingController();
  final TextEditingController _nameCtrl = TextEditingController();
  final TextEditingController _addressCtrl = TextEditingController();
  final TextEditingController _birthDateCtrl = TextEditingController();

  bool _obscurePass = true;
  bool _obscureConfirm = true;
  bool _agreeTerms = false;
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();

    // Prefill data kalau dari notif akun ditolak
    if (widget.prefillData != null) {
      final d = widget.prefillData!;
      _phoneCtrl.text = d['no_hp']?.toString() ?? '';
      _nameCtrl.text = d['nama_lengkap']?.toString() ?? '';
      _addressCtrl.text = d['alamat_domisili']?.toString() ?? '';

      // Convert tanggal dari YYYY-MM-DD ke DD/MM/YYYY
      final tgl = d['tanggal_lahir']?.toString() ?? '';
      if (tgl.isNotEmpty && tgl.contains('-')) {
        final parts = tgl.split('-');
        if (parts.length == 3) {
          _birthDateCtrl.text = '${parts[2]}/${parts[1]}/${parts[0]}';
        }
      }
    }
  }

  InputDecoration _inputDecoration(BuildContext context, String label, IconData icon) {
    return InputDecoration(
      labelText: label,
      labelStyle: GoogleFonts.kanit(color: primaryOrange),
      prefixIcon: Icon(icon, color: primaryOrange),
      contentPadding: EdgeInsets.symmetric(
        vertical: ResponsiveHelper.hp(context, 1.75),
        horizontal: ResponsiveHelper.wp(context, 3.2),
      ),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: BorderSide(color: primaryOrange),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: BorderSide(color: primaryOrange),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: BorderSide(color: primaryOrange, width: 1.5),
      ),
    );
  }

  Future<void> _pickDate() async {
    FocusScope.of(context).unfocus();
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: DateTime(now.year - 20),
      firstDate: DateTime(1900),
      lastDate: now,
    );
    if (picked != null) {
      _birthDateCtrl.text = DateFormat('dd/MM/yyyy').format(picked);
      setState(() {});
    }
  }

  Future<void> _submitRegisterTahap1() async {
    if (!_formKey.currentState!.validate()) return;

    if (!_agreeTerms) {
      CustomToast.error(
        context,
        'Harap centang "Saya setuju dengan ketentuan Koperasi GAS"',
      );
      return;
    }

    final phone = _phoneCtrl.text.trim();
    final password = _passCtrl.text;
    final name = _nameCtrl.text.trim();
    final address = _addressCtrl.text.trim();
    final birthInput = _birthDateCtrl.text.trim();

    if (phone.isEmpty || password.isEmpty || name.isEmpty || address.isEmpty || birthInput.isEmpty) {
      CustomToast.error(context, 'Semua field wajib diisi');
      return;
    }

    setState(() => _isLoading = true);

    final tanggalLahirForBackend = convertToYMD(_birthDateCtrl.text.trim());
    if (tanggalLahirForBackend.isEmpty) {
      setState(() => _isLoading = false);
      CustomToast.error(context, 'Format tanggal tidak valid. Gunakan dd/MM/yyyy.');
      return;
    }

    final Map<String, dynamic> reg1Data = {
      'no_hp': phone,
      'kata_sandi': password,
      'nama_lengkap': name,
      'alamat_domisili': address,
      'tanggal_lahir': tanggalLahirForBackend,
      'setuju_syarat': _agreeTerms ? '1' : '0',
    };

    if (widget.prefillData != null) {
      final existing = widget.prefillData!;
      if (existing['id_pengguna'] != null) {
        reg1Data['id_pengguna'] = existing['id_pengguna'].toString();
      }
      if (existing['pengguna_id'] != null) {
        reg1Data['pengguna_id'] = existing['pengguna_id'].toString();
      }
    }

    try {
      if (mounted) {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (context) => Register2Page(
              reg1Data: reg1Data,
              isResubmit: widget.isResubmit,
            ),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _onNext() {
    _submitRegisterTahap1();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: OrangeHeader(title: "Daftar"),
      resizeToAvoidBottomInset: true,
      body: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 6.4),
          ResponsiveHelper.hp(context, 2.5),
          ResponsiveHelper.wp(context, 6.4),
          ResponsiveHelper.hp(context, 2.5) + ResponsiveHelper.navigationBarHeight(context),
        ),
        child: Form(
          key: _formKey,
          child: Column(
            children: [
              // Banner info kalau resubmit
              if (widget.isResubmit) ...[
                Container(
                  width: double.infinity,
                  padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
                  margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 2.0)),
                  decoration: BoxDecoration(
                    color: Colors.orange.shade50,
                    border: Border.all(color: Colors.orange),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    '⚠️ Akun Anda ditolak. Silakan perbaiki data yang salah lalu klik Simpan Perubahan.',
                    style: GoogleFonts.kanit(
                      color: Colors.orange.shade800,
                      fontSize: ResponsiveHelper.sp(context, 13),
                    ),
                  ),
                ),
              ],

              Text(
                widget.isResubmit ? 'Perbaiki Data Akun' : 'Lengkapi Data Akun',
                style: GoogleFonts.poppins(
                  color: primaryOrange,
                  fontWeight: FontWeight.w600,
                  fontSize: ResponsiveHelper.sp(context, 20),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

              // NOMOR HP
              TextFormField(
                controller: _phoneCtrl,
                keyboardType: TextInputType.phone,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                decoration: _inputDecoration(context, 'Nomor HP', Icons.phone_android),
                // Kalau resubmit, no HP tidak bisa diubah
                readOnly: widget.isResubmit,
                validator: (v) {
                  if (v == null || v.isEmpty) return 'Nomor HP wajib diisi';
                  if (v.length < 9) return 'Minimal 9 digit';
                  return null;
                },
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              // PASSWORD
              TextFormField(
                controller: _passCtrl,
                obscureText: _obscurePass,
                decoration: _inputDecoration(context, 'Kata Sandi', Icons.lock_outline).copyWith(
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscurePass ? Icons.visibility_off : Icons.visibility,
                      color: primaryOrange,
                    ),
                    onPressed: () => setState(() => _obscurePass = !_obscurePass),
                  ),
                ),
                validator: (v) {
                  if (v == null || v.isEmpty) return 'Kata Sandi wajib diisi';
                  if (v.length < 6) return 'Minimal 6 karakter';
                  return null;
                },
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              // KONFIRMASI PASSWORD
              TextFormField(
                controller: _confirmPassCtrl,
                obscureText: _obscureConfirm,
                decoration: _inputDecoration(context, 'Konfirmasi Kata Sandi', Icons.lock).copyWith(
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscureConfirm ? Icons.visibility_off : Icons.visibility,
                      color: primaryOrange,
                    ),
                    onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
                  ),
                ),
                validator: (v) {
                  if (v == null || v.isEmpty) return 'Konfirmasi wajib diisi';
                  if (v != _passCtrl.text) return 'Kata Sandi tidak cocok';
                  return null;
                },
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              // NAMA LENGKAP
              TextFormField(
                controller: _nameCtrl,
                inputFormatters: [
                  FilteringTextInputFormatter.allow(RegExp(r'[a-zA-Z\s]')),
                ],
                decoration: _inputDecoration(context, 'Nama Lengkap', Icons.person),
                validator: (v) => (v == null || v.isEmpty) ? 'Nama wajib diisi' : null,
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              // ALAMAT
              TextFormField(
                controller: _addressCtrl,
                maxLines: 3,
                decoration: _inputDecoration(context, 'Alamat Domisili', Icons.home),
                validator: (v) => (v == null || v.isEmpty) ? 'Alamat wajib diisi' : null,
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              // TANGGAL LAHIR
              TextFormField(
                controller: _birthDateCtrl,
                keyboardType: TextInputType.number,
                inputFormatters: [
                  FilteringTextInputFormatter.digitsOnly,
                  DateInputFormatter(),
                ],
                decoration: _inputDecoration(context, 'Tanggal Lahir', Icons.calendar_today).copyWith(
                  suffixIcon: IconButton(
                    icon: Icon(Icons.calendar_today, color: primaryOrange),
                    onPressed: _pickDate,
                  ),
                ),
                validator: (v) {
                  if (v == null || v.isEmpty) return 'Tanggal lahir wajib diisi';
                  if (!RegExp(r'^\d{2}/\d{2}/\d{4}$').hasMatch(v)) {
                    return 'Format tanggal harus dd/MM/yyyy';
                  }
                  return null;
                },
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

              Row(
                children: [
                  Checkbox(
                    activeColor: primaryOrange,
                    value: _agreeTerms,
                    onChanged: (v) => setState(() => _agreeTerms = v ?? false),
                  ),
                  Expanded(
                    child: Text(
                      'Saya setuju dengan ketentuan Koperasi GAS',
                      style: GoogleFonts.kanit(fontSize: ResponsiveHelper.sp(context, 14)),
                    ),
                  ),
                ],
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
              SizedBox(
                width: double.infinity,
                height: ResponsiveHelper.hp(context, 6.0),
                child: ElevatedButton(
                  onPressed: _isLoading ? null : _onNext,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: primaryOrange,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  child: Text(
                    _isLoading ? 'MENGIRIM...' : (widget.isResubmit ? 'SIMPAN PERUBAHAN' : 'LANJUT'),
                    style: GoogleFonts.poppins(
                      color: Colors.white,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}