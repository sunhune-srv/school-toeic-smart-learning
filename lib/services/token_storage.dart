import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../models/auth_models.dart';

class TokenStorage {
  TokenStorage({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  static const _accessTokenKey = 'auth_access_token';
  static const _accessExpiresAtKey = 'auth_access_expires_at';
  static const _sessionIdKey = 'auth_session_id';

  // 舊版欄位只用於清除歷史資料，避免 refresh token 殘留在裝置內。
  static const _legacyRefreshTokenKey = 'auth_refresh_token';
  static const _legacyRefreshExpiresAtKey = 'auth_refresh_expires_at';

  final FlutterSecureStorage _storage;

  Future<void> save(AuthTokens tokens) async {
    await Future.wait([
      _storage.write(key: _accessTokenKey, value: tokens.accessToken),
      _storage.write(
        key: _accessExpiresAtKey,
        value: tokens.accessTokenExpiresAt.toIso8601String(),
      ),
      _storage.write(key: _sessionIdKey, value: tokens.sessionId),
      _storage.delete(key: _legacyRefreshTokenKey),
      _storage.delete(key: _legacyRefreshExpiresAtKey),
    ]);
  }

  Future<AuthTokens?> read() async {
    final values = await Future.wait([
      _storage.read(key: _accessTokenKey),
      _storage.read(key: _accessExpiresAtKey),
      _storage.read(key: _sessionIdKey),
    ]);

    final accessToken = values[0];
    final accessExpiresAt = DateTime.tryParse(values[1] ?? '');

    if (accessToken == null || accessToken.isEmpty || accessExpiresAt == null) {
      return null;
    }

    return AuthTokens(
      accessToken: accessToken,
      accessTokenExpiresAt: accessExpiresAt,
      sessionId: values[2] ?? '',
    );
  }

  Future<void> clear() async {
    await Future.wait([
      _storage.delete(key: _accessTokenKey),
      _storage.delete(key: _accessExpiresAtKey),
      _storage.delete(key: _sessionIdKey),
      _storage.delete(key: _legacyRefreshTokenKey),
      _storage.delete(key: _legacyRefreshExpiresAtKey),
    ]);
  }
}
