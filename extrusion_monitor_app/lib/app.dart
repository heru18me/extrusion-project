import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/router/app_router.dart';
import 'core/theme/app_theme.dart';
import 'core/utils/session_lock_service.dart';
import 'providers/theme_provider.dart';

/// Root application widget.
///
/// Responsibilities:
///   - Registers [SessionLockService] as a [WidgetsBindingObserver]
///     to start the session lock timer when the app goes to background.
///   - Watches [themeProvider] to apply light/dark mode.
///   - Provides [MaterialApp.router] using [appRouterProvider].
class MyApp extends ConsumerStatefulWidget {
  const MyApp({super.key});

  @override
  ConsumerState<MyApp> createState() => _MyAppState();
}

class _MyAppState extends ConsumerState<MyApp> {
  late SessionLockService _sessionLockService;

  @override
  void initState() {
    super.initState();
    // ref is a WidgetRef (which accepts WidgetRef in SessionLockService)
    _sessionLockService = SessionLockService(ref);
    WidgetsBinding.instance.addObserver(_sessionLockService);
  }

  @override
  void dispose() {
    _sessionLockService.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final themeMode = ref.watch(themeProvider);
    final router = ref.watch(appRouterProvider);

    return MaterialApp.router(
      title: 'Extrusion Monitor',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      darkTheme: AppTheme.dark,
      themeMode: themeMode,
      routerConfig: router,
    );
  }
}
