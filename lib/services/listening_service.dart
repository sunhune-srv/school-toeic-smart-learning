import 'api_client.dart';

class ListeningService {
  ListeningService(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> getItems({
    required int part,
    required int count,
    required String accessToken,
  }) async {
    final path = Uri(
      path: '/listening/items',
      queryParameters: {
        'part': part.toString(),
        'count': count.toString(),
      },
    ).toString();
    final response = await _client.get(path, bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> createAttempt({
    required int part,
    required int count,
    required String accessToken,
  }) async {
    final response = await _client.postJson(
      '/listening/attempts',
      {
        'part': part,
        'count': count,
      },
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> submitAnswers({
    required int attemptId,
    required Map<int, int> answers,
    required String accessToken,
  }) async {
    final response = await _client.postJson(
      '/listening/submit',
      {
        'attempt_id': attemptId,
        'answers': answers.entries
            .map(
              (entry) => {
                'question_id': entry.key,
                'option_id': entry.value,
              },
            )
            .toList(),
      },
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }
}
