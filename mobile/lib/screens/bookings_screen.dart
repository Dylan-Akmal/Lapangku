import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../models/booking.dart';
import '../state/auth_state.dart';
import '../utils/format.dart';
import '../widgets/status_chip.dart';
import 'booking_detail_screen.dart';
import 'login_screen.dart';

class BookingsScreen extends StatefulWidget {
  const BookingsScreen({super.key});

  @override
  State<BookingsScreen> createState() => BookingsScreenState();
}

class BookingsScreenState extends State<BookingsScreen> {
  List<Booking> _bookings = [];
  bool _loading = false;
  String? _error;
  String? _status;

  static const _filters = [
    (null, 'Semua'),
    ('pending_payment', 'Menunggu bayar'),
    ('confirmed', 'Terkonfirmasi'),
    ('completed', 'Selesai'),
    ('cancelled', 'Dibatalkan'),
  ];

  @override
  void initState() {
    super.initState();
    AuthState.instance.addListener(_onAuthChanged);

    if (AuthState.instance.isLoggedIn) load();
  }

  @override
  void dispose() {
    AuthState.instance.removeListener(_onAuthChanged);
    super.dispose();
  }

  void _onAuthChanged() {
    if (!mounted) return;

    if (AuthState.instance.isLoggedIn) {
      load();
    } else {
      setState(() => _bookings = []);
    }
  }

  Future<void> load() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final data = await ApiClient.instance.get('/bookings', {
        if (_status != null) 'status': _status!,
      });

      setState(() {
        _bookings = ((data['data'] as List?) ?? [])
            .map((item) => Booking.fromJson(item as Map<String, dynamic>))
            .toList();
        _loading = false;
      });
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

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: AuthState.instance,
      builder: (context, _) {
        return Scaffold(
          appBar: AppBar(title: const Text('Pesanan Saya')),
          body: AuthState.instance.isLoggedIn ? _buildList() : _buildGuest(),
        );
      },
    );
  }

  Widget _buildGuest() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.receipt_long_outlined, size: 56, color: Colors.grey),
            const SizedBox(height: 12),
            const Text(
              'Masuk untuk melihat riwayat pesanan Anda.',
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 20),
            FilledButton(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const LoginScreen()),
              ),
              child: const Text('Masuk atau daftar'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildList() {
    return Column(
      children: [
        SizedBox(
          height: 48,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            children: [
              for (final (value, label) in _filters)
                Padding(
                  padding: const EdgeInsets.only(right: 8, top: 6),
                  child: FilterChip(
                    label: Text(label),
                    selected: _status == value,
                    onSelected: (_) {
                      setState(() => _status = value);
                      load();
                    },
                  ),
                ),
            ],
          ),
        ),
        Expanded(child: _buildBody()),
      ],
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
              FilledButton(onPressed: load, child: const Text('Coba lagi')),
            ],
          ),
        ),
      );
    }

    if (_bookings.isEmpty) {
      return const Center(child: Text('Belum ada pesanan.'));
    }

    return RefreshIndicator(
      onRefresh: load,
      child: ListView.builder(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
        itemCount: _bookings.length,
        itemBuilder: (context, index) {
          final booking = _bookings[index];

          return Card(
            margin: const EdgeInsets.only(bottom: 12),
            clipBehavior: Clip.antiAlias,
            child: InkWell(
              onTap: () async {
                await Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => BookingDetailScreen(bookingId: booking.id),
                  ),
                );
                load();
              },
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            booking.venueName ?? '-',
                            style: Theme.of(context).textTheme.titleSmall,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        StatusChip(status: booking.status, label: booking.statusLabel),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${booking.courtName} · ${formatTanggal(booking.bookingDate)}',
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        const Icon(Icons.schedule, size: 14, color: Colors.grey),
                        const SizedBox(width: 4),
                        Text('${booking.startTime} - ${booking.endTime}',
                            style: Theme.of(context).textTheme.bodySmall),
                        const Spacer(),
                        Text(
                          formatRupiah(booking.totalPrice),
                          style: Theme.of(context).textTheme.titleSmall?.copyWith(
                                color: Theme.of(context).colorScheme.primary,
                              ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}