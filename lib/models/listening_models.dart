class ListeningItem {
  const ListeningItem({
    required this.id,
    required this.part,
    required this.title,
    required this.description,
    required this.audioPath,
    required this.audioUrl,
    required this.imagePath,
    required this.imageUrl,
    required this.transcriptEn,
    required this.transcriptZh,
    required this.difficulty,
    required this.createdAt,
    required this.questions,
  });

  final int id;
  final int part;
  final String title;
  final String description;
  final String? audioPath;
  final String? audioUrl;
  final String? imagePath;
  final String? imageUrl;
  final String? transcriptEn;
  final String? transcriptZh;
  final String difficulty;
  final String createdAt;
  final List<ListeningQuestion> questions;

  factory ListeningItem.fromJson(Map<String, dynamic> json) {
    return ListeningItem(
      id: int.parse(json['id'].toString()),
      part: int.parse((json['part'] ?? 1).toString()),
      title: (json['title'] ?? '').toString(),
      description: (json['description'] ?? '').toString(),
      audioPath: json['audio_path']?.toString(),
      audioUrl: json['audio_url']?.toString(),
      imagePath: json['image_path']?.toString(),
      imageUrl: json['image_url']?.toString(),
      transcriptEn: json['transcript_en']?.toString(),
      transcriptZh: json['transcript_zh']?.toString(),
      difficulty: (json['difficulty'] ?? '').toString(),
      createdAt: (json['created_at'] ?? '').toString(),
      questions: ((json['questions'] as List?) ?? [])
          .map(
            (item) => ListeningQuestion.fromJson(
              Map<String, dynamic>.from(item),
            ),
          )
          .toList(),
    );
  }
}

class ListeningQuestion {
  const ListeningQuestion({
    required this.id,
    required this.text,
    required this.sortOrder,
    required this.options,
  });

  final int id;
  final String text;
  final int sortOrder;
  final List<ListeningOption> options;

  factory ListeningQuestion.fromJson(Map<String, dynamic> json) {
    return ListeningQuestion(
      id: int.parse(json['id'].toString()),
      text: (json['question_text'] ?? '').toString(),
      sortOrder: int.parse((json['sort_order'] ?? 0).toString()),
      options: ((json['options'] as List?) ?? [])
          .map(
            (item) => ListeningOption.fromJson(Map<String, dynamic>.from(item)),
          )
          .toList(),
    );
  }
}

class ListeningOption {
  const ListeningOption({
    required this.id,
    required this.text,
    required this.sortOrder,
  });

  final int id;
  final String text;
  final int sortOrder;

  factory ListeningOption.fromJson(Map<String, dynamic> json) {
    return ListeningOption(
      id: int.parse(json['id'].toString()),
      text: (json['option_text'] ?? '').toString(),
      sortOrder: int.parse((json['sort_order'] ?? 0).toString()),
    );
  }
}

class ListeningResult {
  const ListeningResult({
    required this.attemptId,
    required this.correctCount,
    required this.totalCount,
    required this.results,
  });

  final int attemptId;
  final int correctCount;
  final int totalCount;
  final List<ListeningQuestionResult> results;

  int get unansweredCount {
    return results.where((result) => result.selectedOptionId == null).length;
  }

  int get wrongCount {
    return totalCount - correctCount - unansweredCount;
  }

  int get score {
    if (totalCount == 0) return 0;
    return ((correctCount / totalCount) * 100).round();
  }

  factory ListeningResult.fromJson(Map<String, dynamic> json) {
    return ListeningResult(
      attemptId: int.parse(json['attempt_id'].toString()),
      correctCount: int.parse(json['correct_count'].toString()),
      totalCount: int.parse(json['total_count'].toString()),
      results: ((json['results'] as List?) ?? [])
          .map(
            (item) => ListeningQuestionResult.fromJson(
              Map<String, dynamic>.from(item),
            ),
          )
          .toList(),
    );
  }
}

class ListeningQuestionResult {
  const ListeningQuestionResult({
    required this.questionId,
    required this.selectedOptionId,
    required this.correctOptionId,
    required this.isCorrect,
  });

  final int questionId;
  final int? selectedOptionId;
  final int? correctOptionId;
  final bool isCorrect;

  factory ListeningQuestionResult.fromJson(Map<String, dynamic> json) {
    return ListeningQuestionResult(
      questionId: int.parse(json['question_id'].toString()),
      selectedOptionId: json['selected_option_id'] == null
          ? null
          : int.parse(json['selected_option_id'].toString()),
      correctOptionId: json['correct_option_id'] == null
          ? null
          : int.parse(json['correct_option_id'].toString()),
      isCorrect: json['is_correct'] == true,
    );
  }
}
