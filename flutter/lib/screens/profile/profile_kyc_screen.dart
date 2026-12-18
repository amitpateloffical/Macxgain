import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/config.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/gt_ui.dart';
import 'profile_widgets.dart';

class ProfileKycScreen extends StatefulWidget {
  const ProfileKycScreen({super.key});

  @override
  State<ProfileKycScreen> createState() => _ProfileKycScreenState();
}

class _ProfileKycScreenState extends State<ProfileKycScreen> {
  bool _loading = true;
  bool _saving = false;
  bool _editing = false;
  String? _error;
  Map<String, dynamic> _data = {};

  final _aadhar = TextEditingController();
  final _pan = TextEditingController();
  final _picker = ImagePicker();

  String? _aadharFront;
  String? _aadharBack;
  String? _panCard;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _aadhar.dispose();
    _pan.dispose();
    super.dispose();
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
      _aadhar.text = '${_data['aadhar_number'] ?? ''}';
      _pan.text = '${_data['pan_number'] ?? ''}';
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  String _statusLabel() {
    final s = '${_data['kyc_status'] ?? 'not_submitted'}'.replaceAll('_', ' ');
    return s.toUpperCase();
  }

  String? _storageUrl(dynamic path) {
    if (path == null) return null;
    final p = path.toString();
    if (p.isEmpty) return null;
    if (p.startsWith('http')) return p;
    return 'https://good-trade.online/storage/$p';
  }

  Future<void> _pick(String which) async {
    final file = await _picker.pickImage(source: ImageSource.gallery, imageQuality: 85);
    if (file == null) return;
    setState(() {
      if (which == 'front') _aadharFront = file.path;
      if (which == 'back') _aadharBack = file.path;
      if (which == 'pan') _panCard = file.path;
    });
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
      final files = <String, ({String path, String filename})>{};
      if (_aadharFront != null) {
        files['aadhar_front_image'] = (path: _aadharFront!, filename: 'aadhar_front.jpg');
      }
      if (_aadharBack != null) {
        files['aadhar_back_image'] = (path: _aadharBack!, filename: 'aadhar_back.jpg');
      }
      if (_panCard != null) {
        files['pan_card_image'] = (path: _panCard!, filename: 'pan.jpg');
      }

      await context.read<AuthProvider>().api.postMultipartFiles(
        '/update-profile/$encodedId',
        fields: {
          'id': '$id',
          'name': '${_data['name'] ?? ''}',
          'email': '${_data['email'] ?? ''}',
          'phone': '${_data['phone'] ?? ''}',
          'role': '${_data['role'] ?? ''}',
          'bank_name': '${_data['bank_name'] ?? ''}',
          'account_no': '${_data['account_no'] ?? ''}',
          'ifsc_code': '${_data['ifsc_code'] ?? ''}',
          'address': '${_data['address'] ?? ''}',
          'aadhar_number': _aadhar.text.trim(),
          'pan_number': _pan.text.trim().toUpperCase(),
        },
        files: files,
      );
      if (!mounted) return;
      setState(() {
        _editing = false;
        _aadharFront = null;
        _aadharBack = null;
        _panCard = null;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('KYC details submitted')),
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

  Widget _docTile({
    required String title,
    required String? remote,
    required String? local,
    required VoidCallback onPick,
  }) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: GtColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: GoogleFonts.inter(fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          if (local != null)
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: Image.file(File(local), height: 120, width: double.infinity, fit: BoxFit.cover),
            )
          else if (remote != null)
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: Image.network(
                remote,
                height: 120,
                width: double.infinity,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => const Text('Image unavailable', style: TextStyle(color: GtColors.muted)),
              ),
            )
          else
            Text('No document uploaded', style: GoogleFonts.inter(color: GtColors.muted, fontSize: 13)),
          if (_editing) ...[
            const SizedBox(height: 8),
            OutlinedButton.icon(
              onPressed: onPick,
              icon: const Icon(Icons.upload_rounded, size: 18),
              label: Text(local != null || remote != null ? 'Replace' : 'Upload'),
            ),
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return ProfileSubScaffold(
      title: 'KYC Documents',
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
            _editing ? (_saving ? 'Saving…' : 'Submit') : 'Edit',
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
                          color: GtColors.accentSoft,
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: const Icon(Icons.badge_outlined, color: GtColors.accentDeep),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('KYC Verification', style: GoogleFonts.inter(fontWeight: FontWeight.w800)),
                            Text(
                              'Aadhar, PAN & document status',
                              style: GoogleFonts.inter(fontSize: 12, color: GtColors.muted),
                            ),
                          ],
                        ),
                      ),
                      GtStatusPill(_statusLabel()),
                    ],
                  ),
                ),
                if (_error != null) ...[
                  const SizedBox(height: 10),
                  Text(_error!, style: const TextStyle(color: GtColors.danger)),
                ],
                const SizedBox(height: 14),
                GtField(
                  controller: _aadhar,
                  label: 'Aadhar number',
                  readOnly: !_editing,
                  keyboardType: TextInputType.number,
                ),
                const SizedBox(height: 10),
                GtField(
                  controller: _pan,
                  label: 'PAN number',
                  readOnly: !_editing,
                  textCapitalization: TextCapitalization.characters,
                ),
                const SizedBox(height: 14),
                _docTile(
                  title: 'Aadhar front',
                  remote: _storageUrl(_data['aadhar_front_image']),
                  local: _aadharFront,
                  onPick: () => _pick('front'),
                ),
                _docTile(
                  title: 'Aadhar back',
                  remote: _storageUrl(_data['aadhar_back_image']),
                  local: _aadharBack,
                  onPick: () => _pick('back'),
                ),
                _docTile(
                  title: 'PAN card',
                  remote: _storageUrl(_data['pan_card_image']),
                  local: _panCard,
                  onPick: () => _pick('pan'),
                ),
                if (_editing)
                  SizedBox(
                    height: 48,
                    child: ElevatedButton(
                      onPressed: _saving ? null : _save,
                      child: Text(_saving ? 'Submitting…' : 'Submit KYC'),
                    ),
                  ),
                const SizedBox(height: 8),
                Text(
                  AppConfig.siteName,
                  textAlign: TextAlign.center,
                  style: GoogleFonts.inter(fontSize: 11, color: GtColors.muted),
                ),
              ],
            ),
    );
  }
}
