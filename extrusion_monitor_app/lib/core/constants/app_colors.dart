import 'package:flutter/material.dart';

/// Primary brand color: #1565C0 (Material Blue 800)
class AppColors {
  AppColors._();

  // ─── Brand ────────────────────────────────────────────────────────────────
  static const Color primary = Color(0xFF1565C0);
  static const Color primaryLight = Color(0xFF1E88E5);
  static const Color primaryDark = Color(0xFF003C8F);

  // ─── Semantic ─────────────────────────────────────────────────────────────
  static const Color success = Color(0xFF2E7D32);
  static const Color warning = Color(0xFFF57F17);
  static const Color error = Color(0xFFC62828);
  static const Color info = Color(0xFF0277BD);

  // ─── Machine status ───────────────────────────────────────────────────────
  static const Color online = Color(0xFF2E7D32);
  static const Color offline = Color(0xFFC62828);
  static const Color noData = Color(0xFF616161);

  // ─── Light mode ───────────────────────────────────────────────────────────
  static const Color lightBackground = Color(0xFFF5F7FA);
  static const Color lightSurface = Color(0xFFFFFFFF);
  static const Color lightBorder = Color(0xFFE0E4EA);
  static const Color lightTextPrimary = Color(0xFF1A1D23);
  static const Color lightTextSecondary = Color(0xFF5F6B7A);
  static const Color lightTextHint = Color(0xFFAEB6C0);

  // ─── Dark mode ────────────────────────────────────────────────────────────
  static const Color darkBackground = Color(0xFF0F1117);
  static const Color darkSurface = Color(0xFF1A1D23);
  static const Color darkSurfaceVariant = Color(0xFF252932);
  static const Color darkBorder = Color(0xFF2E333D);
  static const Color darkTextPrimary = Color(0xFFE8ECF0);
  static const Color darkTextSecondary = Color(0xFF8B95A1);
  static const Color darkTextHint = Color(0xFF4A5260);
}
