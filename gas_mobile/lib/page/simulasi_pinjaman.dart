import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class SimulasiPinjamanDialog extends StatefulWidget {
  const SimulasiPinjamanDialog({super.key});

  @override
  State<SimulasiPinjamanDialog> createState() => _SimulasiPinjamanDialogState();
}

class _SimulasiPinjamanDialogState extends State<SimulasiPinjamanDialog> {
  static const int _minAmount = 500000;
  static const int _maxAmount = 100000000;

  int _selectedAmount = 500000;
  int _selectedTenor = 12;
  late final TextEditingController _amountController;
  late final FocusNode _amountFocusNode;
  // Syariah flat rule: equal monthly installments using floor division, no interest, remainder ignored

  @override
  void initState() {
    super.initState();
    _amountController = TextEditingController(
      text: _formatAmount(_selectedAmount),
    );
    _amountFocusNode = FocusNode();
    _amountFocusNode.addListener(() {
      if (!_amountFocusNode.hasFocus) {
        _syncAmountText();
      }
    });
  }

  @override
  void dispose() {
    _amountController.dispose();
    _amountFocusNode.dispose();
    super.dispose();
  }

  String get _monthlyPayment {
    final int n = _selectedTenor;
    final int amount = _selectedAmount;
    // floor division to compute flat monthly installment
    final int base = (n > 0) ? (amount ~/ n) : 0;
    final monthlyInt = base;
    return NumberFormat.currency(
      locale: 'id_ID',
      symbol: 'Rp ',
      decimalDigits: 0,
    ).format(monthlyInt);
  }

  String get _totalPayment {
    final int n = _selectedTenor;
    final int amount = _selectedAmount;
    final int base = (n > 0) ? (amount ~/ n) : 0;
    final int total =
        base *
        n; // total payable = cicilan_per_bulan * tenor (remainder ignored)
    return NumberFormat.currency(
      locale: 'id_ID',
      symbol: 'Rp ',
      decimalDigits: 0,
    ).format(total);
  }

  int _clampAmount(int value) {
    if (value < _minAmount) return _minAmount;
    if (value > _maxAmount) return _maxAmount;
    return value;
  }

  void _syncAmountText() {
    final formatted = _formatAmount(_selectedAmount);
    if (_amountController.text == formatted) return;
    _amountController.value = TextEditingValue(
      text: formatted,
      selection: TextSelection.collapsed(offset: formatted.length),
    );
  }

  void _onAmountInputChanged(String value) {
    final digits = value.replaceAll('.', '').trim();
    final parsed = int.tryParse(digits);
    if (parsed == null) return;

    if (parsed < _minAmount) {
      return;
    }

    final bounded = _clampAmount(parsed);
    if (bounded != _selectedAmount) {
      setState(() {
        _selectedAmount = bounded;
      });
    }

    if (bounded != parsed) {
      _syncAmountText();
    }
  }

  String _formatAmount(int value) {
    return value.toString().replaceAllMapped(
      RegExp(r'(\d)(?=(\d{3})+(?!\d))'),
      (Match m) => '${m[1]}.',
    );
  }

  @override
  Widget build(BuildContext context) {
    return Dialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      insetPadding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 4.3),
        vertical: ResponsiveHelper.hp(context, 3.0) +
        ResponsiveHelper.navigationBarHeight(context),
      ),
      child: SingleChildScrollView(
        child: Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Header with close button
              Padding(
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'Simulasi Pinjaman',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 18),
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    GestureDetector(
                      onTap: () => Navigator.pop(context),
                      child: const Icon(Icons.close),
                    ),
                  ],
                ),
              ),
              const Divider(height: 1),

              // Content
              Padding(
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Amount display
                    Text(
                      'Pilih Jumlah Pinjaman',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 14),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                    Align(
                      alignment: Alignment.centerLeft,
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            'Rp ',
                            style: GoogleFonts.roboto(
                              fontSize: ResponsiveHelper.sp(context, 24),
                              fontWeight: FontWeight.w700,
                              color: const Color(0xFFFF5F0A),
                            ),
                          ),
                          ConstrainedBox(
                            constraints: BoxConstraints(
                              minWidth: ResponsiveHelper.wp(context, 32.0),
                              maxWidth: ResponsiveHelper.wp(context, 61.3),
                            ),
                            child: IntrinsicWidth(
                              child: TextField(
                                controller: _amountController,
                                focusNode: _amountFocusNode,
                                keyboardType: TextInputType.number,
                                textInputAction: TextInputAction.done,
                                inputFormatters: [
                                  FilteringTextInputFormatter.digitsOnly,
                                  _ThousandsSeparatorFormatter(),
                                ],
                                onChanged: _onAmountInputChanged,
                                onEditingComplete: () {
                                  _syncAmountText();
                                  FocusScope.of(context).unfocus();
                                },
                                style: GoogleFonts.roboto(
                                  fontSize: ResponsiveHelper.sp(context, 40),
                                  fontWeight: FontWeight.w700,
                                  color: const Color(0xFFFF5F0A),
                                  height: 1,
                                ),
                                decoration: const InputDecoration(
                                  border: InputBorder.none,
                                  isDense: true,
                                  contentPadding: EdgeInsets.zero,
                                ),
                              ),
                            ),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                          GestureDetector(
                            onTap: () {
                              _amountFocusNode.requestFocus();
                              _amountController.selection = TextSelection(
                                baseOffset: 0,
                                extentOffset: _amountController.text.length,
                              );
                            },
                            child: Padding(
                              padding: EdgeInsets.only(
                                bottom: ResponsiveHelper.hp(context, 0.5),
                              ),
                              child: Icon(
                                Icons.open_in_new,
                                size: ResponsiveHelper.sp(context, 18),
                                color: Colors.grey,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                    Row(
                      children: [
                        Expanded(
                          child: Slider(
                            value: _selectedAmount.toDouble(),
                            min: _minAmount.toDouble(),
                            max: _maxAmount.toDouble(),
                            activeColor: const Color(0xFFFF5F0A),
                            onChanged: (value) {
                              setState(
                                () => _selectedAmount = _clampAmount(
                                  value.toInt(),
                                ),
                              );
                              _syncAmountText();
                            },
                          ),
                        ),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                    Text(
                      'Bisa digeser atau diubah manual lewat ikon di samping nominal',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        color: Colors.grey,
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          '500.000',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey,
                          ),
                        ),
                        Text(
                          '100.000.000',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 12),
                            color: Colors.grey,
                          ),
                        ),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
                    Text(
                      'Pilih Tenor',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 14),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
                    Wrap(
                      spacing: ResponsiveHelper.wp(context, 2.1),
                      runSpacing: ResponsiveHelper.hp(context, 1.0),
                      children: [2, 3, 6, 9, 12].map((tenor) {
                        final bool isSelected = _selectedTenor == tenor;
                        return GestureDetector(
                          onTap: () => setState(() => _selectedTenor = tenor),
                          child: Container(
                            padding: EdgeInsets.symmetric(
                              horizontal: ResponsiveHelper.wp(context, 3.7),
                              vertical: ResponsiveHelper.hp(context, 1.0),
                            ),
                            decoration: BoxDecoration(
                              color: isSelected
                                  ? const Color(0xFFFF5F0A)
                                  : Colors.white,
                              borderRadius: BorderRadius.circular(6),
                              border: Border.all(
                                color: isSelected
                                    ? const Color(0xFFFF5F0A)
                                    : Colors.grey.shade300,
                              ),
                            ),
                            child: Text(
                              '$tenor bulan',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                fontWeight: FontWeight.w600,
                                color: isSelected ? Colors.white : Colors.black,
                              ),
                            ),
                          ),
                        );
                      }).toList(),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 3.0)),

                    // Monthly payment display
                    Container(
                      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
                      decoration: BoxDecoration(
                        color: Colors.grey[50],
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: Colors.grey[300]!),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Pembayaran Bulanan',
                                  style: GoogleFonts.roboto(
                                    fontSize: ResponsiveHelper.sp(context, 12),
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                                Text(
                                  'Syariah: cicilan sama setiap bulan, tanpa bungan, sisa (jika ada) diabaikan',
                                  style: GoogleFonts.roboto(
                                    fontSize: ResponsiveHelper.sp(context, 11),
                                    color: Colors.grey,
                                  ),
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ],
                            ),
                          ),
                          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                          Expanded(
                            child: Align(
                              alignment: Alignment.centerRight,
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  Text(
                                    _monthlyPayment,
                                    style: GoogleFonts.roboto(
                                      fontSize: ResponsiveHelper.sp(context, 16),
                                      fontWeight: FontWeight.w700,
                                      color: const Color(0xFFFF5F0A),
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                  SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                                  Text(
                                    'Total: $_totalPayment',
                                    style: GoogleFonts.roboto(
                                      fontSize: ResponsiveHelper.sp(context, 12),
                                      color: Colors.grey,
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ThousandsSeparatorFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    if (newValue.text.isEmpty) {
      return newValue;
    }

    final digitsOnly = newValue.text.replaceAll('.', '');

    final result = StringBuffer();
    for (int i = 0; i < digitsOnly.length; i++) {
      if (i > 0 && (digitsOnly.length - i) % 3 == 0) {
        result.write('.');
      }
      result.write(digitsOnly[i]);
    }

    final formatted = result.toString();
    return TextEditingValue(
      text: formatted,
      selection: TextSelection.collapsed(offset: formatted.length),
    );
  }
}
