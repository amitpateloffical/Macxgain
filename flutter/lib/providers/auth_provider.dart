import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../core/api_client.dart';
import '../models/user.dart';

class AuthProvider extends ChangeNotifier {
  AuthProvider() {
    _bootstrap();
  }

  final ApiClient api = ApiClient();

  bool ready = false;
  bool busy = false;
  String? error;
  String? token;
  AppUser? user;

  bool get isLoggedIn => token != null && token!.isNotEmpty && user != null;

  Future<void> _bootstrap() async {
    final prefs = await SharedPreferences.getInstance();
    token = prefs.getString('access_token');
    final raw = prefs.getString('userData');
    if (token != null && raw != null) {
      try {
        user = AppUser.fromJson(jsonDecode(raw) as Map<String, dynamic>);
        api.setToken(token);
      } catch (_) {
        await logout(silent: true);
      }
    }
    ready = true;
    notifyListeners();
  }

  Future<bool> login(String email, String password) async {
    busy = true;
    error = null;
    notifyListeners();
    try {
      final data = await api.post('/login', body: {
        'email': email.trim(),
        'password': password,
      });

      if (data is Map && data['requires_otp'] == true) {
        error = 'Admin OTP login is web-only for now. Use a user account in the app.';
        return false;
      }

      final access = data is Map ? data['access_token']?.toString() : null;
      final userMap = data is Map ? data['user'] : null;
      if (access == null || userMap is! Map) {
        error = 'Invalid login response';
        return false;
      }

      final parsed = AppUser.fromJson(Map<String, dynamic>.from(userMap));
      if (parsed.isAdmin) {
        error = 'Admin accounts should use the website. This app is for users.';
        return false;
      }

      token = access;
      user = parsed;
      api.setToken(token);

      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('access_token', access);
      await prefs.setString('userData', jsonEncode(parsed.toJson()));
      return true;
    } on ApiException catch (e) {
      error = e.message;
      return false;
    } catch (e) {
      error = e.toString();
      return false;
    } finally {
      busy = false;
      notifyListeners();
    }
  }

  Future<void> refreshBalance() async {
    if (user == null) return;
    try {
      final data = await api.post('/total_b', body: {'id': user!.id});
      if (data is Map && data['total_balance'] != null) {
        final bal = data['total_balance'] is num
            ? data['total_balance'] as num
            : num.tryParse('${data['total_balance']}');
        user = user!.copyWith(totalBalance: bal);
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('userData', jsonEncode(user!.toJson()));
        notifyListeners();
      }
    } catch (_) {
      // non-fatal
    }
  }

  Future<void> logout({bool silent = false}) async {
    try {
      if (token != null) {
        await api.post('/logout');
      }
    } catch (_) {}
    token = null;
    user = null;
    api.setToken(null);
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('access_token');
    await prefs.remove('userData');
    if (!silent) notifyListeners();
  }
}
