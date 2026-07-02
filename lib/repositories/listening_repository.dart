import '../models/listening_models.dart';
import '../services/listening_service.dart';

class ListeningSession {
  const ListeningSession({required this.attemptId, required this.items});

  final int attemptId;
  final List<ListeningItem> items;
}

class ListeningRepository {
  const ListeningRepository(this._service);

  final ListeningService _service;

  Future<ListeningSession> loadSession({
    required int part,
    required int count,
    required String accessToken,
  }) async {
    final attemptData = await _service.createAttempt(
      part: part,
      count: count,
      accessToken: accessToken,
    );

    if (attemptData['status'] != true) {
      throw Exception(attemptData['msg'] ?? '建立聽力作答回合失敗');
    }

    final attemptPayload = Map<String, dynamic>.from(attemptData['data'] as Map);
    final rawAttemptId = attemptPayload['attempt_id'];
    final items = ((attemptPayload['items'] as List?) ?? [])
        .map((item) => ListeningItem.fromJson(Map<String, dynamic>.from(item)))
        .toList();

    if (rawAttemptId == null || items.isEmpty) {
      throw Exception(attemptData['msg'] ?? '目前沒有可用的聽力題組');
    }

    final attemptId = int.parse(rawAttemptId.toString());
    return ListeningSession(attemptId: attemptId, items: items);
  }

  Future<ListeningResult> submitAnswers({
    required int attemptId,
    required Map<int, int> answers,
    required String accessToken,
  }) async {
    final data = await _service.submitAnswers(
      attemptId: attemptId,
      answers: answers,
      accessToken: accessToken,
    );

    if (data['status'] != true) {
      throw Exception(data['msg'] ?? '送出聽力答案失敗');
    }

    return ListeningResult.fromJson(Map<String, dynamic>.from(data['data'] as Map));
  }
}
