import 'api_client.dart';

class AuthService {
  AuthService(this._client);

  final ApiClient _client;

  Future<ApiResponse> register({
    required String account,
    required String password,
    required String name,
    required String email,
    String? deviceId,
    String deviceName = 'Flutter App',
  }) {
    return _client.postJson('/auth/register', {
      'account': account,
      'password': password,
      'name': name,
      'email': email,
      if (deviceId != null && deviceId.isNotEmpty) 'device_id': deviceId,
      'device_name': deviceName,
    });
  }

  Future<ApiResponse> login({
    required String account,
    required String password,
    String? deviceId,
    String deviceName = 'Flutter App',
  }) {
    return _client.postJson('/auth/login', {
      'account': account,
      'password': password,
      if (deviceId != null && deviceId.isNotEmpty) 'device_id': deviceId,
      'device_name': deviceName,
    });
  }

  Future<ApiResponse> status(String accessToken) {
    return _client.get('/auth/status', bearerToken: accessToken);
  }

  Future<ApiResponse> getCurrentUser(String accessToken) {
    return _client.get('/user/me', bearerToken: accessToken);
  }

  Future<ApiResponse> logout(String accessToken) {
    return _client.postJson('/auth/logout', {}, bearerToken: accessToken);
  }

  Future<ApiResponse> logoutAll({
    required String accessToken,
    bool keepCurrent = false,
  }) {
    return _client.postJson('/auth/logout-all', {
      'keep_current': keepCurrent,
    }, bearerToken: accessToken);
  }
}
