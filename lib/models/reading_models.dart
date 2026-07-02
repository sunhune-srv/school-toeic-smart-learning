class ReadingArticleSummary {
  const ReadingArticleSummary({
    required this.id,
    required this.title,
    required this.imagePath,
    required this.imageUrl,
    required this.difficulty,
    required this.category,
    required this.createdAt,
  });

  final int id;
  final String title;
  final String? imagePath;
  final String? imageUrl;
  final String difficulty;
  final String category;
  final String createdAt;

  factory ReadingArticleSummary.fromJson(Map<String, dynamic> json) {
    return ReadingArticleSummary(
      id: int.parse(json['id'].toString()),
      title: (json['title'] ?? '').toString(),
      imagePath: json['image_path']?.toString(),
      imageUrl: json['image_url']?.toString(),
      difficulty: (json['difficulty'] ?? '').toString(),
      category: (json['category'] ?? '').toString(),
      createdAt: (json['created_at'] ?? '').toString(),
    );
  }
}

class ReadingArticleDetail {
  const ReadingArticleDetail({
    required this.id,
    required this.title,
    required this.contentEn,
    required this.contentZh,
    required this.imagePath,
    required this.imageUrl,
    required this.difficulty,
    required this.category,
    required this.createdAt,
    required this.vocabulary,
    required this.progressSpentSeconds,
    required this.progressCompleted,
  });

  final int id;
  final String title;
  final String contentEn;
  final String contentZh;
  final String? imagePath;
  final String? imageUrl;
  final String difficulty;
  final String category;
  final String createdAt;
  final List<ReadingVocabularyItem> vocabulary;
  final int? progressSpentSeconds;
  final bool? progressCompleted;

  factory ReadingArticleDetail.fromJson(Map<String, dynamic> json) {
    final article = Map<String, dynamic>.from(json['article'] as Map);
    final progress = json['progress'] is Map
        ? Map<String, dynamic>.from(json['progress'] as Map)
        : null;

    return ReadingArticleDetail(
      id: int.parse(article['id'].toString()),
      title: (article['title'] ?? '').toString(),
      contentEn: (article['content_en'] ?? '').toString(),
      contentZh: (article['content_zh'] ?? '').toString(),
      imagePath: article['image_path']?.toString(),
      imageUrl: article['image_url']?.toString(),
      difficulty: (article['difficulty'] ?? '').toString(),
      category: (article['category'] ?? '').toString(),
      createdAt: (article['created_at'] ?? '').toString(),
      vocabulary: ((json['vocabulary'] as List?) ?? [])
          .map((item) => ReadingVocabularyItem.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
      progressSpentSeconds: progress == null
          ? null
          : int.tryParse((progress['spent_seconds'] ?? '').toString()),
      progressCompleted: progress == null
          ? null
          : progress['completed'] == true ||
                progress['completed'] == 1 ||
                progress['completed']?.toString() == '1',
    );
  }
}

class ReadingVocabularyItem {
  const ReadingVocabularyItem({
    required this.id,
    required this.wordEn,
    required this.wordZh,
  });

  final int id;
  final String wordEn;
  final String wordZh;

  factory ReadingVocabularyItem.fromJson(Map<String, dynamic> json) {
    return ReadingVocabularyItem(
      id: int.parse(json['id'].toString()),
      wordEn: (json['word_en'] ?? '').toString(),
      wordZh: (json['word_zh'] ?? '').toString(),
    );
  }
}
