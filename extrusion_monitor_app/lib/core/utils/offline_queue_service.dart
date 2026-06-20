import 'package:hive_flutter/hive_flutter.dart';

import '../../data/repositories/log_repository.dart';

/// Layanan antrian offline untuk menyimpan dan mengirim ulang log yang gagal.
///
/// Ketika koneksi tidak tersedia, log disimpan ke Hive box 'pending_logs'.
/// Saat koneksi pulih, [flushAll] mengirim semua log yang tertunda ke server.
class OfflineQueueService {
  static const String _boxName = 'pending_logs';
  static const int _maxRetryPerItem = 3;

  const OfflineQueueService();

  /// Menambahkan payload log yang gagal ke antrian Hive.
  ///
  /// Payload disimpan sebagai Map dengan field 'retryCount' untuk pelacakan.
  Future<void> enqueue(Map<String, dynamic> payload) async {
    final box = Hive.box(_boxName);
    // Pastikan payload memiliki field retry count
    final enriched = Map<String, dynamic>.from(payload);
    enriched['_retry_count'] = 0;
    await box.add(enriched);
  }

  /// Mengirim ulang semua log yang tertunda ke server.
  ///
  /// Dipanggil secara otomatis saat koneksi internet pulih.
  /// Log yang berhasil dikirim dihapus dari antrian.
  /// Log yang melebihi [_maxRetryPerItem] percobaan juga dihapus (permanent fail).
  Future<void> flushAll(LogRepository repo) async {
    final box = Hive.box(_boxName);
    if (box.isEmpty) return;

    // Ambil semua kunci secara statik agar iterasi aman
    final keys = box.keys.toList();

    for (final key in keys) {
      final raw = box.get(key);
      if (raw == null || raw is! Map) continue;

      final payload = Map<String, dynamic>.from(raw);
      final retryCount = (payload['_retry_count'] as int?) ?? 0;

      // Hapus item yang sudah melebihi batas percobaan
      if (retryCount >= _maxRetryPerItem) {
        await box.delete(key);
        continue;
      }

      try {
        // Bersihkan metadata internal sebelum mengirim ke API
        final cleanPayload = Map<String, dynamic>.from(payload)
          ..remove('_retry_count');

        await repo.submitLog(cleanPayload);

        // Berhasil: hapus dari antrian
        await box.delete(key);
      } catch (_) {
        // Gagal: tambah retry count dan simpan ulang
        payload['_retry_count'] = retryCount + 1;
        await box.put(key, payload);
      }
    }
  }

  /// Jumlah item dalam antrian yang tertunda.
  int get pendingCount => Hive.box(_boxName).length;

  /// Menghapus semua item dari antrian (untuk testing atau reset).
  Future<void> clear() async {
    await Hive.box(_boxName).clear();
  }
}
