import 'api_client.dart';

class WrongQuestionService {
  WrongQuestionService(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> getWrongQuestions({
    required String? type,
    required String accessToken,
  }) async {
    final query = type == null || type.isEmpty
        ? ''
        : '?${Uri(queryParameters: {'type': type}).query}';
    final response = await _client.get(
      '/wrong-questions$query',
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> createPractice({
    required String type,
    required int count,
    required String accessToken,
  }) async {
    final response = await _client.postJson(
      '/wrong-questions/practice',
      {
        'type': type,
        'count': count,
      },
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }
}
