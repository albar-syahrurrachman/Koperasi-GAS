import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/utils/custom_toast.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/event/event_pref.dart';

class GantiPwPage extends StatefulWidget {
  const GantiPwPage({super.key});

  @override
  State<GantiPwPage> createState() => _GantiPwPageState();
}

class _GantiPwPageState extends State<GantiPwPage> {
  final _formKey = GlobalKey<FormState>();
  final _passwordLamaController = TextEditingController();
  final _passwordBaruController = TextEditingController();
  final _konfirmasiPasswordController = TextEditingController();

  bool _isObscure = true;
  bool _isLoading = false;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: OrangeHeader(title: "Ganti Kata Sandi"),  // ✅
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
              const Text('Masukkan Kata Sandi Lama'),  // ✅
              SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
              TextFormField(
                controller: _passwordLamaController,
                obscureText: _isObscure,
                decoration: InputDecoration(
                  hintText: '********',
                  suffixIcon: IconButton(
                    icon: Icon(_isObscure ? Icons.visibility_off : Icons.visibility),
                    onPressed: () => setState(() => _isObscure = !_isObscure),
                  ),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
                validator: (value) {
                  if (value == null || value.isEmpty) {
                    return 'Masukkan kata sandi lama kamu';  // ✅
                  }
                  return null;
                },
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
              const Text('Masukkan Kata Sandi Baru'),  // ✅
              SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
              TextFormField(
                controller: _passwordBaruController,
                obscureText: _isObscure,
                decoration: const InputDecoration(
                  hintText: '********',
                  border: OutlineInputBorder(),
                ),
                validator: (value) {
                  if (value == null || value.isEmpty) {
                    return 'Masukkan kata sandi baru';  // ✅
                  }
                  if (value.length < 6) {
                    return 'Kata sandi minimal 6 karakter';  // ✅
                  }
                  return null;
                },
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
              const Text('Konfirmasi Kata Sandi Baru'),  // ✅
              SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
              TextFormField(
                controller: _konfirmasiPasswordController,
                obscureText: _isObscure,
                decoration: const InputDecoration(
                  hintText: '********',
                  border: OutlineInputBorder(),
                ),
                validator: (value) {
                  if (value != _passwordBaruController.text) {
                    return 'Kata sandi tidak cocok';  // ✅
                  }
                  return null;
                },
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 3.75)),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _isLoading
                        ? const Color(0xFFFF5F0A).withOpacity(0.6)
                        : const Color(0xFFFF5F0A),
                    padding: EdgeInsets.symmetric(
                      vertical: ResponsiveHelper.hp(context, 1.75)),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  onPressed: _isLoading
                      ? null
                      : () async {
                          if (_formKey.currentState!.validate()) {
                            setState(() => _isLoading = true);
                            try {
                              final user = await EventPref.getUser();
                              if (user == null || user.id == null) {
                                CustomToast.error(context, 'User tidak ditemukan');
                                return;
                              }
                              final ok = await EventDB.changePassword(
                                user.id!,
                                _passwordLamaController.text.trim(),
                                _passwordBaruController.text.trim(),
                                _konfirmasiPasswordController.text.trim(),
                                showSuccessToast: false,
                              );
                              if (ok) {
                                CustomToast.success(context, 'Kata sandi berhasil diubah');  // ✅
                                await Future.delayed(const Duration(milliseconds: 900));
                                Get.back();
                              }
                            } finally {
                              setState(() => _isLoading = false);
                            }
                          }
                        },
                  child: _isLoading
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                          ),
                        )
                      : Text(
                          'Simpan Kata Sandi Baru',  // ✅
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
    );
  }
}