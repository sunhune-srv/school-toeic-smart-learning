import 'api_client.dart';

class ProgressService {
  ProgressService(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> getSummary({required String accessToken}) async {
    final response = await _client.get('/progress/summary', bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> getQuestionStats({required String accessToken}) async {
    final response = await _client.get('/progress/question-stats', bearerToken: accessToken);
    return response.jsonMap;
  }
}
