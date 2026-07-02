class VocabularySet {
  const VocabularySet({required this.setId, required this.words});

  final int? setId;
  final List<VocabularyWordItem> words;

  factory VocabularySet.fromJson(Map<String, dynamic> json) {
    return VocabularySet(
      setId: json['set_id'] == null ? null : int.parse(json['set_id'].toString()),
      words: ((json['words'] as List?) ?? [])
          .map((item) => VocabularyWordItem.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
    );
  }
}

class VocabularyWordItem {
  const VocabularyWordItem({
    required this.id,
    required this.wordEn,
    required this.wordZh,
    required this.partOfSpeech,
    required this.difficulty,
  });

  final int id;
  final String wordEn;
  final String wordZh;
  final String partOfSpeech;
  final String difficulty;

  factory VocabularyWordItem.fromJson(Map<String, dynamic> json) {
    return VocabularyWordItem(
      id: int.parse(json['id'].toString()),
      wordEn: (json['word_en'] ?? '').toString(),
      wordZh: (json['word_zh'] ?? '').toString(),
      partOfSpeech: (json['part_of_speech'] ?? '').toString(),
      difficulty: (json['difficulty'] ?? '').toString(),
    );
  }
}

class VocabularyAttempt {
  const VocabularyAttempt({required this.attemptId, required this.questions});

  final int? attemptId;
  final List<VocabularyQuestion> questions;

  factory VocabularyAttempt.fromJson(Map<String, dynamic> json) {
    return VocabularyAttempt(
      attemptId: json['attempt_id'] == null
          ? null
          : int.parse(json['attempt_id'].toString()),
      questions: ((json['questions'] as List?) ?? [])
          .map((item) => VocabularyQuestion.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
    );
  }
}

class VocabularyQuestion {
  const VocabularyQuestion({
    required this.wordId,
    required this.prompt,
    required this.mode,
  });

  final int wordId;
  final String prompt;
  final String mode;

  factory VocabularyQuestion.fromJson(Map<String, dynamic> json) {
    return VocabularyQuestion(
      wordId: int.parse(json['word_id'].toString()),
      prompt: (json['prompt'] ?? '').toString(),
      mode: (json['mode'] ?? '').toString(),
    );
  }
}

class VocabularyResult {
  const VocabularyResult({
    required this.attemptId,
    required this.correctCount,
    required this.totalCount,
    required this.results,
  });

  final int attemptId;
  final int correctCount;
  final int totalCount;
  final List<VocabularyQuestionResult> results;

  int get unansweredCount {
    return results.where((result) => result.userAnswer.trim().isEmpty).length;
  }

  int get wrongCount {
    return totalCount - correctCount - unansweredCount;
  }

  int get score {
    if (totalCount == 0) return 0;
    return ((correctCount / totalCount) * 100).round();
  }

  factory VocabularyResult.fromJson(Map<String, dynamic> json) {
    return VocabularyResult(
      attemptId: int.parse(json['attempt_id'].toString()),
      correctCount: int.parse(json['correct_count'].toString()),
      totalCount: int.parse(json['total_count'].toString()),
      results: ((json['results'] as List?) ?? [])
          .map((item) => VocabularyQuestionResult.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
    );
  }
}

class VocabularyQuestionResult {
  const VocabularyQuestionResult({
    required this.wordId,
    required this.isCorrect,
    required this.userAnswer,
    required this.correctAnswer,
  });

  final int wordId;
  final bool isCorrect;
  final String userAnswer;
  final String correctAnswer;

  factory VocabularyQuestionResult.fromJson(Map<String, dynamic> json) {
    return VocabularyQuestionResult(
      wordId: int.parse(json['word_id'].toString()),
      isCorrect: json['is_correct'] == true,
      userAnswer: (json['user_answer'] ?? '').toString(),
      correctAnswer: (json['correct_answer'] ?? '').toString(),
    );
  }
}
