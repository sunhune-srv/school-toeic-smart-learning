import 'package:flutter/foundation.dart';

import '../models/auth_models.dart';
import '../repositories/auth_repository.dart';
import '../services/token_storage.dart';

enum AuthStatus { initializing, authenticated, unauthenticated }

class AuthProvider extends ChangeNotifier {
  AuthProvider(this._repository, this._tokenStorage);

  final AuthRepository _repository;
  final TokenStorage _tokenStorage;

  AuthStatus _status = AuthStatus.initializing;
  AuthUser? _currentUser;
  AuthTokens? _tokens;
  bool _isLoading = false;
  String? _errorMessage;

  AuthStatus get status => _status;
  AuthUser? get currentUser => _currentUser;
  String? get accessToken => _tokens?.accessToken;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;

  Future<void> restoreSession() async {
    _status = AuthStatus.initializing;
    _errorMessage = null;
    notifyListeners();

    try {
      final tokens = await _tokenStorage.read();

      if (tokens == null || !tokens.hasValidAccessToken) {
        await _clearLocalSession();
        return;
      }

      final user = await _repository.checkStatus(tokens.accessToken);

      _tokens = tokens;
      _currentUser = user;
      _status = AuthStatus.authenticated;
      notifyListeners();
    } catch (_) {
      await _clearLocalSession();
    }
  }

  Future<bool> login({
    required String account,
    required String password,
  }) async {
    if (_isLoading) return false;

    _beginOperation();

    try {
      final session = await _repository.login(
        account: account,
        password: password,
      );

      await _saveSession(session);
      return true;
    } catch (error) {
      _errorMessage = _friendlyError(error);
      return false;
    } finally {
      _finishOperation();
    }
  }

  Future<bool> register({
    required String account,
    required String name,
    required String email,
    required String password,
  }) async {
    if (_isLoading) return false;

    _beginOperation();

    try {
      final session = await _repository.register(
        account: account,
        password: password,
        name: name,
        email: email,
      );

      await _saveSession(session);
      return true;
    } catch (error) {
      _errorMessage = _friendlyError(error);
      return false;
    } finally {
      _finishOperation();
    }
  }

  Future<void> logout() async {
    if (_isLoading) return;

    _beginOperation();

    try {
      final tokens = _tokens;
      if (tokens != null && tokens.accessToken.isNotEmpty) {
        try {
          await _repository.logout(tokens);
        } catch (_) {
          // 後端登出失敗時，仍需安全清除本機登入狀態。
        }
      }
    } finally {
      await _clearLocalSession();
      _finishOperation();
    }
  }

  void clearError() {
    if (_errorMessage == null) return;

    _errorMessage = null;
    notifyListeners();
  }

  void replaceCurrentUser(AuthUser user) {
    _currentUser = user;
    notifyListeners();
  }

  Future<void> _saveSession(AuthSession session) async {
    await _tokenStorage.save(session.tokens);

    _tokens = session.tokens;
    _currentUser = session.user;
    _errorMessage = null;
    _status = AuthStatus.authenticated;
  }

  Future<void> _clearLocalSession() async {
    await _tokenStorage.clear();
    _tokens = null;
    _currentUser = null;
    _errorMessage = null;
    _status = AuthStatus.unauthenticated;
    notifyListeners();
  }

  void _beginOperation() {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();
  }

  void _finishOperation() {
    _isLoading = false;
    notifyListeners();
  }

  String _friendlyError(Object error) {
    if (error is AuthException) {
      final code = error.errorCode;

      if (code == 'REGISTER_DISABLED') {
        return '目前系統未開放自行註冊，請聯絡管理者協助建立帳號。（REGISTER_DISABLED）';
      }

      if (code != null && code.isNotEmpty) {
        return '${error.message}（$code）';
      }

      return error.message;
    }

    return '連線或系統發生問題，請稍後再試。';
  }
}
