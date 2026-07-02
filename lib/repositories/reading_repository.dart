import '../models/reading_models.dart';
import '../services/reading_service.dart';

class ReadingRepository {
  const ReadingRepository(this._service);

  final ReadingService _service;

  Future<List<ReadingArticleSummary>> loadArticles({
    required String accessToken,
    int page = 1,
    int perPage = 20,
    String? difficulty,
    String? category,
  }) async {
    final data = await _service.getArticles(
      accessToken: accessToken,
      page: page,
      perPage: perPage,
      difficulty: difficulty,
      category: category,
    );

    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '載入文章列表失敗');
    }

    final payload = Map<String, dynamic>.from(data['data'] as Map);
    return ((payload['items'] as List?) ?? [])
        .map((item) => ReadingArticleSummary.fromJson(Map<String, dynamic>.from(item)))
        .toList();
  }

  Future<ReadingArticleDetail> loadArticleDetail({
    required int articleId,
    required String accessToken,
  }) async {
    final data = await _service.getArticle(
      articleId: articleId,
      accessToken: accessToken,
    );

    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '載入文章內容失敗');
    }

    return ReadingArticleDetail.fromJson(Map<String, dynamic>.from(data['data'] as Map));
  }

  Future<void> saveProgress({
    required int articleId,
    required int spentSeconds,
    required bool completed,
    required String accessToken,
  }) async {
    final data = await _service.saveProgress(
      articleId: articleId,
      spentSeconds: spentSeconds,
      completed: completed,
      accessToken: accessToken,
    );

    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '儲存閱讀進度失敗');
    }
  }
}
