import 'package:flutter/foundation.dart';

import '../models/progress_models.dart';
import '../repositories/progress_repository.dart';

class ProgressProvider extends ChangeNotifier {
  ProgressProvider(this._repository, {required String? accessToken})
    : _accessToken = accessToken;

  final ProgressRepository _repository;
  String? _accessToken;

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  bool _isRefreshing = false;
  bool get isRefreshing => _isRefreshing;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  ProgressOverview? _overview;
  ProgressOverview? get overview => _overview;

  void updateAccessToken(String? accessToken) {
    _accessToken = accessToken;
  }

  Future<void> loadOverview() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _overview = await _repository.loadOverview(accessToken: token);
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> refreshOverview() async {
    _isRefreshing = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _overview = await _repository.loadOverview(accessToken: token);
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isRefreshing = false;
      notifyListeners();
    }
  }

  String _requireToken() {
    final token = _accessToken;
    if (token == null || token.isEmpty) {
      throw Exception('登入狀態已失效，請重新登入後再查看學習進度');
    }
    return token;
  }
}
