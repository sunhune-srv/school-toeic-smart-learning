import 'package:flutter/foundation.dart';

import '../models/daily_task_models.dart';
import '../repositories/daily_task_repository.dart';

class DailyTaskProvider extends ChangeNotifier {
  DailyTaskProvider(this._repository, {required String? accessToken})
    : _accessToken = accessToken;

  final DailyTaskRepository _repository;
  String? _accessToken;

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  bool _isRefreshing = false;
  bool get isRefreshing => _isRefreshing;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  DailyTask? _today;
  DailyTask? get today => _today;

  List<DailyTaskRule> _rules = const [];
  List<DailyTaskRule> get rules => List.unmodifiable(_rules);

  void updateAccessToken(String? accessToken) {
    _accessToken = accessToken;
  }

  Future<void> loadToday() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _today = await _repository.getToday(accessToken: token);
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> refreshToday() async {
    _isRefreshing = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _today = await _repository.getToday(accessToken: token);
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isRefreshing = false;
      notifyListeners();
    }
  }

  Future<void> recalculateToday() async {
    _isRefreshing = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _today = await _repository.recalculateToday(accessToken: token);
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
      throw Exception('登入逾時，重新登入後再查看今日任務');
    }
    return token;
  }
}
