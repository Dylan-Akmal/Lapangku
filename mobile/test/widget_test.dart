import 'package:flutter_test/flutter_test.dart';
import 'package:lapangku_mobile/utils/format.dart';

void main() {
  test('rupiah ditulis tanpa desimal', () {
    expect(formatRupiah(150000), contains('150.000'));
    expect(formatRupiah(0), contains('0'));
  });

  test('nilai null dianggap nol', () {
    expect(formatRupiah(null), contains('0'));
  });
}