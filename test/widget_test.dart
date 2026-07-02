import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:toeic_app/main.dart';

void main() {
  testWidgets('使用者可以登入並看到首頁功能入口', (WidgetTester tester) async {
    await tester.pumpWidget(const ToeicLearningApp());

    expect(find.text('歡迎回來'), findsOneWidget);
    expect(find.text('登入'), findsWidgets);

    await tester.tap(find.byIcon(Icons.login));
    await tester.pumpAndSettle();

    expect(find.text('TOEIC 智慧學習'), findsOneWidget);
    expect(find.text('選擇今天要練什麼'), findsOneWidget);
    expect(find.text('今日任務'), findsOneWidget);
    expect(find.text('單字學習'), findsOneWidget);
    expect(find.text('雙語閱讀'), findsOneWidget);
  });
}
