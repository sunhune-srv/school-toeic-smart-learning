import 'api_client.dart';

class SettingsService {
  SettingsService(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> getCurrentUser({
    required String accessToken,
  }) async {
    final response = await _client.get('/user/me', bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> updateCurrentUser({
    required String name,
    required String email,
    required String accessToken,
  }) async {
    final response = await _client.postJson('/user/me', {
      'name': name,
      'email': email,
    }, bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> updatePassword({
    required String currentPassword,
    required String newPassword,
    required bool logoutOtherDevices,
    required String accessToken,
  }) async {
    final response = await _client.postJson('/user/password', {
      'current_password': currentPassword,
      'new_password': newPassword,
      'logout_other_devices': logoutOtherDevices,
    }, bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> getPreferences({
    required String accessToken,
  }) async {
    final response = await _client.get(
      '/user/preferences',
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> updatePreferences({
    required int dailyGoalMinutes,
    required bool notificationEnabled,
    required String preferredPracticeType,
    required String learningLevel,
    required String uiLanguage,
    required String accessToken,
  }) async {
    final response = await _client.postJson('/user/preferences', {
      'daily_goal_minutes': dailyGoalMinutes,
      'notification_enabled': notificationEnabled,
      'preferred_practice_type': preferredPracticeType,
      'learning_level': learningLevel,
      'ui_language': uiLanguage,
    }, bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> getDevices({required String accessToken}) async {
    final response = await _client.get(
      '/user/devices',
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> revokeDevice({
    required int sessionId,
    required String accessToken,
  }) async {
    final response = await _client.postJson('/user/devices/revoke', {
      'session_id': sessionId,
    }, bearerToken: accessToken);
    return response.jsonMap;
  }
}
