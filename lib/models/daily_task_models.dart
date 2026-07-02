class DailyTask {
  const DailyTask({
    required this.planId,
    required this.taskDate,
    required this.baseLevel,
    required this.baseLevelLabel,
    required this.assignedLevel,
    required this.assignedLevelLabel,
    required this.listeningLevel,
    required this.listeningLevelLabel,
    required this.estimatedMinutes,
    required this.targets,
    required this.progress,
    required this.adjustmentReasons,
    required this.completed,
    required this.completedAt,
  });

  final int planId;
  final String taskDate;
  final String baseLevel;
  final String baseLevelLabel;
  final String assignedLevel;
  final String assignedLevelLabel;
  final String? listeningLevel;
  final String? listeningLevelLabel;
  final DailyTaskEstimatedMinutes estimatedMinutes;
  final DailyTaskTargets targets;
  final DailyTaskProgress progress;
  final List<DailyTaskAdjustmentReason> adjustmentReasons;
  final bool completed;
  final String? completedAt;

  factory DailyTask.fromJson(Map<String, dynamic> json) {
    return DailyTask(
      planId: _intValue(json['plan_id']),
      taskDate: (json['task_date'] ?? '').toString(),
      baseLevel: (json['base_level'] ?? '').toString(),
      baseLevelLabel: (json['base_level_label'] ?? '').toString(),
      assignedLevel: (json['assigned_level'] ?? '').toString(),
      assignedLevelLabel: (json['assigned_level_label'] ?? '').toString(),
      listeningLevel: json['listening_level']?.toString(),
      listeningLevelLabel: json['listening_level_label']?.toString(),
      estimatedMinutes: DailyTaskEstimatedMinutes.fromJson(
        Map<String, dynamic>.from((json['estimated_minutes'] as Map?) ?? const {}),
      ),
      targets: DailyTaskTargets.fromJson(
        Map<String, dynamic>.from((json['targets'] as Map?) ?? const {}),
      ),
      progress: DailyTaskProgress.fromJson(
        Map<String, dynamic>.from((json['progress'] as Map?) ?? const {}),
      ),
      adjustmentReasons: ((json['adjustment_reasons'] as List?) ?? [])
          .map((item) => DailyTaskAdjustmentReason.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
      completed: _boolValue(json['completed']),
      completedAt: json['completed_at']?.toString(),
    );
  }
}

class DailyTaskEstimatedMinutes {
  const DailyTaskEstimatedMinutes({required this.min, required this.max});

  final int min;
  final int max;

  factory DailyTaskEstimatedMinutes.fromJson(Map<String, dynamic> json) {
    return DailyTaskEstimatedMinutes(
      min: _intValue(json['min']),
      max: _intValue(json['max']),
    );
  }

  String get label {
    if (min <= 0 && max <= 0) return '未估算';
    if (max <= min) return '$min 分鐘';
    return '$min-$max 分鐘';
  }
}

class DailyTaskTargets {
  const DailyTaskTargets({
    required this.vocabularyTotal,
    required this.vocabularyReview,
    required this.practiceFilling,
    required this.practiceReading,
    required this.readingArticles,
    required this.listeningItems,
    required this.wrongQuestionsMin,
    required this.wrongQuestionsMax,
  });

  final int vocabularyTotal;
  final int vocabularyReview;
  final int practiceFilling;
  final int practiceReading;
  final int readingArticles;
  final int listeningItems;
  final int wrongQuestionsMin;
  final int wrongQuestionsMax;

  factory DailyTaskTargets.fromJson(Map<String, dynamic> json) {
    return DailyTaskTargets(
      vocabularyTotal: _intValue(json['vocabulary_total']),
      vocabularyReview: _intValue(json['vocabulary_review']),
      practiceFilling: _intValue(json['practice_filling']),
      practiceReading: _intValue(json['practice_reading']),
      readingArticles: _intValue(json['reading_articles']),
      listeningItems: _intValue(json['listening_items']),
      wrongQuestionsMin: _intValue(json['wrong_questions_min']),
      wrongQuestionsMax: _intValue(json['wrong_questions_max']),
    );
  }
}

class DailyTaskProgress {
  const DailyTaskProgress({
    required this.vocabularyCompletedCount,
    required this.vocabularyReviewCompletedCount,
    required this.vocabularyCorrectCount,
    required this.vocabularyAnsweredCount,
    required this.practiceFillingCompletedCount,
    required this.practiceReadingCompletedCount,
    required this.readingCompletedCount,
    required this.listeningCompletedCount,
    required this.wrongReviewCompletedCount,
    required this.achievedLevel,
    required this.achievedLevelLabel,
    required this.progressPercent,
  });

  final int vocabularyCompletedCount;
  final int vocabularyReviewCompletedCount;
  final int vocabularyCorrectCount;
  final int vocabularyAnsweredCount;
  final int practiceFillingCompletedCount;
  final int practiceReadingCompletedCount;
  final int readingCompletedCount;
  final int listeningCompletedCount;
  final int wrongReviewCompletedCount;
  final String achievedLevel;
  final String achievedLevelLabel;
  final double progressPercent;

  factory DailyTaskProgress.fromJson(Map<String, dynamic> json) {
    return DailyTaskProgress(
      vocabularyCompletedCount: _intValue(json['vocabulary_completed_count']),
      vocabularyReviewCompletedCount: _intValue(json['vocabulary_review_completed_count']),
      vocabularyCorrectCount: _intValue(json['vocabulary_correct_count']),
      vocabularyAnsweredCount: _intValue(json['vocabulary_answered_count']),
      practiceFillingCompletedCount: _intValue(json['practice_filling_completed_count']),
      practiceReadingCompletedCount: _intValue(json['practice_reading_completed_count']),
      readingCompletedCount: _intValue(json['reading_completed_count']),
      listeningCompletedCount: _intValue(json['listening_completed_count']),
      wrongReviewCompletedCount: _intValue(json['wrong_review_completed_count']),
      achievedLevel: (json['achieved_level'] ?? 'none').toString(),
      achievedLevelLabel: (json['achieved_level_label'] ?? '未達成').toString(),
      progressPercent: _doubleValue(json['progress_percent']),
    );
  }
}

class DailyTaskAdjustmentReason {
  const DailyTaskAdjustmentReason({required this.code, required this.message});

  final String code;
  final String message;

  factory DailyTaskAdjustmentReason.fromJson(Map<String, dynamic> json) {
    return DailyTaskAdjustmentReason(
      code: (json['code'] ?? '').toString(),
      message: (json['message'] ?? '').toString(),
    );
  }
}

class DailyTaskRule {
  const DailyTaskRule({
    required this.levelKey,
    required this.label,
    required this.sortOrder,
    required this.estimatedMinutesMin,
    required this.estimatedMinutesMax,
    required this.targets,
  });

  final String levelKey;
  final String label;
  final int sortOrder;
  final int estimatedMinutesMin;
  final int estimatedMinutesMax;
  final DailyTaskTargets targets;

  factory DailyTaskRule.fromJson(Map<String, dynamic> json) {
    return DailyTaskRule(
      levelKey: (json['level_key'] ?? '').toString(),
      label: (json['label'] ?? '').toString(),
      sortOrder: _intValue(json['sort_order']),
      estimatedMinutesMin: _intValue(json['estimated_minutes_min']),
      estimatedMinutesMax: _intValue(json['estimated_minutes_max']),
      targets: DailyTaskTargets.fromJson(
        Map<String, dynamic>.from((json['targets'] as Map?) ?? const {}),
      ),
    );
  }
}

int _intValue(dynamic value, {int fallback = 0}) {
  if (value == null) return fallback;
  if (value is int) return value;
  return int.tryParse(value.toString()) ?? fallback;
}

double _doubleValue(dynamic value, {double fallback = 0}) {
  if (value == null) return fallback;
  if (value is double) return value;
  if (value is int) return value.toDouble();
  return double.tryParse(value.toString()) ?? fallback;
}

bool _boolValue(dynamic value, {bool fallback = false}) {
  if (value == null) return fallback;
  if (value is bool) return value;
  if (value is num) return value != 0;
  final text = value.toString().toLowerCase();
  if (text == 'true' || text == '1' || text == 'yes') return true;
  if (text == 'false' || text == '0' || text == 'no') return false;
  return fallback;
}
