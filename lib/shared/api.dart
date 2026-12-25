import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:pawpal/models/user.dart';
import 'package:pawpal/myconfig.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// A problem with a message that can be shown to the user.
class ApiException implements Exception {
  final String message;
  const ApiException(this.message);

  @override
  String toString() => message;
}

/// Every call to the server goes through here: it adds the login token, waits
/// at most [timeout] and turns network problems into an [ApiException].
class Api {
  static const _tokenKey = 'token';
  static const timeout = Duration(seconds: 30);

  static http.Client client = http.Client();

  /// Called when the server no longer accepts the saved login.
  static VoidCallback? onSessionExpired;

  static String? _token;

  // Added to photo addresses, so a new profile photo shows straight away.
  static int _photoVersion = DateTime.now().millisecondsSinceEpoch;

  static Uri _uri(String file, [Map<String, String>? query]) => Uri.parse(
    '${MyConfig.baseUrl}/pawpal/api/$file',
  ).replace(queryParameters: query);

  static String imageUrl(String? path) => _uri(path ?? '').toString();

  static String profilePhotoUrl(String? userId) =>
      _uri('profiles/profile_$userId.jpg', {'v': '$_photoVersion'}).toString();

  static void profilePhotoChanged() => _photoVersion++;

  static Future<Map<String, dynamic>> get(
    String file, [
    Map<String, String>? query,
  ]) => _send((headers) => client.get(_uri(file, query), headers: headers));

  static Future<Map<String, dynamic>> post(
    String file,
    Map<String, String> body,
  ) =>
      _send((headers) => client.post(_uri(file), headers: headers, body: body));

  /// Returns the server's answer when it worked, throws otherwise.
  static Future<Map<String, dynamic>> _send(
    Future<http.Response> Function(Map<String, String> headers) request,
  ) async {
    final token = _token;
    final http.Response response;
    try {
      response = await request({
        if (token != null) 'Authorization': 'Bearer $token',
      }).timeout(timeout);
    } on TimeoutException {
      throw const ApiException('The server took too long. Please try again.');
    } catch (_) {
      throw const ApiException(
        'No connection to the server. Check your internet and try again.',
      );
    }

    Object? answer;
    try {
      answer = jsonDecode(response.body);
    } on FormatException {
      answer = null;
    }
    if (response.statusCode == 401 && token != null && token == _token) {
      await _forgetToken();
      onSessionExpired?.call();
    }
    if (answer is Map<String, dynamic>) {
      if (answer['success'] == true) return answer;
      final message = answer['message'];
      if (message is String && message.isNotEmpty) throw ApiException(message);
    }
    throw const ApiException('Something went wrong. Please try again.');
  }

  // ---------- login ----------

  static Future<User> login(String email, String password) async {
    final answer = await post('login_user.php', {
      'email': email,
      'password': password,
    });
    final token = answer['token'].toString();
    _token = token;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
    return User.fromJson(answer['data'][0]);
  }

  /// The user who logged in on this phone before, or null.
  static Future<User?> savedUser() async {
    final prefs = await SharedPreferences.getInstance();
    // Older versions kept the password and only a user id.
    await prefs.remove('password');
    await prefs.remove('userId');
    _token = prefs.getString(_tokenKey);
    return _token == null ? null : profile();
  }

  static Future<User> profile() async {
    final answer = await get('get_user_profile.php');
    return User.fromJson(answer['data'][0]);
  }

  static Future<void> logout() async {
    if (_token == null) return;
    // This phone forgets the login even without internet. The request already
    // carries the token, and there is nothing to do if it fails.
    post('logout_user.php', {}).ignore();
    await _forgetToken();
  }

  static Future<void> _forgetToken() async {
    _token = null;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
  }
}
