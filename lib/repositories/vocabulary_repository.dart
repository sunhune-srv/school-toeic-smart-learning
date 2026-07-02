import '../models/vocabulary_models.dart';
import '../services/vocabulary_service.dart';

class VocabularyRepository {
  const VocabularyRepository(this._service);

  final VocabularyService _service;

  Future<VocabularySet> getCurrentSet({required String accessToken}) async {
    final data = await _service.getCurrentSet(accessToken: accessToken);
    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '載入目前單字組失敗');
    }
    return VocabularySet.fromJson(Map<String, dynamic>.from(data['data'] as Map));
  }

  Future<VocabularySet> createSet({
    required int count,
    required bool forceRefresh,
    required String accessToken,
  }) async {
    final data = await _service.createSet(
      count: count,
      forceRefresh: forceRefresh,
      accessToken: accessToken,
    );
    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '建立單字組失敗');
    }
    return VocabularySet.fromJson(Map<String, dynamic>.from(data['data'] as Map));
  }

  Future<VocabularyAttempt> createAttempt({
    required int count,
    required String mode,
    required String accessToken,
  }) async {
    final data = await _service.createAttempt(
      count: count,
      mode: mode,
      accessToken: accessToken,
    );
    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '建立單字練習失敗');
    }
    return VocabularyAttempt.fromJson(Map<String, dynamic>.from(data['data'] as Map));
  }

  Future<VocabularyResult> submitAttempt({
    required int attemptId,
    required Map<int, String> answers,
    required String accessToken,
  }) async {
    final data = await _service.submitAttempt(
      attemptId: attemptId,
      answers: answers,
      accessToken: accessToken,
    );
    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '送出單字練習失敗');
    }
    return VocabularyResult.fromJson(Map<String, dynamic>.from(data['data'] as Map));
  }
}
