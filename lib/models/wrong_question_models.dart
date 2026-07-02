class WrongQuestionItem {
  const WrongQuestionItem({
    required this.userId,
    required this.questionType,
    required this.questionId,
    required this.wrongCount,
    required this.consecutiveCorrectCount,
    required this.lastUserAnswer,
    required this.correctAnswer,
    required this.lastWrongAt,
    required this.lastPracticedAt,
    required this.createdAt,
    required this.updatedAt,
    required this.questionText,
  });

  final int userId;
  final String questionType;
  final int questionId;
  final int wrongCount;
  final int consecutiveCorrectCount;
  final String lastUserAnswer;
  final String correctAnswer;
  final String lastWrongAt;
  final String lastPracticedAt;
  final String createdAt;
  final String updatedAt;
  final String questionText;

  factory WrongQuestionItem.fromJson(Map<String, dynamic> json) {
    return WrongQuestionItem(
      userId: _intValue(json['user_id']),
      questionType: (json['question_type'] ?? '').toString(),
      questionId: _intValue(json['question_id']),
      wrongCount: _intValue(json['wrong_count']),
      consecutiveCorrectCount: _intValue(json['consecutive_correct_count']),
      lastUserAnswer: (json['last_user_answer'] ?? '').toString(),
      correctAnswer: (json['correct_answer'] ?? '').toString(),
      lastWrongAt: (json['last_wrong_at'] ?? '').toString(),
      lastPracticedAt: (json['last_practiced_at'] ?? '').toString(),
      createdAt: (json['created_at'] ?? '').toString(),
      updatedAt: (json['updated_at'] ?? '').toString(),
      questionText: (json['question_text'] ?? '').toString(),
    );
  }

  String get typeLabel {
    switch (questionType) {
      case 'filling':
        return 'Part 5 填空';
      case 'reading':
        return '閱讀';
      default:
        return questionType.isEmpty ? '未分類' : questionType;
    }
  }
}

int _intValue(dynamic value) {
  if (value == null) return 0;
  if (value is int) return value;
  return int.tryParse(value.toString()) ?? 0;
}
