import 'dart:async';

import 'package:flutter/material.dart';
import 'package:just_audio/just_audio.dart';
import 'package:provider/provider.dart';

import 'models/auth_models.dart';
import 'models/daily_task_models.dart';
import 'models/exam_models.dart';
import 'models/listening_models.dart';
import 'models/progress_models.dart';
import 'models/reading_models.dart';
import 'models/settings_models.dart';
import 'models/vocabulary_models.dart';
import 'models/wrong_question_models.dart';
import 'providers/auth_provider.dart';
import 'providers/daily_task_provider.dart';
import 'providers/listening_provider.dart';
import 'providers/practice_provider.dart';
import 'providers/progress_provider.dart';
import 'providers/reading_provider.dart';
import 'providers/settings_provider.dart';
import 'providers/vocabulary_provider.dart';
import 'providers/wrong_question_provider.dart';
import 'repositories/auth_repository.dart';
import 'repositories/daily_task_repository.dart';
import 'repositories/exam_repository.dart';
import 'repositories/listening_repository.dart';
import 'repositories/progress_repository.dart';
import 'repositories/reading_repository.dart';
import 'repositories/settings_repository.dart';
import 'repositories/vocabulary_repository.dart';
import 'repositories/wrong_question_repository.dart';
import 'services/api_client.dart';
import 'services/auth_service.dart';
import 'services/daily_task_service.dart';
import 'services/exam_service.dart';
import 'services/listening_service.dart';
import 'services/progress_service.dart';
import 'services/reading_service.dart';
import 'services/settings_service.dart';
import 'services/vocabulary_service.dart';
import 'services/wrong_question_service.dart';
import 'services/token_storage.dart';

void main() {
  final apiClient = ApiClient(
    baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
  );
  final authRepository = AuthRepository(AuthService(apiClient));

  runApp(
    ChangeNotifierProvider(
      create: (_) =>
          AuthProvider(authRepository, TokenStorage())..restoreSession(),
      child: const ToeicLearningApp(),
    ),
  );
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

class AuthGate extends StatelessWidget {
  const AuthGate({super.key});

  @override
  Widget build(BuildContext context) {
    final status = context.watch<AuthProvider>().status;

    switch (status) {
      case AuthStatus.initializing:
        return const Scaffold(body: Center(child: CircularProgressIndicator()));
      case AuthStatus.authenticated:
        return const AppShell();
      case AuthStatus.unauthenticated:
        return const AuthScreen();
    }
  }
}

enum AuthMode { login, register }

class AuthScreen extends StatefulWidget {
  const AuthScreen({super.key});

  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final _formKey = GlobalKey<FormState>();
  final _accountController = TextEditingController();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  AuthMode _mode = AuthMode.login;
  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;

  bool get _isRegistering => _mode == AuthMode.register;

  @override
  void dispose() {
    _accountController.dispose();
    _nameController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    final auth = context.read<AuthProvider>();
    if (_isRegistering) {
      await auth.register(
        account: _accountController.text.trim(),
        name: _nameController.text.trim(),
        email: _emailController.text.trim(),
        password: _passwordController.text,
      );
    } else {
      await auth.login(
        account: _accountController.text.trim(),
        password: _passwordController.text,
      );
    }
  }

  void _changeMode(AuthMode mode) {
    if (_mode == mode) return;
    context.read<AuthProvider>().clearError();
    setState(() {
      _mode = mode;
      _passwordController.clear();
      _confirmPasswordController.clear();
    });
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();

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
                    child: const Icon(
                      Icons.school,
                      color: Colors.white,
                      size: 30,
                    ),
                  ),
                  const SizedBox(height: 22),
                  Text(
                    _isRegistering ? '建立 TOEIC 學習帳號' : '歡迎回來',
                    style: Theme.of(context).textTheme.headlineMedium,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    _isRegistering
                        ? '設定帳號後，就可以開始規劃你的 600+ 學習路線。'
                        : '登入後繼續你的單字、閱讀、聽力與刷題進度。',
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
                              onSelectionChanged: auth.isLoading
                                  ? null
                                  : (values) => _changeMode(values.first),
                            ),
                            const SizedBox(height: 18),
                            TextFormField(
                              controller: _accountController,
                              enabled: !auth.isLoading,
                              decoration: const InputDecoration(
                                labelText: '帳號',
                                prefixIcon: Icon(Icons.badge_outlined),
                                border: OutlineInputBorder(),
                              ),
                              validator: (value) =>
                                  value == null || value.trim().isEmpty
                                  ? '請輸入帳號'
                                  : null,
                            ),
                            if (_isRegistering) ...[
                              const SizedBox(height: 12),
                              TextFormField(
                                controller: _nameController,
                                enabled: !auth.isLoading,
                                decoration: const InputDecoration(
                                  labelText: '姓名',
                                  prefixIcon: Icon(Icons.person_outline),
                                  border: OutlineInputBorder(),
                                ),
                                validator: (value) =>
                                    value == null || value.trim().isEmpty
                                    ? '請輸入姓名'
                                    : null,
                              ),
                              const SizedBox(height: 12),
                              TextFormField(
                                controller: _emailController,
                                enabled: !auth.isLoading,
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
                            ],
                            const SizedBox(height: 12),
                            TextFormField(
                              controller: _passwordController,
                              enabled: !auth.isLoading,
                              obscureText: _obscurePassword,
                              decoration: InputDecoration(
                                labelText: '密碼',
                                prefixIcon: const Icon(Icons.lock_outline),
                                border: const OutlineInputBorder(),
                                suffixIcon: IconButton(
                                  tooltip: _obscurePassword ? '顯示密碼' : '隱藏密碼',
                                  onPressed: auth.isLoading
                                      ? null
                                      : () => setState(() {
                                          _obscurePassword = !_obscurePassword;
                                        }),
                                  icon: Icon(
                                    _obscurePassword
                                        ? Icons.visibility
                                        : Icons.visibility_off,
                                  ),
                                ),
                              ),
                              validator: (value) =>
                                  value == null || value.length < 6
                                  ? '密碼至少需要 6 個字元'
                                  : null,
                            ),
                            if (_isRegistering) ...[
                              const SizedBox(height: 12),
                              TextFormField(
                                controller: _confirmPasswordController,
                                enabled: !auth.isLoading,
                                obscureText: _obscureConfirmPassword,
                                decoration: InputDecoration(
                                  labelText: '確認密碼',
                                  prefixIcon: const Icon(Icons.lock_reset),
                                  border: const OutlineInputBorder(),
                                  suffixIcon: IconButton(
                                    tooltip: _obscureConfirmPassword
                                        ? '顯示確認密碼'
                                        : '隱藏確認密碼',
                                    onPressed: auth.isLoading
                                        ? null
                                        : () => setState(() {
                                            _obscureConfirmPassword =
                                                !_obscureConfirmPassword;
                                          }),
                                    icon: Icon(
                                      _obscureConfirmPassword
                                          ? Icons.visibility
                                          : Icons.visibility_off,
                                    ),
                                  ),
                                ),
                                validator: (value) =>
                                    value != _passwordController.text
                                    ? '兩次輸入的密碼不一致'
                                    : null,
                              ),
                            ],
                            if (auth.errorMessage != null) ...[
                              const SizedBox(height: 14),
                              Container(
                                width: double.infinity,
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: AppTheme.coral.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(8),
                                  border: Border.all(
                                    color: AppTheme.coral.withValues(
                                      alpha: 0.4,
                                    ),
                                  ),
                                ),
                                child: Text(
                                  auth.errorMessage!,
                                  style: const TextStyle(
                                    color: AppTheme.coral,
                                    height: 1.4,
                                  ),
                                ),
                              ),
                            ],
                            const SizedBox(height: 18),
                            SizedBox(
                              width: double.infinity,
                              child: FilledButton.icon(
                                onPressed: auth.isLoading ? null : _submit,
                                icon: auth.isLoading
                                    ? const SizedBox(
                                        width: 18,
                                        height: 18,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                        ),
                                      )
                                    : Icon(
                                        _isRegistering
                                            ? Icons.person_add_alt
                                            : Icons.login,
                                      ),
                                label: Text(
                                  auth.isLoading
                                      ? '處理中'
                                      : _isRegistering
                                      ? '建立帳號'
                                      : '登入',
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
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
            fontWeight: states.contains(WidgetState.selected)
                ? FontWeight.w700
                : FontWeight.w500,
          ),
        ),
      ),
    );
  }
}

class AppShell extends StatefulWidget {
  const AppShell({super.key});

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
      builder: () => const ProgressEntry(),
    ),
    AppDestination(
      label: '設定',
      icon: Icons.settings_outlined,
      selectedIcon: Icons.settings,
      builder: () => const SettingsEntry(),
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
        onDestinationSelected: (index) =>
            setState(() => _selectedIndex = index),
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
                  FeatureButton(
                    feature: feature,
                    onTap: () => onOpenFeature(feature),
                  ),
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
              Text(
                'TOEIC 智慧學習',
                style: Theme.of(context).textTheme.headlineSmall,
              ),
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
                const Text(
                  '400 → 600+',
                  style: TextStyle(fontWeight: FontWeight.w800),
                ),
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
                Expanded(
                  child: StatTile(label: '連續學習', value: '7 天'),
                ),
                Expanded(
                  child: StatTile(label: '本週完成', value: '68%'),
                ),
                Expanded(
                  child: StatTile(label: '弱點', value: 'Part 3'),
                ),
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
              Text(
                feature.title,
                style: Theme.of(context).textTheme.titleMedium,
              ),
              const SizedBox(height: 4),
              Text(
                feature.description,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  color: AppTheme.muted,
                  fontSize: 12,
                  height: 1.25,
                ),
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
          TimelineStep(
            index: '3',
            title: '刷題練習',
            subtitle: '針對 Part 3 / Part 7 做題型訓練',
          ),
        ],
      ),
    );
  }
}

class DailyTasksEntry extends StatelessWidget {
  const DailyTasksEntry({super.key});

  @override
  Widget build(BuildContext context) {
    final accessToken = context.watch<AuthProvider>().accessToken;

    return ChangeNotifierProvider(
      create: (_) {
        final apiClient = ApiClient(
          baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
        );
        final repository = DailyTaskRepository(DailyTaskService(apiClient));
        return DailyTaskProvider(repository, accessToken: accessToken)..loadToday();
      },
      child: _DailyTaskAccessTokenSync(
        accessToken: accessToken,
        child: const DailyTasksScreen(),
      ),
    );
  }
}

class _DailyTaskAccessTokenSync extends StatelessWidget {
  const _DailyTaskAccessTokenSync({
    required this.accessToken,
    required this.child,
  });

  final String? accessToken;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    context.read<DailyTaskProvider>().updateAccessToken(accessToken);
    return child;
  }
}

class DailyTasksScreen extends StatelessWidget {
  const DailyTasksScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DailyTaskProvider>();
    final task = provider.today;

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(
          title: '今日任務',
          subtitle: '依照今天的任務快照追蹤完成量，完成越多就越接近下一階段。',
        ),
        const SizedBox(height: 16),
        if (provider.isLoading && task == null)
          const SectionCard(
            title: '正在載入今日任務',
            child: Center(child: CircularProgressIndicator()),
          ),
        if (provider.errorMessage != null)
          SectionCard(title: '發生錯誤', child: Text(provider.errorMessage!)),
        if (task == null && !provider.isLoading)
          SectionCard(
            title: '尚未取得任務',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '目前沒有可顯示的每日任務資料，請重新載入或稍後再試。',
                  style: TextStyle(color: AppTheme.muted, height: 1.45),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: provider.isRefreshing
                      ? null
                      : context.read<DailyTaskProvider>().loadToday,
                  icon: const Icon(Icons.refresh),
                  label: const Text('重新載入'),
                ),
              ],
            ),
          ),
        if (task != null) ...[
          _DailyTaskSummaryCard(
            task: task,
            isRefreshing: provider.isRefreshing,
            onRefresh: context.read<DailyTaskProvider>().refreshToday,
            onRecalculate: context.read<DailyTaskProvider>().recalculateToday,
          ),
          const SizedBox(height: 16),
          _DailyTaskList(task: task),
          if (task.adjustmentReasons.isNotEmpty) ...[
            const SizedBox(height: 16),
            _DailyTaskAdjustmentCard(reasons: task.adjustmentReasons),
          ],
        ],
      ],
    );
  }
}

class _DailyTaskSummaryCard extends StatelessWidget {
  const _DailyTaskSummaryCard({
    required this.task,
    required this.isRefreshing,
    required this.onRefresh,
    required this.onRecalculate,
  });

  final DailyTask task;
  final bool isRefreshing;
  final VoidCallback onRefresh;
  final VoidCallback onRecalculate;

  @override
  Widget build(BuildContext context) {
    final percent = task.progress.progressPercent.clamp(0, 100).toDouble();
    final progressValue = percent / 100;

    return SectionCard(
      title: '今日概況',
      trailing: Icon(
        task.completed ? Icons.emoji_events : Icons.today,
        color: task.completed ? AppTheme.gold : AppTheme.teal,
      ),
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
                Text(
                  task.completed ? '今日任務已完成' : '目前完成度',
                  style: const TextStyle(
                    color: Color(0xFFCBD5E1),
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  percent.toStringAsFixed(percent % 1 == 0 ? 0 : 1) + '%',
                  style: Theme.of(context).textTheme.headlineLarge?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  '已達成 ' + task.progress.achievedLevelLabel,
                  style: const TextStyle(color: Color(0xFFCBD5E1)),
                ),
                const SizedBox(height: 14),
                ClipRRect(
                  borderRadius: BorderRadius.circular(999),
                  child: LinearProgressIndicator(
                    value: progressValue,
                    minHeight: 10,
                    backgroundColor: Colors.white24,
                    valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.gold),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(child: StatTile(label: '任務日期', value: task.taskDate)),
              Expanded(child: StatTile(label: '今日任務', value: task.assignedLevelLabel)),
              Expanded(child: StatTile(label: '狀態', value: task.completed ? '已完成' : '進行中')),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: isRefreshing ? null : onRefresh,
                  icon: isRefreshing
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.refresh),
                  label: Text(isRefreshing ? '更新中' : '重新整理'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: isRefreshing ? null : onRecalculate,
                  icon: const Icon(Icons.calculate),
                  label: const Text('重算進度'),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _DailyTaskList extends StatelessWidget {
  const _DailyTaskList({required this.task});

  final DailyTask task;

  @override
  Widget build(BuildContext context) {
    final items = _dailyTaskItems(task);

    return SectionCard(
      title: '任務清單',
      trailing: const Icon(Icons.checklist, color: AppTheme.coral),
      child: Column(
        children: [
          if (items.isEmpty)
            const Align(
              alignment: Alignment.centerLeft,
              child: Text('今天沒有設定任務目標', style: TextStyle(color: AppTheme.muted)),
            )
          else
            for (var i = 0; i < items.length; i++) ...[
              _DailyTaskTile(item: items[i]),
              if (i != items.length - 1) const Divider(height: 24),
            ],
        ],
      ),
    );
  }
}

class _DailyTaskTile extends StatelessWidget {
  const _DailyTaskTile({required this.item});

  final _DailyTaskItem item;

  @override
  Widget build(BuildContext context) {
    final completed = item.isCompleted;
    final progressValue = item.target <= 0 ? 1.0 : (item.completed / item.target).clamp(0, 1).toDouble();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            CircleAvatar(
              radius: 18,
              backgroundColor: completed
                  ? AppTheme.teal.withValues(alpha: 0.16)
                  : AppTheme.navy.withValues(alpha: 0.10),
              child: Icon(
                completed ? Icons.check_circle : item.icon,
                color: completed ? AppTheme.teal : AppTheme.navy,
                size: 20,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(item.title, style: const TextStyle(fontWeight: FontWeight.w900)),
                  const SizedBox(height: 4),
                  Text(item.subtitle, style: const TextStyle(color: AppTheme.muted, height: 1.35)),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Text(
              item.progressLabel,
              style: TextStyle(
                color: completed ? AppTheme.teal : AppTheme.ink,
                fontWeight: FontWeight.w900,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        ClipRRect(
          borderRadius: BorderRadius.circular(999),
          child: LinearProgressIndicator(
            value: progressValue,
            minHeight: 8,
            backgroundColor: const Color(0xFFE8EEF5),
            valueColor: AlwaysStoppedAnimation<Color>(completed ? AppTheme.teal : AppTheme.coral),
          ),
        ),
      ],
    );
  }
}

class _DailyTaskAdjustmentCard extends StatelessWidget {
  const _DailyTaskAdjustmentCard({required this.reasons});

  final List<DailyTaskAdjustmentReason> reasons;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '今日調整原因',
      trailing: const Icon(Icons.auto_awesome, color: AppTheme.gold),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          for (var i = 0; i < reasons.length; i++) ...[
            Text(
              reasons[i].message.isEmpty ? reasons[i].code : reasons[i].message,
              style: const TextStyle(height: 1.45),
            ),
            if (i != reasons.length - 1) const Divider(height: 20),
          ],
        ],
      ),
    );
  }
}

class _DailyTaskItem {
  const _DailyTaskItem({
    required this.title,
    required this.subtitle,
    required this.completed,
    required this.target,
    required this.targetLabel,
    required this.icon,
  });

  final String title;
  final String subtitle;
  final int completed;
  final int target;
  final String targetLabel;
  final IconData icon;

  bool get isCompleted {
    return target <= 0 || completed >= target;
  }

  String get progressLabel {
    return completed.toString() + ' / ' + targetLabel;
  }
}

List<_DailyTaskItem> _dailyTaskItems(DailyTask task) {
  final targets = task.targets;
  final progress = task.progress;
  final items = <_DailyTaskItem>[];

  if (targets.vocabularyTotal > 0) {
    items.add(_DailyTaskItem(
      title: '今日單字',
      subtitle: '完成指定單字量，建立每天都能累積的字彙基礎。',
      completed: progress.vocabularyCompletedCount,
      target: targets.vocabularyTotal,
      targetLabel: targets.vocabularyTotal.toString(),
      icon: Icons.style,
    ));
  }
  if (targets.vocabularyReview > 0) {
    items.add(_DailyTaskItem(
      title: '單字複習',
      subtitle: '回收已見過的單字，讓記憶不要只停在今天。',
      completed: progress.vocabularyReviewCompletedCount,
      target: targets.vocabularyReview,
      targetLabel: targets.vocabularyReview.toString(),
      icon: Icons.replay,
    ));
  }
  if (targets.practiceFilling > 0) {
    items.add(_DailyTaskItem(
      title: 'Part 5 填空',
      subtitle: '練習文法、詞性與商務常見句型。',
      completed: progress.practiceFillingCompletedCount,
      target: targets.practiceFilling,
      targetLabel: targets.practiceFilling.toString(),
      icon: Icons.quiz,
    ));
  }
  if (targets.practiceReading > 0) {
    items.add(_DailyTaskItem(
      title: 'Reading 刷題',
      subtitle: '用題目訓練閱讀理解與定位速度。',
      completed: progress.practiceReadingCompletedCount,
      target: targets.practiceReading,
      targetLabel: targets.practiceReading.toString(),
      icon: Icons.fact_check,
    ));
  }
  if (targets.readingArticles > 0) {
    items.add(_DailyTaskItem(
      title: '雙語閱讀',
      subtitle: '完成短篇閱讀，建立情境理解與句型熟悉度。',
      completed: progress.readingCompletedCount,
      target: targets.readingArticles,
      targetLabel: targets.readingArticles.toString(),
      icon: Icons.menu_book,
    ));
  }
  if (targets.listeningItems > 0) {
    items.add(_DailyTaskItem(
      title: '聽力訓練',
      subtitle: '完成聽力題組，訓練關鍵資訊捕捉。',
      completed: progress.listeningCompletedCount,
      target: targets.listeningItems,
      targetLabel: targets.listeningItems.toString(),
      icon: Icons.headphones,
    ));
  }
  if (targets.wrongQuestionsMin > 0) {
    final max = targets.wrongQuestionsMax;
    final targetLabel = max > targets.wrongQuestionsMin
        ? targets.wrongQuestionsMin.toString() + '-' + max.toString()
        : targets.wrongQuestionsMin.toString();
    items.add(_DailyTaskItem(
      title: '錯題回收',
      subtitle: '重新練習近期錯題，讓弱點慢慢變少。',
      completed: progress.wrongReviewCompletedCount,
      target: targets.wrongQuestionsMin,
      targetLabel: targetLabel,
      icon: Icons.error_outline,
    ));
  }

  return items;
}

class VocabularyEntry extends StatelessWidget {
  const VocabularyEntry({super.key});

  @override
  Widget build(BuildContext context) {
    final accessToken = context.watch<AuthProvider>().accessToken;

    return ChangeNotifierProvider(
      create: (_) {
        final apiClient = ApiClient(
          baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
        );
        final vocabularyService = VocabularyService(apiClient);
        final vocabularyRepository = VocabularyRepository(vocabularyService);
        return VocabularyProvider(
          vocabularyRepository,
          accessToken: accessToken,
        );
      },
      child: _VocabularyAccessTokenSync(
        accessToken: accessToken,
        child: const VocabularyScreen(),
      ),
    );
  }
}

class _VocabularyAccessTokenSync extends StatelessWidget {
  const _VocabularyAccessTokenSync({
    required this.accessToken,
    required this.child,
  });

  final String? accessToken;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    context.read<VocabularyProvider>().updateAccessToken(accessToken);
    return child;
  }
}

class VocabularyScreen extends StatefulWidget {
  const VocabularyScreen({super.key});

  @override
  State<VocabularyScreen> createState() => _VocabularyScreenState();
}

class _VocabularyScreenState extends State<VocabularyScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final provider = context.read<VocabularyProvider>();
      if (provider.currentSet == null && !provider.isLoadingSet) {
        provider.loadCurrentSet();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<VocabularyProvider>();
    final words = provider.currentSet?.words ?? const <VocabularyWordItem>[];

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(title: '單字學習', subtitle: '取得今日單字組，完成中翻英拼寫練習並立即查看得分。'),
        const SizedBox(height: 16),
        _VocabularyControlCard(provider: provider, words: words),
        if (provider.errorMessage != null) ...[
          const SizedBox(height: 16),
          SectionCard(title: '發生錯誤', child: Text(provider.errorMessage!)),
        ],
        const SizedBox(height: 16),
        _VocabularyWordList(provider: provider, words: words),
        if (provider.attempt != null) ...[
          const SizedBox(height: 16),
          _VocabularyPracticeCard(provider: provider),
        ],
        if (provider.result != null) ...[
          const SizedBox(height: 16),
          _VocabularyResultCard(result: provider.result!),
        ],
      ],
    );
  }
}

class _VocabularyControlCard extends StatelessWidget {
  const _VocabularyControlCard({required this.provider, required this.words});

  final VocabularyProvider provider;
  final List<VocabularyWordItem> words;

  @override
  Widget build(BuildContext context) {
    final busy =
        provider.isLoadingSet ||
        provider.isRefreshingSet ||
        provider.isStartingPractice ||
        provider.isSubmitting;

    return SectionCard(
      title: '學習設定',
      trailing: const Icon(Icons.style, color: AppTheme.teal),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final count in const [5, 10, 15, 20])
                ChoiceChip(
                  label: Text('$count 個'),
                  selected: provider.count == count,
                  onSelected: busy
                      ? null
                      : (_) =>
                            context.read<VocabularyProvider>().setCount(count),
                ),
            ],
          ),
          const SizedBox(height: 14),
          ProgressBanner(
            title: '目前單字組',
            value: provider.count == 0
                ? 0.0
                : words.length >= provider.count
                ? 1.0
                : words.length / provider.count,
            detail: words.isEmpty
                ? '尚未載入單字'
                : '已載入 ' + words.length.toString() + ' 個單字',
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: busy
                      ? null
                      : () => context.read<VocabularyProvider>().createSet(
                          forceRefresh: true,
                        ),
                  icon: provider.isRefreshingSet
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.refresh),
                  label: const Text('重新產生'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: FilledButton.icon(
                  onPressed: busy
                      ? null
                      : () =>
                            context.read<VocabularyProvider>().startPractice(),
                  icon: provider.isStartingPractice
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.edit_note),
                  label: const Text('開始練習'),
                ),
              ),
            ],
          ),
          if (provider.isLoadingSet) ...[
            const SizedBox(height: 14),
            const Center(child: CircularProgressIndicator()),
          ],
        ],
      ),
    );
  }
}

class _VocabularyWordList extends StatelessWidget {
  const _VocabularyWordList({required this.provider, required this.words});

  final VocabularyProvider provider;
  final List<VocabularyWordItem> words;

  @override
  Widget build(BuildContext context) {
    if (provider.isLoadingSet && words.isEmpty) {
      return const SectionCard(
        title: '今日單字',
        child: Center(child: CircularProgressIndicator()),
      );
    }

    if (words.isEmpty) {
      return SectionCard(
        title: '今日單字',
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              '目前沒有單字組，請先產生今日單字。',
              style: TextStyle(color: AppTheme.muted),
            ),
            const SizedBox(height: 14),
            FilledButton.icon(
              onPressed: provider.isRefreshingSet
                  ? null
                  : () => context.read<VocabularyProvider>().createSet(
                      forceRefresh: true,
                    ),
              icon: const Icon(Icons.add),
              label: const Text('產生單字組'),
            ),
          ],
        ),
      );
    }

    return SectionCard(
      title: '今日單字',
      trailing: Text(
        words.length.toString() + ' 個',
        style: const TextStyle(color: AppTheme.muted),
      ),
      child: Column(
        children: [
          for (var i = 0; i < words.length; i++) ...[
            _VocabularyWordTile(word: words[i]),
            if (i != words.length - 1) const Divider(height: 18),
          ],
        ],
      ),
    );
  }
}

class _VocabularyWordTile extends StatelessWidget {
  const _VocabularyWordTile({required this.word});

  final VocabularyWordItem word;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          CircleAvatar(
            backgroundColor: AppTheme.teal.withValues(alpha: 0.12),
            child: const Icon(Icons.text_fields, color: AppTheme.teal),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  word.wordEn,
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 4),
                Text(
                  word.wordZh,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (word.partOfSpeech.isNotEmpty)
                      Chip(label: Text(word.partOfSpeech)),
                    if (word.difficulty.isNotEmpty)
                      Chip(label: Text(word.difficulty)),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _VocabularyPracticeCard extends StatelessWidget {
  const _VocabularyPracticeCard({required this.provider});

  final VocabularyProvider provider;

  @override
  Widget build(BuildContext context) {
    final attempt = provider.attempt;
    if (attempt == null) return const SizedBox.shrink();
    final resultByWord = <int, VocabularyQuestionResult>{
      for (final result
          in provider.result?.results ?? const <VocabularyQuestionResult>[])
        result.wordId: result,
    };

    return SectionCard(
      title: '拼寫練習',
      trailing: Icon(
        provider.isSubmitted ? Icons.fact_check : Icons.edit_note,
        color: provider.isSubmitted ? AppTheme.teal : AppTheme.coral,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('請依中文提示輸入英文單字。', style: TextStyle(color: AppTheme.muted)),
          const SizedBox(height: 14),
          for (var i = 0; i < attempt.questions.length; i++) ...[
            _VocabularyQuestionInput(
              index: i + 1,
              question: attempt.questions[i],
              answer: provider.answers[attempt.questions[i].wordId] ?? '',
              result: resultByWord[attempt.questions[i].wordId],
              enabled: !provider.isSubmitted,
              onChanged: (value) => context
                  .read<VocabularyProvider>()
                  .setAnswer(attempt.questions[i].wordId, value),
            ),
            if (i != attempt.questions.length - 1) const Divider(height: 24),
          ],
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: provider.isSubmitting
                      ? null
                      : () =>
                            context.read<VocabularyProvider>().clearPractice(),
                  icon: const Icon(Icons.close),
                  label: const Text('結束練習'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: FilledButton.icon(
                  onPressed: provider.isSubmitting || provider.isSubmitted
                      ? null
                      : () =>
                            context.read<VocabularyProvider>().submitPractice(),
                  icon: provider.isSubmitting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.check_circle),
                  label: Text(provider.isSubmitting ? '送出中' : '送出答案'),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _VocabularyQuestionInput extends StatelessWidget {
  const _VocabularyQuestionInput({
    required this.index,
    required this.question,
    required this.answer,
    required this.result,
    required this.enabled,
    required this.onChanged,
  });

  final int index;
  final VocabularyQuestion question;
  final String answer;
  final VocabularyQuestionResult? result;
  final bool enabled;
  final ValueChanged<String> onChanged;

  @override
  Widget build(BuildContext context) {
    final questionResult = result;
    final isCorrect = questionResult?.isCorrect == true;
    final isWrong = questionResult != null && !isCorrect;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          '$index. ' + question.prompt,
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 10),
        TextFormField(
          key: ValueKey(question.wordId),
          initialValue: answer,
          enabled: enabled,
          onChanged: onChanged,
          decoration: InputDecoration(
            labelText: '英文答案',
            border: const OutlineInputBorder(),
            suffixIcon: questionResult == null
                ? null
                : Icon(
                    isCorrect ? Icons.check_circle : Icons.cancel,
                    color: isCorrect ? AppTheme.teal : AppTheme.coral,
                  ),
          ),
        ),
        if (questionResult != null) ...[
          const SizedBox(height: 8),
          Text(
            isCorrect
                ? '答對'
                : '正確答案：' +
                      questionResult.correctAnswer +
                      '，你的答案：' +
                      (questionResult.userAnswer.isEmpty
                          ? '未作答'
                          : questionResult.userAnswer),
            style: TextStyle(
              color: isWrong ? AppTheme.coral : AppTheme.teal,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ],
    );
  }
}

class _VocabularyResultCard extends StatelessWidget {
  const _VocabularyResultCard({required this.result});

  final VocabularyResult result;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '練習結果',
      trailing: const Icon(Icons.emoji_events, color: AppTheme.gold),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(18),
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
                    color: Colors.white70,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  result.score.toString() + ' 分',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 42,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  '共 ' +
                      result.totalCount.toString() +
                      ' 題，答對 ' +
                      result.correctCount.toString() +
                      ' 題',
                  style: const TextStyle(color: Colors.white70),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: StatTile(
                  label: '答對',
                  value: result.correctCount.toString(),
                ),
              ),
              Expanded(
                child: StatTile(
                  label: '答錯',
                  value: result.wrongCount.toString(),
                ),
              ),
              Expanded(
                child: StatTile(
                  label: '未作答',
                  value: result.unansweredCount.toString(),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class ReadingEntry extends StatelessWidget {
  const ReadingEntry({super.key});

  @override
  Widget build(BuildContext context) {
    final accessToken = context.watch<AuthProvider>().accessToken;

    return ChangeNotifierProvider(
      create: (_) {
        final apiClient = ApiClient(
          baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
        );
        final readingService = ReadingService(apiClient);
        final readingRepository = ReadingRepository(readingService);
        return ReadingProvider(readingRepository, accessToken: accessToken);
      },
      child: _ReadingAccessTokenSync(
        accessToken: accessToken,
        child: const ReadingScreen(),
      ),
    );
  }
}

class _ReadingAccessTokenSync extends StatelessWidget {
  const _ReadingAccessTokenSync({
    required this.accessToken,
    required this.child,
  });

  final String? accessToken;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    context.read<ReadingProvider>().updateAccessToken(accessToken);
    return child;
  }
}

class ReadingScreen extends StatefulWidget {
  const ReadingScreen({super.key});

  @override
  State<ReadingScreen> createState() => _ReadingScreenState();
}

class _ReadingScreenState extends State<ReadingScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final provider = context.read<ReadingProvider>();
      if (provider.articles.isEmpty && !provider.isLoading) {
        provider.loadArticles();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<ReadingProvider>();

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(title: '雙語閱讀', subtitle: '選擇一篇文章，閱讀英文內容、中文理解與相關單字。'),
        const SizedBox(height: 16),
        if (provider.selectedArticle == null)
          _ReadingArticleList(provider: provider)
        else
          _ReadingArticleDetail(provider: provider),
      ],
    );
  }
}

class _ReadingArticleList extends StatelessWidget {
  const _ReadingArticleList({required this.provider});

  final ReadingProvider provider;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionCard(
          title: '文章列表',
          trailing: IconButton(
            tooltip: '重新載入',
            onPressed: provider.isLoading
                ? null
                : () => context.read<ReadingProvider>().loadArticles(),
            icon: const Icon(Icons.refresh),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (provider.isLoading)
                const Center(child: CircularProgressIndicator())
              else if (provider.articles.isEmpty)
                const Text('目前沒有可閱讀文章', style: TextStyle(color: AppTheme.muted))
              else
                for (final article in provider.articles)
                  _ReadingArticleTile(article: article),
            ],
          ),
        ),
        if (provider.errorMessage != null) ...[
          const SizedBox(height: 16),
          SectionCard(title: '發生錯誤', child: Text(provider.errorMessage!)),
        ],
      ],
    );
  }
}

class _ReadingArticleTile extends StatelessWidget {
  const _ReadingArticleTile({required this.article});

  final ReadingArticleSummary article;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Card(
        child: ListTile(
          leading: _ReadingArticleThumbnail(
            imageUrl: article.imageUrl,
            imagePath: article.imagePath,
          ),
          title: Text(
            article.title,
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
          subtitle: Wrap(
            spacing: 8,
            runSpacing: 4,
            children: [
              if (article.difficulty.isNotEmpty)
                Chip(label: Text(article.difficulty)),
              if (article.category.isNotEmpty)
                Chip(label: Text(article.category)),
            ],
          ),
          trailing: const Icon(Icons.chevron_right),
          onTap: () =>
              context.read<ReadingProvider>().loadArticleDetail(article.id),
        ),
      ),
    );
  }
}

class _ReadingArticleDetail extends StatefulWidget {
  const _ReadingArticleDetail({required this.provider});

  final ReadingProvider provider;

  @override
  State<_ReadingArticleDetail> createState() => _ReadingArticleDetailState();
}

class _ReadingArticleDetailState extends State<_ReadingArticleDetail> {
  Timer? _timer;
  int? _articleId;

  @override
  void initState() {
    super.initState();
    _articleId = widget.provider.selectedArticle?.id;
    widget.provider.resumeReadingTimer();
    _syncTimer();
  }

  @override
  void didUpdateWidget(covariant _ReadingArticleDetail oldWidget) {
    super.didUpdateWidget(oldWidget);
    final currentArticleId = widget.provider.selectedArticle?.id;
    if (currentArticleId != _articleId) {
      widget.provider.pauseReadingTimer(notify: false);
      _articleId = currentArticleId;
      widget.provider.resumeReadingTimer();
      _stopTimer();
    }
    _syncTimer();
  }

  @override
  void dispose() {
    _saveUnfinishedProgress();
    _stopTimer();
    super.dispose();
  }

  Future<void> _saveUnfinishedProgress() async {
    final provider = widget.provider;
    if (provider.selectedArticle == null || provider.completed) return;
    await provider.recordProgress(
      completed: false,
      resumeAfterSave: false,
    );
  }

  void _syncTimer() {
    final shouldRun =
        widget.provider.selectedArticle != null && !widget.provider.completed;
    if (shouldRun && _timer == null) {
      _timer = Timer.periodic(const Duration(seconds: 1), (_) {
        if (!mounted) return;
        if (widget.provider.selectedArticle == null || widget.provider.completed) {
          _stopTimer();
          return;
        }
        setState(() {});
      });
      return;
    }

    if (!shouldRun) {
      _stopTimer();
    }
  }

  void _stopTimer() {
    _timer?.cancel();
    _timer = null;
  }

  @override
  Widget build(BuildContext context) {
    final provider = widget.provider;
    final article = provider.selectedArticle;

    if (provider.isLoadingDetail || article == null) {
      return const SectionCard(
        title: '正在載入文章',
        child: Center(child: CircularProgressIndicator()),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            IconButton(
              tooltip: '返回文章列表',
              onPressed: () async {
                final readingProvider = context.read<ReadingProvider>();
                await readingProvider.recordProgress(
                  completed: false,
                  resumeAfterSave: false,
                );
                readingProvider.clearSelectedArticle();
              },
              icon: const Icon(Icons.arrow_back),
            ),
            const SizedBox(width: 4),
            Expanded(
              child: Text(
                article.title,
                style: Theme.of(context).textTheme.titleLarge,
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: '文章資訊',
          trailing: const Icon(Icons.info_outline, color: AppTheme.teal),
          child: Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              if (article.difficulty.isNotEmpty)
                Chip(label: Text(article.difficulty)),
              if (article.category.isNotEmpty)
                Chip(label: Text(article.category)),
              Chip(label: Text('已閱讀 ${provider.spentSeconds} 秒')),
              Chip(label: Text(provider.completed ? '已完成' : '閱讀中')),
            ],
          ),
        ),
        const SizedBox(height: 12),
        _MediaImage(
          imageUrl: article.imageUrl,
          fallbackPath: article.imagePath,
          height: 210,
        ),
        if (_resolveMediaUrl(article.imageUrl, article.imagePath) != null)
          const SizedBox(height: 12),
        SectionCard(
          title: '英文原文',
          child: Text(
            article.contentEn.isEmpty ? '此文章尚無英文內容' : article.contentEn,
            style: const TextStyle(
              fontSize: 16,
              height: 1.6,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: '中文理解',
          child: Text(
            article.contentZh.isEmpty ? '此文章尚無中文內容' : article.contentZh,
            style: const TextStyle(color: AppTheme.muted, height: 1.55),
          ),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: '相關單字',
          child: article.vocabulary.isEmpty
              ? const Text('此文章尚無相關單字', style: TextStyle(color: AppTheme.muted))
              : Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final word in article.vocabulary)
                      Chip(label: Text('${word.wordEn}  ${word.wordZh}')),
                  ],
                ),
        ),
        if (provider.errorMessage != null) ...[
          const SizedBox(height: 12),
          SectionCard(title: '發生錯誤', child: Text(provider.errorMessage!)),
        ],
        const SizedBox(height: 14),
        SizedBox(
          width: double.infinity,
          child: FilledButton.icon(
            onPressed: provider.isSavingProgress || provider.completed
                ? null
                : () async {
                    _stopTimer();
                    await context.read<ReadingProvider>().recordProgress(
                      completed: true,
                    );
                  },
            icon: provider.isSavingProgress
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(Icons.check_circle),
            label: Text(provider.completed ? '已完成閱讀' : '完成閱讀'),
          ),
        ),
      ],
    );
  }
}

class ListeningEntry extends StatelessWidget {
  const ListeningEntry({super.key});

  @override
  Widget build(BuildContext context) {
    final accessToken = context.watch<AuthProvider>().accessToken;

    return ChangeNotifierProvider(
      create: (_) {
        final apiClient = ApiClient(
          baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
        );
        final listeningService = ListeningService(apiClient);
        final listeningRepository = ListeningRepository(listeningService);
        return ListeningProvider(listeningRepository, accessToken: accessToken);
      },
      child: _ListeningAccessTokenSync(
        accessToken: accessToken,
        child: const ListeningScreen(),
      ),
    );
  }
}

class _ListeningAccessTokenSync extends StatelessWidget {
  const _ListeningAccessTokenSync({
    required this.accessToken,
    required this.child,
  });

  final String? accessToken;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    context.read<ListeningProvider>().updateAccessToken(accessToken);
    return child;
  }
}

class ListeningScreen extends StatefulWidget {
  const ListeningScreen({super.key});

  @override
  State<ListeningScreen> createState() => _ListeningScreenState();
}

class _ListeningScreenState extends State<ListeningScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final provider = context.read<ListeningProvider>();
      if (provider.items.isEmpty && !provider.isLoading) {
        provider.loadSession();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<ListeningProvider>();
    final totalCount = provider.totalQuestionCount;
    final answeredCount = provider.selectedAnswers.length;

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(
          title: '聽力訓練',
          subtitle: '依 TOEIC 聽力題型載入題目，完成作答後立即查看分數與答題狀態。',
        ),
        const SizedBox(height: 16),
        _ListeningPartSelector(
          selectedPart: provider.part,
          count: provider.count,
          enabled: !provider.isLoading && !provider.isSubmitting,
          onSelected: context.read<ListeningProvider>().setPart,
          onCountChanged: context.read<ListeningProvider>().setCount,
        ),
        const SizedBox(height: 16),
        _ListeningSummaryBar(
          part: provider.part,
          answeredCount: answeredCount,
          totalCount: totalCount,
          isSubmitted: provider.isSubmitted,
        ),
        const SizedBox(height: 16),
        if (provider.errorMessage != null)
          SectionCard(title: '發生錯誤', child: Text(provider.errorMessage!)),
        if (provider.isLoading && provider.items.isEmpty)
          const SectionCard(
            title: '正在載入聽力題目',
            child: Center(child: CircularProgressIndicator()),
          ),
        if (!provider.isLoading && provider.items.isEmpty)
          SectionCard(
            title: '開始聽力訓練',
            trailing: const Icon(Icons.headphones, color: AppTheme.gold),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '系統會依選擇的 Part 載入一組聽力題目與選項，並建立本次作答回合。',
                  style: TextStyle(color: AppTheme.muted, height: 1.45),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: provider.isLoading
                      ? null
                      : () => context.read<ListeningProvider>().loadSession(),
                  icon: const Icon(Icons.play_arrow),
                  label: const Text('載入題目'),
                ),
              ],
            ),
          ),
        if (provider.items.isNotEmpty) ...[
          for (var i = 0; i < provider.items.length; i++) ...[
            _ListeningItemCard(
              index: i + 1,
              item: provider.items[i],
              provider: provider,
            ),
            const SizedBox(height: 14),
          ],
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: provider.isLoading || provider.isSubmitting
                      ? null
                      : () => context.read<ListeningProvider>().loadSession(),
                  icon: const Icon(Icons.refresh),
                  label: const Text('重新載入'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: FilledButton.icon(
                  onPressed:
                      provider.isLoading ||
                          provider.isSubmitting ||
                          provider.isSubmitted
                      ? null
                      : () => context.read<ListeningProvider>().submitAnswers(),
                  icon: provider.isSubmitting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.check_circle),
                  label: Text(provider.isSubmitting ? '送出中' : '送出答案'),
                ),
              ),
            ],
          ),
        ],
        if (provider.result != null) ...[
          const SizedBox(height: 16),
          _ListeningResultCard(result: provider.result!),
        ],
      ],
    );
  }
}

class _ListeningPartSelector extends StatelessWidget {
  const _ListeningPartSelector({
    required this.selectedPart,
    required this.count,
    required this.enabled,
    required this.onSelected,
    required this.onCountChanged,
  });

  final int selectedPart;
  final int count;
  final bool enabled;
  final ValueChanged<int> onSelected;
  final ValueChanged<int> onCountChanged;

  @override
  Widget build(BuildContext context) {
    const parts = [1, 2, 3, 4];

    return SectionCard(
      title: '題型與數量',
      trailing: const Icon(Icons.tune, color: AppTheme.teal),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final part in parts)
                ChoiceChip(
                  label: Text('Part $part'),
                  selected: selectedPart == part,
                  onSelected: enabled ? (_) => onSelected(part) : null,
                ),
            ],
          ),
          const SizedBox(height: 14),
          _ListeningCountField(
            count: count,
            enabled: enabled,
            onChanged: onCountChanged,
          ),
        ],
      ),
    );
  }
}

class _ListeningCountField extends StatefulWidget {
  const _ListeningCountField({
    required this.count,
    required this.enabled,
    required this.onChanged,
  });

  final int count;
  final bool enabled;
  final ValueChanged<int> onChanged;

  @override
  State<_ListeningCountField> createState() => _ListeningCountFieldState();
}

class _ListeningCountFieldState extends State<_ListeningCountField> {
  late final TextEditingController _controller;

  @override
  void initState() {
    super.initState();
    _controller = TextEditingController(text: widget.count.toString());
  }

  @override
  void didUpdateWidget(covariant _ListeningCountField oldWidget) {
    super.didUpdateWidget(oldWidget);
    final nextText = widget.count.toString();
    if (_controller.text != nextText && oldWidget.count != widget.count) {
      _controller.text = nextText;
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _handleChanged(String value) {
    final count = int.tryParse(value);
    if (count == null) return;
    widget.onChanged(count.clamp(1, 50).toInt());
  }

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: _controller,
      enabled: widget.enabled,
      keyboardType: TextInputType.number,
      decoration: const InputDecoration(
        labelText: '載入題組數',
        helperText: '可輸入 1 到 50；後端會依 Part 隨機抽取聽力素材。',
        prefixIcon: Icon(Icons.format_list_numbered),
      ),
      onChanged: _handleChanged,
    );
  }
}

class _ListeningSummaryBar extends StatelessWidget {
  const _ListeningSummaryBar({
    required this.part,
    required this.answeredCount,
    required this.totalCount,
    required this.isSubmitted,
  });

  final int part;
  final int answeredCount;
  final int totalCount;
  final bool isSubmitted;

  @override
  Widget build(BuildContext context) {
    final progress = totalCount == 0 ? 0.0 : answeredCount / totalCount;

    return SectionCard(
      title: '訓練狀態',
      trailing: Icon(
        isSubmitted ? Icons.fact_check : Icons.hearing,
        color: isSubmitted ? AppTheme.teal : AppTheme.gold,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              if (isSubmitted) Chip(label: Text('Part $part')),
              Chip(label: Text('共 $totalCount 題')),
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
              valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.gold),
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

class _ListeningItemCard extends StatelessWidget {
  const _ListeningItemCard({
    required this.index,
    required this.item,
    required this.provider,
  });

  final int index;
  final ListeningItem item;
  final ListeningProvider provider;

  @override
  Widget build(BuildContext context) {
    final resultByQuestion = <int, ListeningQuestionResult>{
      for (final result
          in provider.result?.results ?? const <ListeningQuestionResult>[])
        result.questionId: result,
    };
    final showReviewDetails = provider.isSubmitted || provider.result != null;

    return SectionCard(
      title: item.title.isEmpty ? '聽力題組 $index' : item.title,
      trailing: const Icon(Icons.graphic_eq, color: AppTheme.gold),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (showReviewDetails)
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                Chip(label: Text('Part ${item.part}')),
                if (item.difficulty.isNotEmpty)
                  Chip(label: Text(item.difficulty)),
              ],
            ),
          if (item.description.isNotEmpty) ...[
            const SizedBox(height: 10),
            Text(
              item.description,
              style: const TextStyle(color: AppTheme.muted, height: 1.45),
            ),
          ],
          const SizedBox(height: 12),
          _MediaImage(
            imageUrl: item.imageUrl,
            fallbackPath: item.imagePath,
            height: 210,
          ),
          if (_resolveMediaUrl(item.imageUrl, item.imagePath) != null)
            const SizedBox(height: 12),
          _ListeningAudioInfo(
            audioUrl: item.audioUrl,
            audioPath: item.audioPath,
          ),
          if (showReviewDetails &&
              ((item.transcriptEn ?? '').isNotEmpty ||
                  (item.transcriptZh ?? '').isNotEmpty)) ...[
            const SizedBox(height: 12),
            _ListeningTranscript(item: item),
          ],
          const SizedBox(height: 16),
          for (var i = 0; i < item.questions.length; i++) ...[
            _ListeningQuestionBlock(
              index: i + 1,
              question: item.questions[i],
              selectedOptionId: provider.selectedAnswers[item.questions[i].id],
              disabled: provider.isSubmitted,
              result: resultByQuestion[item.questions[i].id],
              onSelected: (optionId) => context
                  .read<ListeningProvider>()
                  .selectAnswer(item.questions[i].id, optionId),
            ),
            if (i != item.questions.length - 1) const Divider(height: 28),
          ],
        ],
      ),
    );
  }
}

const String _mediaBaseUrl = 'https://app-toeic.nkust.sunhune.org';

class _ReadingArticleThumbnail extends StatelessWidget {
  const _ReadingArticleThumbnail({required this.imageUrl, this.imagePath});

  final String? imageUrl;
  final String? imagePath;

  @override
  Widget build(BuildContext context) {
    final imageUrl = _resolveMediaUrl(this.imageUrl, imagePath);
    if (imageUrl == null) {
      return CircleAvatar(
        backgroundColor: AppTheme.teal.withValues(alpha: 0.14),
        child: const Icon(Icons.menu_book, color: AppTheme.teal),
      );
    }

    return ClipRRect(
      borderRadius: BorderRadius.circular(8),
      child: Image.network(
        imageUrl,
        width: 48,
        height: 48,
        fit: BoxFit.cover,
        errorBuilder: (context, error, stackTrace) {
          return CircleAvatar(
            backgroundColor: AppTheme.teal.withValues(alpha: 0.14),
            child: const Icon(Icons.broken_image, color: AppTheme.teal),
          );
        },
      ),
    );
  }
}

class _MediaImage extends StatelessWidget {
  const _MediaImage({
    required this.imageUrl,
    this.fallbackPath,
    this.height = 180,
  });

  final String? imageUrl;
  final String? fallbackPath;
  final double height;

  @override
  Widget build(BuildContext context) {
    final resolvedUrl = _resolveMediaUrl(imageUrl, fallbackPath);
    if (resolvedUrl == null) return const SizedBox.shrink();

    return ClipRRect(
      borderRadius: BorderRadius.circular(8),
      child: Image.network(
        resolvedUrl,
        width: double.infinity,
        height: height,
        fit: BoxFit.cover,
        errorBuilder: (context, error, stackTrace) {
          return Container(
            width: double.infinity,
            height: height,
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: const Color(0xFFF6F8FB),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: const Color(0xFFE1E8F0)),
            ),
            child: const Row(
              children: [
                Icon(Icons.broken_image, color: AppTheme.muted),
                SizedBox(width: 8),
                Expanded(
                  child: Text(
                    '圖片無法載入，請確認後端圖片 URL 是否可存取。',
                    style: TextStyle(color: AppTheme.muted),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _ListeningAudioInfo extends StatefulWidget {
  const _ListeningAudioInfo({required this.audioUrl, required this.audioPath});

  final String? audioUrl;
  final String? audioPath;

  @override
  State<_ListeningAudioInfo> createState() => _ListeningAudioInfoState();
}

class _ListeningAudioInfoState extends State<_ListeningAudioInfo> {
  late final AudioPlayer _player;
  String? _loadedUrl;
  String? _errorMessage;
  bool _isPreparing = false;

  @override
  void initState() {
    super.initState();
    _player = AudioPlayer();
  }

  @override
  void didUpdateWidget(covariant _ListeningAudioInfo oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.audioUrl != widget.audioUrl ||
        oldWidget.audioPath != widget.audioPath) {
      _loadedUrl = null;
      _errorMessage = null;
      _isPreparing = false;
      _player.stop();
    }
  }

  @override
  void dispose() {
    _player.dispose();
    super.dispose();
  }

  Future<void> _togglePlayback() async {
    final url = _resolveAudioUrl(widget.audioUrl, widget.audioPath);
    if (url == null) return;

    if (_player.playing) {
      await _player.pause();
      return;
    }

    setState(() {
      _isPreparing = true;
      _errorMessage = null;
    });

    try {
      if (_loadedUrl != url) {
        await _player.setUrl(url);
        _loadedUrl = url;
      }
      if (_player.processingState == ProcessingState.completed) {
        await _player.seek(Duration.zero);
      }
      await _player.play();
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = '音檔無法播放，請確認後端音檔路徑是否可公開存取。';
      });
    } finally {
      if (!mounted) return;
      setState(() => _isPreparing = false);
    }
  }

  Future<void> _replay() async {
    final url = _resolveAudioUrl(widget.audioUrl, widget.audioPath);
    if (url == null) return;

    setState(() {
      _isPreparing = true;
      _errorMessage = null;
    });

    try {
      if (_loadedUrl != url) {
        await _player.setUrl(url);
        _loadedUrl = url;
      }
      await _player.seek(Duration.zero);
      await _player.play();
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = '音檔無法播放，請確認後端音檔路徑是否可公開存取。';
      });
    } finally {
      if (!mounted) return;
      setState(() => _isPreparing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final audioUrl = _resolveAudioUrl(widget.audioUrl, widget.audioPath);
    final hasAudio = audioUrl != null;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF7E6),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFF4D38B)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.volume_up, color: AppTheme.gold),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  hasAudio ? '播放音檔後再作答，完成後才會顯示逐字稿。' : '此題尚未提供可播放的音檔。',
                  style: const TextStyle(color: AppTheme.ink, height: 1.35),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: StreamBuilder<PlayerState>(
                  stream: _player.playerStateStream,
                  builder: (context, snapshot) {
                    final playerState = snapshot.data;
                    final processingState = playerState?.processingState;
                    final isBusy = _isPreparing ||
                        processingState == ProcessingState.loading ||
                        processingState == ProcessingState.buffering;
                    final isPlaying = playerState?.playing == true;

                    return FilledButton.icon(
                      onPressed: !hasAudio || isBusy ? null : _togglePlayback,
                      icon: isBusy
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : Icon(isPlaying ? Icons.pause : Icons.play_arrow),
                      label: Text(isPlaying ? '暫停' : '播放'),
                    );
                  },
                ),
              ),
              const SizedBox(width: 10),
              IconButton.filledTonal(
                onPressed: hasAudio && !_isPreparing ? _replay : null,
                icon: const Icon(Icons.replay),
                tooltip: '重播',
              ),
            ],
          ),
          StreamBuilder<Duration>(
            stream: _player.positionStream,
            builder: (context, positionSnapshot) {
              return StreamBuilder<Duration?>(
                stream: _player.durationStream,
                builder: (context, durationSnapshot) {
                  final position = positionSnapshot.data ?? Duration.zero;
                  final duration = durationSnapshot.data ?? Duration.zero;
                  final totalMs = duration.inMilliseconds;
                  final progress = totalMs <= 0
                      ? 0.0
                      : (position.inMilliseconds / totalMs).clamp(0.0, 1.0);

                  return Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(999),
                          child: LinearProgressIndicator(
                            value: progress,
                            minHeight: 7,
                            backgroundColor: Colors.white,
                            valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.gold),
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          _formatAudioTime(position) + ' / ' + _formatAudioTime(duration),
                          style: const TextStyle(color: AppTheme.muted, fontSize: 12),
                        ),
                      ],
                    ),
                  );
                },
              );
            },
          ),
          if (_errorMessage != null) ...[
            const SizedBox(height: 10),
            Text(_errorMessage!, style: const TextStyle(color: AppTheme.coral)),
          ],
        ],
      ),
    );
  }
}

String? _resolveAudioUrl(String? audioUrl, String? audioPath) {
  return _resolveMediaUrl(audioUrl, audioPath);
}

String? _resolveMediaUrl(String? primaryPath, [String? fallbackPath]) {
  for (final candidate in [primaryPath, fallbackPath]) {
    final rawPath = candidate?.trim();
    if (rawPath == null || rawPath.isEmpty || rawPath.toLowerCase() == 'null') {
      continue;
    }

    final uri = Uri.tryParse(rawPath);
    if (uri != null && uri.hasScheme) return rawPath;

    final normalizedPath = rawPath.startsWith('/') ? rawPath : '/$rawPath';
    return '$_mediaBaseUrl$normalizedPath';
  }

  return null;
}

String _formatAudioTime(Duration duration) {
  final minutes = duration.inMinutes.remainder(60).toString().padLeft(2, '0');
  final seconds = duration.inSeconds.remainder(60).toString().padLeft(2, '0');
  return '$minutes:$seconds';
}

class _ListeningTranscript extends StatelessWidget {
  const _ListeningTranscript({required this.item});

  final ListeningItem item;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFF6F8FB),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFE1E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('逐字稿', style: TextStyle(fontWeight: FontWeight.w800)),
          if ((item.transcriptEn ?? '').isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(item.transcriptEn!, style: const TextStyle(height: 1.45)),
          ],
          if ((item.transcriptZh ?? '').isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              item.transcriptZh!,
              style: const TextStyle(color: AppTheme.muted, height: 1.45),
            ),
          ],
        ],
      ),
    );
  }
}

class _ListeningQuestionBlock extends StatelessWidget {
  const _ListeningQuestionBlock({
    required this.index,
    required this.question,
    required this.selectedOptionId,
    required this.disabled,
    required this.result,
    required this.onSelected,
  });

  final int index;
  final ListeningQuestion question;
  final int? selectedOptionId;
  final bool disabled;
  final ListeningQuestionResult? result;
  final ValueChanged<int> onSelected;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          '$index. ${question.text}',
          style: const TextStyle(
            fontSize: 17,
            height: 1.5,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 12),
        for (final option in question.options)
          _ListeningOptionTile(
            option: option,
            selected: selectedOptionId == option.id,
            disabled: disabled,
            result: result,
            onTap: () => onSelected(option.id),
          ),
      ],
    );
  }
}

class _ListeningOptionTile extends StatelessWidget {
  const _ListeningOptionTile({
    required this.option,
    required this.selected,
    required this.disabled,
    required this.result,
    required this.onTap,
  });

  final ListeningOption option;
  final bool selected;
  final bool disabled;
  final ListeningQuestionResult? result;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isCorrect = result?.correctOptionId == option.id;
    final isWrongSelection = selected && result != null && !isCorrect;
    final showCorrect = result != null && isCorrect;
    final backgroundColor = showCorrect
        ? const Color(0xFFE7F6EF)
        : isWrongSelection
        ? const Color(0xFFFFECE8)
        : selected
        ? const Color(0xFFFFF7E6)
        : Colors.white;
    final borderColor = showCorrect
        ? AppTheme.teal
        : isWrongSelection
        ? AppTheme.coral
        : selected
        ? AppTheme.gold
        : const Color(0xFFE1E8F0);

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(8),
        onTap: disabled ? null : onTap,
        child: Container(
          width: double.infinity,
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: backgroundColor,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: borderColor),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(
                showCorrect
                    ? Icons.check_circle
                    : isWrongSelection
                    ? Icons.cancel
                    : selected
                    ? Icons.radio_button_checked
                    : Icons.radio_button_unchecked,
                color: borderColor,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(option.text, style: const TextStyle(height: 1.4)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ListeningResultCard extends StatelessWidget {
  const _ListeningResultCard({required this.result});

  final ListeningResult result;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '批改結果',
      trailing: const Icon(Icons.emoji_events, color: AppTheme.gold),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(18),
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
                    color: Colors.white70,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  '${result.score} 分',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 42,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  '共 ${result.totalCount} 題，答對 ${result.correctCount} 題',
                  style: const TextStyle(color: Colors.white70),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: StatTile(label: '答對', value: '${result.correctCount}'),
              ),
              Expanded(
                child: StatTile(label: '答錯', value: '${result.wrongCount}'),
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

class PracticeEntry extends StatelessWidget {
  const PracticeEntry({super.key});

  @override
  Widget build(BuildContext context) {
    final accessToken = context.watch<AuthProvider>().accessToken;

    return ChangeNotifierProvider(
      create: (_) {
        final apiClient = ApiClient(
          baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
        );
        final examService = ExamService(apiClient);
        final examRepository = ExamRepository(examService);
        return PracticeProvider(examRepository, accessToken: accessToken);
      },
      child: _PracticeAccessTokenSync(
        accessToken: accessToken,
        child: const PracticeScreen(),
      ),
    );
  }
}

class _PracticeAccessTokenSync extends StatelessWidget {
  const _PracticeAccessTokenSync({
    required this.accessToken,
    required this.child,
  });

  final String? accessToken;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    context.read<PracticeProvider>().updateAccessToken(accessToken);
    return child;
  }
}

class PracticeScreen extends StatelessWidget {
  const PracticeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<PracticeProvider>();
    final attempt = provider.attempt;
    final questions = attempt?.questions ?? const <ExamQuestion>[];
    final answeredCount = provider.selectedAnswers.length;
    final totalCount = questions.length;

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(
          title: '刷題練習',
          subtitle: '選擇 Part 5 填空或 Reading 題型，完成作答後立即檢視分數與答題狀態。',
        ),
        const SizedBox(height: 16),
        _PracticeTypeSelector(
          selectedType: provider.questionType,
          enabled: !provider.isLoading && attempt == null,
          onSelected: context.read<PracticeProvider>().setQuestionType,
        ),
        const SizedBox(height: 16),
        _QuestionCountSelector(
          selectedCount: provider.questionCount,
          enabled: !provider.isLoading && attempt == null,
          onSelected: context.read<PracticeProvider>().setQuestionCount,
        ),
        const SizedBox(height: 16),
        _PracticeSummaryBar(
          type: attempt?.type ?? provider.questionType,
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
          SectionCard(title: '發生錯誤', child: Text(provider.errorMessage!)),
        if (!provider.isLoading && attempt == null)
          SectionCard(
            title: '開始一回合練習',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '選擇題數後載入題目，系統會向後端建立練習回合並取得題目與選項。',
                  style: TextStyle(color: AppTheme.muted, height: 1.45),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: () => context.read<PracticeProvider>().loadExam(
                    type: provider.questionType,
                  ),
                  icon: const Icon(Icons.play_arrow),
                  label: const Text('載入題目'),
                ),
              ],
            ),
          ),
        if (questions.isNotEmpty) ...[
          SectionCard(
            title: '題目',
            trailing: const Icon(Icons.quiz, color: AppTheme.coral),
            child: _PracticeQuestionList(
              questions: questions,
              selectedAnswers: provider.selectedAnswers,
              disabled: provider.isSubmitted,
              result: provider.result,
              onSelectAnswer: (questionId, optionId) => context
                  .read<PracticeProvider>()
                  .selectAnswer(questionId, optionId),
            ),
          ),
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
                          type: provider.questionType,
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

class _PracticeTypeSelector extends StatelessWidget {
  const _PracticeTypeSelector({
    required this.selectedType,
    required this.enabled,
    required this.onSelected,
  });

  final String selectedType;
  final bool enabled;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    const types = ['filling', 'reading'];

    return SectionCard(
      title: '練習題型',
      trailing: const Icon(Icons.category, color: AppTheme.coral),
      child: Wrap(
        spacing: 8,
        runSpacing: 8,
        children: [
          for (final type in types)
            ChoiceChip(
              label: Text(_practiceTypeLabel(type)),
              selected: selectedType == type,
              onSelected: enabled ? (_) => onSelected(type) : null,
            ),
        ],
      ),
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
    required this.answeredCount,
    required this.totalCount,
    required this.isSubmitted,
  });

  final String type;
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
              Chip(label: Text(_practiceTypeLabel(type))),
              Chip(label: Text('共 $totalCount 題')),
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

class _PracticeQuestionList extends StatelessWidget {
  const _PracticeQuestionList({
    required this.questions,
    required this.selectedAnswers,
    required this.disabled,
    required this.result,
    required this.onSelectAnswer,
  });

  final List<ExamQuestion> questions;
  final Map<int, int> selectedAnswers;
  final bool disabled;
  final ExamResult? result;
  final void Function(int questionId, int optionId) onSelectAnswer;

  @override
  Widget build(BuildContext context) {
    final groups = _buildPracticeQuestionGroups(questions);
    final children = <Widget>[];
    var questionIndex = 1;

    for (var groupIndex = 0; groupIndex < groups.length; groupIndex++) {
      final group = groups[groupIndex];
      children.add(
        _PracticeQuestionGroupBlock(
          group: group,
          startIndex: questionIndex,
          selectedAnswers: selectedAnswers,
          disabled: disabled,
          result: result,
          onSelectAnswer: onSelectAnswer,
        ),
      );
      questionIndex += group.questions.length;
      if (groupIndex != groups.length - 1) {
        children.add(const Divider(height: 28));
      }
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: children,
    );
  }
}

class _PracticeQuestionGroupBlock extends StatelessWidget {
  const _PracticeQuestionGroupBlock({
    required this.group,
    required this.startIndex,
    required this.selectedAnswers,
    required this.disabled,
    required this.result,
    required this.onSelectAnswer,
  });

  final _PracticeQuestionGroup group;
  final int startIndex;
  final Map<int, int> selectedAnswers;
  final bool disabled;
  final ExamResult? result;
  final void Function(int questionId, int optionId) onSelectAnswer;

  @override
  Widget build(BuildContext context) {
    var index = startIndex;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (group.passage != null) ...[
          _PracticePassageCard(passage: group.passage!),
          const SizedBox(height: 12),
        ],
        for (var i = 0; i < group.questions.length; i++) ...[
          _PracticeQuestionBlock(
            index: index++,
            question: group.questions[i],
            selectedAnswers: selectedAnswers,
            disabled: disabled,
            result: result,
            onSelectAnswer: onSelectAnswer,
            showPassage: false,
          ),
          if (i != group.questions.length - 1) const Divider(height: 22),
        ],
      ],
    );
  }
}

class _PracticeQuestionGroup {
  const _PracticeQuestionGroup({required this.passage, required this.questions});

  final ExamPassage? passage;
  final List<ExamQuestion> questions;
}

List<_PracticeQuestionGroup> _buildPracticeQuestionGroups(
  List<ExamQuestion> questions,
) {
  final groups = <_PracticeQuestionGroup>[];
  final passageGroups = <int, List<ExamQuestion>>{};

  for (final question in questions) {
    final passage = question.passage;
    final passageId = question.passageId;
    if (passage == null || passageId == null) {
      groups.add(_PracticeQuestionGroup(passage: null, questions: [question]));
      continue;
    }

    final existing = passageGroups[passageId];
    if (existing == null) {
      final list = <ExamQuestion>[question];
      passageGroups[passageId] = list;
      groups.add(_PracticeQuestionGroup(passage: passage, questions: list));
    } else {
      existing.add(question);
    }
  }

  return groups;
}

class _PracticeQuestionBlock extends StatelessWidget {
  const _PracticeQuestionBlock({
    required this.index,
    required this.question,
    required this.selectedAnswers,
    required this.disabled,
    required this.result,
    required this.onSelectAnswer,
    this.showPassage = true,
  });

  final int index;
  final ExamQuestion question;
  final Map<int, int> selectedAnswers;
  final bool disabled;
  final ExamResult? result;
  final void Function(int questionId, int optionId) onSelectAnswer;
  final bool showPassage;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _PracticeQuestionPrompt(
          index: index,
          question: question,
          showPassage: showPassage,
        ),
        const SizedBox(height: 12),
        for (final option in question.options)
          _PracticeOptionTile(
            question: question,
            option: option,
            selected: selectedAnswers[question.id] == option.id,
            disabled: disabled,
            result: result,
            onTap: () => onSelectAnswer(question.id, option.id),
          ),
      ],
    );
  }
}

class _PracticeQuestionPrompt extends StatelessWidget {
  const _PracticeQuestionPrompt({
    required this.index,
    required this.question,
    this.showPassage = true,
  });

  final int index;
  final ExamQuestion question;
  final bool showPassage;

  @override
  Widget build(BuildContext context) {
    final passage = question.passage;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (showPassage && passage != null) ...[
          _PracticePassageCard(passage: passage),
          const SizedBox(height: 12),
        ],
        Text(
          '$index. ${question.text}',
          style: const TextStyle(
            fontSize: 17,
            height: 1.5,
            fontWeight: FontWeight.w800,
          ),
        ),
        if (_resolveMediaUrl(question.imageUrl, question.imagePath) != null) ...[
          const SizedBox(height: 12),
          _MediaImage(
            imageUrl: question.imageUrl,
            fallbackPath: question.imagePath,
            height: 200,
          ),
        ],
      ],
    );
  }
}

class _PracticePassageCard extends StatelessWidget {
  const _PracticePassageCard({required this.passage});

  final ExamPassage passage;

  @override
  Widget build(BuildContext context) {
    final hasTitle = passage.title.isNotEmpty;
    final hasContent = passage.content.isNotEmpty;
    final hasImage = _resolveMediaUrl(passage.imageUrl, passage.imagePath) != null;

    if (!hasTitle && !hasContent && !hasImage) {
      return const SizedBox.shrink();
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFF6F8FB),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFE1E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (hasTitle) ...[
            Text(
              passage.title,
              style: const TextStyle(fontWeight: FontWeight.w900),
            ),
            const SizedBox(height: 8),
          ],
          if (hasImage) ...[
            _MediaImage(
              imageUrl: passage.imageUrl,
              fallbackPath: passage.imagePath,
              height: 190,
            ),
            if (hasContent) const SizedBox(height: 10),
          ],
          if (hasContent)
            Text(
              passage.content,
              style: const TextStyle(color: AppTheme.ink, height: 1.55),
            ),
        ],
      ),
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
    final isWrongSelected =
        questionResult != null && selected && questionResult.isCorrect == false;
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
                  _optionLabel(option),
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

  String _optionLabel(ExamOption option) {
    if (option.sortOrder >= 1 && option.sortOrder <= 26) {
      return String.fromCharCode(64 + option.sortOrder);
    }

    return option.id.toString();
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
    final scoreText = result.score.toString();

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
                child: StatTile(label: '答對', value: '${result.correctCount}'),
              ),
              Expanded(
                child: StatTile(label: '答錯', value: '${result.wrongCount}'),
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

class MistakesEntry extends StatelessWidget {
  const MistakesEntry({super.key});

  @override
  Widget build(BuildContext context) {
    final accessToken = context.watch<AuthProvider>().accessToken;

    return ChangeNotifierProvider(
      create: (_) {
        final apiClient = ApiClient(
          baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
        );
        final examService = ExamService(apiClient);
        final examRepository = ExamRepository(examService);
        final wrongQuestionService = WrongQuestionService(apiClient);
        final wrongQuestionRepository = WrongQuestionRepository(
          wrongQuestionService,
        );
        return WrongQuestionProvider(
          wrongQuestionRepository,
          examRepository,
          accessToken: accessToken,
        )..loadWrongQuestions();
      },
      child: _WrongQuestionAccessTokenSync(
        accessToken: accessToken,
        child: const MistakesScreen(),
      ),
    );
  }
}

class _WrongQuestionAccessTokenSync extends StatelessWidget {
  const _WrongQuestionAccessTokenSync({
    required this.accessToken,
    required this.child,
  });

  final String? accessToken;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    context.read<WrongQuestionProvider>().updateAccessToken(accessToken);
    return child;
  }
}

class MistakesScreen extends StatelessWidget {
  const MistakesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<WrongQuestionProvider>();
    final attempt = provider.attempt;
    final questions = attempt?.questions ?? const <ExamQuestion>[];
    final totalWrongCount = provider.items.fold<int>(
      0,
      (sum, item) => sum + item.wrongCount,
    );

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(title: '錯題本', subtitle: '追蹤刷題時答錯的題目，從弱點中建立回收練習。'),
        const SizedBox(height: 16),
        _MistakesOverviewCard(
          itemCount: provider.items.length,
          totalWrongCount: totalWrongCount,
          type: provider.type,
        ),
        const SizedBox(height: 16),
        _MistakeTypeSelector(
          selectedType: provider.type,
          enabled: !provider.isLoadingList && attempt == null,
          onSelected: (type) {
            context.read<WrongQuestionProvider>().setType(type);
          },
        ),
        const SizedBox(height: 16),
        _QuestionCountSelector(
          selectedCount: provider.questionCount,
          enabled: !provider.isCreatingPractice && attempt == null,
          onSelected: context.read<WrongQuestionProvider>().setQuestionCount,
        ),
        const SizedBox(height: 16),
        if (provider.errorMessage != null)
          SectionCard(title: '發生錯誤', child: Text(provider.errorMessage!)),
        if (provider.isLoadingList && provider.items.isEmpty)
          const SectionCard(
            title: '正在載入錯題',
            child: Center(child: CircularProgressIndicator()),
          )
        else if (provider.items.isEmpty)
          const SectionCard(
            title: '目前沒有錯題',
            child: Text(
              '完成刷題練習並送出後，答錯的題目會自動出現在這裡。',
              style: TextStyle(color: AppTheme.muted, height: 1.45),
            ),
          )
        else
          _WrongQuestionList(items: provider.items),
        const SizedBox(height: 16),
        if (attempt == null)
          SectionCard(
            title: '建立錯題練習',
            trailing: const Icon(
              Icons.replay_circle_filled,
              color: AppTheme.teal,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '系統會優先挑選錯誤次數較高、最近更新的錯題，建立一回合新的刷題練習。',
                  style: TextStyle(color: AppTheme.muted, height: 1.45),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed:
                      provider.isCreatingPractice || provider.items.isEmpty
                      ? null
                      : () => context
                            .read<WrongQuestionProvider>()
                            .startPractice(),
                  icon: provider.isCreatingPractice
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.play_arrow),
                  label: Text(provider.isCreatingPractice ? '建立中' : '開始錯題練習'),
                ),
              ],
            ),
          ),
        if (questions.isNotEmpty) ...[
          SectionCard(
            title: '錯題練習',
            trailing: const Icon(Icons.fact_check, color: AppTheme.coral),
            child: _PracticeQuestionList(
              questions: questions,
              selectedAnswers: provider.selectedAnswers,
              disabled: provider.isSubmitted,
              result: provider.result,
              onSelectAnswer: (questionId, optionId) => context
                  .read<WrongQuestionProvider>()
                  .selectAnswer(questionId, optionId),
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed:
                      provider.isCreatingPractice || provider.isSubmitting
                      ? null
                      : () => context
                            .read<WrongQuestionProvider>()
                            .startPractice(),
                  icon: const Icon(Icons.refresh),
                  label: const Text('重新建立'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: FilledButton.icon(
                  onPressed: provider.isSubmitting || provider.isSubmitted
                      ? null
                      : () => context
                            .read<WrongQuestionProvider>()
                            .submitAnswers(),
                  icon: const Icon(Icons.check_circle),
                  label: Text(provider.isSubmitting ? '送出中' : '送出答案'),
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

class _MistakesOverviewCard extends StatelessWidget {
  const _MistakesOverviewCard({
    required this.itemCount,
    required this.totalWrongCount,
    required this.type,
  });

  final int itemCount;
  final int totalWrongCount;
  final String type;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '錯題摘要',
      trailing: const Icon(Icons.assignment_late, color: AppTheme.coral),
      child: Row(
        children: [
          Expanded(
            child: StatTile(label: '錯題數', value: itemCount.toString()),
          ),
          Expanded(
            child: StatTile(label: '累積錯誤', value: totalWrongCount.toString()),
          ),
          Expanded(
            child: StatTile(
              label: '目前題型',
              value: _wrongQuestionTypeLabel(type),
            ),
          ),
        ],
      ),
    );
  }
}

class _MistakeTypeSelector extends StatelessWidget {
  const _MistakeTypeSelector({
    required this.selectedType,
    required this.enabled,
    required this.onSelected,
  });

  final String selectedType;
  final bool enabled;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    const types = ['filling', 'reading'];

    return SectionCard(
      title: '錯題類型',
      trailing: const Icon(Icons.tune, color: AppTheme.gold),
      child: Wrap(
        spacing: 8,
        runSpacing: 8,
        children: [
          for (final type in types)
            ChoiceChip(
              label: Text(_wrongQuestionTypeLabel(type)),
              selected: selectedType == type,
              onSelected: enabled ? (_) => onSelected(type) : null,
            ),
        ],
      ),
    );
  }
}

class _WrongQuestionList extends StatelessWidget {
  const _WrongQuestionList({required this.items});

  final List<WrongQuestionItem> items;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '錯題列表',
      trailing: const Icon(Icons.list_alt, color: AppTheme.navy),
      child: Column(
        children: [
          for (var i = 0; i < items.length; i++) ...[
            _WrongQuestionTile(item: items[i]),
            if (i != items.length - 1) const Divider(height: 24),
          ],
        ],
      ),
    );
  }
}

class _WrongQuestionTile extends StatelessWidget {
  const _WrongQuestionTile({required this.item});

  final WrongQuestionItem item;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            Chip(label: Text(item.typeLabel)),
            Chip(label: Text('錯 ' + item.wrongCount.toString() + ' 次')),
            Chip(
              label: Text('連續答對 ' + item.consecutiveCorrectCount.toString()),
            ),
          ],
        ),
        const SizedBox(height: 8),
        Text(
          item.questionText.isEmpty ? '題目文字未提供' : item.questionText,
          style: const TextStyle(fontWeight: FontWeight.w800, height: 1.45),
        ),
        if (item.lastUserAnswer.isNotEmpty ||
            item.correctAnswer.isNotEmpty) ...[
          const SizedBox(height: 8),
          Text(
            '上次答案：' +
                (item.lastUserAnswer.isEmpty ? '未記錄' : item.lastUserAnswer),
            style: const TextStyle(color: AppTheme.muted),
          ),
          Text(
            '正確答案：' + (item.correctAnswer.isEmpty ? '未記錄' : item.correctAnswer),
            style: const TextStyle(color: AppTheme.muted),
          ),
        ],
      ],
    );
  }
}

String _practiceTypeLabel(String type) {
  switch (type) {
    case 'filling':
      return 'Part 5 填空';
    case 'reading':
      return 'Reading 閱讀';
    default:
      return type.isEmpty ? '未分類' : type;
  }
}

String _wrongQuestionTypeLabel(String type) {
  switch (type) {
    case 'filling':
      return 'Part 5 填空';
    case 'reading':
      return '閱讀';
    default:
      return type.isEmpty ? '未分類' : type;
  }
}

class ProgressEntry extends StatelessWidget {
  const ProgressEntry({super.key});

  @override
  Widget build(BuildContext context) {
    final accessToken = context.watch<AuthProvider>().accessToken;

    return ChangeNotifierProvider(
      create: (_) {
        final apiClient = ApiClient(
          baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
        );
        final repository = ProgressRepository(ProgressService(apiClient));
        return ProgressProvider(repository, accessToken: accessToken)
          ..loadOverview();
      },
      child: _ProgressAccessTokenSync(
        accessToken: accessToken,
        child: const ProgressScreen(),
      ),
    );
  }
}

class _ProgressAccessTokenSync extends StatelessWidget {
  const _ProgressAccessTokenSync({
    required this.accessToken,
    required this.child,
  });

  final String? accessToken;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    context.read<ProgressProvider>().updateAccessToken(accessToken);
    return child;
  }
}

class ProgressScreen extends StatelessWidget {
  const ProgressScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<ProgressProvider>();
    final overview = provider.overview;

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(title: '學習進度', subtitle: '觀察本週投入、刷題正確率與題型分布。'),
        const SizedBox(height: 16),
        if (provider.isLoading && overview == null)
          const SectionCard(
            title: '正在載入學習進度',
            child: Center(child: CircularProgressIndicator()),
          ),
        if (provider.errorMessage != null)
          SectionCard(title: '發生錯誤', child: Text(provider.errorMessage!)),
        if (overview == null && !provider.isLoading)
          SectionCard(
            title: '尚未取得進度',
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  '目前沒有可顯示的學習進度資料，請重新整理或稍後再試。',
                  style: TextStyle(color: AppTheme.muted, height: 1.45),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: provider.isRefreshing
                      ? null
                      : context.read<ProgressProvider>().loadOverview,
                  icon: const Icon(Icons.refresh),
                  label: const Text('重新載入'),
                ),
              ],
            ),
          ),
        if (overview != null) ...[
          _ProgressSummaryCard(
            overview: overview,
            isRefreshing: provider.isRefreshing,
            onRefresh: context.read<ProgressProvider>().refreshOverview,
          ),
          const SizedBox(height: 16),
          _ProgressQuestionStatsCard(stats: overview.questionStats),
        ],
      ],
    );
  }
}

class _ProgressSummaryCard extends StatelessWidget {
  const _ProgressSummaryCard({
    required this.overview,
    required this.isRefreshing,
    required this.onRefresh,
  });

  final ProgressOverview overview;
  final bool isRefreshing;
  final VoidCallback onRefresh;

  @override
  Widget build(BuildContext context) {
    final summary = overview.summary;
    final accuracy = summary.overallAccuracy;
    final accuracyValue = accuracy == null ? 0.0 : (accuracy / 100).clamp(0.0, 1.0);

    return SectionCard(
      title: '整體摘要',
      trailing: IconButton(
        tooltip: '重新整理',
        onPressed: isRefreshing ? null : onRefresh,
        icon: isRefreshing
            ? const SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(strokeWidth: 2),
              )
            : const Icon(Icons.refresh, color: AppTheme.teal),
      ),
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
                  '整體刷題正確率',
                  style: TextStyle(
                    color: Color(0xFFCBD5E1),
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  accuracy == null ? '尚無資料' : _formatPercent(accuracy),
                  style: Theme.of(context).textTheme.headlineLarge?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 14),
                ClipRRect(
                  borderRadius: BorderRadius.circular(999),
                  child: LinearProgressIndicator(
                    value: accuracyValue,
                    minHeight: 10,
                    backgroundColor: Colors.white24,
                    valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.gold),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: StatTile(
                  label: '學習天數',
                  value: summary.learningDays.toString() + ' 天',
                ),
              ),
              Expanded(
                child: StatTile(
                  label: '近 7 天',
                  value: _formatStudyTime(summary.last7DaysTotalSeconds),
                ),
              ),
              Expanded(
                child: StatTile(
                  label: '已作答',
                  value: summary.answeredQuestionCount.toString() + ' 題',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _ProgressQuestionStatsCard extends StatelessWidget {
  const _ProgressQuestionStatsCard({required this.stats});

  final List<ProgressQuestionStat> stats;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '題型統計',
      trailing: const Icon(Icons.insights, color: AppTheme.coral),
      child: Column(
        children: [
          if (stats.isEmpty)
            const Align(
              alignment: Alignment.centerLeft,
              child: Text('尚無作答紀錄', style: TextStyle(color: AppTheme.muted)),
            )
          else
            for (var i = 0; i < stats.length; i++) ...[
              _ProgressQuestionStatTile(stat: stats[i]),
              if (i != stats.length - 1) const Divider(height: 24),
            ],
        ],
      ),
    );
  }
}

class _ProgressQuestionStatTile extends StatelessWidget {
  const _ProgressQuestionStatTile({required this.stat});

  final ProgressQuestionStat stat;

  @override
  Widget build(BuildContext context) {
    final accuracy = stat.accuracy;
    final progressValue = accuracy == null ? 0.0 : (accuracy / 100).clamp(0.0, 1.0);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                _practiceTypeLabel(stat.type),
                style: const TextStyle(fontWeight: FontWeight.w900),
              ),
            ),
            Text(
              accuracy == null ? '尚無資料' : _formatPercent(accuracy),
              style: const TextStyle(fontWeight: FontWeight.w900),
            ),
          ],
        ),
        const SizedBox(height: 8),
        ClipRRect(
          borderRadius: BorderRadius.circular(999),
          child: LinearProgressIndicator(
            value: progressValue,
            minHeight: 8,
            backgroundColor: const Color(0xFFE8EEF5),
            valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.teal),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          '作答 ' +
              stat.totalCount.toString() +
              ' 題，答對 ' +
              stat.correctCount.toString() +
              ' 題，共 ' +
              stat.attemptCount.toString() +
              ' 回合',
          style: const TextStyle(color: AppTheme.muted),
        ),
      ],
    );
  }
}

String _formatStudyTime(int seconds) {
  if (seconds <= 0) return '0 分';
  final minutes = (seconds / 60).round();
  if (minutes < 60) return minutes.toString() + ' 分';
  final hours = minutes ~/ 60;
  final remainingMinutes = minutes % 60;
  if (remainingMinutes == 0) return hours.toString() + ' 小時';
  return hours.toString() + ' 小時 ' + remainingMinutes.toString() + ' 分';
}

String _formatPercent(double value) {
  return value.toStringAsFixed(value % 1 == 0 ? 0 : 1) + '%';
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

class SettingsEntry extends StatelessWidget {
  const SettingsEntry({super.key});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final accessToken = auth.accessToken;
    final currentUser = auth.currentUser;

    return ChangeNotifierProvider(
      create: (_) {
        final apiClient = ApiClient(
          baseUrl: 'https://app-toeic.nkust.sunhune.org/api/v1',
        );
        final repository = SettingsRepository(SettingsService(apiClient));
        return SettingsProvider(
          repository,
          accessToken: accessToken,
          currentUser: currentUser,
          onUserUpdated: context.read<AuthProvider>().replaceCurrentUser,
        )..loadSettings();
      },
      child: _SettingsSessionSync(
        accessToken: accessToken,
        currentUser: currentUser,
        child: const SettingsScreen(),
      ),
    );
  }
}

class _SettingsSessionSync extends StatelessWidget {
  const _SettingsSessionSync({
    required this.accessToken,
    required this.currentUser,
    required this.child,
  });

  final String? accessToken;
  final AuthUser? currentUser;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    context.read<SettingsProvider>().updateSession(
      accessToken: accessToken,
      currentUser: currentUser,
    );
    return child;
  }
}

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key});

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _currentPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  bool _profileInitialized = false;
  bool _logoutOtherDevices = false;

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _currentPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final settings = context.watch<SettingsProvider>();
    final profile = settings.profile ?? auth.currentUser;

    if (!_profileInitialized && profile != null) {
      _nameController.text = profile.name;
      _emailController.text = profile.email;
      _profileInitialized = true;
    }

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const PageTitle(title: '設定', subtitle: '管理帳號、學習偏好、外觀語言與登入裝置。'),
        const SizedBox(height: 16),
        if (settings.isLoading)
          const SectionCard(
            title: '正在載入設定',
            child: Center(child: CircularProgressIndicator()),
          ),
        if (settings.errorMessage != null)
          SectionCard(
            title: '發生錯誤',
            trailing: IconButton(
              onPressed: context.read<SettingsProvider>().clearMessages,
              icon: const Icon(Icons.close),
              tooltip: '關閉訊息',
            ),
            child: Text(settings.errorMessage!),
          ),
        if (settings.successMessage != null)
          SectionCard(
            title: '已更新',
            trailing: IconButton(
              onPressed: context.read<SettingsProvider>().clearMessages,
              icon: const Icon(Icons.close),
              tooltip: '關閉訊息',
            ),
            child: Text(settings.successMessage!),
          ),
        const SizedBox(height: 16),
        _ProfileSettingsCard(
          nameController: _nameController,
          emailController: _emailController,
          profile: profile,
          isSaving: settings.isSavingProfile,
          onSave: () => context.read<SettingsProvider>().updateProfile(
            name: _nameController.text.trim(),
            email: _emailController.text.trim(),
          ),
        ),
        const SizedBox(height: 16),
        _PreferenceSettingsCard(
          preferences: settings.preferences,
          isSaving: settings.isSavingPreferences,
          onSave: context.read<SettingsProvider>().updatePreferences,
        ),
        const SizedBox(height: 16),
        _PasswordSettingsCard(
          currentPasswordController: _currentPasswordController,
          newPasswordController: _newPasswordController,
          confirmPasswordController: _confirmPasswordController,
          logoutOtherDevices: _logoutOtherDevices,
          isSaving: settings.isChangingPassword,
          onLogoutOtherDevicesChanged: (value) {
            setState(() => _logoutOtherDevices = value);
          },
          onSave: () async {
            if (_newPasswordController.text !=
                _confirmPasswordController.text) {
              ScaffoldMessenger.of(
                context,
              ).showSnackBar(const SnackBar(content: Text('新密碼與確認密碼不一致')));
              return;
            }
            await context.read<SettingsProvider>().changePassword(
              currentPassword: _currentPasswordController.text,
              newPassword: _newPasswordController.text,
              logoutOtherDevices: _logoutOtherDevices,
            );
            if (!mounted) return;
            if (context.read<SettingsProvider>().errorMessage == null) {
              _currentPasswordController.clear();
              _newPasswordController.clear();
              _confirmPasswordController.clear();
            }
          },
        ),
        const SizedBox(height: 16),
        _DeviceManagementCard(
          devices: settings.devices,
          isLoading: settings.isLoadingDevices,
          revokingDeviceId: settings.revokingDeviceId,
          onRefresh: context.read<SettingsProvider>().loadDevices,
          onRevoke: context.read<SettingsProvider>().revokeDevice,
        ),
        const SizedBox(height: 16),
        SizedBox(
          width: double.infinity,
          child: OutlinedButton.icon(
            onPressed: auth.isLoading
                ? null
                : () => context.read<AuthProvider>().logout(),
            icon: const Icon(Icons.logout),
            label: const Text('登出目前裝置'),
          ),
        ),
      ],
    );
  }
}

class _ProfileSettingsCard extends StatelessWidget {
  const _ProfileSettingsCard({
    required this.nameController,
    required this.emailController,
    required this.profile,
    required this.isSaving,
    required this.onSave,
  });

  final TextEditingController nameController;
  final TextEditingController emailController;
  final AuthUser? profile;
  final bool isSaving;
  final VoidCallback onSave;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '個人資料',
      trailing: const Icon(Icons.person, color: AppTheme.teal),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (profile != null) ...[
            SettingTile(
              icon: Icons.badge,
              title: '帳號',
              value: profile!.account.isEmpty ? '未提供' : profile!.account,
              showChevron: false,
            ),
            const SizedBox(height: 4),
          ],
          TextField(
            controller: nameController,
            textInputAction: TextInputAction.next,
            decoration: const InputDecoration(labelText: '姓名'),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: emailController,
            keyboardType: TextInputType.emailAddress,
            decoration: const InputDecoration(labelText: 'Email'),
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: isSaving ? null : onSave,
              icon: isSaving
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.save),
              label: Text(isSaving ? '儲存中' : '儲存個人資料'),
            ),
          ),
        ],
      ),
    );
  }
}

class _PreferenceSettingsCard extends StatefulWidget {
  const _PreferenceSettingsCard({
    required this.preferences,
    required this.isSaving,
    required this.onSave,
  });

  final UserPreferences preferences;
  final bool isSaving;
  final ValueChanged<UserPreferences> onSave;

  @override
  State<_PreferenceSettingsCard> createState() =>
      _PreferenceSettingsCardState();
}

class _PreferenceSettingsCardState extends State<_PreferenceSettingsCard> {
  late int _dailyGoalMinutes;
  late bool _notificationEnabled;
  late String _preferredPracticeType;
  late String _learningLevel;
  late String _uiLanguage;

  @override
  void initState() {
    super.initState();
    _syncFromPreferences(widget.preferences);
  }

  @override
  void didUpdateWidget(covariant _PreferenceSettingsCard oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.preferences != widget.preferences) {
      _syncFromPreferences(widget.preferences);
    }
  }

  void _syncFromPreferences(UserPreferences preferences) {
    _dailyGoalMinutes = preferences.dailyGoalMinutes;
    _notificationEnabled = preferences.notificationEnabled;
    _preferredPracticeType = preferences.preferredPracticeType;
    _learningLevel = preferences.learningLevel;
    _uiLanguage = preferences.uiLanguage;
  }

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '學習偏好與外觀',
      trailing: const Icon(Icons.tune, color: AppTheme.gold),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('每日目標：' + _dailyGoalMinutes.toString() + ' 分鐘'),
          Slider(
            min: 5,
            max: 120,
            divisions: 23,
            value: _dailyGoalMinutes.clamp(5, 120).toDouble(),
            label: _dailyGoalMinutes.toString() + ' 分鐘',
            onChanged: widget.isSaving
                ? null
                : (value) => setState(() => _dailyGoalMinutes = value.round()),
          ),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('開啟學習提醒'),
            value: _notificationEnabled,
            onChanged: widget.isSaving
                ? null
                : (value) => setState(() => _notificationEnabled = value),
          ),
          const SizedBox(height: 8),
          DropdownButtonFormField<String>(
            value: _safeValue(_preferredPracticeType, _practiceTypeOptions),
            decoration: const InputDecoration(labelText: '偏好練習類型'),
            items: _practiceTypeOptions.entries
                .map(
                  (entry) => DropdownMenuItem(
                    value: entry.key,
                    child: Text(entry.value),
                  ),
                )
                .toList(),
            onChanged: widget.isSaving || _practiceTypeOptions.isEmpty
                ? null
                : (value) => setState(
                    () => _preferredPracticeType = value ?? 'filling',
                  ),
          ),
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            value: _safeValue(_uiLanguage, _languageOptions),
            decoration: const InputDecoration(labelText: '介面語言'),
            items: _languageOptions.entries
                .map(
                  (entry) => DropdownMenuItem(
                    value: entry.key,
                    child: Text(entry.value),
                  ),
                )
                .toList(),
            onChanged: widget.isSaving || _languageOptions.isEmpty
                ? null
                : (value) => setState(() => _uiLanguage = value ?? 'zh-TW'),
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: widget.isSaving
                  ? null
                  : () => widget.onSave(
                      widget.preferences.copyWith(
                        dailyGoalMinutes: _dailyGoalMinutes,
                        notificationEnabled: _notificationEnabled,
                        preferredPracticeType: _preferredPracticeType,
                        learningLevel: _learningLevel,
                        uiLanguage: _uiLanguage,
                      ),
                    ),
              icon: widget.isSaving
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.save),
              label: Text(widget.isSaving ? '儲存中' : '儲存偏好'),
            ),
          ),
        ],
      ),
    );
  }

  String _safeValue(String value, Map<String, String> options) {
    return options.containsKey(value) ? value : options.keys.first;
  }
}

class _PasswordSettingsCard extends StatelessWidget {
  const _PasswordSettingsCard({
    required this.currentPasswordController,
    required this.newPasswordController,
    required this.confirmPasswordController,
    required this.logoutOtherDevices,
    required this.isSaving,
    required this.onLogoutOtherDevicesChanged,
    required this.onSave,
  });

  final TextEditingController currentPasswordController;
  final TextEditingController newPasswordController;
  final TextEditingController confirmPasswordController;
  final bool logoutOtherDevices;
  final bool isSaving;
  final ValueChanged<bool> onLogoutOtherDevicesChanged;
  final VoidCallback onSave;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '安全性',
      trailing: const Icon(Icons.lock, color: AppTheme.navy),
      child: Column(
        children: [
          TextField(
            controller: currentPasswordController,
            obscureText: true,
            decoration: const InputDecoration(labelText: '目前密碼'),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: newPasswordController,
            obscureText: true,
            decoration: const InputDecoration(labelText: '新密碼'),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: confirmPasswordController,
            obscureText: true,
            decoration: const InputDecoration(labelText: '確認新密碼'),
          ),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('更新密碼後撤銷其他裝置'),
            value: logoutOtherDevices,
            onChanged: isSaving ? null : onLogoutOtherDevicesChanged,
          ),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              onPressed: isSaving ? null : onSave,
              icon: isSaving
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.password),
              label: Text(isSaving ? '更新中' : '更新密碼'),
            ),
          ),
        ],
      ),
    );
  }
}

class _DeviceManagementCard extends StatelessWidget {
  const _DeviceManagementCard({
    required this.devices,
    required this.isLoading,
    required this.revokingDeviceId,
    required this.onRefresh,
    required this.onRevoke,
  });

  final List<UserDeviceSession> devices;
  final bool isLoading;
  final int? revokingDeviceId;
  final VoidCallback onRefresh;
  final ValueChanged<int> onRevoke;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: '裝置管理',
      trailing: IconButton(
        onPressed: isLoading ? null : onRefresh,
        icon: isLoading
            ? const SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(strokeWidth: 2),
              )
            : const Icon(Icons.refresh),
        tooltip: '重新整理裝置',
      ),
      child: Column(
        children: [
          if (devices.isEmpty)
            const Align(
              alignment: Alignment.centerLeft,
              child: Text(
                '目前沒有可管理的登入裝置',
                style: TextStyle(color: AppTheme.muted),
              ),
            )
          else
            for (var i = 0; i < devices.length; i++) ...[
              _DeviceTile(
                device: devices[i],
                isRevoking: revokingDeviceId == devices[i].id,
                onRevoke: onRevoke,
              ),
              if (i != devices.length - 1) const Divider(height: 24),
            ],
        ],
      ),
    );
  }
}

class _DeviceTile extends StatelessWidget {
  const _DeviceTile({
    required this.device,
    required this.isRevoking,
    required this.onRevoke,
  });

  final UserDeviceSession device;
  final bool isRevoking;
  final ValueChanged<int> onRevoke;

  @override
  Widget build(BuildContext context) {
    final title = device.deviceName.isEmpty ? '未命名裝置' : device.deviceName;
    final subtitle = [
      if (device.ipAddress.isNotEmpty) device.ipAddress,
      if (device.lastSeenAt.isNotEmpty) '最後活動 ' + device.lastSeenAt,
    ].join(' · ');

    return ListTile(
      contentPadding: EdgeInsets.zero,
      leading: Icon(
        device.isCurrent ? Icons.smartphone : Icons.devices,
        color: device.isCurrent ? AppTheme.teal : AppTheme.navy,
      ),
      title: Text(title, style: const TextStyle(fontWeight: FontWeight.w800)),
      subtitle: Text(subtitle.isEmpty ? '沒有活動紀錄' : subtitle),
      trailing: device.isCurrent
          ? const Chip(label: Text('目前裝置'))
          : TextButton.icon(
              onPressed: isRevoking ? null : () => onRevoke(device.id),
              icon: isRevoking
                  ? const SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.logout),
              label: Text(isRevoking ? '撤銷中' : '撤銷'),
            ),
    );
  }
}

const Map<String, String> _practiceTypeOptions = {
  'filling': 'Part 5 填空',
  'reading': '閱讀',
  'listening': '聽力',
  'vocabulary': '單字',
};


const Map<String, String> _languageOptions = {'zh-TW': '繁體中文', 'en': 'English'};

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
        Text(
          subtitle,
          style: const TextStyle(color: AppTheme.muted, height: 1.45),
        ),
      ],
    );
  }
}

class SectionCard extends StatelessWidget {
  const SectionCard({
    super.key,
    required this.title,
    required this.child,
    this.trailing,
  });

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
                Expanded(
                  child: Text(
                    title,
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                ),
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
        Text(
          value,
          style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 16),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: const TextStyle(color: AppTheme.muted, fontSize: 12),
        ),
      ],
    );
  }
}

class TimelineStep extends StatelessWidget {
  const TimelineStep({
    super.key,
    required this.index,
    required this.title,
    required this.subtitle,
  });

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
            child: Text(
              index,
              style: const TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: const TextStyle(color: AppTheme.muted, height: 1.35),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class ProgressBanner extends StatelessWidget {
  const ProgressBanner({
    super.key,
    required this.title,
    required this.value,
    required this.detail,
  });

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
          Text(
            title,
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              fontSize: 18,
            ),
          ),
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
          leading: Icon(
            done ? Icons.check_circle : Icons.radio_button_unchecked,
            color: done ? AppTheme.teal : AppTheme.muted,
          ),
          title: Text(
            title,
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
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
                  Expanded(
                    child: Text(
                      word.term,
                      style: Theme.of(context).textTheme.titleLarge,
                    ),
                  ),
                  Text(
                    word.level,
                    style: const TextStyle(
                      color: AppTheme.teal,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                word.meaning,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              Text(
                word.example,
                style: const TextStyle(color: AppTheme.muted, height: 1.4),
              ),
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
              Text(
                english,
                style: const TextStyle(
                  fontSize: 16,
                  height: 1.55,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                chinese,
                style: const TextStyle(color: AppTheme.muted, height: 1.45),
              ),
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
      child: Text(
        text,
        style: TextStyle(
          fontWeight: active ? FontWeight.w800 : FontWeight.w500,
        ),
      ),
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
      backgroundColor: selected
          ? AppTheme.teal.withValues(alpha: 0.12)
          : Colors.white,
      side: BorderSide(color: selected ? AppTheme.teal : AppTheme.line),
    );
  }
}

class AnswerOption extends StatelessWidget {
  const AnswerOption({
    super.key,
    required this.option,
    required this.selected,
    required this.onTap,
  });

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
            color: selected
                ? AppTheme.teal.withValues(alpha: 0.1)
                : Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: selected ? AppTheme.teal : AppTheme.line),
          ),
          child: Row(
            children: [
              CircleAvatar(
                radius: 14,
                backgroundColor: selected
                    ? AppTheme.teal
                    : const Color(0xFFE8EEF5),
                child: Text(
                  option.label,
                  style: TextStyle(
                    color: selected ? Colors.white : AppTheme.ink,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Text(
                option.text,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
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
  const MistakeGroup({
    super.key,
    required this.title,
    required this.count,
    required this.color,
  });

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
          title: Text(
            title,
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
          subtitle: Text('$count 題待回收'),
          trailing: FilledButton.tonal(
            onPressed: () {},
            child: const Text('重練'),
          ),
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
  const CoachCard({
    super.key,
    required this.icon,
    required this.title,
    required this.text,
  });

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
  const SettingTile({
    super.key,
    required this.icon,
    required this.title,
    required this.value,
    this.showChevron = true,
  });

  final IconData icon;
  final String title;
  final String value;
  final bool showChevron;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Card(
        child: ListTile(
          leading: Icon(icon, color: AppTheme.teal),
          title: Text(
            title,
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
          subtitle: Text(value),
          trailing: showChevron ? const Icon(Icons.chevron_right) : null,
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
  const PracticeOption({
    required this.index,
    required this.label,
    required this.text,
  });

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
    builder: () => const DailyTasksEntry(),
  ),
  FeatureItem(
    title: '單字學習',
    description: '高頻字與複習',
    icon: Icons.style,
    color: AppTheme.teal,
    builder: () => const VocabularyEntry(),
  ),
  FeatureItem(
    title: '雙語閱讀',
    description: '逐段理解文章',
    icon: Icons.menu_book,
    color: AppTheme.navy,
    builder: () => const ReadingEntry(),
  ),
  FeatureItem(
    title: '聽力訓練',
    description: '字幕與速度切換',
    icon: Icons.headphones,
    color: AppTheme.gold,
    builder: () => const ListeningEntry(),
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
    builder: () => const MistakesEntry(),
  ),
  FeatureItem(
    title: '學習進度',
    description: '週摘要與統計',
    icon: Icons.insights,
    color: AppTheme.navy,
    builder: () => const ProgressEntry(),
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
