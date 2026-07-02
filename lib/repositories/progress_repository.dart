import '../models/progress_models.dart';
import '../services/progress_service.dart';

class ProgressRepository {
  const ProgressRepository(this._service);

  final ProgressService _service;

  Future<ProgressOverview> loadOverview({required String accessToken}) async {
    final summaryData = await _service.getSummary(accessToken: accessToken);
    final statsData = await _service.getQuestionStats(accessToken: accessToken);

    final summaryPayload = _requireSuccess(summaryData, '載入學習進度失敗');
    final statsPayload = _requireSuccess(statsData, '載入題型統計失敗');

    return ProgressOverview(
      summary: ProgressSummary.fromJson(summaryPayload),
      questionStats: ((statsPayload['items'] as List?) ?? [])
          .map((item) => ProgressQuestionStat.fromJson(Map<String, dynamic>.from(item)))
          .toList(),
    );
  }

  Map<String, dynamic> _requireSuccess(
    Map<String, dynamic> envelope,
    String fallbackMessage,
  ) {
    if (envelope['status'] != true) {
      throw Exception(envelope['msg'] ?? fallbackMessage);
    }
    final data = envelope['data'];
    if (data is Map<String, dynamic>) return data;
    if (data is Map) return Map<String, dynamic>.from(data);
    return <String, dynamic>{};
  }
}
