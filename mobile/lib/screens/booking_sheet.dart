import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/availability.dart';
import '../models/booking.dart';
import '../models/venue.dart';
import '../state/auth_state.dart';
import '../utils/format.dart';

/// Lembar bawah untuk memesan mulai dari satu slot yang dipilih.
///
/// Mengembalikan Booking kalau pemesanan berhasil, atau null kalau dibatalkan.
class BookingSheet extends StatefulWidget {
  const BookingSheet({
    super.key,
    required this.court,
    required this.date,
    required this.slots,
    required this.startIndex,
  });

  final Court court;
  final String date;
  final List<Slot> slots;
  final int startIndex;

  @override
  State<BookingSheet> createState() => _BookingSheetState();
}

class _BookingSheetState extends State<BookingSheet> {
  final _notes = TextEditingController();

  int _duration = 1;
  bool _submitting = false;
  String? _error;

  /// Berapa jam berturut-turut yang masih tersedia mulai dari slot ini,
  /// dibatasi 4 jam sesuai aturan backend.
  int get _maxDuration {
    var count = 0;

    for (var i = widget.startIndex; i < widget.slots.length && count < 4; i++) {
      if (!widget.slots[i].isAvailable) break;
      count++;
    }

    return count == 0 ? 1 : count;
  }

  Slot get _startSlot => widget.slots[widget.startIndex];

  String get _endTime {
    final lastIndex = widget.startIndex + _duration - 1;
    return widget.slots[lastIndex].end;
  }

  /// Perkiraan dari harga tiap slot. Angka resmi tetap dihitung backend.
  int get _estimatedTotal {
    var total = 0;

    for (var i = widget.startIndex; i < widget.startIndex + _duration; i++) {
      total += widget.slots[i].price;
    }

    return total;
  }

  @override
  void dispose() {
    _notes.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      final data = await ApiClient.instance.post('/bookings', {
        'court_id': widget.court.id,
        'booking_date': widget.date,
        'start_time': _startSlot.start,
        'duration_hours': _duration,
        if (_notes.text.trim().isNotEmpty) 'notes': _notes.text.trim(),
      });

      final booking = Booking.fromJson(data['booking'] as Map<String, dynamic>);

      if (mounted) Navigator.of(context).pop(booking);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'Tidak dapat terhubung ke server.');
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final max = _maxDuration;

    return Padding(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 20,
        bottom: MediaQuery.of(context).viewInsets.bottom + 20,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Pesan lapangan', style: theme.textTheme.titleLarge),
          const SizedBox(height: 4),
          Text(
            '${widget.court.name} · ${formatTanggal(widget.date)}',
            style: theme.textTheme.bodySmall,
          ),
          const SizedBox(height: 20),

          Text('Durasi', style: theme.textTheme.titleSmall),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            children: [
              for (var hours = 1; hours <= max; hours++)
                ChoiceChip(
                  label: Text('$hours jam'),
                  selected: _duration == hours,
                  onSelected: (_) => setState(() => _duration = hours),
                ),
            ],
          ),
          if (max < 4) ...[
            const SizedBox(height: 6),
            Text(
              'Maksimal $max jam karena jam berikutnya tidak tersedia.',
              style: theme.textTheme.bodySmall?.copyWith(color: Colors.grey),
            ),
          ],

          const SizedBox(height: 16),
          TextField(
            controller: _notes,
            decoration: const InputDecoration(
              labelText: 'Catatan (opsional)',
              hintText: 'Misalnya: tolong siapkan net tambahan',
              border: OutlineInputBorder(),
              isDense: true,
            ),
            maxLines: 2,
          ),

          const SizedBox(height: 20),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: const Color(0xFFF1F5F9),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Column(
              children: [
                _row('Jam main', '${_startSlot.start} - $_endTime'),
                const SizedBox(height: 6),
                _row('Durasi', '$_duration jam'),
                const Divider(height: 18),
                _row(
                  'Total',
                  formatRupiah(_estimatedTotal),
                  bold: true,
                ),
              ],
            ),
          ),

          if (_error != null) ...[
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFFEE2E2),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(_error!, style: const TextStyle(color: Color(0xFF991B1B))),
            ),
          ],

          const SizedBox(height: 20),
          SizedBox(
            width: double.infinity,
            child: FilledButton(
              onPressed: _submitting ? null : _submit,
              child: Text(_submitting ? 'Memproses...' : 'Pesan sekarang'),
            ),
          ),
          const SizedBox(height: 8),
          Center(
            child: Text(
              'Bayar dalam 60 menit setelah memesan.',
              style: theme.textTheme.bodySmall?.copyWith(color: Colors.grey),
            ),
          ),
        ],
      ),
    );
  }

  Widget _row(String label, String value, {bool bold = false}) {
    final style = bold
        ? Theme.of(context).textTheme.titleMedium
        : Theme.of(context).textTheme.bodyMedium;

    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: Theme.of(context).textTheme.bodyMedium),
        Text(value, style: style),
      ],
    );
  }
}

/// Buka lembar pemesanan, minta masuk dulu kalau belum.
Future<Booking?> showBookingSheet(
  BuildContext context, {
  required Court court,
  required String date,
  required List<Slot> slots,
  required int startIndex,
}) async {
  if (!AuthState.instance.isLoggedIn) {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Masuk dulu lewat tab Akun untuk memesan.')),
    );
    return null;
  }

  return showModalBottomSheet<Booking>(
    context: context,
    isScrollControlled: true,
    builder: (_) => BookingSheet(
      court: court,
      date: date,
      slots: slots,
      startIndex: startIndex,
    ),
  );
}