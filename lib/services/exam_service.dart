import 'api_client.dart';

class ExamService {
  ExamService(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> getExam({
    required String type,
    required int questionCount,
    required String accessToken,
  }) async {
    final response = await _client.postJson('/practice/attempts', {
      'type': type,
      'question_count': questionCount,
    }, bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> checkExamAnswer({
    required int attemptId,
    required Map<int, int> answers,
    required String accessToken,
  }) async {
    final response = await _client.postJson('/practice/submit', {
      'attempt_id': attemptId,
      'answers': answers.entries
          .map(
            (entry) => {
              'question_id': entry.key,
              'option_id': entry.value,
            },
          )
          .toList(),
    }, bearerToken: accessToken);
    return response.jsonMap;
  }
}
