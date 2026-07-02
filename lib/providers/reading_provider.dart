import 'package:flutter/foundation.dart';

import '../models/reading_models.dart';
import '../repositories/reading_repository.dart';

class ReadingProvider extends ChangeNotifier {
  ReadingProvider(this._repository, {required String? accessToken})
    : _accessToken = accessToken;

  final ReadingRepository _repository;
  String? _accessToken;

  bool _isLoading = false;
  bool get isLoading => _isLoading;

  bool _isLoadingDetail = false;
  bool get isLoadingDetail => _isLoadingDetail;

  bool _isSavingProgress = false;
  bool get isSavingProgress => _isSavingProgress;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  List<ReadingArticleSummary> _articles = const [];
  List<ReadingArticleSummary> get articles => List.unmodifiable(_articles);

  ReadingArticleDetail? _selectedArticle;
  ReadingArticleDetail? get selectedArticle => _selectedArticle;

  final Map<int, int> _syncedSpentSecondsByArticle = {};
  final Map<int, bool> _completedByArticle = {};
  int _syncedSpentSeconds = 0;
  int _pendingSpentSeconds = 0;
  int get spentSeconds {
    if (_selectedArticle == null) return 0;
    if (_completed) return _syncedSpentSeconds + _pendingSpentSeconds;
    return _syncedSpentSeconds + _pendingSpentSeconds + _secondsSinceOpened();
  }

  bool _completed = false;
  bool get completed => _completed;

  DateTime? _openedAt;

  void updateAccessToken(String? accessToken) {
    _accessToken = accessToken;
  }

  Future<void> loadArticles() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _articles = await _repository.loadArticles(accessToken: token);
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> loadArticleDetail(int articleId) async {
    _isLoadingDetail = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      _selectedArticle = await _repository.loadArticleDetail(
        articleId: articleId,
        accessToken: token,
      );
      final article = _selectedArticle!;
      _syncedSpentSeconds = article.progressSpentSeconds ??
          _syncedSpentSecondsByArticle[article.id] ??
          0;
      _pendingSpentSeconds = 0;
      _completed = article.progressCompleted ??
          _completedByArticle[article.id] ??
          false;
      resumeReadingTimer();
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isLoadingDetail = false;
      notifyListeners();
    }
  }

  void clearSelectedArticle() {
    pauseReadingTimer(notify: false);
    _selectedArticle = null;
    _syncedSpentSeconds = 0;
    _pendingSpentSeconds = 0;
    _completed = false;
    _openedAt = null;
    notifyListeners();
  }

  void resumeReadingTimer() {
    if (_selectedArticle == null || _completed || _openedAt != null) return;
    _openedAt = DateTime.now();
  }

  void pauseReadingTimer({bool notify = true}) {
    final openedAt = _openedAt;
    if (openedAt == null) return;

    final seconds = DateTime.now().difference(openedAt).inSeconds;
    if (seconds > 0) {
      _pendingSpentSeconds += seconds;
    }
    _openedAt = null;

    if (notify) {
      notifyListeners();
    }
  }

  Future<void> recordProgress({
    int? addedSeconds,
    required bool completed,
    bool resumeAfterSave = true,
  }) async {
    final article = _selectedArticle;
    if (article == null) {
      _errorMessage = '尚未選擇文章';
      notifyListeners();
      return;
    }

    _isSavingProgress = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final token = _requireToken();
      if (addedSeconds != null) {
        _pendingSpentSeconds += addedSeconds <= 0 ? 1 : addedSeconds;
      } else {
        pauseReadingTimer(notify: false);
      }
      final secondsToSave = _pendingSpentSeconds;
      if (secondsToSave <= 0 && !completed) {
        return;
      }
      final safeSeconds = secondsToSave <= 0 ? 1 : secondsToSave;

      await _repository.saveProgress(
        articleId: article.id,
        spentSeconds: safeSeconds,
        completed: completed,
        accessToken: token,
      );

      _syncedSpentSeconds += safeSeconds;
      _pendingSpentSeconds = 0;
      _syncedSpentSecondsByArticle[article.id] = _syncedSpentSeconds;
      _completed = completed;
      _completedByArticle[article.id] = completed;
      _openedAt = !completed && resumeAfterSave ? DateTime.now() : null;
    } catch (error) {
      _errorMessage = error.toString();
    } finally {
      _isSavingProgress = false;
      notifyListeners();
    }
  }

  String _requireToken() {
    final token = _accessToken;
    if (token == null || token.isEmpty) {
      throw Exception('登入狀態已失效，請重新登入後再使用雙語閱讀');
    }
    return token;
  }

  int _secondsSinceOpened() {
    final openedAt = _openedAt;
    if (openedAt == null) return 1;
    return DateTime.now().difference(openedAt).inSeconds;
  }
}
