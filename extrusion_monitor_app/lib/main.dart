import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_flutter/hive_flutter.dart';

import 'app.dart';

/// App entry point.
///
/// 1. Initialises Hive Flutter
/// 2. Opens required Hive boxes
/// 3. Wraps with ProviderScope for Riverpod
/// 4. Runs [MyApp]
Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // ── Hive setup ─────────────────────────────────────────────────────────
  await Hive.initFlutter();

  // Open all boxes used across the app
  await Future.wait([
    Hive.openBox('auth_data'),     // token, user
    Hive.openBox('app_settings'),  // theme, lock_minutes
    Hive.openBox('pending_logs'),  // offline queue (Sprint 9)
  ]);

  runApp(
    const ProviderScope(
      child: MyApp(),
    ),
  );
}
