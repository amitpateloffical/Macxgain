import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import 'config.dart';

class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.body});

  final String message;
  final int? statusCode;
  final dynamic body;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({String? this._token});

  String? _token; // Bearer from /login (same as web access_token)

  /// Set false to silence terminal API logs.
  static bool logEnabled = true;

  void setToken(String? token) => _token = token;

  Uri _uri(String path, [Map<String, String>? query]) {
    final clean = path.startsWith('/') ? path.substring(1) : path;
    return Uri.parse('${AppConfig.apiBaseUrl}/$clean').replace(queryParameters: query);
  }

  Map<String, String> _headers({bool json = true}) {
    final h = <String, String>{
      'Accept': 'application/json',
      if (json) 'Content-Type': 'application/json',
      'X-App-Client': AppConfig.mobileAppClient,
      'X-App-Key': AppConfig.mobileAppKey,
    };
    if (_token != null && _token!.isNotEmpty) {
      h['Authorization'] = 'Bearer $_token';
    }
    return h;
  }

  Map<String, String> _safeHeaders(Map<String, String> headers) {
    final copy = Map<String, String>.from(headers);
    final auth = copy['Authorization'];
    if (auth != null && auth.length > 20) {
      copy['Authorization'] = '${auth.substring(0, 14)}…***';
    }
    if (copy.containsKey('X-App-Key')) {
      copy['X-App-Key'] = '***';
    }
    return copy;
  }

  Object? _safeBody(Object? body) {
    if (body is! Map) return body;
    final copy = Map<String, dynamic>.from(
      body.map((k, v) => MapEntry(k.toString(), v)),
    );
    for (final key in ['password', 'password_confirmation', 'current_password', 'otp']) {
      if (copy.containsKey(key) && copy[key] != null) {
        copy[key] = '***';
      }
    }
    return copy;
  }

  String _pretty(dynamic data) {
    try {
      if (data == null) return 'null';
      if (data is String) {
        try {
          return const JsonEncoder.withIndent('  ').convert(jsonDecode(data));
        } catch (_) {
          return data;
        }
      }
      return const JsonEncoder.withIndent('  ').convert(data);
    } catch (_) {
      return data.toString();
    }
  }

  void _logRequest({
    required String method,
    required Uri uri,
    required Map<String, String> headers,
    Object? body,
    Map<String, String>? multipartFields,
    String? multipartFile,
  }) {
    if (!logEnabled) return;
    final buf = StringBuffer()
      ..writeln('')
      ..writeln('╔══════════════════════════════════════════════════════════')
      ..writeln('║  API REQUEST')
      ..writeln('╠══════════════════════════════════════════════════════════')
      ..writeln('║  $method  $uri')
      ..writeln('║  Headers: ${_pretty(_safeHeaders(headers)).replaceAll('\n', '\n║           ')}');
    if (body != null) {
      buf.writeln('║  Body:');
      for (final line in _pretty(_safeBody(body)).split('\n')) {
        buf.writeln('║    $line');
      }
    }
    if (multipartFields != null) {
      buf.writeln('║  Multipart fields: ${_pretty(multipartFields).replaceAll('\n', '\n║    ')}');
    }
    if (multipartFile != null) {
      buf.writeln('║  File: $multipartFile');
    }
    buf.writeln('╚══════════════════════════════════════════════════════════');
    debugPrint(buf.toString());
  }

  void _logResponse({
    required String method,
    required Uri uri,
    required http.Response res,
    required dynamic data,
    required int ms,
  }) {
    if (!logEnabled) return;
    final ok = res.statusCode >= 200 && res.statusCode < 300;
    final buf = StringBuffer()
      ..writeln('')
      ..writeln('╔══════════════════════════════════════════════════════════')
      ..writeln('║  API RESPONSE  ${ok ? '✅' : '❌'}  ${res.statusCode}  (${ms}ms)')
      ..writeln('╠══════════════════════════════════════════════════════════')
      ..writeln('║  $method  $uri')
      ..writeln('║  Body:');
    final pretty = _pretty(data);
    final lines = pretty.split('\n');
    final maxLines = 80;
    for (var i = 0; i < lines.length && i < maxLines; i++) {
      buf.writeln('║    ${lines[i]}');
    }
    if (lines.length > maxLines) {
      buf.writeln('║    … (${lines.length - maxLines} more lines truncated)');
    }
    buf.writeln('╚══════════════════════════════════════════════════════════');
    debugPrint(buf.toString());
  }

  Future<dynamic> get(String path, {Map<String, String>? query}) async {
    final uri = _uri(path, query);
    final headers = _headers();
    _logRequest(method: 'GET', uri: uri, headers: headers);
    final started = DateTime.now();
    final res = await http.get(uri, headers: headers);
    return _decode(res, method: 'GET', uri: uri, started: started);
  }

  Future<dynamic> post(String path, {Object? body}) async {
    final uri = _uri(path);
    final headers = _headers();
    _logRequest(method: 'POST', uri: uri, headers: headers, body: body);
    final started = DateTime.now();
    final res = await http.post(
      uri,
      headers: headers,
      body: body == null ? null : jsonEncode(body),
    );
    return _decode(res, method: 'POST', uri: uri, started: started);
  }

  Future<dynamic> postMultipart(
    String path, {
    required Map<String, String> fields,
    required String fileField,
    required String filePath,
    String filename = 'receipt.jpg',
  }) {
    return postMultipartFiles(
      path,
      fields: fields,
      files: {fileField: (path: filePath, filename: filename)},
    );
  }

  /// Multiple file fields (KYC / profile update).
  Future<dynamic> postMultipartFiles(
    String path, {
    required Map<String, String> fields,
    Map<String, ({String path, String filename})> files = const {},
  }) async {
    final uri = _uri(path);
    final headers = _headers(json: false);
    _logRequest(
      method: 'POST (multipart)',
      uri: uri,
      headers: headers,
      multipartFields: fields,
      multipartFile: files.entries.map((e) => '${e.key}=${e.value.filename}').join(', '),
    );
    final started = DateTime.now();
    final req = http.MultipartRequest('POST', uri);
    req.headers.addAll(headers);
    req.fields.addAll(fields);
    for (final e in files.entries) {
      req.files.add(await http.MultipartFile.fromPath(
        e.key,
        e.value.path,
        filename: e.value.filename,
      ));
    }
    final streamed = await req.send();
    final res = await http.Response.fromStream(streamed);
    return _decode(res, method: 'POST (multipart)', uri: uri, started: started);
  }

  dynamic _decode(
    http.Response res, {
    required String method,
    required Uri uri,
    required DateTime started,
  }) {
    final ms = DateTime.now().difference(started).inMilliseconds;
    dynamic data;
    try {
      data = res.body.isEmpty ? null : jsonDecode(res.body);
    } catch (_) {
      data = res.body;
    }

    _logResponse(method: method, uri: uri, res: res, data: data, ms: ms);

    if (res.statusCode >= 200 && res.statusCode < 300) {
      return data;
    }

    String message = 'Request failed (${res.statusCode})';
    if (data is Map) {
      message = (data['message'] ??
              data['error'] ??
              (data['errors'] is Map ? data['errors'].toString() : null) ??
              message)
          .toString();
    }
    throw ApiException(message, statusCode: res.statusCode, body: data);
  }
}
