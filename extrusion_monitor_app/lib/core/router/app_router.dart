import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../providers/auth_provider.dart';
import '../../presentation/auth/screens/login_screen.dart';
import '../../presentation/auth/screens/session_lock_screen.dart';
import '../../presentation/auth/screens/splash_screen.dart';
import '../../presentation/operator/screens/operator_home_screen.dart';
import '../../presentation/operator/screens/operator_user_screen.dart';
import '../../presentation/admin/screens/admin_home_screen.dart';
import '../../presentation/admin/screens/engineering_screen.dart';
import '../../presentation/admin/screens/history_screen.dart';
import '../../presentation/admin/screens/parameter_screen.dart';
import '../../presentation/admin/screens/setting_screen.dart';
import '../../presentation/admin/screens/setting_heater_screen.dart';
import '../../presentation/admin/screens/setting_iot_screen.dart';
import '../../presentation/admin/screens/product_screen.dart';
import '../../presentation/admin/screens/customer_screen.dart';
import '../../presentation/admin/screens/admin_user_screen.dart';
import '../../presentation/shared/screens/about_screen.dart';

/// Global router key to allow programmatic navigation from outside widgets.
final routerKey = GlobalKey<NavigatorState>();

/// go_router configuration with role-based redirect and session-lock guard.
///
/// Route table (per NAMING.md):
///   /             → SplashScreen
///   /login        → LoginScreen
///   /lock         → SessionLockScreen
///   /operator/home → OperatorHomeScreen
///   /admin/home   → AdminHomeScreen
final appRouterProvider = Provider<GoRouter>((ref) {
  return GoRouter(
    navigatorKey: routerKey,
    initialLocation: '/',
    refreshListenable: RouterRefreshNotifier(ref),
    redirect: (context, state) {
      final auth = ref.read(authProvider);
      final lock = ref.read(sessionLockProvider);
      final path = state.uri.path;

      final isAuthenticated = auth.isAuthenticated;
      final isLocked = lock.isLocked;

      // 1. If session is locked and not already on /lock → go to /lock
      if (isLocked && isAuthenticated && path != '/lock') {
        return '/lock';
      }

      // 2. If not authenticated and not on splash or login → go to /login
      if (!isAuthenticated && path != '/login' && path != '/') {
        return '/login';
      }

      // 3. If authenticated, unlocked, and on login or splash → role redirect
      if (isAuthenticated && !isLocked && (path == '/login' || path == '/')) {
        final role = auth.user?.role;
        return role == 'admin' ? '/admin/home' : '/operator/home';
      }

      return null; // No redirect needed
    },
    routes: [
      GoRoute(
        path: '/',
        name: 'splash',
        builder: (context, state) => const SplashScreen(),
      ),
      GoRoute(
        path: '/login',
        name: 'login',
        builder: (context, state) => const LoginScreen(),
      ),
      GoRoute(
        path: '/lock',
        name: 'lock',
        builder: (context, state) => const SessionLockScreen(),
      ),
      GoRoute(
        path: '/operator/home',
        name: 'operatorHome',
        builder: (context, state) => const OperatorHomeScreen(),
      ),
      GoRoute(
        path: '/operator/profile',
        name: 'operatorProfile',
        builder: (context, state) => const OperatorUserScreen(),
      ),
      GoRoute(
        path: '/admin/home',
        name: 'adminHome',
        builder: (context, state) => const AdminHomeScreen(),
      ),
      GoRoute(
        path: '/admin/engineering',
        name: 'engineering',
        builder: (context, state) => const EngineeringScreen(),
      ),
      GoRoute(
        path: '/admin/history',
        name: 'history',
        builder: (context, state) => const HistoryScreen(),
      ),
      GoRoute(
        path: '/admin/parameter',
        name: 'parameter',
        builder: (context, state) => const ParameterScreen(),
      ),
      GoRoute(
        path: '/admin/setting',
        name: 'setting',
        builder: (context, state) => const SettingScreen(),
      ),
      GoRoute(
        path: '/admin/setting/heater/:id',
        name: 'settingHeater',
        builder: (context, state) => SettingHeaterScreen(
          machineId: int.parse(state.pathParameters['id']!),
        ),
      ),
      GoRoute(
        path: '/admin/setting/iot/:id',
        name: 'settingIot',
        builder: (context, state) => SettingIotScreen(
          machineId: int.parse(state.pathParameters['id']!),
        ),
      ),
      GoRoute(
        path: '/admin/product',
        name: 'product',
        builder: (context, state) => const ProductScreen(),
      ),
      GoRoute(
        path: '/admin/customer',
        name: 'customer',
        builder: (context, state) => const CustomerScreen(),
      ),
      GoRoute(
        path: '/admin/user',
        name: 'adminUser',
        builder: (context, state) => const AdminUserScreen(),
      ),
      GoRoute(
        path: '/about',
        name: 'about',
        builder: (context, state) => const AboutScreen(),
      ),
    ],
    errorBuilder: (context, state) => Scaffold(
      body: Center(
        child: Text('Page not found: ${state.uri.path}'),
      ),
    ),
  );
});

/// Bridges Riverpod state changes to go_router's [refreshListenable].
/// Triggers router re-evaluation whenever auth or lock state changes.
class RouterRefreshNotifier extends ChangeNotifier {
  RouterRefreshNotifier(Ref ref) {
    ref.listen(authProvider, (_, next) => notifyListeners());
    ref.listen(sessionLockProvider, (_, next) => notifyListeners());
  }
}
