import 'package:flutter/material.dart';

import '../state/auth_state.dart';
import 'login_screen.dart';

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: AuthState.instance,
      builder: (context, _) {
        final user = AuthState.instance.user;

        return Scaffold(
          appBar: AppBar(title: const Text('Akun')),
          body: user == null
              ? _buildGuest(context)
              : _buildUser(context, user.name, user.email, user.phone),
        );
      },
    );
  }

  Widget _buildGuest(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.person_outline, size: 56, color: Colors.grey),
            const SizedBox(height: 12),
            const Text(
              'Masuk untuk memesan lapangan dan melihat riwayat pesanan.',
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

  Widget _buildUser(BuildContext context, String name, String email, String? phone) {
    return ListView(
      children: [
        const SizedBox(height: 8),
        ListTile(
          leading: const CircleAvatar(child: Icon(Icons.person)),
          title: Text(name),
          subtitle: Text(email),
        ),
        if (phone != null)
          ListTile(
            leading: const Icon(Icons.phone_outlined),
            title: Text(phone),
          ),
        const Divider(),
        ListTile(
          leading: const Icon(Icons.logout, color: Colors.red),
          title: const Text('Keluar', style: TextStyle(color: Colors.red)),
          onTap: () async {
            final confirmed = await showDialog<bool>(
              context: context,
              builder: (context) => AlertDialog(
                title: const Text('Keluar dari akun?'),
                content: const Text('Anda perlu masuk lagi untuk memesan lapangan.'),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.of(context).pop(false),
                    child: const Text('Batal'),
                  ),
                  FilledButton(
                    onPressed: () => Navigator.of(context).pop(true),
                    child: const Text('Keluar'),
                  ),
                ],
              ),
            );

            if (confirmed == true) {
              await AuthState.instance.logout();
            }
          },
        ),
      ],
    );
  }
}