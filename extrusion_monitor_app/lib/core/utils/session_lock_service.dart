import 'dart:async';
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../providers/auth_provider.dart';
import '../router/app_router.dart';

/// Observes [AppLifecycleState] changes to start/cancel the session lock timer.
///
/// - [AppLifecycleState.paused] → start timer (duration from [lockDurationProvider])
/// - [AppLifecycleState.resumed] → cancel timer
///
/// When the timer fires it calls [sessionLockProvider.notifier.lock()].
/// The go_router redirect then pushes the user to /lock.
///
/// Register in [app.dart] via:
///   WidgetsBinding.instance.addObserver(SessionLockService(ref));
class SessionLockService with WidgetsBindingObserver {
  SessionLockService(this._ref);

  final WidgetRef _ref;
  Timer? _lockTimer;

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    switch (state) {
      case AppLifecycleState.paused:
      case AppLifecycleState.inactive:
        _startTimer();
        break;
      case AppLifecycleState.resumed:
        _cancelTimer();
        // BUG 2: restart app from splash screen when resumed
        _ref.read(appRouterProvider).go('/');
        break;
      default:
        break;
    }
  }

  void _startTimer() {
    // Don't start a new timer if one is already running
    if (_lockTimer?.isActive ?? false) return;

    // Don't start if not authenticated
    final isAuthenticated = _ref.read(authProvider).isAuthenticated;
    if (!isAuthenticated) return;

    final minutes = _ref.read(lockDurationProvider);
    _lockTimer = Timer(Duration(minutes: minutes), () {
      _ref.read(sessionLockProvider.notifier).lock();
    });
  }

  void _cancelTimer() {
    _lockTimer?.cancel();
    _lockTimer = null;
  }

  /// Call this when the service is no longer needed.
  void dispose() {
    _cancelTimer();
    WidgetsBinding.instance.removeObserver(this);
  }
}
