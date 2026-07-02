import '../models/exam_models.dart';
import '../services/exam_service.dart';

class ExamRepository {
  const ExamRepository(this._service);

  final ExamService _service;

  Future<ExamAttempt> loadExam({
    required String type,
    required int questionCount,
    required String accessToken,
  }) async {
    final data = await _service.getExam(
      type: type,
      questionCount: questionCount,
      accessToken: accessToken,
    );

    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '載入題目失敗');
    }
    return ExamAttempt.fromJson(Map<String, dynamic>.from(data['data']));
  }

  Future<ExamResult> submitAnswers({
    required int attemptId,
    required Map<int, int> answers,
    required String accessToken,
  }) async {
    final data = await _service.checkExamAnswer(
      attemptId: attemptId,
      answers: answers,
      accessToken: accessToken,
    );
    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '送出題目發生錯誤');
    }
    return ExamResult.fromJson(Map<String, dynamic>.from(data['data']));
  }
}
