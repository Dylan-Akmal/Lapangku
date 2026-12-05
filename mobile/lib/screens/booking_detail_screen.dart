import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';

import '../api/api_client.dart';
import '../models/booking.dart';
import '../models/review.dart';
import '../utils/format.dart';
import '../widgets/star_rating.dart';
import '../widgets/status_chip.dart';
import 'review_sheet.dart';

class BookingDetailScreen extends StatefulWidget {
  const BookingDetailScreen({super.key, required this.bookingId});

  final int bookingId;

  @override
  State<BookingDetailScreen> createState() => _BookingDetailScreenState();
}

class _BookingDetailScreenState extends State<BookingDetailScreen> {
  Booking? _booking;
  Review? _review;
  bool _loading = true;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final data = await ApiClient.instance.get('/bookings/${widget.bookingId}');
      final booking = Booking.fromJson(data['booking'] as Map<String, dynamic>);

      setState(() {
        _booking = booking;
        _loading = false;
      });

      if (booking.status == 'completed') {
        await _loadReview();
      }
    } on ApiException catch (e) {
      setState(() {
        _error = e.message;
        _loading = false;
      });
    } catch (_) {
      setState(() {
        _error = 'Tidak dapat terhubung ke server.';
        _loading = false;
      });
    }
  }

  /// Pemesanan yang belum diulas menjawab 404, dan itu bukan kesalahan.
  Future<void> _loadReview() async {
    try {
      final data = await ApiClient.instance.get('/bookings/${widget.bookingId}/review');

      if (mounted) {
        setState(() => _review = Review.fromJson(data['review'] as Map<String, dynamic>));
      }
    } catch (_) {
      if (mounted) setState(() => _review = null);
    }
  }

  void _notify(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  Future<void> _writeReview() async {
    final review = await showReviewSheet(
      context,
      bookingId: widget.bookingId,
      existing: _review,
    );

    if (review == null) return;

    setState(() => _review = review);
    _notify(
      _review == null
          ? 'Ulasan tersimpan.'
          : 'Terima kasih, ulasan Anda sudah tersimpan.',
    );
  }

  Future<void> _deleteReview() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Hapus ulasan?'),
        content: const Text('Ulasan Anda akan dihapus dari halaman tempat ini.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Urung'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _busy = true);

    try {
      await ApiClient.instance.delete('/reviews/${_review!.id}');
      setState(() => _review = null);
      _notify('Ulasan berhasil dihapus.');
    } on ApiException catch (e) {
      _notify(e.message);
    } catch (_) {
      _notify('Gagal menghapus ulasan.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _uploadProof(ImageSource source) async {
    final picked = await ImagePicker().pickImage(
      source: source,
      maxWidth: 1600,
      imageQuality: 85,
    );

    if (picked == null) return;

    setState(() => _busy = true);

    try {
      await ApiClient.instance.uploadFile(
        '/bookings/${widget.bookingId}/payments',
        'proof',
        picked.path,
      );

      _notify('Bukti pembayaran terkirim. Menunggu diperiksa pemilik.');
      await _load();
    } on ApiException catch (e) {
      _notify(e.message);
    } catch (_) {
      _notify('Gagal mengunggah bukti.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _chooseSource() async {
    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (context) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.photo_library_outlined),
              title: const Text('Pilih dari galeri'),
              onTap: () => Navigator.of(context).pop(ImageSource.gallery),
            ),
            ListTile(
              leading: const Icon(Icons.photo_camera_outlined),
              title: const Text('Ambil foto'),
              onTap: () => Navigator.of(context).pop(ImageSource.camera),
            ),
          ],
        ),
      ),
    );

    if (source != null) await _uploadProof(source);
  }

  Future<void> _cancelBooking() async {
    final controller = TextEditingController();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Batalkan pesanan?'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text('Jam yang sudah dipesan akan dilepas dan bisa diambil orang lain.'),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              decoration: const InputDecoration(
                labelText: 'Alasan (opsional)',
                border: OutlineInputBorder(),
                isDense: true,
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Urung'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Batalkan'),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _busy = true);

    try {
      await ApiClient.instance.post('/bookings/${widget.bookingId}/cancel', {
        if (controller.text.trim().isNotEmpty) 'reason': controller.text.trim(),
      });

      _notify('Pesanan berhasil dibatalkan.');
      await _load();
    } on ApiException catch (e) {
      _notify(e.message);
    } catch (_) {
      _notify('Gagal membatalkan pesanan.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Detail Pesanan')),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              FilledButton(onPressed: _load, child: const Text('Coba lagi')),
            ],
          ),
        ),
      );
    }

    final booking = _booking!;
    final theme = Theme.of(context);
    final info = booking.paymentInfo;
    final pending = booking.pendingPayment;
    final lastRejected = booking.payments.where((p) => p.isRejected).toList();

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Row(
          children: [
            Expanded(
              child: SelectableText(
                booking.code,
                style: theme.textTheme.titleMedium?.copyWith(fontFamily: 'monospace'),
              ),
            ),
            StatusChip(status: booking.status, label: booking.statusLabel),
          ],
        ),
        const SizedBox(height: 16),

        _card(theme, 'Rincian pesanan', [
          _row(theme, 'Tempat', booking.venueName ?? '-'),
          _row(theme, 'Lapangan', booking.courtName ?? '-'),
          _row(theme, 'Tanggal', formatTanggal(booking.bookingDate)),
          _row(theme, 'Jam', '${booking.startTime} - ${booking.endTime}'),
          _row(theme, 'Durasi', '${booking.durationHours} jam'),
          _row(theme, 'Total', formatRupiah(booking.totalPrice), bold: true),
          if (booking.notes != null) _row(theme, 'Catatan', booking.notes!),
        ]),

        if (booking.status == 'completed') ...[
          const SizedBox(height: 16),
          _buildReviewCard(theme),
        ],

        if (booking.cancelReason != null) ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFFEE2E2),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              'Alasan pembatalan: ${booking.cancelReason}',
              style: const TextStyle(color: Color(0xFF991B1B)),
            ),
          ),
        ],

        if (lastRejected.isNotEmpty && booking.isPendingPayment) ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFFEE2E2),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              'Bukti sebelumnya ditolak: ${lastRejected.first.rejectReason ?? "-"}. '
              'Silakan unggah bukti baru.',
              style: const TextStyle(color: Color(0xFF991B1B)),
            ),
          ),
        ],

        if (info != null) ...[
          const SizedBox(height: 16),
          _card(theme, 'Transfer ke rekening berikut', [
            _row(theme, 'Bank', info.bankName ?? '-'),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text('Nomor rekening', style: theme.textTheme.bodyMedium),
                Row(
                  children: [
                    SelectableText(info.accountNumber ?? '-',
                        style: theme.textTheme.titleSmall),
                    IconButton(
                      icon: const Icon(Icons.copy, size: 18),
                      tooltip: 'Salin',
                      onPressed: () {
                        Clipboard.setData(ClipboardData(text: info.accountNumber ?? ''));
                        _notify('Nomor rekening disalin.');
                      },
                    ),
                  ],
                ),
              ],
            ),
            _row(theme, 'Atas nama', info.accountHolder ?? '-'),
            _row(theme, 'Jumlah', formatRupiah(info.amount), bold: true),
            if (info.payBefore != null) _row(theme, 'Bayar sebelum', info.payBefore!),
          ]),
        ],

        if (pending != null) ...[
          const SizedBox(height: 16),
          _card(theme, 'Bukti yang sudah dikirim', [
            Text(pending.statusLabel, style: theme.textTheme.bodyMedium),
            if (pending.proofUrl != null) ...[
              const SizedBox(height: 10),
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Image.network(
                  pending.proofUrl!,
                  headers: ApiClient.instance.authHeaders,
                  height: 220,
                  fit: BoxFit.cover,
                  errorBuilder: (_, __, ___) => const Text('Bukti tidak dapat dimuat.'),
                ),
              ),
            ],
          ]),
        ],

        if (booking.isPendingPayment) ...[
          const SizedBox(height: 20),
          FilledButton.icon(
            onPressed: _busy ? null : _chooseSource,
            icon: const Icon(Icons.upload_file),
            label: Text(
              _busy
                  ? 'Memproses...'
                  : (pending == null ? 'Unggah bukti transfer' : 'Ganti bukti transfer'),
            ),
          ),
        ],

        if (booking.canCancel) ...[
          const SizedBox(height: 10),
          OutlinedButton(
            onPressed: _busy ? null : _cancelBooking,
            style: OutlinedButton.styleFrom(foregroundColor: Colors.red),
            child: const Text('Batalkan pesanan'),
          ),
          const SizedBox(height: 6),
          Text(
            'Pembatalan paling lambat ${booking.cancellationHours} jam sebelum main.',
            textAlign: TextAlign.center,
            style: theme.textTheme.bodySmall?.copyWith(color: Colors.grey),
          ),
        ],

        const SizedBox(height: 24),
      ],
    );
  }

  Widget _buildReviewCard(ThemeData theme) {
    final review = _review;

    if (review == null) {
      return _card(theme, 'Ulasan Anda', [
        Text(
          'Bagikan pengalaman Anda supaya pemain lain terbantu.',
          style: theme.textTheme.bodyMedium,
        ),
        const SizedBox(height: 12),
        SizedBox(
          width: double.infinity,
          child: FilledButton.icon(
            onPressed: _busy ? null : _writeReview,
            icon: const Icon(Icons.rate_review_outlined),
            label: const Text('Tulis ulasan'),
          ),
        ),
      ]);
    }

    return _card(theme, 'Ulasan Anda', [
      StarRating(rating: review.rating, size: 20),
      if (review.comment != null) ...[
        const SizedBox(height: 8),
        Text(review.comment!, style: theme.textTheme.bodyMedium),
      ],
      const SizedBox(height: 10),
      Row(
        children: [
          TextButton(
            onPressed: _busy ? null : _writeReview,
            child: const Text('Ubah'),
          ),
          TextButton(
            onPressed: _busy ? null : _deleteReview,
            style: TextButton.styleFrom(foregroundColor: Colors.red),
            child: const Text('Hapus'),
          ),
        ],
      ),
    ]);
  }

  Widget _card(ThemeData theme, String title, List<Widget> children) {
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
          Text(title, style: theme.textTheme.titleSmall),
          const SizedBox(height: 10),
          ...children,
        ],
      ),
    );
  }

  Widget _row(ThemeData theme, String label, String value, {bool bold = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: theme.textTheme.bodyMedium),
          const SizedBox(width: 12),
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