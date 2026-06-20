import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_flutter/hive_flutter.dart';

// ─── Theme Notifier ───────────────────────────────────────────────────────────

class ThemeNotifier extends StateNotifier<ThemeMode> {
  ThemeNotifier() : super(_loadFromHive());

  static ThemeMode _loadFromHive() {
    final box = Hive.box('app_settings');
    final stored = box.get('theme', defaultValue: 'system') as String;
    switch (stored) {
      case 'light':
        return ThemeMode.light;
      case 'dark':
        return ThemeMode.dark;
      default:
        return ThemeMode.system;
    }
  }

  Future<void> toggle() async {
    final next = state == ThemeMode.dark ? ThemeMode.light : ThemeMode.dark;
    await _persist(next);
    state = next;
  }

  Future<void> setMode(ThemeMode mode) async {
    await _persist(mode);
    state = mode;
  }

  Future<void> _persist(ThemeMode mode) async {
    final box = Hive.box('app_settings');
    final key = switch (mode) {
      ThemeMode.light => 'light',
      ThemeMode.dark => 'dark',
      _ => 'system',
    };
    await box.put('theme', key);
  }
}

// ─── Theme Provider ───────────────────────────────────────────────────────────

/// Persisted light/dark/system theme. Initial value loaded from Hive on startup.
final themeProvider = StateNotifierProvider<ThemeNotifier, ThemeMode>((ref) {
  return ThemeNotifier();
});
