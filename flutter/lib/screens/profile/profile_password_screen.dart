import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/gt_ui.dart';
import 'profile_widgets.dart';

class ProfilePasswordScreen extends StatefulWidget {
  const ProfilePasswordScreen({super.key});

  @override
  State<ProfilePasswordScreen> createState() => _ProfilePasswordScreenState();
}

class _ProfilePasswordScreenState extends State<ProfilePasswordScreen> {
  final _current = TextEditingController();
  final _next = TextEditingController();
  final _confirm = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _busy = false;
  bool _obscure1 = true;
  bool _obscure2 = true;
  bool _obscure3 = true;
  String? _error;

  @override
  void dispose() {
    _current.dispose();
    _next.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await context.read<AuthProvider>().api.post('/change-password', body: {
        'current_password': _current.text,
        'new_password': _next.text,
        'new_password_confirmation': _confirm.text,
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Password changed successfully')),
      );
      Navigator.pop(context);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return ProfileSubScaffold(
      title: 'Change Password',
      child: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
          children: [
            GtSectionCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: const Color(0xFFF3E8FF),
                          borderRadius: BorderRadius.circular(11),
                        ),
                        child: const Icon(Icons.lock_outline_rounded, color: Color(0xFF7C3AED)),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          'Update your login password. Use a strong password you don’t reuse elsewhere.',
                          style: GoogleFonts.inter(fontSize: 13, color: GtColors.muted, height: 1.4),
                        ),
                      ),
                    ],
                  ),
                  if (_error != null) ...[
                    const SizedBox(height: 12),
                    Text(_error!, style: const TextStyle(color: GtColors.danger)),
                  ],
                  const SizedBox(height: 16),
                  GtField(
                    controller: _current,
                    label: 'Current password',
                    obscureText: _obscure1,
                    validator: (v) => (v == null || v.isEmpty) ? 'Required' : null,
                    suffixIcon: IconButton(
                      onPressed: () => setState(() => _obscure1 = !_obscure1),
                      icon: Icon(_obscure1 ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                    ),
                  ),
                  const SizedBox(height: 12),
                  GtField(
                    controller: _next,
                    label: 'New password',
                    obscureText: _obscure2,
                    validator: (v) {
                      if (v == null || v.isEmpty) return 'Required';
                      if (v.length < 6) return 'Min 6 characters';
                      return null;
                    },
                    suffixIcon: IconButton(
                      onPressed: () => setState(() => _obscure2 = !_obscure2),
                      icon: Icon(_obscure2 ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                    ),
                  ),
                  const SizedBox(height: 12),
                  GtField(
                    controller: _confirm,
                    label: 'Confirm new password',
                    obscureText: _obscure3,
                    validator: (v) {
                      if (v != _next.text) return 'Passwords do not match';
                      return null;
                    },
                    suffixIcon: IconButton(
                      onPressed: () => setState(() => _obscure3 = !_obscure3),
                      icon: Icon(_obscure3 ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                    ),
                  ),
                  const SizedBox(height: 20),
                  SizedBox(
                    height: 50,
                    child: ElevatedButton(
                      onPressed: _busy ? null : _submit,
                      child: Text(_busy ? 'Updating…' : 'Update password'),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
