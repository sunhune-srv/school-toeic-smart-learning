class ExamResult {
  const ExamResult({
    required this.attemptId,
    required this.totalCount,
    required this.correctCount,
    required this.results,
  });

  final int attemptId;
  final int totalCount;
  final int correctCount;
  final List<ExamQuestionResult> results;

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

  factory ExamResult.fromJson(Map<String, dynamic> json) {
    return ExamResult(
      attemptId: int.parse(json['attempt_id'].toString()),
      totalCount: int.parse(json['total_count'].toString()),
      correctCount: int.parse(json['correct_count'].toString()),
      results: ((json['results'] as List?) ?? [])
          .map(
            (item) =>
                ExamQuestionResult.fromJson(Map<String, dynamic>.from(item)),
          )
          .toList(),
    );
  }
}

class ExamQuestionResult {
  const ExamQuestionResult({
    required this.questionId,
    required this.selectedOptionId,
    required this.isCorrect,
    required this.correctOptionId,
  });

  final int questionId;
  final int? selectedOptionId;
  final bool isCorrect;
  final int? correctOptionId;

  factory ExamQuestionResult.fromJson(Map<String, dynamic> json) {
    return ExamQuestionResult(
      questionId: int.parse(json['question_id'].toString()),
      selectedOptionId: json['selected_option_id'] == null
          ? null
          : int.parse(json['selected_option_id'].toString()),
      isCorrect: json['is_correct'] == true,
      correctOptionId: json['correct_option_id'] == null
          ? null
          : int.parse(json['correct_option_id'].toString()),
    );
  }
}

class ExamAttempt {
  const ExamAttempt({
    required this.attemptId,
    required this.type,
    required this.questions,
  });

  final int attemptId;
  final String type;
  final List<ExamQuestion> questions;

  factory ExamAttempt.fromJson(Map<String, dynamic> json) {
    return ExamAttempt(
      attemptId: int.parse(json['attempt_id'].toString()),
      type: (json['type'] ?? '').toString(),
      questions: ((json['questions'] as List?) ?? [])
          .map(
            (item) => ExamQuestion.fromJson(Map<String, dynamic>.from(item)),
          )
          .toList(),
    );
  }
}

class ExamPassage {
  const ExamPassage({
    required this.id,
    required this.title,
    required this.content,
    required this.imagePath,
    required this.imageUrl,
  });

  final int id;
  final String title;
  final String content;
  final String? imagePath;
  final String? imageUrl;

  factory ExamPassage.fromJson(Map<String, dynamic> json) {
    return ExamPassage(
      id: int.parse((json['id'] ?? 0).toString()),
      title: (json['title'] ?? '').toString(),
      content: (json['content'] ?? '').toString(),
      imagePath: json['image_path']?.toString(),
      imageUrl: json['image_url']?.toString(),
    );
  }
}

class ExamQuestion {
  const ExamQuestion({
    required this.id,
    required this.passageId,
    required this.text,
    required this.imagePath,
    required this.imageUrl,
    required this.passage,
    required this.options,
  });

  final int id;
  final int? passageId;
  final String text;
  final String? imagePath;
  final String? imageUrl;
  final ExamPassage? passage;
  final List<ExamOption> options;

  factory ExamQuestion.fromJson(Map<String, dynamic> json) {
    final passageJson = json['passage'];

    return ExamQuestion(
      id: int.parse(json['question_id'].toString()),
      passageId: json['passage_id'] == null
          ? null
          : int.parse(json['passage_id'].toString()),
      text: (json['question_text'] ?? '').toString(),
      imagePath: json['image_path']?.toString(),
      imageUrl: json['image_url']?.toString(),
      passage: passageJson is Map
          ? ExamPassage.fromJson(Map<String, dynamic>.from(passageJson))
          : null,
      options: ((json['options'] as List?) ?? [])
          .map((item) => ExamOption.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
    );
  }
}

class ExamOption {
  const ExamOption({
    required this.id,
    required this.text,
    required this.sortOrder,
  });

  final int id;
  final String text;
  final int sortOrder;

  factory ExamOption.fromJson(Map<String, dynamic> json) {
    return ExamOption(
      id: int.parse(json['id'].toString()),
      text: (json['option_text'] ?? '').toString(),
      sortOrder: int.parse((json['sort_order'] ?? 0).toString()),
    );
  }
}
