import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:tabungan/controller/forgot_pin_controller.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class ForgotPinResetPin extends GetView<ForgotPinController> {
  const ForgotPinResetPin({Key? key}) : super(key: key);

  // Warna orange header app
  static const Color _headerOrange = Color(0xFFFF4C00);

  @override
  Widget build(BuildContext context) {
    final RxBool isPinVisible = false.obs;
    final RxBool isConfirmPinVisible = false.obs;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Reset PIN'),
        centerTitle: true,
        elevation: 0,
      ),
      body: Stack(
        children: [
          SingleChildScrollView(
            child: Padding(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 5.3),
                ResponsiveHelper.hp(context, 2.5),
                ResponsiveHelper.wp(context, 5.3),
                ResponsiveHelper.hp(context, 2.5) +
                    ResponsiveHelper.navigationBarHeight(context),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
              Text(
                'Buat PIN Baru',
                style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                  fontWeight: FontWeight.bold,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
              Text(
                'PIN harus berupa 6 digit angka',
                style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                  color: Colors.grey[600],
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 3.75)),
              Obx(
                () => TextField(
                  onChanged: (value) => controller.pinBaru.value = value,
                  obscureText: !isPinVisible.value,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  decoration: InputDecoration(
                    labelText: 'PIN Baru',
                    labelStyle: const TextStyle(color: Colors.grey),
                    floatingLabelStyle: const TextStyle(color: _headerOrange),
                    prefixIcon: const Icon(Icons.lock),
                    suffixIcon: IconButton(
                      icon: Icon(
                        isPinVisible.value ? Icons.visibility : Icons.visibility_off,
                      ),
                      onPressed: () {
                        isPinVisible.value = !isPinVisible.value;
                      },
                    ),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(8),
                      borderSide: BorderSide(color: Colors.grey[300]!),
                    ),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(8),
                      borderSide: const BorderSide(color: _headerOrange, width: 2),
                    ),
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
              Obx(
                () => TextField(
                  onChanged: (value) => controller.pinKonfirmasi.value = value,
                  obscureText: !isConfirmPinVisible.value,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  decoration: InputDecoration(
                    labelText: 'Konfirmasi PIN',
                    labelStyle: const TextStyle(color: Colors.grey),
                    floatingLabelStyle: const TextStyle(color: _headerOrange),
                    prefixIcon: const Icon(Icons.lock),
                    suffixIcon: IconButton(
                      icon: Icon(
                        isConfirmPinVisible.value ? Icons.visibility : Icons.visibility_off,
                      ),
                      onPressed: () {
                        isConfirmPinVisible.value = !isConfirmPinVisible.value;
                      },
                    ),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(8),
                      borderSide: BorderSide(color: Colors.grey[300]!),
                    ),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(8),
                      borderSide: const BorderSide(color: _headerOrange, width: 2),
                    ),
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 3.75)),
              SizedBox(
                width: double.infinity,
                child: Obx(
                  () => ElevatedButton(
                    onPressed: controller.isLoadingResetPin.value ? null : () => controller.resetPin(),
                    style: ElevatedButton.styleFrom(
                      padding: EdgeInsets.symmetric(
                        vertical: ResponsiveHelper.hp(context, 1.5),
                      ),
                      backgroundColor: _headerOrange,
                      disabledBackgroundColor: Colors.grey[300],
                    ),
                    child: controller.isLoadingResetPin.value
                        ? const SizedBox(
                            height: 20,
                            width: 20,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                            ),
                          )
                        : Text(
                            'Reset PIN',
                            style: TextStyle(
                              color: Colors.white,
                          fontSize: ResponsiveHelper.sp(context, 16),
                              fontWeight: FontWeight.bold,
                            ),
                          ),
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
