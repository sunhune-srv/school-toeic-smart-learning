import 'package:flutter/foundation.dart';

import '../models/listening_models.dart';
import '../repositories/listening_repository.dart';

class ListeningProvider extends ChangeNotifier {
  ListeningProvider(this._repository, {required String? accessToken})
    : _accessToken = accessToken;

  final ListeningRepository _repository;
  String? _accessToken;

  int _part = 1;
  int get part => _part;

  int _count = 5;
  int get count => _count;

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  bool _isSubmitting = false;
  bool get isSubmitting => _isSubmitting;

  bool _isSubmitted = false;
  bool get isSubmitted => _isSubmitted;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  int? _attemptId;
  int? get attemptId => _attemptId;

  List<ListeningItem> _items = const [];
  List<ListeningItem> get items => List.unmodifiable(_items);

  final Map<int, int> _selectedAnswers = {};
  Map<int, int> get selectedAnswers => Map.unmodifiable(_selectedAnswers);

  ListeningResult? _result;
  ListeningResult? get result => _result;

  void updateAccessToken(String? accessToken) {
    _accessToken = accessToken;
  }

  void setPart(int part) {
    if (part < 1 || part > 4 || _part == part) return;
    _part = part;
    _isSubmitted = false;
    _errorMessage = null;
    _attemptId = null;
    _items = const [];
    _selectedAnswers.clear();
    _result = null;
    notifyListeners();
  }

  void setCount(int count) {
    if (count < 1 || count > 50 || _count == count) return;
    _count = count;
    _isSubmitted = false;
    _errorMessage = null;
    _attemptId = null;
    _items = const [];
    _selectedAnswers.clear();
    _result = null;
    notifyListeners();
  }

  Future<void> loadSession() async {
    _isLoading = true;
    _isSubmitted = false;
    _errorMessage = null;
    _attemptId = null;
    _items = const [];
    _selectedAnswers.clear();
    _result = null;
    notifyListeners();

    try {
      final token = _requireToken();
      final session = await _repository.loadSession(
        part: _part,
        count: _count,
        accessToken: token,
      );
      _attemptId = session.attemptId;
      _items = session.items;
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoading = false;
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
    final attemptId = _attemptId;
    if (attemptId == null) {
      _errorMessage = '尚未建立聽力作答回合';
      notifyListeners();
      return;
    }
    if (_selectedAnswers.isEmpty) {
      _errorMessage = '請至少選擇一題答案後再送出';
      notifyListeners();
      return;
    }

    _isSubmitting = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _result = await _repository.submitAnswers(
        attemptId: attemptId,
        answers: _selectedAnswers,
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

  int get totalQuestionCount {
    return _items.fold<int>(0, (sum, item) => sum + item.questions.length);
  }

  String _requireToken() {
    final token = _accessToken;
    if (token == null || token.isEmpty) {
      throw Exception('登入狀態已失效，請重新登入後再使用聽力訓練');
    }
    return token;
  }
}
