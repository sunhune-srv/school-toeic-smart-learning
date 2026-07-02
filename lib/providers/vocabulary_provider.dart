import 'package:flutter/foundation.dart';

import '../models/vocabulary_models.dart';
import '../repositories/vocabulary_repository.dart';

class VocabularyProvider extends ChangeNotifier {
  VocabularyProvider(this._repository, {required String? accessToken})
    : _accessToken = accessToken;

  final VocabularyRepository _repository;
  String? _accessToken;

  int _count = 10;
  int get count => _count;

  String _mode = 'zh_to_en';
  String get mode => _mode;

  bool _isLoadingSet = false;
  bool get isLoadingSet => _isLoadingSet;

  bool _isRefreshingSet = false;
  bool get isRefreshingSet => _isRefreshingSet;

  bool _isStartingPractice = false;
  bool get isStartingPractice => _isStartingPractice;

  bool _isSubmitting = false;
  bool get isSubmitting => _isSubmitting;

  bool _isSubmitted = false;
  bool get isSubmitted => _isSubmitted;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  VocabularySet? _currentSet;
  VocabularySet? get currentSet => _currentSet;

  VocabularyAttempt? _attempt;
  VocabularyAttempt? get attempt => _attempt;

  VocabularyResult? _result;
  VocabularyResult? get result => _result;

  final Map<int, String> _answers = {};
  Map<int, String> get answers => Map.unmodifiable(_answers);

  void updateAccessToken(String? accessToken) {
    _accessToken = accessToken;
  }

  void setCount(int count) {
    const validCounts = [5, 10, 15, 20];
    if (!validCounts.contains(count) || _count == count) return;
    _count = count;
    notifyListeners();
  }

  Future<void> loadCurrentSet() async {
    _isLoadingSet = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _currentSet = await _repository.getCurrentSet(accessToken: token);
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoadingSet = false;
      notifyListeners();
    }
  }

  Future<void> createSet({bool forceRefresh = true}) async {
    _isRefreshingSet = true;
    _errorMessage = null;
    _attempt = null;
    _result = null;
    _isSubmitted = false;
    _answers.clear();
    notifyListeners();

    try {
      final token = _requireToken();
      _currentSet = await _repository.createSet(
        count: _count,
        forceRefresh: forceRefresh,
        accessToken: token,
      );
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isRefreshingSet = false;
      notifyListeners();
    }
  }

  Future<void> startPractice() async {
    _isStartingPractice = true;
    _errorMessage = null;
    _attempt = null;
    _result = null;
    _isSubmitted = false;
    _answers.clear();
    notifyListeners();

    try {
      final token = _requireToken();
      final nextAttempt = await _repository.createAttempt(
        count: _count,
        mode: _mode,
        accessToken: token,
      );
      if (nextAttempt.attemptId == null || nextAttempt.questions.isEmpty) {
        throw Exception('目前沒有可練習的單字');
      }
      _attempt = nextAttempt;
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isStartingPractice = false;
      notifyListeners();
    }
  }

  void setAnswer(int wordId, String answer) {
    if (_isSubmitted) return;
    _answers[wordId] = answer;
    _errorMessage = null;
    notifyListeners();
  }

  Future<void> submitPractice() async {
    final attemptId = _attempt?.attemptId;
    if (attemptId == null) {
      _errorMessage = '尚未建立單字練習';
      notifyListeners();
      return;
    }

    _isSubmitting = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _result = await _repository.submitAttempt(
        attemptId: attemptId,
        answers: _answers,
        accessToken: token,
      );
      _isSubmitted = true;
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isSubmitting = false;
      notifyListeners();
    }
  }

  void clearPractice() {
    _attempt = null;
    _result = null;
    _isSubmitted = false;
    _answers.clear();
    _errorMessage = null;
    notifyListeners();
  }

  String _requireToken() {
    final token = _accessToken;
    if (token == null || token.isEmpty) {
      throw Exception('登入狀態已失效，請重新登入後再使用單字學習');
    }
    return token;
  }
}
