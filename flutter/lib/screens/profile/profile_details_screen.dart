import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/gt_ui.dart';
import 'profile_widgets.dart';

class ProfileDetailsScreen extends StatefulWidget {
  const ProfileDetailsScreen({super.key});

  @override
  State<ProfileDetailsScreen> createState() => _ProfileDetailsScreenState();
}

class _ProfileDetailsScreenState extends State<ProfileDetailsScreen> {
  bool _loading = true;
  bool _saving = false;
  bool _editing = false;
  String? _error;
  Map<String, dynamic> _data = {};

  final _name = TextEditingController();
  final _email = TextEditingController();
  final _phone = TextEditingController();
  final _bank = TextEditingController();
  final _account = TextEditingController();
  final _ifsc = TextEditingController();
  final _address = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    _bank.dispose();
    _account.dispose();
    _ifsc.dispose();
    _address.dispose();
    super.dispose();
  }

  void _fill() {
    _name.text = '${_data['name'] ?? ''}';
    _email.text = '${_data['email'] ?? ''}';
    _phone.text = '${_data['phone'] ?? ''}';
    _bank.text = '${_data['bank_name'] ?? ''}';
    _account.text = '${_data['account_no'] ?? ''}';
    _ifsc.text = '${_data['ifsc_code'] ?? ''}';
    _address.text = '${_data['address'] ?? ''}';
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final raw = await context.read<AuthProvider>().api.get('/userprofile');
      if (raw is Map) {
        final d = raw['data'] ?? raw;
        if (d is Map) _data = Map<String, dynamic>.from(d);
      }
      _fill();
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _save() async {
    final id = _data['id'] ?? context.read<AuthProvider>().user?.id;
    if (id == null) return;
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final encodedId = base64Encode(utf8.encode('$id'));
      await context.read<AuthProvider>().api.postMultipartFiles(
        '/update-profile/$encodedId',
        fields: {
          'id': '$id',
          'name': _name.text.trim(),
          'email': _email.text.trim(),
          'phone': _phone.text.trim(),
          'role': '${_data['role'] ?? ''}',
          'bank_name': _bank.text.trim(),
          'account_no': _account.text.trim(),
          'ifsc_code': _ifsc.text.trim().toUpperCase(),
          'address': _address.text.trim(),
          'aadhar_number': '${_data['aadhar_number'] ?? ''}',
          'pan_number': '${_data['pan_number'] ?? ''}'.toUpperCase(),
        },
      );
      if (!mounted) return;
      setState(() => _editing = false);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Profile updated')),
      );
      await _load();
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locked = !_editing;

    return ProfileSubScaffold(
      title: 'Profile & Bank Details',
      actions: [
        TextButton(
          onPressed: _loading
              ? null
              : () {
                  if (_editing) {
                    _save();
                  } else {
                    setState(() => _editing = true);
                  }
                },
          child: Text(
            _editing ? (_saving ? 'Saving…' : 'Save') : 'Edit',
            style: GoogleFonts.inter(fontWeight: FontWeight.w700, color: GtColors.info),
          ),
        ),
      ],
      child: _loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
              children: [
                GtSectionCard(
                  child: Row(
                    children: [
                      Container(
                        width: 42,
                        height: 42,
                        decoration: BoxDecoration(
                          color: GtColors.infoSoft,
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: const Icon(Icons.person_rounded, color: GtColors.info),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Profile & Bank',
                              style: GoogleFonts.inter(
                                fontWeight: FontWeight.w800,
                                fontSize: 15,
                                color: GtColors.ink,
                              ),
                            ),
                            Text(
                              _editing ? 'Editing mode — save when done' : 'Personal info, bank account & IFSC',
                              style: GoogleFonts.inter(fontSize: 12.5, color: GtColors.muted),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 10),
                    child: Text(_error!, style: const TextStyle(color: GtColors.danger)),
                  ),
                const SizedBox(height: 12),
                GtSectionCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(
                        'Personal',
                        style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 15, color: GtColors.ink),
                      ),
                      const SizedBox(height: 12),
                      GtField(controller: _name, label: 'Full name', readOnly: locked),
                      const SizedBox(height: 10),
                      GtField(controller: _email, label: 'Email', readOnly: true),
                      const SizedBox(height: 10),
                      GtField(
                        controller: _phone,
                        label: 'Phone',
                        readOnly: locked,
                        keyboardType: TextInputType.phone,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                GtSectionCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(
                        'Bank details',
                        style: GoogleFonts.inter(fontWeight: FontWeight.w800, fontSize: 15, color: GtColors.ink),
                      ),
                      const SizedBox(height: 12),
                      GtField(controller: _bank, label: 'Bank name', readOnly: locked),
                      const SizedBox(height: 10),
                      GtField(
                        controller: _account,
                        label: 'Account number',
                        readOnly: locked,
                        keyboardType: TextInputType.number,
                      ),
                      const SizedBox(height: 10),
                      GtField(
                        controller: _ifsc,
                        label: 'IFSC code',
                        readOnly: locked,
                        textCapitalization: TextCapitalization.characters,
                      ),
                      const SizedBox(height: 10),
                      GtField(controller: _address, label: 'Address', readOnly: locked, maxLines: 3),
                    ],
                  ),
                ),
                if (_editing) ...[
                  const SizedBox(height: 16),
                  SizedBox(
                    height: 48,
                    child: ElevatedButton(
                      onPressed: _saving ? null : _save,
                      child: Text(_saving ? 'Saving…' : 'Save changes'),
                    ),
                  ),
                ],
              ],
            ),
    );
  }
}
