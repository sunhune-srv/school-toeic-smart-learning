import 'api_client.dart';

class VocabularyService {
  VocabularyService(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> getCurrentSet({required String accessToken}) async {
    final response = await _client.get(
      '/vocabulary/current',
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> createSet({
    required int count,
    required bool forceRefresh,
    required String accessToken,
  }) async {
    final response = await _client.postJson(
      '/vocabulary/sets',
      {
        'count': count,
        'force_refresh': forceRefresh,
      },
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> createAttempt({
    required int count,
    required String mode,
    required String accessToken,
  }) async {
    final response = await _client.postJson(
      '/vocabulary/practice/attempts',
      {
        'count': count,
        'mode': mode,
      },
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> submitAttempt({
    required int attemptId,
    required Map<int, String> answers,
    required String accessToken,
  }) async {
    final response = await _client.postJson(
      '/vocabulary/practice/submit',
      {
        'attempt_id': attemptId,
        'answers': answers.entries
            .map(
              (entry) => {
                'word_id': entry.key,
                'answer': entry.value,
              },
            )
            .toList(),
      },
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }
}
