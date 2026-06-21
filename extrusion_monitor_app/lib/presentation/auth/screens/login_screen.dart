import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_colors.dart';
import '../../../core/constants/app_sizes.dart';
import '../../../providers/auth_provider.dart';
import '../../../providers/theme_provider.dart';
import '../../shared/widgets/app_button.dart';
import '../../shared/widgets/app_text_field.dart';

/// Login screen — per UI_TEXT.md:
///   Title:    "ExtruVision"
///   Subtitle: "Sign in to your account"
///   Button:   "Sign in" / "Signing in..."
///   Errors:   "Invalid operator number or password"
///             "Too many attempts. Try again in 60 seconds"
///             "Unable to connect. Check your connection"
class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen>
    with SingleTickerProviderStateMixin {
  // CRITICAL: store as String, never parse to int
  // Leading zeros (e.g. '0000') must be preserved
  final _operatorNumberController = TextEditingController();
  final _passwordController = TextEditingController();
  final _operatorNumberFocus = FocusNode();
  final _passwordFocus = FocusNode();

  late AnimationController _animController;
  late Animation<double> _fadeAnim;
  late Animation<Offset> _slideAnim;

  @override
  void initState() {
    super.initState();
    _animController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 600),
    );
    _fadeAnim = Tween<double>(begin: 0, end: 1).animate(
      CurvedAnimation(parent: _animController, curve: Curves.easeOut),
    );
    _slideAnim = Tween<Offset>(begin: const Offset(0, 0.08), end: Offset.zero).animate(
      CurvedAnimation(parent: _animController, curve: Curves.easeOut),
    );
    _animController.forward();
  }

  @override
  void dispose() {
    _operatorNumberController.dispose();
    _passwordController.dispose();
    _operatorNumberFocus.dispose();
    _passwordFocus.dispose();
    _animController.dispose();
    super.dispose();
  }

  void _submit() {
    // Use .text directly — do NOT use int.parse()
    // Preserves leading zeros: '0000' stays '0000'
    final operatorNumber = _operatorNumberController.text.trim();
    final password = _passwordController.text;
    if (operatorNumber.isEmpty || password.isEmpty) return;

    ref.read(authProvider.notifier).login(operatorNumber, password);
  }

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authProvider);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final size = MediaQuery.of(context).size;

    return Scaffold(
      body: Stack(
        children: [
          // ── Background gradient ─────────────────────────────────────────
          Container(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: isDark
                    ? [AppColors.darkBackground, AppColors.darkSurface]
                    : [
                        AppColors.primary.withValues(alpha: 0.06),
                        AppColors.lightBackground,
                      ],
              ),
            ),
          ),

          // ── Top accent bar ──────────────────────────────────────────────
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            child: Container(
              height: size.height * 0.30,
              decoration: BoxDecoration(
                color: AppColors.primary,
                borderRadius: const BorderRadius.only(
                  bottomLeft: Radius.circular(40),
                  bottomRight: Radius.circular(40),
                ),
                boxShadow: [
                  BoxShadow(
                    color: AppColors.primary.withValues(alpha: 0.3),
                    blurRadius: 24,
                    offset: const Offset(0, 8),
                  ),
                ],
              ),
              child: SafeArea(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(
                      Icons.factory_rounded,
                      size: 52,
                      color: Colors.white,
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'ExtruVision',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 24,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.3,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Sign in to your account',
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.8),
                        fontSize: 14,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),

          // ── Login card ──────────────────────────────────────────────────
          Positioned(
            top: size.height * 0.26,
            left: 0,
            right: 0,
            bottom: 0,
            child: FadeTransition(
              opacity: _fadeAnim,
              child: SlideTransition(
                position: _slideAnim,
                child: SingleChildScrollView(
                  padding: const EdgeInsets.fromLTRB(
                    AppSizes.spaceM,
                    AppSizes.spaceXL,
                    AppSizes.spaceM,
                    AppSizes.spaceXXL,
                  ),
                  child: Column(
                    children: [
                      Card(
                        elevation: 8,
                        shadowColor: AppColors.primary.withValues(alpha: 0.15),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Padding(
                          padding: const EdgeInsets.all(AppSizes.spaceXL),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              // ── Error banner ──────────────────────────────
                              if (auth.errorMessage != null) ...[
                                _ErrorBanner(message: auth.errorMessage!),
                                const SizedBox(height: AppSizes.spaceM),
                              ],

                              // ── Operator Number ────────────────────────────
                              AppTextField(
                                label: 'Operator number',
                                hint: 'Enter your operator number',
                                controller: _operatorNumberController,
                                // TextInputType.number shows numeric keyboard
                                // but the value is always stored as String
                                keyboardType: TextInputType.number,
                                textInputAction: TextInputAction.next,
                                prefixIcon: Icons.badge_outlined,
                                focusNode: _operatorNumberFocus,
                                enabled: !auth.isLoading,
                                onSubmitted: (_) =>
                                    FocusScope.of(context).requestFocus(_passwordFocus),
                              ),

                              const SizedBox(height: AppSizes.spaceM),

                              // ── Password ──────────────────────────────────
                              AppTextField(
                                label: 'Password',
                                hint: 'Enter your password',
                                controller: _passwordController,
                                obscureText: true,
                                textInputAction: TextInputAction.done,
                                prefixIcon: Icons.lock_outline,
                                focusNode: _passwordFocus,
                                enabled: !auth.isLoading,
                                onSubmitted: (_) => _submit(),
                              ),

                              const SizedBox(height: AppSizes.spaceXL),

                              // ── Sign in button ────────────────────────────
                              AppButton(
                                label: 'Sign in',
                                loadingLabel: 'Signing in...',
                                isLoading: auth.isLoading,
                                onPressed: _submit,
                              ),

                              const SizedBox(height: AppSizes.spaceM),

                              // ── Theme toggle ──────────────────────────────
                              Center(
                                child: TextButton.icon(
                                  onPressed: () =>
                                      ref.read(themeProvider.notifier).toggle(),
                                  icon: Icon(
                                    isDark ? Icons.light_mode_outlined : Icons.dark_mode_outlined,
                                    size: 18,
                                  ),
                                  label: Text(isDark ? 'Light mode' : 'Dark mode'),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),

                      // ── Footer ────────────────────────────────────────────
                      const SizedBox(height: AppSizes.spaceXL),
                      Text(
                        'Developed by Heru Gunawan',
                        style: TextStyle(
                          fontSize: 12.0,
                          color: isDark ? Colors.white70 : Colors.black54,
                          letterSpacing: 0.3,
                        ),
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

// ─── Error Banner ─────────────────────────────────────────────────────────────

class _ErrorBanner extends StatelessWidget {
  const _ErrorBanner({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSizes.spaceM,
        vertical: AppSizes.spaceS + 2,
      ),
      decoration: BoxDecoration(
        color: AppColors.error.withValues(alpha: 0.10),
        borderRadius: BorderRadius.circular(AppSizes.radiusMedium),
        border: Border.all(color: AppColors.error.withValues(alpha: 0.4)),
      ),
      child: Row(
        children: [
          const Icon(Icons.error_outline, color: AppColors.error, size: 18),
          const SizedBox(width: AppSizes.spaceS),
          Expanded(
            child: Text(
              message,
              style: const TextStyle(
                color: AppColors.error,
                fontSize: 13,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
