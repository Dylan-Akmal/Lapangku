import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../models/booking.dart';
import '../utils/format.dart';

class BookingResultScreen extends StatelessWidget {
  const BookingResultScreen({super.key, required this.booking});

  final Booking booking;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final payment = booking.paymentInfo;

    return Scaffold(
      appBar: AppBar(title: const Text('Pesanan dibuat')),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Center(
            child: Column(
              children: [
                const Icon(Icons.check_circle, size: 56, color: Color(0xFF059669)),
                const SizedBox(height: 10),
                Text('Pesanan berhasil dibuat', style: theme.textTheme.titleMedium),
                const SizedBox(height: 4),
                SelectableText(
                  booking.code,
                  style: theme.textTheme.titleLarge?.copyWith(
                    fontFamily: 'monospace',
                    color: theme.colorScheme.primary,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),

          _card(context, 'Rincian pesanan', [
            _row(context, 'Tempat', booking.venueName ?? '-'),
            _row(context, 'Lapangan', booking.courtName ?? '-'),
            _row(context, 'Tanggal', formatTanggal(booking.bookingDate)),
            _row(context, 'Jam', '${booking.startTime} - ${booking.endTime}'),
            _row(context, 'Durasi', '${booking.durationHours} jam'),
            _row(context, 'Total', formatRupiah(booking.totalPrice), bold: true),
          ]),

          if (payment != null) ...[
            const SizedBox(height: 16),
            _card(context, 'Transfer ke rekening berikut', [
              _row(context, 'Bank', payment.bankName ?? '-'),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text('Nomor rekening', style: theme.textTheme.bodyMedium),
                  Row(
                    children: [
                      SelectableText(
                        payment.accountNumber ?? '-',
                        style: theme.textTheme.titleSmall,
                      ),
                      IconButton(
                        icon: const Icon(Icons.copy, size: 18),
                        tooltip: 'Salin',
                        onPressed: () {
                          Clipboard.setData(
                            ClipboardData(text: payment.accountNumber ?? ''),
                          );
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(content: Text('Nomor rekening disalin.')),
                          );
                        },
                      ),
                    ],
                  ),
                ],
              ),
              _row(context, 'Atas nama', payment.accountHolder ?? '-'),
              _row(context, 'Jumlah', formatRupiah(payment.amount), bold: true),
              if (payment.payBefore != null)
                _row(context, 'Bayar sebelum', payment.payBefore!),
            ]),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF3C7),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Text(
                'Setelah transfer, unggah bukti pembayaran lewat halaman pesanan. '
                'Pesanan yang tidak dibayar dalam 60 menit akan batal otomatis.',
                style: TextStyle(color: Color(0xFF92400E)),
              ),
            ),
          ],

          const SizedBox(height: 24),
          FilledButton(
            onPressed: () => Navigator.of(context).popUntil((route) => route.isFirst),
            child: const Text('Kembali ke beranda'),
          ),
        ],
      ),
    );
  }

  Widget _card(BuildContext context, String title, List<Widget> children) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: Theme.of(context).textTheme.titleSmall),
          const SizedBox(height: 10),
          ...children,
        ],
      ),
    );
  }

  Widget _row(BuildContext context, String label, String value, {bool bold = false}) {
    final theme = Theme.of(context);

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: theme.textTheme.bodyMedium),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: bold ? theme.textTheme.titleSmall : theme.textTheme.bodyMedium,
            ),
          ),
        ],
      ),
    );
  }
}