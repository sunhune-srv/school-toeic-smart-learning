import '../models/auth_models.dart';
import '../services/api_client.dart';
import '../services/auth_service.dart';

class AuthRepository {
  AuthRepository(this._service);

  final AuthService _service;

  Future<AuthSession> login({
    required String account,
    required String password,
  }) async {
    final response = await _service.login(account: account, password: password);
    final data = _requireSuccess(response);
    final session = AuthSession.fromData(data);

    if (session.tokens.accessToken.isEmpty) {
      throw const AuthException('登入回應缺少 access token');
    }

    return session;
  }

  Future<AuthSession> register({
    required String account,
    required String password,
    required String name,
    required String email,
  }) async {
    final response = await _service.register(
      account: account,
      password: password,
      name: name,
      email: email,
    );
    final data = _requireSuccess(response);
    final session = AuthSession.fromData(data);

    if (session.tokens.accessToken.isEmpty) {
      throw const AuthException('註冊回應缺少 access token');
    }

    return session;
  }

  Future<AuthUser> checkStatus(String accessToken) async {
    final response = await _service.status(accessToken);
    final data = _requireSuccess(response);

    if (data['logged_in'] == false) {
      throw const AuthException('登入狀態已失效', errorCode: 'AUTH_LOGGED_OUT');
    }

    return _parseUser(data);
  }

  Future<AuthUser> getCurrentUser(String accessToken) async {
    final response = await _service.getCurrentUser(accessToken);
    final data = _requireSuccess(response);

    return _parseUser(data);
  }

  Future<void> logout(AuthTokens tokens) async {
    final response = await _service.logout(tokens.accessToken);
    _requireSuccess(response);
  }

  Map<String, dynamic> _requireSuccess(ApiResponse response) {
    Map<String, dynamic> envelope;

    try {
      envelope = response.jsonMap;
    } on FormatException {
      throw AuthException(
        response.isHttpOk ? '伺服器回應格式錯誤' : '伺服器發生錯誤，請稍後再試',
        statusCode: response.statusCode,
      );
    }

    final success = envelope['status'] == true;
    if (!response.isHttpOk || !success) {
      final message = envelope['msg']?.toString().trim();

      throw AuthException(
        message == null || message.isEmpty ? '操作失敗，請稍後再試' : message,
        errorCode: envelope['code']?.toString(),
        statusCode: response.statusCode,
      );
    }

    final data = envelope['data'];
    if (data == null) return <String, dynamic>{};

    if (data is Map<String, dynamic>) return data;
    if (data is Map) return Map<String, dynamic>.from(data);

    throw const AuthException('伺服器回應資料格式錯誤');
  }

  AuthUser _parseUser(Map<String, dynamic> data) {
    final rawUser = data['user'] is Map ? data['user'] : data;

    if (rawUser is! Map) {
      throw const AuthException('伺服器回應缺少使用者資料');
    }

    return AuthUser.fromJson(Map<String, dynamic>.from(rawUser));
  }
}

class AuthException implements Exception {
  const AuthException(this.message, {this.errorCode, this.statusCode});

  final String message;
  final String? errorCode;
  final int? statusCode;
}
