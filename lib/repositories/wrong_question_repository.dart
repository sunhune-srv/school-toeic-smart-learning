import '../models/exam_models.dart';
import '../models/wrong_question_models.dart';
import '../services/wrong_question_service.dart';

class WrongQuestionRepository {
  const WrongQuestionRepository(this._service);

  final WrongQuestionService _service;

  Future<List<WrongQuestionItem>> loadWrongQuestions({
    required String? type,
    required String accessToken,
  }) async {
    final data = await _service.getWrongQuestions(
      type: type,
      accessToken: accessToken,
    );
    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '載入錯題本失敗');
    }

    final payload = Map<String, dynamic>.from(data['data'] as Map);
    return ((payload['items'] as List?) ?? [])
        .map((item) => WrongQuestionItem.fromJson(Map<String, dynamic>.from(item)))
        .toList();
  }

  Future<ExamAttempt?> createPractice({
    required String type,
    required int count,
    required String accessToken,
  }) async {
    final data = await _service.createPractice(
      type: type,
      count: count,
      accessToken: accessToken,
    );
    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '建立錯題練習失敗');
    }

    final payload = Map<String, dynamic>.from(data['data'] as Map);
    if (payload['attempt_id'] == null) {
      return null;
    }

    return ExamAttempt.fromJson(payload);
  }
}
