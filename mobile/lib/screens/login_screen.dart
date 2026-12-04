import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../state/auth_state.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _passwordConfirmation = TextEditingController();

  bool _registerMode = false;
  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    _password.dispose();
    _passwordConfirmation.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      if (_registerMode) {
        await AuthState.instance.register(
          name: _name.text.trim(),
          email: _email.text.trim(),
          phone: _phone.text.trim(),
          password: _password.text,
          passwordConfirmation: _passwordConfirmation.text,
        );
      } else {
        await AuthState.instance.login(_email.text.trim(), _password.text);
      }

      if (mounted) {
        Navigator.of(context).pop(true);
      }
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
    return Scaffold(
      appBar: AppBar(title: Text(_registerMode ? 'Daftar' : 'Masuk')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                _registerMode
                    ? 'Buat akun untuk mulai memesan lapangan.'
                    : 'Masuk untuk memesan lapangan dan melihat riwayat pesanan.',
                style: Theme.of(context).textTheme.bodyMedium,
              ),
              const SizedBox(height: 20),

              if (_registerMode) ...[
                TextFormField(
                  controller: _name,
                  decoration: const InputDecoration(labelText: 'Nama lengkap'),
                  textInputAction: TextInputAction.next,
                  validator: (value) =>
                      (value == null || value.trim().isEmpty) ? 'Nama wajib diisi.' : null,
                ),
                const SizedBox(height: 12),
              ],

              TextFormField(
                controller: _email,
                decoration: const InputDecoration(labelText: 'Email'),
                keyboardType: TextInputType.emailAddress,
                textInputAction: TextInputAction.next,
                validator: (value) {
                  if (value == null || value.trim().isEmpty) return 'Email wajib diisi.';
                  if (!value.contains('@')) return 'Format email tidak valid.';
                  return null;
                },
              ),
              const SizedBox(height: 12),

              if (_registerMode) ...[
                TextFormField(
                  controller: _phone,
                  decoration: const InputDecoration(
                    labelText: 'Nomor telepon',
                    hintText: '08xxxxxxxxxx',
                  ),
                  keyboardType: TextInputType.phone,
                  textInputAction: TextInputAction.next,
                  validator: (value) =>
                      (value == null || value.trim().isEmpty) ? 'Nomor telepon wajib diisi.' : null,
                ),
                const SizedBox(height: 12),
              ],

              TextFormField(
                controller: _password,
                decoration: const InputDecoration(labelText: 'Kata sandi'),
                obscureText: true,
                textInputAction: _registerMode ? TextInputAction.next : TextInputAction.done,
                validator: (value) {
                  if (value == null || value.isEmpty) return 'Kata sandi wajib diisi.';
                  if (_registerMode && value.length < 8) {
                    return 'Kata sandi minimal 8 karakter.';
                  }
                  return null;
                },
              ),

              if (_registerMode) ...[
                const SizedBox(height: 12),
                TextFormField(
                  controller: _passwordConfirmation,
                  decoration: const InputDecoration(labelText: 'Ulangi kata sandi'),
                  obscureText: true,
                  validator: (value) =>
                      value != _password.text ? 'Ulangan kata sandi tidak sama.' : null,
                ),
              ],

              if (_error != null) ...[
                const SizedBox(height: 16),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFEE2E2),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(_error!, style: const TextStyle(color: Color(0xFF991B1B))),
                ),
              ],

              const SizedBox(height: 24),
              FilledButton(
                onPressed: _submitting ? null : _submit,
                child: Text(_submitting
                    ? 'Memproses...'
                    : (_registerMode ? 'Daftar' : 'Masuk')),
              ),
              const SizedBox(height: 8),
              TextButton(
                onPressed: _submitting
                    ? null
                    : () => setState(() {
                          _registerMode = !_registerMode;
                          _error = null;
                        }),
                child: Text(_registerMode
                    ? 'Sudah punya akun? Masuk'
                    : 'Belum punya akun? Daftar'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}