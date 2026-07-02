class ProgressSummary {
  const ProgressSummary({
    required this.learningDays,
    required this.last7DaysStudyTime,
    required this.answeredQuestionCount,
    required this.overallAccuracy,
  });

  final int learningDays;
  final List<StudyTimeDay> last7DaysStudyTime;
  final int answeredQuestionCount;
  final double? overallAccuracy;

  int get last7DaysTotalSeconds {
    return last7DaysStudyTime.fold<int>(0, (sum, item) => sum + item.spentSeconds);
  }

  factory ProgressSummary.fromJson(Map<String, dynamic> json) {
    return ProgressSummary(
      learningDays: _intValue(json['learning_days']),
      last7DaysStudyTime: ((json['last_7_days_study_time'] as List?) ?? [])
          .map((item) => StudyTimeDay.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
      answeredQuestionCount: _intValue(json['answered_question_count']),
      overallAccuracy: _nullableDoubleValue(json['overall_accuracy']),
    );
  }
}

class StudyTimeDay {
  const StudyTimeDay({required this.date, required this.spentSeconds});

  final String date;
  final int spentSeconds;

  factory StudyTimeDay.fromJson(Map<String, dynamic> json) {
    return StudyTimeDay(
      date: (json['date'] ?? '').toString(),
      spentSeconds: _intValue(json['spent_seconds']),
    );
  }
}

class ProgressQuestionStat {
  const ProgressQuestionStat({
    required this.type,
    required this.attemptCount,
    required this.correctCount,
    required this.totalCount,
    required this.accuracy,
  });

  final String type;
  final int attemptCount;
  final int correctCount;
  final int totalCount;
  final double? accuracy;

  factory ProgressQuestionStat.fromJson(Map<String, dynamic> json) {
    return ProgressQuestionStat(
      type: (json['type'] ?? '').toString(),
      attemptCount: _intValue(json['attempt_count']),
      correctCount: _intValue(json['correct_count']),
      totalCount: _intValue(json['total_count']),
      accuracy: _nullableDoubleValue(json['accuracy']),
    );
  }
}

class ProgressOverview {
  const ProgressOverview({required this.summary, required this.questionStats});

  final ProgressSummary summary;
  final List<ProgressQuestionStat> questionStats;
}

int _intValue(dynamic value) {
  if (value is int) return value;
  if (value is num) return value.toInt();
  return int.tryParse((value ?? 0).toString()) ?? 0;
}

double? _nullableDoubleValue(dynamic value) {
  if (value == null) return null;
  if (value is num) return value.toDouble();
  return double.tryParse(value.toString());
}
