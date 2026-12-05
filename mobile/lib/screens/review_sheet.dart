import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/review.dart';
import '../widgets/star_rating.dart';

/// Lembar untuk menulis atau mengubah ulasan.
/// Mengembalikan Review kalau tersimpan, atau null kalau dibatalkan.
class ReviewSheet extends StatefulWidget {
  const ReviewSheet({super.key, required this.bookingId, this.existing});

  final int bookingId;
  final Review? existing;

  @override
  State<ReviewSheet> createState() => _ReviewSheetState();
}

class _ReviewSheetState extends State<ReviewSheet> {
  late int _rating = widget.existing?.rating ?? 0;
  late final _comment = TextEditingController(text: widget.existing?.comment ?? '');

  bool _saving = false;
  String? _error;

  bool get _isEditing => widget.existing != null;

  @override
  void dispose() {
    _comment.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_rating == 0) {
      setState(() => _error = 'Pilih dulu berapa bintang.');
      return;
    }

    setState(() {
      _saving = true;
      _error = null;
    });

    final payload = {
      'rating': _rating,
      if (_comment.text.trim().isNotEmpty) 'comment': _comment.text.trim(),
    };

    try {
      final data = _isEditing
          ? await ApiClient.instance.put('/reviews/${widget.existing!.id}', payload)
          : await ApiClient.instance.post('/bookings/${widget.bookingId}/review', payload);

      final review = Review.fromJson(data['review'] as Map<String, dynamic>);

      if (mounted) Navigator.of(context).pop(review);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (_) {
      setState(() => _error = 'Tidak dapat terhubung ke server.');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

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
          Text(
            _isEditing ? 'Ubah ulasan' : 'Beri ulasan',
            style: theme.textTheme.titleLarge,
          ),
          const SizedBox(height: 4),
          Text(
            'Bagaimana pengalaman main Anda di sini?',
            style: theme.textTheme.bodySmall,
          ),
          const SizedBox(height: 16),

          Center(
            child: StarRatingInput(
              value: _rating,
              onChanged: (value) => setState(() => _rating = value),
            ),
          ),
          const SizedBox(height: 16),

          TextField(
            controller: _comment,
            maxLines: 3,
            maxLength: 500,
            decoration: const InputDecoration(
              labelText: 'Ulasan (opsional)',
              hintText: 'Lapangannya bersih, lampunya terang...',
              border: OutlineInputBorder(),
              alignLabelWithHint: true,
            ),
          ),

          if (_error != null) ...[
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFFEE2E2),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(_error!, style: const TextStyle(color: Color(0xFF991B1B))),
            ),
          ],

          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: FilledButton(
              onPressed: _saving ? null : _save,
              child: Text(_saving ? 'Menyimpan...' : 'Kirim ulasan'),
            ),
          ),
        ],
      ),
    );
  }
}

Future<Review?> showReviewSheet(
  BuildContext context, {
  required int bookingId,
  Review? existing,
}) {
  return showModalBottomSheet<Review>(
    context: context,
    isScrollControlled: true,
    builder: (_) => ReviewSheet(bookingId: bookingId, existing: existing),
  );
}