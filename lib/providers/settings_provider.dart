import 'package:flutter/foundation.dart';

import '../models/auth_models.dart';
import '../models/settings_models.dart';
import '../repositories/settings_repository.dart';

class SettingsProvider extends ChangeNotifier {
  SettingsProvider(
    this._repository, {
    required String? accessToken,
    AuthUser? currentUser,
    required ValueChanged<AuthUser> onUserUpdated,
  }) : _accessToken = accessToken,
       _profile = currentUser,
       _onUserUpdated = onUserUpdated;

  final SettingsRepository _repository;
  final ValueChanged<AuthUser> _onUserUpdated;
  String? _accessToken;

  AuthUser? _profile;
  AuthUser? get profile => _profile;

  UserPreferences _preferences = UserPreferences.defaults();
  UserPreferences get preferences => _preferences;

  List<UserDeviceSession> _devices = const [];
  List<UserDeviceSession> get devices => List.unmodifiable(_devices);

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  bool _isSavingProfile = false;
  bool get isSavingProfile => _isSavingProfile;

  bool _isSavingPreferences = false;
  bool get isSavingPreferences => _isSavingPreferences;

  bool _isChangingPassword = false;
  bool get isChangingPassword => _isChangingPassword;

  bool _isLoadingDevices = false;
  bool get isLoadingDevices => _isLoadingDevices;

  int? _revokingDeviceId;
  int? get revokingDeviceId => _revokingDeviceId;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  String? _successMessage;
  String? get successMessage => _successMessage;

  void updateSession({String? accessToken, AuthUser? currentUser}) {
    _accessToken = accessToken;
    if (currentUser != null) {
      _profile = currentUser;
    }
  }

  Future<void> loadSettings() async {
    _isLoading = true;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _profile = await _repository.getCurrentUser(accessToken: token);
      _preferences = await _repository.getPreferences(accessToken: token);
      _devices = await _repository.getDevices(accessToken: token);
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> updateProfile({
    required String name,
    required String email,
  }) async {
    _isSavingProfile = true;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      final updatedUser = await _repository.updateCurrentUser(
        name: name,
        email: email,
        accessToken: token,
      );
      _profile = updatedUser;
      _onUserUpdated(updatedUser);
      _successMessage = '個人資料已更新';
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isSavingProfile = false;
      notifyListeners();
    }
  }

  Future<void> updatePreferences(UserPreferences preferences) async {
    _isSavingPreferences = true;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _preferences = await _repository.updatePreferences(
        preferences: preferences,
        accessToken: token,
      );
      _successMessage = '偏好設定已儲存';
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isSavingPreferences = false;
      notifyListeners();
    }
  }

  Future<void> changePassword({
    required String currentPassword,
    required String newPassword,
    required bool logoutOtherDevices,
  }) async {
    _isChangingPassword = true;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      await _repository.updatePassword(
        currentPassword: currentPassword,
        newPassword: newPassword,
        logoutOtherDevices: logoutOtherDevices,
        accessToken: token,
      );
      _successMessage = '密碼已更新';
      if (logoutOtherDevices) {
        await loadDevices();
      }
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isChangingPassword = false;
      notifyListeners();
    }
  }

  Future<void> loadDevices() async {
    _isLoadingDevices = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _devices = await _repository.getDevices(accessToken: token);
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoadingDevices = false;
      notifyListeners();
    }
  }

  Future<void> revokeDevice(int sessionId) async {
    _revokingDeviceId = sessionId;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      await _repository.revokeDevice(sessionId: sessionId, accessToken: token);
      _devices = await _repository.getDevices(accessToken: token);
      _successMessage = '裝置已撤銷';
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _revokingDeviceId = null;
      notifyListeners();
    }
  }

  void clearMessages() {
    if (_errorMessage == null && _successMessage == null) return;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();
  }

  String _requireToken() {
    final token = _accessToken;
    if (token == null || token.isEmpty) {
      throw Exception('登入狀態已失效，請重新登入後再管理設定');
    }
    return token;
  }
}
