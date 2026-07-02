import '../models/daily_task_models.dart';
import '../services/daily_task_service.dart';

class DailyTaskRepository {
  const DailyTaskRepository(this._service);

  final DailyTaskService _service;

  Future<DailyTask> getToday({required String accessToken}) async {
    final data = await _service.getToday(accessToken: accessToken);
    final payload = _requireSuccess(data);
    return DailyTask.fromJson(payload);
  }

  Future<List<DailyTaskRule>> getRules({required String accessToken}) async {
    final data = await _service.getRules(accessToken: accessToken);
    final payload = _requireSuccess(data);
    return ((payload['items'] as List?) ?? [])
        .map((item) => DailyTaskRule.fromJson(Map<String, dynamic>.from(item)))
        .toList();
  }

  Future<DailyTask> recalculateToday({required String accessToken}) async {
    await _service.recalculateToday(accessToken: accessToken);
    return getToday(accessToken: accessToken);
  }

  Map<String, dynamic> _requireSuccess(Map<String, dynamic> envelope) {
    if (envelope['status'] != true) {
      throw Exception(envelope['msg'] ?? '每日任務操作失敗');
    }
    final data = envelope['data'];
    if (data is Map<String, dynamic>) return data;
    if (data is Map) return Map<String, dynamic>.from(data);
    return <String, dynamic>{};
  }
}
