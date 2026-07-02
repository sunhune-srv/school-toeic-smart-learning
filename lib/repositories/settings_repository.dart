import '../models/auth_models.dart';
import '../models/settings_models.dart';
import '../services/settings_service.dart';

class SettingsRepository {
  const SettingsRepository(this._service);

  final SettingsService _service;

  Future<AuthUser> getCurrentUser({required String accessToken}) async {
    final data = await _service.getCurrentUser(accessToken: accessToken);
    final payload = _requireSuccess(data);
    return _parseUser(payload);
  }

  Future<AuthUser> updateCurrentUser({
    required String name,
    required String email,
    required String accessToken,
  }) async {
    final data = await _service.updateCurrentUser(
      name: name,
      email: email,
      accessToken: accessToken,
    );
    final payload = _requireSuccess(data);
    return _parseUser(payload);
  }

  Future<void> updatePassword({
    required String currentPassword,
    required String newPassword,
    required bool logoutOtherDevices,
    required String accessToken,
  }) async {
    final data = await _service.updatePassword(
      currentPassword: currentPassword,
      newPassword: newPassword,
      logoutOtherDevices: logoutOtherDevices,
      accessToken: accessToken,
    );
    _requireSuccess(data);
  }

  Future<UserPreferences> getPreferences({required String accessToken}) async {
    final data = await _service.getPreferences(accessToken: accessToken);
    final payload = _requireSuccess(data);
    final preferences = payload['preferences'];
    if (preferences is Map) {
      return UserPreferences.fromJson(Map<String, dynamic>.from(preferences));
    }
    return UserPreferences.defaults();
  }

  Future<UserPreferences> updatePreferences({
    required UserPreferences preferences,
    required String accessToken,
  }) async {
    final data = await _service.updatePreferences(
      dailyGoalMinutes: preferences.dailyGoalMinutes,
      notificationEnabled: preferences.notificationEnabled,
      preferredPracticeType: preferences.preferredPracticeType,
      learningLevel: preferences.learningLevel,
      uiLanguage: preferences.uiLanguage,
      accessToken: accessToken,
    );
    final payload = _requireSuccess(data);
    final rawPreferences = payload['preferences'];
    if (rawPreferences is Map) {
      return UserPreferences.fromJson(
        Map<String, dynamic>.from(rawPreferences),
      );
    }
    return preferences;
  }

  Future<List<UserDeviceSession>> getDevices({
    required String accessToken,
  }) async {
    final data = await _service.getDevices(accessToken: accessToken);
    final payload = _requireSuccess(data);
    return ((payload['devices'] as List?) ?? [])
        .map(
          (item) => UserDeviceSession.fromJson(Map<String, dynamic>.from(item)),
        )
        .toList();
  }

  Future<void> revokeDevice({
    required int sessionId,
    required String accessToken,
  }) async {
    final data = await _service.revokeDevice(
      sessionId: sessionId,
      accessToken: accessToken,
    );
    _requireSuccess(data);
  }

  Map<String, dynamic> _requireSuccess(Map<String, dynamic> envelope) {
    if (envelope['status'] != true) {
      throw Exception(envelope['msg'] ?? '設定操作失敗');
    }
    final data = envelope['data'];
    if (data is Map<String, dynamic>) return data;
    if (data is Map) return Map<String, dynamic>.from(data);
    return <String, dynamic>{};
  }

  AuthUser _parseUser(Map<String, dynamic> payload) {
    final rawUser = payload['user'] is Map ? payload['user'] : payload;
    if (rawUser is! Map) {
      throw const FormatException('伺服器回應缺少使用者資料');
    }
    return AuthUser.fromJson(Map<String, dynamic>.from(rawUser));
  }
}
