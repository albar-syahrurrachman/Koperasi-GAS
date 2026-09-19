import 'package:get/get.dart';
import 'package:tabungan/model/user.dart';

class CUser extends GetxController {
  final Rx<User> _user = User().obs;

  final RxDouble saldoSukarela = 0.0.obs;
  final RxDouble saldoDividen = 0.0.obs;
  final RxDouble saldoSHU = 0.0.obs;

  User get user => _user.value;

  double get saldoDashboard =>
      saldoSukarela.value + saldoDividen.value + saldoSHU.value;

  void setUser(User dataUser) {
    _user.value = dataUser;
    update();
  }

  void setSaldoSukarela(double saldo) {
    saldoSukarela.value = saldo;
  }

  void setSaldoDividen(double saldo) {
    saldoDividen.value = saldo;
  }

  void setSaldoSHU(double saldo) {
    saldoSHU.value = saldo;
  }
}