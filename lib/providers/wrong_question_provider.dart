import 'package:flutter/foundation.dart';

import '../models/exam_models.dart';
import '../models/wrong_question_models.dart';
import '../repositories/exam_repository.dart';
import '../repositories/wrong_question_repository.dart';

class WrongQuestionProvider extends ChangeNotifier {
  WrongQuestionProvider(
    this._repository,
    this._examRepository, {
    required String? accessToken,
  }) : _accessToken = accessToken;

  final WrongQuestionRepository _repository;
  final ExamRepository _examRepository;
  String? _accessToken;

  String _type = 'filling';
  String get type => _type;

  int _questionCount = 5;
  int get questionCount => _questionCount;

  bool _isLoadingList = false;
  bool get isLoadingList => _isLoadingList;

  bool _isCreatingPractice = false;
  bool get isCreatingPractice => _isCreatingPractice;

  bool _isSubmitting = false;
  bool get isSubmitting => _isSubmitting;

  bool _isSubmitted = false;
  bool get isSubmitted => _isSubmitted;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  List<WrongQuestionItem> _items = const [];
  List<WrongQuestionItem> get items => List.unmodifiable(_items);

  ExamAttempt? _attempt;
  ExamAttempt? get attempt => _attempt;

  ExamResult? _result;
  ExamResult? get result => _result;

  final Map<int, int> _selectedAnswers = {};
  Map<int, int> get selectedAnswers => Map.unmodifiable(_selectedAnswers);

  void updateAccessToken(String? accessToken) {
    _accessToken = accessToken;
  }

  Future<void> loadWrongQuestions() async {
    _isLoadingList = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _items = await _repository.loadWrongQuestions(
        type: _type,
        accessToken: token,
      );
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoadingList = false;
      notifyListeners();
    }
  }

  Future<void> setType(String type) async {
    if (_type == type) return;
    _type = type;
    clearPractice(notify: false);
    await loadWrongQuestions();
  }

  void setQuestionCount(int questionCount) {
    const validCounts = [5, 10, 15, 20];
    if (!validCounts.contains(questionCount)) return;
    _questionCount = questionCount;
    notifyListeners();
  }

  Future<void> startPractice() async {
    _isCreatingPractice = true;
    _errorMessage = null;
    clearPractice(notify: false);
    notifyListeners();

    try {
      final token = _requireToken();
      final nextAttempt = await _repository.createPractice(
        type: _type,
        count: _questionCount,
        accessToken: token,
      );
      if (nextAttempt == null || nextAttempt.questions.isEmpty) {
        throw Exception('目前沒有可練習的錯題');
      }
      _attempt = nextAttempt;
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isCreatingPractice = false;
      notifyListeners();
    }
  }

  void selectAnswer(int questionId, int optionId) {
    if (_isSubmitted) return;
    _selectedAnswers[questionId] = optionId;
    _errorMessage = null;
    notifyListeners();
  }

  Future<void> submitAnswers() async {
    final attemptId = _attempt?.attemptId;
    if (attemptId == null) {
      _errorMessage = '尚未建立錯題練習';
      notifyListeners();
      return;
    }
    if (_selectedAnswers.isEmpty) {
      _errorMessage = '請至少作答一題再送出';
      notifyListeners();
      return;
    }

    _isSubmitting = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _result = await _examRepository.submitAnswers(
        attemptId: attemptId,
        answers: _selectedAnswers,
        accessToken: token,
      );
      _isSubmitted = true;
      await loadWrongQuestions();
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isSubmitting = false;
      notifyListeners();
    }
  }

  void clearPractice({bool notify = true}) {
    _attempt = null;
    _result = null;
    _isSubmitted = false;
    _selectedAnswers.clear();
    if (notify) notifyListeners();
  }

  String _requireToken() {
    final token = _accessToken;
    if (token == null || token.isEmpty) {
      throw Exception('登入狀態已失效，請重新登入後再使用錯題本');
    }
    return token;
  }
}
