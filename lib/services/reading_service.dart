import 'api_client.dart';

class ReadingService {
  ReadingService(this._client);

  final ApiClient _client;

  Future<Map<String, dynamic>> getArticles({
    required String accessToken,
    int page = 1,
    int perPage = 20,
    String? difficulty,
    String? category,
  }) async {
    final query = <String, String>{
      'page': page.toString(),
      'per_page': perPage.toString(),
      if (difficulty != null && difficulty.isNotEmpty) 'difficulty': difficulty,
      if (category != null && category.isNotEmpty) 'category': category,
    };
    final path = Uri(path: '/reading/articles', queryParameters: query).toString();
    final response = await _client.get(path, bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> getArticle({
    required int articleId,
    required String accessToken,
  }) async {
    final path = Uri(
      path: '/reading/article',
      queryParameters: {'article_id': articleId.toString()},
    ).toString();
    final response = await _client.get(path, bearerToken: accessToken);
    return response.jsonMap;
  }

  Future<Map<String, dynamic>> saveProgress({
    required int articleId,
    required int spentSeconds,
    required bool completed,
    required String accessToken,
  }) async {
    final response = await _client.postJson(
      '/reading/progress',
      {
        'article_id': articleId,
        'spent_seconds': spentSeconds,
        'completed': completed,
      },
      bearerToken: accessToken,
    );
    return response.jsonMap;
  }
}
