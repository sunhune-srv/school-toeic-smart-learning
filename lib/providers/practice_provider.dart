import 'package:flutter/foundation.dart';

import '../models/exam_models.dart';
import '../repositories/exam_repository.dart';

class PracticeProvider extends ChangeNotifier {
  PracticeProvider(this._repository, {required String? accessToken})
    : _accessToken = accessToken;

  final ExamRepository _repository;
  String? _accessToken;
  int _questionCount = 5;
  int get questionCount => _questionCount;

  String _questionType = 'filling';
  String get questionType => _questionType;
  bool _isLoading = false;
  bool get isLoading => _isLoading;
  bool _isSubmitted = false;
  bool get isSubmitted => _isSubmitted;
  String? _errorMessage;
  String? get errorMessage => _errorMessage;
  ExamAttempt? _attempt;
  ExamAttempt? get attempt => _attempt;
  ExamResult? _result;
  ExamResult? get result => _result;
  final Map<int, int> _selectedAnswers = {};
  Map<int, int> get selectedAnswers => Map.unmodifiable(_selectedAnswers);

  void updateAccessToken(String? accessToken) {
    _accessToken = accessToken;
  }

  void selectAnswer(int questionId, int optionId) {
    if (isSubmitted) {
      return;
    }
    _selectedAnswers[questionId] = optionId;
    _errorMessage = null;
    notifyListeners();
  }

  void setQuestionCount(int questionCount) {
    List<int> valid = [5, 10, 15, 20];
    if (!valid.contains(questionCount)) {
      return;
    }
    _questionCount = questionCount;
    notifyListeners();
  }

  void setQuestionType(String type) {
    const valid = ['filling', 'reading'];
    if (!valid.contains(type) || _questionType == type) {
      return;
    }
    _questionType = type;
    _isSubmitted = false;
    _errorMessage = null;
    _attempt = null;
    _result = null;
    _selectedAnswers.clear();
    notifyListeners();
  }

  Future<void> loadExam({required String type}) async {
    _isLoading = true;
    _result = null;
    _errorMessage = null;
    _isSubmitted = false;
    _selectedAnswers.clear();
    _attempt = null;
    notifyListeners();
    try {
      final token = _accessToken;
      if (token == null || token.isEmpty) {
        throw Exception('登入狀態已失效，請重新登入後再載入題目');
      }
      final data = await _repository.loadExam(
        type: type,
        questionCount: _questionCount,
        accessToken: token,
      );
      _attempt = data;
    } catch (e) {
      _errorMessage = e.toString();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> submitAnswers() async {
    if (_attempt == null) {
      _errorMessage = 'attempt should not be empty';
      notifyListeners();
      return;
    }
    if (_selectedAnswers.isEmpty) {
      _errorMessage = ('answers should not be empty');
      notifyListeners();
      return;
    }
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();
    try {
      final token = _accessToken;
      if (token == null || token.isEmpty) {
        throw Exception('登入狀態已失效，請重新登入後再送出答案');
      }
      final data = await _repository.submitAnswers(
        attemptId: _attempt!.attemptId,
        answers: _selectedAnswers,
        accessToken: token,
      );
      _result = data;
      _isSubmitted = true;
    } catch (e) {
      _errorMessage = e.toString();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
