class AuthUser {
  const AuthUser({
    required this.id,
    required this.account,
    required this.name,
    required this.email,
    required this.status,
    this.emailVerifiedAt,
  });

  final String id;
  final String account;
  final String name;
  final String email;
  final String status;
  final DateTime? emailVerifiedAt;

  factory AuthUser.fromJson(Map<String, dynamic> json) {
    return AuthUser(
      id: (json['id'] ?? json['user_id'] ?? '').toString(),
      account: (json['account'] ?? '').toString(),
      name: (json['name'] ?? '').toString(),
      email: (json['email'] ?? '').toString(),
      status: (json['status'] ?? '').toString(),
      emailVerifiedAt: _parseDateTime(json['email_verified_at']),
    );
  }
}

class AuthTokens {
  const AuthTokens({
    required this.accessToken,
    required this.accessTokenExpiresAt,
    required this.sessionId,
  });

  final String accessToken;
  final DateTime accessTokenExpiresAt;
  final String sessionId;

  bool get hasValidAccessToken {
    return accessToken.isNotEmpty &&
        accessTokenExpiresAt.isAfter(
          DateTime.now().add(const Duration(seconds: 30)),
        );
  }

  factory AuthTokens.fromAuthJson(Map<String, dynamic> json) {
    final expiresAt = _parseDateTime(json['expires_at']);
    final expiresIn = _seconds(json['expires_in']);

    return AuthTokens(
      accessToken: (json['access_token'] ?? '').toString(),
      accessTokenExpiresAt:
          expiresAt ??
          DateTime.now().add(Duration(seconds: expiresIn > 0 ? expiresIn : 0)),
      sessionId: (json['session_id'] ?? '').toString(),
    );
  }
}

class AuthSession {
  const AuthSession({required this.user, required this.tokens});

  final AuthUser user;
  final AuthTokens tokens;

  factory AuthSession.fromData(Map<String, dynamic> data) {
    final rawUser = data['user'];
    final rawAuth = data['auth'];

    if (rawUser is! Map) {
      throw const FormatException('Auth 回應缺少使用者資料');
    }

    if (rawAuth is! Map) {
      throw const FormatException('Auth 回應缺少 token 資料');
    }

    return AuthSession(
      user: AuthUser.fromJson(Map<String, dynamic>.from(rawUser)),
      tokens: AuthTokens.fromAuthJson(Map<String, dynamic>.from(rawAuth)),
    );
  }
}

DateTime? _parseDateTime(dynamic value) {
  if (value == null) return null;

  final text = value.toString().trim();
  if (text.isEmpty) return null;

  return DateTime.tryParse(text);
}

int _seconds(dynamic value) {
  if (value is int) return value;
  return int.tryParse(value?.toString() ?? '') ?? 0;
}
