import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/availability.dart';
import '../models/review.dart';
import '../models/venue.dart';
import '../state/auth_state.dart';
import '../utils/format.dart';
import '../widgets/star_rating.dart';
import 'booking_result_screen.dart';
import 'booking_sheet.dart';


class VenueDetailScreen extends StatefulWidget {
  const VenueDetailScreen({super.key, required this.venueId, required this.venueName});

  final int venueId;
  final String venueName;

  @override
  State<VenueDetailScreen> createState() => _VenueDetailScreenState();
}

class _VenueDetailScreenState extends State<VenueDetailScreen> {
  VenueDetail? _detail;
  Court? _selectedCourt;
  DateTime _selectedDate = DateTime.now();

  Availability? _availability;
  List<Review> _reviews = [];
  int _reviewsTotal = 0;

  bool _loadingDetail = true;
  bool _loadingSlots = false;
  bool _favorited = false;
  bool _togglingFavorite = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadDetail();
  }

  String get _isoDate =>
      '${_selectedDate.year.toString().padLeft(4, '0')}-'
      '${_selectedDate.month.toString().padLeft(2, '0')}-'
      '${_selectedDate.day.toString().padLeft(2, '0')}';

  Future<void> _loadDetail() async {
    setState(() {
      _loadingDetail = true;
      _error = null;
    });

    try {
      final data = await ApiClient.instance.get('/venues/${widget.venueId}');
      final detail = VenueDetail.fromJson(data['venue'] as Map<String, dynamic>);

      setState(() {
        _detail = detail;
        _selectedCourt = detail.courts.isEmpty ? null : detail.courts.first;
        _loadingDetail = false;
      });

      _loadReviews();
      _loadFavorite();

      if (_selectedCourt != null) {
        _loadSlots();
      }
    } on ApiException catch (e) {
      setState(() {
        _error = e.message;
        _loadingDetail = false;
      });
    } catch (_) {
      setState(() {
        _error = 'Tidak dapat terhubung ke server.';
        _loadingDetail = false;
      });
    }
  }

  Future<void> _loadFavorite() async {
    if (!AuthState.instance.isLoggedIn) return;

    try {
      final data = await ApiClient.instance.get('/venues/${widget.venueId}/favorite');

      if (mounted) {
        setState(() => _favorited = data['favorited'] == true);
      }
    } catch (_) {
      // Status favorit bukan hal kritis.
    }
  }

  Future<void> _toggleFavorite() async {
    if (!AuthState.instance.isLoggedIn) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Masuk dulu lewat tab Akun untuk menyimpan favorit.')),
      );
      return;
    }

    setState(() => _togglingFavorite = true);

    try {
      final path = '/venues/${widget.venueId}/favorite';

      final data = _favorited
          ? await ApiClient.instance.delete(path)
          : await ApiClient.instance.post(path);

      if (!mounted) return;

      setState(() => _favorited = data['favorited'] == true);

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('${data['message']}')),
      );
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Gagal mengubah favorit.')),
        );
      }
    } finally {
      if (mounted) setState(() => _togglingFavorite = false);
    }
  }

  /// Ulasan bersifat pelengkap, jadi kegagalannya tidak mengganggu halaman.
  Future<void> _loadReviews() async {
    try {
      final data = await ApiClient.instance.get('/venues/${widget.venueId}/reviews');

      if (!mounted) return;

      setState(() {
        _reviews = ((data['data'] as List?) ?? [])
            .map((item) => Review.fromJson(item as Map<String, dynamic>))
            .toList();
        _reviewsTotal = (data['meta']?['total'] as num?)?.toInt() ?? _reviews.length;
      });
    } catch (_) {
      // Diabaikan dengan sengaja.
    }
  }

  Future<void> _loadSlots() async {
    final court = _selectedCourt;
    if (court == null) return;

    setState(() => _loadingSlots = true);

    try {
      final data = await ApiClient.instance.get(
        '/courts/${court.id}/availability',
        {'date': _isoDate},
      );

      setState(() {
        _availability = Availability.fromJson(data);
        _loadingSlots = false;
      });
    } on ApiException catch (e) {
      setState(() {
        _availability = null;
        _loadingSlots = false;
      });

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    } catch (_) {
      setState(() {
        _availability = null;
        _loadingSlots = false;
      });
    }
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();

    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime(now.year, now.month, now.day),
      // Backend hanya menerima pemesanan sampai 30 hari ke depan.
      lastDate: now.add(const Duration(days: 30)),
      locale: const Locale('id', 'ID'),
    );

    if (picked != null) {
      setState(() => _selectedDate = picked);
      _loadSlots();
    }
  }

  Future<void> _startBooking(int slotIndex) async {
    final court = _selectedCourt;
    final slots = _availability?.slots;

    if (court == null || slots == null) return;

    final booking = await showBookingSheet(
      context,
      court: court,
      date: _isoDate,
      slots: slots,
      startIndex: slotIndex,
    );

    if (booking == null || !mounted) return;

    // Jam yang baru dipesan harus langsung tampil merah.
    await _loadSlots();

    if (!mounted) return;

    await Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => BookingResultScreen(booking: booking)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.venueName),
        actions: [
          IconButton(
            tooltip: _favorited ? 'Hapus dari favorit' : 'Simpan ke favorit',
            onPressed: _togglingFavorite ? null : _toggleFavorite,
            icon: Icon(
              _favorited ? Icons.favorite : Icons.favorite_border,
              color: _favorited ? Colors.redAccent : null,
            ),
          ),
        ],
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loadingDetail) {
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
              FilledButton(onPressed: _loadDetail, child: const Text('Coba lagi')),
            ],
          ),
        ),
      );
    }

    final detail = _detail!;
    final theme = Theme.of(context);

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Row(
          children: [
            const Icon(Icons.place_outlined, size: 16, color: Colors.grey),
            const SizedBox(width: 4),
            Expanded(child: Text(detail.venue.address, style: theme.textTheme.bodySmall)),
          ],
        ),
        const SizedBox(height: 6),
        Row(
          children: [
            const Icon(Icons.schedule, size: 16, color: Colors.grey),
            const SizedBox(width: 4),
            Text('Buka ${detail.venue.openTime} - ${detail.venue.closeTime}',
                style: theme.textTheme.bodySmall),
            const Spacer(),
            if (detail.venue.ratingAvg != null) ...[
              const Icon(Icons.star, size: 16, color: Colors.amber),
              const SizedBox(width: 2),
              Text('${detail.venue.ratingAvg} (${detail.venue.reviewsCount} ulasan)',
                  style: theme.textTheme.bodySmall),
            ],
          ],
        ),
        if (detail.description != null) ...[
          const SizedBox(height: 12),
          Text(detail.description!, style: theme.textTheme.bodyMedium),
        ],
        const SizedBox(height: 8),
        Text(
          'Pembatalan paling lambat ${detail.cancellationHours} jam sebelum main.',
          style: theme.textTheme.bodySmall?.copyWith(color: Colors.grey),
        ),

        const Divider(height: 28),
        _buildReviews(theme),

        const Divider(height: 28),
        Text('Pilih lapangan', style: theme.textTheme.titleMedium),
        const SizedBox(height: 8),
        if (detail.courts.isEmpty)
          const Text('Belum ada lapangan aktif di tempat ini.')
        else
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final court in detail.courts)
                ChoiceChip(
                  label: Text(court.name),
                  selected: _selectedCourt?.id == court.id,
                  onSelected: (_) {
                    setState(() => _selectedCourt = court);
                    _loadSlots();
                  },
                ),
            ],
          ),
        if (_selectedCourt != null) ...[
          const SizedBox(height: 16),
          _buildDateRow(),
          const SizedBox(height: 12),
          _buildSlots(),
        ],
      ],
    );
  }

  Widget _buildReviews(ThemeData theme) {
    if (_reviews.isEmpty) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Ulasan', style: theme.textTheme.titleMedium),
          const SizedBox(height: 6),
          Text(
            'Belum ada ulasan. Jadilah yang pertama setelah main di sini.',
            style: theme.textTheme.bodySmall?.copyWith(color: Colors.grey),
          ),
        ],
      );
    }

    // Cukup tiga ulasan terbaru supaya halaman tidak kepanjangan.
    final shown = _reviews.take(3).toList();
    final sisa = _reviewsTotal - shown.length;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('Ulasan', style: theme.textTheme.titleMedium),
            const SizedBox(width: 8),
            Text('($_reviewsTotal)', style: theme.textTheme.bodySmall),
          ],
        ),
        const SizedBox(height: 10),
        for (final review in shown) ...[
          Container(
            margin: const EdgeInsets.only(bottom: 10),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    StarRating(rating: review.rating, size: 14),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        review.userName ?? 'Pelanggan',
                        style: theme.textTheme.bodySmall,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
                if (review.comment != null) ...[
                  const SizedBox(height: 6),
                  Text(review.comment!, style: theme.textTheme.bodyMedium),
                ],
              ],
            ),
          ),
        ],
        if (sisa > 0)
          Text(
            'dan $sisa ulasan lainnya',
            style: theme.textTheme.bodySmall?.copyWith(color: Colors.grey),
          ),
      ],
    );
  }

  Widget _buildDateRow() {
    return Row(
      children: [
        Expanded(
          child: Text(
            formatTanggal(_isoDate),
            style: Theme.of(context).textTheme.titleMedium,
          ),
        ),
        OutlinedButton.icon(
          onPressed: _pickDate,
          icon: const Icon(Icons.calendar_today, size: 16),
          label: const Text('Ganti tanggal'),
        ),
      ],
    );
  }

  Widget _buildSlots() {
    if (_loadingSlots) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 32),
        child: Center(child: CircularProgressIndicator()),
      );
    }

    final slots = _availability?.slots ?? [];

    if (slots.isEmpty) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 24),
        child: Text('Tidak ada jadwal pada tanggal ini.'),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (var i = 0; i < slots.length; i++)
              _SlotTile(slot: slots[i], onTap: () => _startBooking(i)),
          ],
        ),
        const SizedBox(height: 16),
        Wrap(
          spacing: 12,
          runSpacing: 6,
          children: const [
            _Legend(color: Color(0xFFD1FAE5), label: 'Tersedia'),
            _Legend(color: Color(0xFFFEE2E2), label: 'Sudah dipesan'),
            _Legend(color: Color(0xFFE5E7EB), label: 'Tutup atau lewat'),
          ],
        ),
        const SizedBox(height: 24),
      ],
    );
  }
}

class _SlotTile extends StatelessWidget {
  const _SlotTile({required this.slot, required this.onTap});

  final Slot slot;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    late final Color background;
    late final Color foreground;

    switch (slot.status) {
      case 'available':
        background = const Color(0xFFD1FAE5);
        foreground = const Color(0xFF065F46);
      case 'booked':
        background = const Color(0xFFFEE2E2);
        foreground = const Color(0xFF991B1B);
      default:
        background = const Color(0xFFE5E7EB);
        foreground = const Color(0xFF6B7280);
    }

    return GestureDetector(
      onTap: slot.isAvailable ? onTap : null,
      child: Container(
        width: 104,
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 10),
        decoration: BoxDecoration(
          color: background,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              '${slot.start} - ${slot.end}',
              style: TextStyle(fontWeight: FontWeight.w600, color: foreground, fontSize: 13),
            ),
            const SizedBox(height: 2),
            Text(
              formatRupiah(slot.price),
              style: TextStyle(color: foreground, fontSize: 12),
            ),
          ],
        ),
      ),
    );
  }
}

class _Legend extends StatelessWidget {
  const _Legend({required this.color, required this.label});

  final Color color;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 14,
          height: 14,
          decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(4)),
        ),
        const SizedBox(width: 6),
        Text(label, style: Theme.of(context).textTheme.bodySmall),
      ],
    );
  }
}