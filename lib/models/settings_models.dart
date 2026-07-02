class UserPreferences {
  const UserPreferences({
    required this.userId,
    required this.dailyGoalMinutes,
    required this.notificationEnabled,
    required this.preferredPracticeType,
    required this.learningLevel,
    required this.uiLanguage,
    required this.updatedAt,
  });

  final int userId;
  final int dailyGoalMinutes;
  final bool notificationEnabled;
  final String preferredPracticeType;
  final String learningLevel;
  final String uiLanguage;
  final String updatedAt;

  factory UserPreferences.defaults() {
    return const UserPreferences(
      userId: 0,
      dailyGoalMinutes: 30,
      notificationEnabled: true,
      preferredPracticeType: 'filling',
      learningLevel: 'beginner',
      uiLanguage: 'zh-TW',
      updatedAt: '',
    );
  }

  factory UserPreferences.fromJson(Map<String, dynamic> json) {
    return UserPreferences(
      userId: _intValue(json['user_id']),
      dailyGoalMinutes: _intValue(json['daily_goal_minutes'], fallback: 30),
      notificationEnabled: _boolValue(
        json['notification_enabled'],
        fallback: true,
      ),
      preferredPracticeType: (json['preferred_practice_type'] ?? 'filling')
          .toString(),
      learningLevel: (json['learning_level'] ?? 'beginner').toString(),
      uiLanguage: (json['ui_language'] ?? 'zh-TW').toString(),
      updatedAt: (json['updated_at'] ?? '').toString(),
    );
  }

  UserPreferences copyWith({
    int? dailyGoalMinutes,
    bool? notificationEnabled,
    String? preferredPracticeType,
    String? learningLevel,
    String? uiLanguage,
  }) {
    return UserPreferences(
      userId: userId,
      dailyGoalMinutes: dailyGoalMinutes ?? this.dailyGoalMinutes,
      notificationEnabled: notificationEnabled ?? this.notificationEnabled,
      preferredPracticeType:
          preferredPracticeType ?? this.preferredPracticeType,
      learningLevel: learningLevel ?? this.learningLevel,
      uiLanguage: uiLanguage ?? this.uiLanguage,
      updatedAt: updatedAt,
    );
  }
}

class UserDeviceSession {
  const UserDeviceSession({
    required this.id,
    required this.deviceId,
    required this.deviceName,
    required this.ipAddress,
    required this.userAgent,
    required this.createdAt,
    required this.lastSeenAt,
    required this.expiresAt,
    required this.isCurrent,
  });

  final int id;
  final String deviceId;
  final String deviceName;
  final String ipAddress;
  final String userAgent;
  final String createdAt;
  final String lastSeenAt;
  final String expiresAt;
  final bool isCurrent;

  factory UserDeviceSession.fromJson(Map<String, dynamic> json) {
    return UserDeviceSession(
      id: _intValue(json['id']),
      deviceId: (json['device_id'] ?? '').toString(),
      deviceName: (json['device_name'] ?? '').toString(),
      ipAddress: (json['ip_address'] ?? '').toString(),
      userAgent: (json['user_agent'] ?? '').toString(),
      createdAt: (json['created_at'] ?? '').toString(),
      lastSeenAt: (json['last_seen_at'] ?? '').toString(),
      expiresAt: (json['expires_at'] ?? '').toString(),
      isCurrent: _boolValue(json['is_current']),
    );
  }
}

int _intValue(dynamic value, {int fallback = 0}) {
  if (value == null) return fallback;
  if (value is int) return value;
  return int.tryParse(value.toString()) ?? fallback;
}

bool _boolValue(dynamic value, {bool fallback = false}) {
  if (value == null) return fallback;
  if (value is bool) return value;
  if (value is num) return value != 0;
  final text = value.toString().toLowerCase();
  if (text == 'true' || text == '1' || text == 'yes') return true;
  if (text == 'false' || text == '0' || text == 'no') return false;
  return fallback;
}
