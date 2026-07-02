import 'package:flutter/material.dart';
import 'services/api_client.dart';
import 'services/exam_service.dart';
import 'package:provider/provider.dart';
import 'providers/practice_provider.dart';
import 'repositories/exam_repository.dart';
import 'models/exam_models.dart';
void main() {
  runApp(const ToeicLearningApp());
}

class ToeicLearningApp extends StatelessWidget {
  const ToeicLearningApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      title: 'TOEIC 智慧學習',
      theme: AppTheme.light,
      home: const AuthGate(),
    );
  }
}

class AuthGate extends StatefulWidget {
  const AuthGate({super.key});

  @override
  State<AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<AuthGate> {
  bool _isSignedIn = false;
  String _userName = '學習者';

  void _handleSignedIn(String userName) {
    setState(() {
      _isSignedIn = true;
      _userName = userName.trim().isEmpty ? '學習者' : userName.trim();
    });
  }

  void _handleSignedOut() {
    setState(() {
      _isSignedIn = false;
      _userName = '學習者';
    });
  }

  @override
  Widget build(BuildContext context) {
    if (!_isSignedIn) {
      return AuthScreen(onSignedIn: _handleSignedIn);
    }

    return AppShell(userName: _userName, onLogout: _handleSignedOut);
  }
}

enum AuthMode { login, register }

class AuthScreen extends StatefulWidget {
  const AuthScreen({super.key, required this.onSignedIn});

  final ValueChanged<String> onSignedIn;

  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController(text: 'TOEIC 學習者');
  final _emailController = TextEditingController(text: 'student@example.com');
  final _passwordController = TextEditingController(text: 'password123');
  final _confirmPasswordController = TextEditingController(text: 'password123');

  AuthMode _mode = AuthMode.login;
  bool _obscurePassword = true;

  bool get _isRegistering => _mode == AuthMode.register;

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  void _submit() {
    if (!_formKey.currentState!.validate()) return;

    final displayName = _isRegistering
        ? _nameController.text
        : _emailController.text.split('@').first;
    widget.onSignedIn(displayName);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 460),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 56,
                    height: 56,
                    decoration: BoxDecoration(
                      color: AppTheme.navy,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(Icons.school, color: Colors.white, size: 30),
                  ),
                  const SizedBox(height: 22),
                  Text(
                    _isRegistering ? '建立 TOEIC 學習帳號' : '歡迎回來',
                    style: Theme.of(context).textTheme.headlineMedium,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    _isRegistering ? '設定帳號後，就可以開始規劃你的 600+ 學習路線。' : '登入後繼續你的單字、閱讀、聽力與刷題進度。',
                    style: const TextStyle(color: AppTheme.muted, height: 1.5),
                  ),
                  const SizedBox(height: 22),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(18),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          children: [
                            SegmentedButton<AuthMode>(
                              segments: const [
                                ButtonSegment(
                                  value: AuthMode.login,
                                  label: Text('登入'),
                                  icon: Icon(Icons.login),
                                ),
                                ButtonSegment(
                                  value: AuthMode.register,
                                  label: Text('註冊'),
                                  icon: Icon(Icons.person_add_alt),
                                ),
                              ],
                              selected: {_mode},
                              onSelectionChanged: (values) => setState(() => _mode = values.first),
                            ),
                            const SizedBox(height: 18),
                            if (_isRegistering) ...[
                              TextFormField(
                                controller: _nameController,
                                decoration: const InputDecoration(
                                  labelText: '姓名',
                                  prefixIcon: Icon(Icons.person_outline),
                                  border: OutlineInputBorder(),
                                ),
                                validator: (value) {
                                  if (value == null || value.trim().isEmpty) {
                                    return '請輸入姓名';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 12),
                            ],
                            TextFormField(
                              controller: _emailController,
                              keyboardType: TextInputType.emailAddress,
                              decoration: const InputDecoration(
                                labelText: 'Email',
                                prefixIcon: Icon(Icons.mail_outline),
                                border: OutlineInputBorder(),
                              ),
                              validator: (value) {
                                final text = value?.trim() ?? '';
                                if (text.isEmpty) return '請輸入 Email';
                                if (!text.contains('@')) return 'Email 格式不正確';
                                return null;
                              },
                            ),
                            const SizedBox(height: 12),
                            TextFormField(
                              controller: _passwordController,
                              obscureText: _obscurePassword,
                              decoration: InputDecoration(
                                labelText: '密碼',
                                prefixIcon: const Icon(Icons.lock_outline),
                                border: const OutlineInputBorder(),
                                suffixIcon: IconButton(
                                  tooltip: _obscurePassword ? '顯示密碼' : '隱藏密碼',
                                  onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                                  icon: Icon(_obscurePassword ? Icons.visibility : Icons.visibility_off),
                                ),
                              ),
                              validator: (value) {
                                if (value == null || value.length < 6) {
                                  return '密碼至少需要 6 個字元';
                                }
                                return null;
                              },
                            ),
                            if (_isRegistering) ...[
                              const SizedBox(height: 12),
                              TextFormField(
                                controller: _confirmPasswordController,
                                obscureText: _obscurePassword,
                                decoration: const InputDecoration(
                                  labelText: '確認密碼',
                                  prefixIcon: Icon(Icons.lock_reset),
                                  border: OutlineInputBorder(),
                                ),
                                validator: (value) {
                                  if (value != _passwordController.text) {
                                    return '兩次輸入的密碼不一致';
                                  }
                                  return null;
                                },
                              ),
                            ],
                            const SizedBox(height: 18),
                            SizedBox(
                              width: double.infinity,
                              child: FilledButton.icon(
                                onPressed: _submit,
                                icon: Icon(_isRegistering ? Icons.person_add_alt : Icons.login),
                                label: Text(_isRegistering ? '建立帳號' : '登入'),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  const Text(
                    '目前登入流程先使用前端假狀態。PHP API 完成後，這裡會改成呼叫登入與註冊 API。',
                    style: TextStyle(color: AppTheme.muted, fontSize: 12, height: 1.45),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class AppTheme {
  static const Color navy = Color(0xFF132238);
  static const Color teal = Color(0xFF008C8C);
  static const Color coral = Color(0xFFE86A4F);
  static const Color gold = Color(0xFFF2B84B);
  static const Color ink = Color(0xFF1E293B);
  static const Color muted = Color(0xFF64748B);
  static const Color line = Color(0xFFE2E8F0);
  static const Color page = Color(0xFFF7F9FC);

  static ThemeData get light {
    final colorScheme = ColorScheme.fromSeed(
      seedColor: teal,
      primary: teal,
      secondary: coral,
      surface: Colors.white,
      brightness: Brightness.light,
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: page,
      fontFamily: 'Roboto',
      appBarTheme: const AppBarTheme(
        centerTitle: false,
        elevation: 0,
        backgroundColor: page,
        foregroundColor: ink,
        titleTextStyle: TextStyle(
          color: ink,
          fontSize: 20,
          fontWeight: FontWeight.w800,
        ),
      ),
      cardTheme: CardThemeData(
        color: Colors.white,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(8),
          side: const BorderSide(color: line),
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: Colors.white,
        indicatorColor: teal.withValues(alpha: 0.12),
        labelTextStyle: WidgetStateProperty.resolveWith(
          (states) => TextStyle(
            fontSize: 12,
            fontWeight:
                states.contains(WidgetState.selected) ? FontWeight.w700 : FontWeight.w500,
          ),
        ),
      ),
    );
  }
}

class AppShell extends StatefulWidget {
  const AppShell({super.key, required this.userName, required this.onLogout});

  final String userName;
  final VoidCallback onLogout;

  @override
  State<AppShell> createState() => _AppShellState();
}

class _AppShellState extends State<AppShell> {
  int _selectedIndex = 0;

  List<AppDestination> get _destinations => [
    AppDestination(
      label: '首頁',
      icon: Icons.home_outlined,
      selectedIcon: Icons.home,
      builder: () => HomeScreen(onOpenFeature: _openFeature),
    ),
    AppDestination(
      label: '練習',
      icon: Icons.edit_note_outlined,
      selectedIcon: Icons.edit_note,
      builder: () => const PracticeEntry(),
    ),
    AppDestination(
      label: '進度',
      icon: Icons.insights_outlined,
      selectedIcon: Icons.insights,
      builder: () => const ProgressScreen(),
    ),
    AppDestination(
      label: '設定',
      icon: Icons.settings_outlined,
      selectedIcon: Icons.settings,
      builder: () => SettingsScreen(userName: widget.userName, onLogout: widget.onLogout),
    ),
  ];

  void _openFeature(FeatureItem feature) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => FeatureScaffold(
          title: feature.title,
          icon: feature.icon,
          color: feature.color,
          child: feature.builder(),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final current = _destinations[_selectedIndex];

    return Scaffold(
      body: SafeArea(child: current.builder()),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: (index) => setState(() => _selectedIndex = index),
        destinations: [
          for (final item in _destinations)
            NavigationDestination(
              icon: Icon(item.icon),
              selectedIcon: Icon(item.selectedIcon),
              label: item.label,
            ),
        ],
      ),
    );
  }
}

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key, required this.onOpenFeature});

  final ValueChanged<FeatureItem> onOpenFeature;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(20, 18, 20, 28),
      children: [
        const HomeHeader(),
        const SizedBox(height: 18),
        const GoalSummaryCard(),
        const SizedBox(height: 18),
        Text('選擇今天要練什麼', style: Theme.of(context).textTheme.titleLarge),
        const SizedBox(height: 12),
        LayoutBuilder(
          builder: (context, constraints) {
            final isWide = constraints.maxWidth > 640;
            return GridView.count(
              crossAxisCount: isWide ? 4 : 2,
              crossAxisSpacing: 12,
              mainAxisSpacing: 12,
              childAspectRatio: isWide ? 1.25 : 1.05,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              children: [
                for (final feature in homeFeatures)
                  FeatureButton(feature: feature, onTap: () => onOpenFeature(feature)),
              ],
            );
          },
        ),
        const SizedBox(height: 20),
        const LearningPathPreview(),
      ],
    );
  }
}

class HomeHeader extends StatelessWidget {
  const HomeHeader({super.key});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('TOEIC 智慧學習', style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: 4),
              const Text(
                '從 400 分往 600+ 前進，今天由你選擇節奏。',
                style: TextStyle(color: AppTheme.muted, height: 1.4),
              ),
            ],
          ),
        ),
        Container(
          width: 48,
          height: 48,
          decoration: BoxDecoration(
            color: AppTheme.navy,
            borderRadius: BorderRadius.circular(8),
          ),
          child: const Icon(Icons.school, color: Colors.white),
        ),
      ],
    );
  }
}

class GoalSummaryCard extends StatelessWidget {
  const GoalSummaryCard({super.key});

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.flag, color: AppTheme.coral),
                const SizedBox(width: 8),
                Text('目標進度', style: Theme.of(context).textTheme.titleMedium),
                const Spacer(),
                const Text('400 → 600+', style: TextStyle(fontWeight: FontWeight.w800)),
              ],
            ),
            const SizedBox(height: 14),
            ClipRRect(
              borderRadius: BorderRadius.circular(999),
              child: const LinearProgressIndicator(
                value: 0.42,
                minHeight: 10,
                backgroundColor: Color(0xFFE8EEF5),
                valueColor: AlwaysStoppedAnimation<Color>(AppTheme.teal),
              ),
            ),
            const SizedBox(height: 14),
            const Row(
              children: [
                Expanded(child: StatTile(label: '連續學習', value: '7 天')),
                Expanded(child: StatTile(label: '本週完成', value: '68%')),
                Expanded(child: StatTile(label: '弱點', value: 'Part 3')),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class FeatureButton extends StatelessWidget {
  const FeatureButton({super.key, required this.feature, required this.onTap});

  final FeatureItem feature;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(8),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: feature.color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(feature.icon, color: feature.color),
              ),
              const Spacer(),
              Text(feature.title, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 4),
              Text(
                feature.description,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(color: AppTheme.muted, fontSize: 12, height: 1.25),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class LearningPathPreview extends StatelessWidget {
  const LearningPathPreview({super.key});

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '建議學習順序',
      trailing: const Icon(Icons.auto_awesome, color: AppTheme.gold),
      child: Column(
        children: const [
          TimelineStep(index: '1', title: '單字複習', subtitle: '先處理閱讀與聽力會卡住的高頻字'),
          TimelineStep(index: '2', title: '雙語閱讀', subtitle: '用段落理解商務情境與句型'),
          TimelineStep(index: '3', title: '刷題練習', subtitle: '針對 Part 3 / Part 7 做題型訓練'),
        ],
      ),
    );
  }
}

class DailyTasksScreen extends StatelessWidget {
  const DailyTasksScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: const [
        ProgressBanner(title: '今日任務完成度', value: 0.4, detail: '已完成 2 / 5 項'),
        SizedBox(height: 16),
        TaskCard(title: '複習 20 個高頻單字', tag: '單字', minutes: 12, done: true),
        TaskCard(title: '閱讀一篇生活商務短文', tag: '閱讀', minutes: 15, done: true),
        TaskCard(title: '聽力逐句跟讀訓練', tag: '聽力', minutes: 18, done: false),
        TaskCard(title: 'Part 5 文法題 10 題', tag: '刷題', minutes: 10, done: false),
        TaskCard(title: '錯題回收 5 題', tag: '弱點', minutes: 8, done: false),
      ],
    );
  }
}

class VocabularyScreen extends StatelessWidget {
  const VocabularyScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const VocabularyHero(),
        const SizedBox(height: 16),
        Text('今日單字', style: Theme.of(context).textTheme.titleLarge),
        const SizedBox(height: 12),
        for (final word in vocabularyWords) WordCard(word: word),
      ],
    );
  }
}

class ReadingScreen extends StatelessWidget {
  const ReadingScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: const [
        ArticleHeader(),
        SizedBox(height: 16),
        ParagraphCard(
          english: 'The marketing team will review the proposal before Friday.',
          chinese: '行銷團隊會在星期五前審查這份提案。',
          words: ['review', 'proposal', 'before'],
        ),
        ParagraphCard(
          english: 'Employees are encouraged to submit travel requests early.',
          chinese: '公司鼓勵員工提早提交差旅申請。',
          words: ['employee', 'encourage', 'request'],
        ),
        ParagraphCard(
          english: 'The new policy applies to all regional offices next month.',
          chinese: '新政策將於下個月適用於所有區域辦公室。',
          words: ['policy', 'apply', 'regional'],
        ),
      ],
    );
  }
}

class ListeningScreen extends StatefulWidget {
  const ListeningScreen({super.key});

  @override
  State<ListeningScreen> createState() => _ListeningScreenState();
}

class _ListeningScreenState extends State<ListeningScreen> {
  bool slowMode = false;
  bool playing = false;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        SectionCard(
          title: '聽力訓練',
          trailing: Icon(playing ? Icons.pause_circle : Icons.play_circle, color: AppTheme.teal),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('商務會議通知', style: TextStyle(fontWeight: FontWeight.w800)),
              const SizedBox(height: 10),
              ClipRRect(
                borderRadius: BorderRadius.circular(999),
                child: LinearProgressIndicator(
                  value: playing ? 0.46 : 0.18,
                  minHeight: 8,
                  backgroundColor: const Color(0xFFE8EEF5),
                  valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.coral),
                ),
              ),
              const SizedBox(height: 14),
              Row(
                children: [
                  FilledButton.icon(
                    onPressed: () => setState(() => playing = !playing),
                    icon: Icon(playing ? Icons.pause : Icons.play_arrow),
                    label: Text(playing ? '暫停' : '播放'),
                  ),
                  const SizedBox(width: 10),
                  FilterChip(
                    selected: slowMode,
                    label: Text(slowMode ? '慢速' : '正常速度'),
                    onSelected: (value) => setState(() => slowMode = value),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        const SubtitleLine(active: true, text: 'Please submit the report by Thursday afternoon.'),
        const SubtitleLine(active: false, text: 'The manager will review it before the meeting.'),
        const SubtitleLine(active: false, text: 'Contact the office if you need more information.'),
      ],
    );
  }
}
class PracticeEntry extends StatelessWidget {
  const PracticeEntry({super.key});

  @override
  Widget build(BuildContext context) {
    return ChangeNotifierProvider(
        create:(_){
          final apiClient = ApiClient(baseUrl: 'https://app-toeic.nkust.sunhune.org/api');
          final examService = ExamService(apiClient);
          final examRepository = ExamRepository(examService);
          return PracticeProvider(examRepository);

        },
        child: const PracticeScreen(),
    );
  }
}

class PracticeScreen extends StatelessWidget {
  const PracticeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<PracticeProvider>();
    final attempt = provider.attempt;
    final articles = attempt?.articles ?? const <ExamArticle>[];
    final answeredCount = provider.selectedAnswers.length;
    final totalCount = articles.fold<int>(
      0,
      (sum, article) => sum + article.questions.length,
    );

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(
          title: '刷題練習',
          subtitle: '以 TOEIC Part 5 填空題為主，完成作答後立即檢視成績與答題狀態。',
        ),
        const SizedBox(height: 16),
        _QuestionCountSelector(
          selectedCount: provider.questionCount,
          enabled: !provider.isLoading && attempt == null,
          onSelected: context.read<PracticeProvider>().setQuestionCount,
        ),
        const SizedBox(height: 16),
        _PracticeSummaryBar(
          type: attempt?.type ?? 'filling',
          groupCount: attempt?.groupCount ?? 0,
          answeredCount: answeredCount,
          totalCount: totalCount,
          isSubmitted: provider.isSubmitted,
        ),
        const SizedBox(height: 16),
        if (provider.isLoading && attempt == null)
          const SectionCard(
            title: '正在載入題目',
            child: Center(child: CircularProgressIndicator()),
          ),
        if (provider.errorMessage != null)
          SectionCard(
            title: '發生錯誤',
            child: Text(provider.errorMessage!),
          ),
        if (!provider.isLoading && attempt == null)
          SectionCard(
            title: '開始一回合練習',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '載入一組填空題，練習商務情境中的文法與用字判斷。',
                  style: TextStyle(color: AppTheme.muted, height: 1.45),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: () => context.read<PracticeProvider>().loadExam(
                        type: 'filling',
                      ),
                  icon: const Icon(Icons.play_arrow),
                  label: const Text('載入題目'),
                ),
              ],
            ),
          ),
        for (final article in articles) ...[
          _PracticeArticleCard(article: article, provider: provider),
          const SizedBox(height: 14),
        ],
        if (attempt != null) ...[
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: provider.isLoading
                      ? null
                      : () => context.read<PracticeProvider>().loadExam(
                            type: 'filling',
                          ),
                  icon: const Icon(Icons.refresh),
                  label: const Text('重新載入'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: FilledButton.icon(
                  onPressed: provider.isLoading || provider.isSubmitted
                      ? null
                      : () => context.read<PracticeProvider>().submitAnswers(),
                  icon: const Icon(Icons.check_circle),
                  label: const Text('送出答案'),
                ),
              ),
            ],
          ),
        ],
        if (provider.result != null) ...[
          const SizedBox(height: 16),
          _PracticeResultCard(result: provider.result!),
        ],
      ],
    );
  }
}

class _QuestionCountSelector extends StatelessWidget {
  const _QuestionCountSelector({
    required this.selectedCount,
    required this.enabled,
    required this.onSelected,
  });

  final int selectedCount;
  final bool enabled;
  final ValueChanged<int> onSelected;

  @override
  Widget build(BuildContext context) {
    const counts = [5, 10, 15, 20];

    return SectionCard(
      title: '練習題數',
      trailing: const Icon(Icons.format_list_numbered, color: AppTheme.teal),
      child: Wrap(
        spacing: 8,
        runSpacing: 8,
        children: [
          for (final count in counts)
            ChoiceChip(
              label: Text('$count 題'),
              selected: selectedCount == count,
              onSelected: enabled ? (_) => onSelected(count) : null,
            ),
        ],
      ),
    );
  }
}

class _PracticeSummaryBar extends StatelessWidget {
  const _PracticeSummaryBar({
    required this.type,
    required this.groupCount,
    required this.answeredCount,
    required this.totalCount,
    required this.isSubmitted,
  });

  final String type;
  final int groupCount;
  final int answeredCount;
  final int totalCount;
  final bool isSubmitted;

  @override
  Widget build(BuildContext context) {
    final progress = totalCount == 0 ? 0.0 : answeredCount / totalCount;

    return SectionCard(
      title: '練習狀態',
      trailing: Icon(
        isSubmitted ? Icons.fact_check : Icons.edit_note,
        color: isSubmitted ? AppTheme.teal : AppTheme.coral,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              Chip(label: Text(type == 'filling' ? 'Part 5 填空' : type)),
              Chip(label: Text('題組 $groupCount')),
              Chip(label: Text(isSubmitted ? '已送出' : '作答中')),
            ],
          ),
          const SizedBox(height: 14),
          ClipRRect(
            borderRadius: BorderRadius.circular(999),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 9,
              backgroundColor: const Color(0xFFE8EEF5),
              valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.teal),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            totalCount == 0 ? '尚未載入題目' : '已作答 $answeredCount / $totalCount 題',
            style: const TextStyle(color: AppTheme.muted),
          ),
        ],
      ),
    );
  }
}

class _PracticeArticleCard extends StatelessWidget {
  const _PracticeArticleCard({
    required this.article,
    required this.provider,
  });

  final ExamArticle article;
  final PracticeProvider provider;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '題組 ${article.id}',
      trailing: const Icon(Icons.quiz, color: AppTheme.coral),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (article.article.trim().isNotEmpty) ...[
            Text(
              article.article,
              style: const TextStyle(
                fontSize: 16,
                height: 1.6,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 16),
          ],
          for (var i = 0; i < article.questions.length; i++) ...[
            _PracticeQuestionBlock(
              index: i + 1,
              question: article.questions[i],
              provider: provider,
            ),
            if (i != article.questions.length - 1)
              const Divider(height: 28),
          ],
        ],
      ),
    );
  }
}

class _PracticeQuestionBlock extends StatelessWidget {
  const _PracticeQuestionBlock({
    required this.index,
    required this.question,
    required this.provider,
  });

  final int index;
  final ExamQuestion question;
  final PracticeProvider provider;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          '$index. ${question.topic}',
          style: const TextStyle(
            fontSize: 17,
            height: 1.5,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 12),
        for (final option in question.options)
          _PracticeOptionTile(
            question: question,
            option: option,
            selected: provider.selectedAnswers[question.id] == option.id,
            disabled: provider.isSubmitted,
            result: provider.result,
            onTap: () => context
                .read<PracticeProvider>()
                .selectAnswer(question.id, option.id),
          ),
      ],
    );
  }
}

class _PracticeOptionTile extends StatelessWidget {
  const _PracticeOptionTile({
    required this.question,
    required this.option,
    required this.selected,
    required this.disabled,
    required this.result,
    required this.onTap,
  });

  final ExamQuestion question;
  final ExamOption option;
  final bool selected;
  final bool disabled;
  final ExamResult? result;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final questionResult = _findQuestionResult(result, question.id);
    final isCorrectOption = questionResult?.correctOptionId == option.id;
    final isWrongSelected = questionResult != null &&
        selected &&
        questionResult.isCorrect == false;
    final borderColor = isCorrectOption
        ? AppTheme.teal
        : isWrongSelected
            ? AppTheme.coral
            : selected
                ? AppTheme.teal
                : AppTheme.line;
    final backgroundColor = isCorrectOption
        ? AppTheme.teal.withValues(alpha: 0.10)
        : isWrongSelected
            ? AppTheme.coral.withValues(alpha: 0.10)
            : selected
                ? AppTheme.teal.withValues(alpha: 0.08)
                : Colors.white;

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(8),
        onTap: disabled ? null : onTap,
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: backgroundColor,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: borderColor),
          ),
          child: Row(
            children: [
              CircleAvatar(
                radius: 15,
                backgroundColor: selected || isCorrectOption
                    ? borderColor
                    : const Color(0xFFE8EEF5),
                child: Text(
                  option.id,
                  style: TextStyle(
                    color: selected || isCorrectOption
                        ? Colors.white
                        : AppTheme.ink,
                    fontWeight: FontWeight.w900,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  option.text,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              if (isCorrectOption)
                const Icon(Icons.check_circle, color: AppTheme.teal)
              else if (isWrongSelected)
                const Icon(Icons.cancel, color: AppTheme.coral),
            ],
          ),
        ),
      ),
    );
  }

  ExamQuestionResult? _findQuestionResult(ExamResult? result, int questionId) {
    if (result == null) return null;

    for (final item in result.results) {
      if (item.questionId == questionId) {
        return item;
      }
    }

    return null;
  }
}

class _PracticeResultCard extends StatelessWidget {
  const _PracticeResultCard({required this.result});

  final ExamResult result;

  @override
  Widget build(BuildContext context) {
    final scoreText = result.score.toStringAsFixed(1);

    return SectionCard(
      title: '批改結果',
      trailing: const Icon(Icons.emoji_events, color: AppTheme.gold),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: AppTheme.navy,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '本次得分',
                  style: TextStyle(
                    color: Color(0xFFCBD5E1),
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  '$scoreText 分',
                  style: Theme.of(context).textTheme.headlineLarge?.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w900,
                      ),
                ),
                const SizedBox(height: 4),
                Text(
                  '共 ${result.totalCount} 題，答對 ${result.correctCount} 題',
                  style: const TextStyle(color: Color(0xFFCBD5E1)),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: StatTile(
                  label: '答對',
                  value: '${result.correctCount}',
                ),
              ),
              Expanded(
                child: StatTile(
                  label: '答錯',
                  value: '${result.wrongCount}',
                ),
              ),
              Expanded(
                child: StatTile(
                  label: '未作答',
                  value: '${result.unansweredCount}',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}


class MistakesScreen extends StatelessWidget {
  const MistakesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: const [
        PageTitle(title: '錯題本', subtitle: '把答錯的題目依弱點分類，安排回收練習。'),
        SizedBox(height: 16),
        MistakeGroup(title: '介系詞與時間片語', count: 8, color: AppTheme.coral),
        MistakeGroup(title: '聽力細節定位', count: 6, color: AppTheme.teal),
        MistakeGroup(title: '長篇閱讀推論', count: 5, color: AppTheme.gold),
      ],
    );
  }
}

class ProgressScreen extends StatelessWidget {
  const ProgressScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: const [
        PageTitle(title: '學習進度', subtitle: '觀察本週投入、任務完成與弱點分布。'),
        SizedBox(height: 16),
        ProgressBanner(title: '600+ 目標達成率', value: 0.42, detail: '距離目標還有 116 分的練習空間'),
        SizedBox(height: 16),
        SectionCard(
          title: '本週摘要',
          child: Column(
            children: [
              MetricRow(label: '完成任務', value: '17 / 25'),
              MetricRow(label: '單字複習', value: '146 個'),
              MetricRow(label: '刷題正確率', value: '64%'),
              MetricRow(label: '最需要補強', value: 'Part 3 聽力'),
            ],
          ),
        ),
      ],
    );
  }
}

class AiCoachScreen extends StatelessWidget {
  const AiCoachScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: const [
        PageTitle(title: 'AI 學習建議', subtitle: '目前先以假資料呈現，後續由 PHP API 回傳分析結果。'),
        SizedBox(height: 16),
        CoachCard(
          icon: Icons.psychology,
          title: '弱點診斷',
          text: '你在聽力細節題與閱讀時間管理上較不穩定，建議本週增加短篇聽讀與 Part 7 限時練習。',
        ),
        CoachCard(
          icon: Icons.today,
          title: '明日安排',
          text: '先複習 15 個商務高頻單字，再完成 1 篇雙語閱讀與 10 題 Part 5。',
        ),
      ],
    );
  }
}

class SettingsScreen extends StatelessWidget {
  const SettingsScreen({super.key, required this.userName, required this.onLogout});

  final String userName;
  final VoidCallback onLogout;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(title: '設定', subtitle: '管理帳號、學習目標與提醒。'),
        const SizedBox(height: 16),
        SettingTile(icon: Icons.person, title: '目前帳號', value: userName),
        const SettingTile(icon: Icons.flag, title: '目標分數', value: '600+'),
        const SettingTile(icon: Icons.timer, title: '每日學習時間', value: '30 分鐘'),
        const SettingTile(icon: Icons.notifications, title: '學習提醒', value: '晚上 8:30'),
        const SizedBox(height: 10),
        SizedBox(
          width: double.infinity,
          child: OutlinedButton.icon(
            onPressed: onLogout,
            icon: const Icon(Icons.logout),
            label: const Text('登出'),
          ),
        ),
      ],
    );
  }
}

class FeatureScaffold extends StatelessWidget {
  const FeatureScaffold({
    super.key,
    required this.title,
    required this.icon,
    required this.color,
    required this.child,
  });

  final String title;
  final IconData icon;
  final Color color;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            Icon(icon, color: color),
            const SizedBox(width: 8),
            Text(title),
          ],
        ),
      ),
      body: SafeArea(child: child),
    );
  }
}

class PageTitle extends StatelessWidget {
  const PageTitle({super.key, required this.title, required this.subtitle});

  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(title, style: Theme.of(context).textTheme.headlineSmall),
        const SizedBox(height: 6),
        Text(subtitle, style: const TextStyle(color: AppTheme.muted, height: 1.45)),
      ],
    );
  }
}

class SectionCard extends StatelessWidget {
  const SectionCard({super.key, required this.title, required this.child, this.trailing});

  final String title;
  final Widget child;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text(title, style: Theme.of(context).textTheme.titleMedium)),
                if (trailing != null) trailing!,
              ],
            ),
            const SizedBox(height: 12),
            child,
          ],
        ),
      ),
    );
  }
}

class StatTile extends StatelessWidget {
  const StatTile({super.key, required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(value, style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 16)),
        const SizedBox(height: 2),
        Text(label, style: const TextStyle(color: AppTheme.muted, fontSize: 12)),
      ],
    );
  }
}

class TimelineStep extends StatelessWidget {
  const TimelineStep({super.key, required this.index, required this.title, required this.subtitle});

  final String index;
  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          CircleAvatar(
            radius: 14,
            backgroundColor: AppTheme.teal,
            child: Text(index, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800)),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: const TextStyle(fontWeight: FontWeight.w800)),
                const SizedBox(height: 2),
                Text(subtitle, style: const TextStyle(color: AppTheme.muted, height: 1.35)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class ProgressBanner extends StatelessWidget {
  const ProgressBanner({super.key, required this.title, required this.value, required this.detail});

  final String title;
  final double value;
  final String detail;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppTheme.navy,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 18)),
          const SizedBox(height: 8),
          Text(detail, style: const TextStyle(color: Color(0xFFCBD5E1))),
          const SizedBox(height: 14),
          ClipRRect(
            borderRadius: BorderRadius.circular(999),
            child: LinearProgressIndicator(
              value: value,
              minHeight: 10,
              backgroundColor: Colors.white24,
              valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.gold),
            ),
          ),
        ],
      ),
    );
  }
}

class TaskCard extends StatelessWidget {
  const TaskCard({
    super.key,
    required this.title,
    required this.tag,
    required this.minutes,
    required this.done,
  });

  final String title;
  final String tag;
  final int minutes;
  final bool done;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Card(
        child: ListTile(
          leading: Icon(done ? Icons.check_circle : Icons.radio_button_unchecked, color: done ? AppTheme.teal : AppTheme.muted),
          title: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
          subtitle: Text('$tag · 約 $minutes 分鐘'),
          trailing: const Icon(Icons.chevron_right),
        ),
      ),
    );
  }
}

class VocabularyHero extends StatelessWidget {
  const VocabularyHero({super.key});

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '單字複習',
      trailing: const Icon(Icons.style, color: AppTheme.coral),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: const [
          Text('今日目標：20 個高頻字，優先複習最近答題出錯的字。'),
          SizedBox(height: 12),
          ProgressBanner(title: '熟悉度', value: 0.58, detail: '12 個熟悉 · 8 個待加強'),
        ],
      ),
    );
  }
}

class WordCard extends StatelessWidget {
  const WordCard({super.key, required this.word});

  final VocabularyWord word;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(child: Text(word.term, style: Theme.of(context).textTheme.titleLarge)),
                  Text(word.level, style: const TextStyle(color: AppTheme.teal, fontWeight: FontWeight.w800)),
                ],
              ),
              const SizedBox(height: 6),
              Text(word.meaning, style: const TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              Text(word.example, style: const TextStyle(color: AppTheme.muted, height: 1.4)),
            ],
          ),
        ),
      ),
    );
  }
}

class ArticleHeader extends StatelessWidget {
  const ArticleHeader({super.key});

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '雙語閱讀',
      trailing: const Icon(Icons.menu_book, color: AppTheme.teal),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: const [
          Text('主題：辦公室政策更新', style: TextStyle(fontWeight: FontWeight.w800)),
          SizedBox(height: 6),
          Text('逐段閱讀英文，搭配中文理解與重點單字。', style: TextStyle(color: AppTheme.muted)),
        ],
      ),
    );
  }
}

class ParagraphCard extends StatelessWidget {
  const ParagraphCard({
    super.key,
    required this.english,
    required this.chinese,
    required this.words,
  });

  final String english;
  final String chinese;
  final List<String> words;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(english, style: const TextStyle(fontSize: 16, height: 1.55, fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              Text(chinese, style: const TextStyle(color: AppTheme.muted, height: 1.45)),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                children: [for (final word in words) Chip(label: Text(word))],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class SubtitleLine extends StatelessWidget {
  const SubtitleLine({super.key, required this.active, required this.text});

  final bool active;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: active ? AppTheme.teal.withValues(alpha: 0.1) : Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: active ? AppTheme.teal : AppTheme.line),
      ),
      child: Text(text, style: TextStyle(fontWeight: active ? FontWeight.w800 : FontWeight.w500)),
    );
  }
}

class CategoryChip extends StatelessWidget {
  const CategoryChip({super.key, required this.label, required this.selected});

  final String label;
  final bool selected;

  @override
  Widget build(BuildContext context) {
    return Chip(
      label: Text(label),
      backgroundColor: selected ? AppTheme.teal.withValues(alpha: 0.12) : Colors.white,
      side: BorderSide(color: selected ? AppTheme.teal : AppTheme.line),
    );
  }
}

class AnswerOption extends StatelessWidget {
  const AnswerOption({super.key, required this.option, required this.selected, required this.onTap});

  final PracticeOption option;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(8),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: selected ? AppTheme.teal.withValues(alpha: 0.1) : Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: selected ? AppTheme.teal : AppTheme.line),
          ),
          child: Row(
            children: [
              CircleAvatar(
                radius: 14,
                backgroundColor: selected ? AppTheme.teal : const Color(0xFFE8EEF5),
                child: Text(
                  option.label,
                  style: TextStyle(color: selected ? Colors.white : AppTheme.ink, fontWeight: FontWeight.w800),
                ),
              ),
              const SizedBox(width: 12),
              Text(option.text, style: const TextStyle(fontWeight: FontWeight.w700)),
            ],
          ),
        ),
      ),
    );
  }
}

class AnswerFeedback extends StatelessWidget {
  const AnswerFeedback({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(top: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppTheme.gold.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(8),
      ),
      child: const Text('解析：by the end of the day 是固定時間片語，表示「在今天結束前」。'),
    );
  }
}

class MistakeGroup extends StatelessWidget {
  const MistakeGroup({super.key, required this.title, required this.count, required this.color});

  final String title;
  final int count;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Card(
        child: ListTile(
          leading: CircleAvatar(
            backgroundColor: color.withValues(alpha: 0.14),
            child: Icon(Icons.error_outline, color: color),
          ),
          title: Text(title, style: const TextStyle(fontWeight: FontWeight.w800)),
          subtitle: Text('$count 題待回收'),
          trailing: FilledButton.tonal(onPressed: () {}, child: const Text('重練')),
        ),
      ),
    );
  }
}

class MetricRow extends StatelessWidget {
  const MetricRow({super.key, required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 9),
      child: Row(
        children: [
          Text(label, style: const TextStyle(color: AppTheme.muted)),
          const Spacer(),
          Text(value, style: const TextStyle(fontWeight: FontWeight.w900)),
        ],
      ),
    );
  }
}

class CoachCard extends StatelessWidget {
  const CoachCard({super.key, required this.icon, required this.title, required this.text});

  final IconData icon;
  final String title;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: SectionCard(
        title: title,
        trailing: Icon(icon, color: AppTheme.coral),
        child: Text(text, style: const TextStyle(height: 1.55)),
      ),
    );
  }
}

class SettingTile extends StatelessWidget {
  const SettingTile({super.key, required this.icon, required this.title, required this.value});

  final IconData icon;
  final String title;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Card(
        child: ListTile(
          leading: Icon(icon, color: AppTheme.teal),
          title: Text(title, style: const TextStyle(fontWeight: FontWeight.w800)),
          subtitle: Text(value),
          trailing: const Icon(Icons.chevron_right),
        ),
      ),
    );
  }
}

class AppDestination {
  const AppDestination({
    required this.label,
    required this.icon,
    required this.selectedIcon,
    required this.builder,
  });

  final String label;
  final IconData icon;
  final IconData selectedIcon;
  final Widget Function() builder;
}

class FeatureItem {
  const FeatureItem({
    required this.title,
    required this.description,
    required this.icon,
    required this.color,
    required this.builder,
  });

  final String title;
  final String description;
  final IconData icon;
  final Color color;
  final Widget Function() builder;
}

class VocabularyWord {
  const VocabularyWord({
    required this.term,
    required this.meaning,
    required this.example,
    required this.level,
  });

  final String term;
  final String meaning;
  final String example;
  final String level;
}

class PracticeOption {
  const PracticeOption({required this.index, required this.label, required this.text});

  final int index;
  final String label;
  final String text;
}

final List<FeatureItem> homeFeatures = [
  FeatureItem(
    title: '今日任務',
    description: '查看推薦任務',
    icon: Icons.today,
    color: AppTheme.coral,
    builder: () => const DailyTasksScreen(),
  ),
  FeatureItem(
    title: '單字學習',
    description: '高頻字與複習',
    icon: Icons.style,
    color: AppTheme.teal,
    builder: () => const VocabularyScreen(),
  ),
  FeatureItem(
    title: '雙語閱讀',
    description: '逐段理解文章',
    icon: Icons.menu_book,
    color: AppTheme.navy,
    builder: () => const ReadingScreen(),
  ),
  FeatureItem(
    title: '聽力訓練',
    description: '字幕與速度切換',
    icon: Icons.headphones,
    color: AppTheme.gold,
    builder: () => const ListeningScreen(),
  ),
  FeatureItem(
    title: '刷題練習',
    description: '題型分類練習',
    icon: Icons.quiz,
    color: AppTheme.coral,
    builder: () => const PracticeEntry(),
  ),
  FeatureItem(
    title: '錯題本',
    description: '弱點回收練習',
    icon: Icons.fact_check,
    color: AppTheme.teal,
    builder: () => const MistakesScreen(),
  ),
  FeatureItem(
    title: '學習進度',
    description: '週摘要與統計',
    icon: Icons.insights,
    color: AppTheme.navy,
    builder: () => const ProgressScreen(),
  ),
  FeatureItem(
    title: 'AI 建議',
    description: '弱點與排程',
    icon: Icons.auto_awesome,
    color: AppTheme.gold,
    builder: () => const AiCoachScreen(),
  ),
];

const List<VocabularyWord> vocabularyWords = [
  VocabularyWord(
    term: 'proposal',
    meaning: '提案、建議書',
    example: 'The manager approved the proposal after the meeting.',
    level: '高頻',
  ),
  VocabularyWord(
    term: 'submit',
    meaning: '提交、呈交',
    example: 'Please submit the form before Friday.',
    level: '必背',
  ),
  VocabularyWord(
    term: 'policy',
    meaning: '政策、規定',
    example: 'The company updated its travel policy.',
    level: '商務',
  ),
];

const List<PracticeOption> practiceOptions = [
  PracticeOption(index: 0, label: 'A', text: 'by'),
  PracticeOption(index: 1, label: 'B', text: 'on'),
  PracticeOption(index: 2, label: 'C', text: 'at'),
  PracticeOption(index: 3, label: 'D', text: 'for'),
];
