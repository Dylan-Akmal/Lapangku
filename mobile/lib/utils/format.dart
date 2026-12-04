import 'package:intl/intl.dart';

final _rupiah = NumberFormat.currency(
  locale: 'id_ID',
  symbol: 'Rp ',
  decimalDigits: 0,
);

String formatRupiah(num? value) => _rupiah.format(value ?? 0);

/// Ubah "2026-12-10" menjadi "10 Desember 2026".
String formatTanggal(String isoDate) {
  try {
    return DateFormat('d MMMM yyyy', 'id_ID').format(DateTime.parse(isoDate));
  } catch (_) {
    return isoDate;
  }
}