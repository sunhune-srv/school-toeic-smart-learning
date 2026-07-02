import 'api_client.dart';

class DailyTaskService {
  DailyTaskService(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> getToday({required String accessToken}) async {
    final response = await _client.get('/daily-task/today', bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> getRules({required String accessToken}) async {
    final response = await _client.get('/daily-task/rules', bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> recalculateToday({required String accessToken}) async {
    final response = await _client.postJson('/daily-task/recalculate', {}, bearerToken: accessToken);
    return response.jsonMap;
  }
}
