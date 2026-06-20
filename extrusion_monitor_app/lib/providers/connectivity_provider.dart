import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_flutter/hive_flutter.dart';

/// Provider status jaringan internet menggunakan connectivity_plus 6.x.
final connectivityProvider = StreamProvider<bool>((ref) {
  return Connectivity().onConnectivityChanged.map((results) {
    return results.any((r) => r != ConnectivityResult.none);
  });
});

/// Stream provider untuk memantau perubahan jumlah item dalam Hive box pending_logs.
final offlineQueueCountStreamProvider = StreamProvider<int>((ref) {
  final box = Hive.box('pending_logs');
  return box.watch().map((_) => box.length);
});

/// Provider jumlah antrean offline log yang tertunda.
final offlineQueueCountProvider = Provider<int>((ref) {
  final box = Hive.box('pending_logs');
  final asyncVal = ref.watch(offlineQueueCountStreamProvider);
  return asyncVal.value ?? box.length;
});
