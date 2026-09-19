import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/dashboard.dart';
import 'package:tabungan/utils/custom_toast.dart';

class WajibGantiPasswordPage extends StatefulWidget {
  final String userId;
  final String currentPassword;
  final String nextPage;
  final bool needsSetPin;

  const WajibGantiPasswordPage({
    super.key,
    required this.userId,
    required this.currentPassword,
    required this.nextPage,
    required this.needsSetPin,
  });

  @override
  State<WajibGantiPasswordPage> createState() => _WajibGantiPasswordPageState();
}

class _WajibGantiPasswordPageState extends State<WajibGantiPasswordPage> {
  final _formKey = GlobalKey<FormState>();
  final _passwordBaruController = TextEditingController();
  final _konfirmasiPasswordController = TextEditingController();
  bool _isObscure = true;
  bool _isLoading = false;

  @override
  void dispose() {
    _passwordBaruController.dispose();
    _konfirmasiPasswordController.dispose();
    super.dispose();
  }

  void _continueAfterPasswordChange() {
    if (widget.needsSetPin || widget.nextPage == 'setpin') {
      Get.offAllNamed('/setpin');
    } else if (widget.nextPage == 'simpanan_pokok') {
      Get.offAllNamed('/simpanan_pokok');
    } else {
      Get.offAll(() => const Dashboard());
    }
  }

  Future<void> _savePassword() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);
    try {
      final ok = await EventDB.changePassword(
        widget.userId,
        widget.currentPassword,
        _passwordBaruController.text.trim(),
        _konfirmasiPasswordController.text.trim(),
        showSuccessToast: false,
      );
      if (!mounted || !ok) return;

      CustomToast.success(context, 'Kata sandi berhasil diubah');
      await Future.delayed(const Duration(milliseconds: 900));
      if (mounted) _continueAfterPasswordChange();
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      child: Scaffold(
        appBar: AppBar(
          automaticallyImplyLeading: false,
          backgroundColor: const Color(0xFFFF5F0A),
          elevation: 0,
          centerTitle: true,
          title: Text(
            'Ganti Password Wajib',
            style: TextStyle(
              color: Colors.white,
              fontSize: ResponsiveHelper.sp(context, 18),
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
        backgroundColor: const Color(0xFFF9F9F9),
        body: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 5.3),
            ResponsiveHelper.hp(context, 2.5),
            ResponsiveHelper.wp(context, 5.3),
            ResponsiveHelper.hp(context, 2.5) +
                ResponsiveHelper.navigationBarHeight(context) +
                MediaQuery.of(context).viewInsets.bottom,
          ),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Buat password baru untuk melanjutkan.'),
                SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                const Text('Password Baru'),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                TextFormField(
                  controller: _passwordBaruController,
                  obscureText: _isObscure,
                  decoration: InputDecoration(
                    hintText: '********',
                    suffixIcon: IconButton(
                      icon: Icon(
                        _isObscure ? Icons.visibility_off : Icons.visibility,
                      ),
                      onPressed: () => setState(() => _isObscure = !_isObscure),
                    ),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  validator: (value) {
                    if (value == null || value.isEmpty)
                      return 'Masukkan password baru';
                    if (value.length < 8) return 'Password minimal 8 karakter';
                    return null;
                  },
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                const Text('Konfirmasi Password Baru'),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                TextFormField(
                  controller: _konfirmasiPasswordController,
                  obscureText: _isObscure,
                  decoration: const InputDecoration(
                    hintText: '********',
                    border: OutlineInputBorder(),
                  ),
                  validator: (value) {
                    if (value == null || value.isEmpty)
                      return 'Konfirmasi password baru';
                    if (value != _passwordBaruController.text)
                      return 'Password tidak cocok';
                    return null;
                  },
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 3.75)),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: _isLoading ? null : _savePassword,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: _isLoading
                          ? const Color(0xFFFF5F0A).withOpacity(0.6)
                          : const Color(0xFFFF5F0A),
                      padding: EdgeInsets.symmetric(
                        vertical: ResponsiveHelper.hp(context, 1.75),
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    child: _isLoading
                        ? const SizedBox(
                            height: 20,
                            width: 20,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              valueColor: AlwaysStoppedAnimation<Color>(
                                Colors.white,
                              ),
                            ),
                          )
                        : Text(
                            'Simpan Password',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 16),
                            ),
                          ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
