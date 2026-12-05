import 'package:flutter/material.dart';

import 'bookings_screen.dart';
import 'favorites_screen.dart';
import 'profile_screen.dart';
import 'venues_screen.dart';

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  final _favoritesKey = GlobalKey<FavoritesScreenState>();
  final _bookingsKey = GlobalKey<BookingsScreenState>();

  late final List<Widget> _screens = [
    const VenuesScreen(),
    FavoritesScreen(key: _favoritesKey),
    BookingsScreen(key: _bookingsKey),
    const ProfileScreen(),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(index: _index, children: _screens),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (value) {
          setState(() => _index = value);

          // Daftar disegarkan tiap kali tabnya dibuka.
          if (value == 1) _favoritesKey.currentState?.load();
          if (value == 2) _bookingsKey.currentState?.load();
        },
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.search_outlined),
            selectedIcon: Icon(Icons.search),
            label: 'Cari',
          ),
          NavigationDestination(
            icon: Icon(Icons.favorite_border),
            selectedIcon: Icon(Icons.favorite),
            label: 'Favorit',
          ),
          NavigationDestination(
            icon: Icon(Icons.receipt_long_outlined),
            selectedIcon: Icon(Icons.receipt_long),
            label: 'Pesanan',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person),
            label: 'Akun',
          ),
        ],
      ),
    );
  }
}