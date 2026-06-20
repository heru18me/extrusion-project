<?php

namespace App\Services;

/**
 * CalculationService — Re-validates computed values sent by Flutter/ESP32.
 *
 * Server recalculates Output, Yield, and BUR from raw parameters and
 * compares against client-submitted values within ±0.1% tolerance.
 * Guards (matching Flutter's CalculationUtils):
 *   - max = 0 → capacity null (not checked server-side, no guard needed)
 *   - rpm = 0 → yield null
 *   - effective_size = 0 → BUR null
 *
 * Formulas (mirror of CONTEXT.md):
 *   output    = (layer * density * thickness * width * 60 * lineSpeed) / 1_000_000
 *   yield     = output / rpm                      (guard: rpm = 0 → null)
 *   BUR       = (width / effectiveSize) * 0.6368  (guard: effectiveSize = 0 → null)
 *   effectiveSize = stabilizerSize if > 0, else dieHeadSize
 */
class CalculationService
{
    /** Tolerance: ±0.1% */
    private const TOLERANCE = 0.001;

    // ─── Public API ──────────────────────────────────────────────────────────

    /**
     * Calculate output in Kg/Hr.
     *
     * @param  int   $layer
     * @param  float $density     g/cm³
     * @param  float $thickness   µm
     * @param  float $width       mm
     * @param  float $lineSpeed   m/min
     * @return float|null
     */
    public function calculateOutput(
        int $layer,
        float $density,
        float $thickness,
        float $width,
        float $lineSpeed
    ): ?float {
        $val = ($layer * $density * $thickness * $width * 60 * $lineSpeed) / 1_000_000;
        return round($val, 2);
    }

    /**
     * Calculate yield.
     * Guard: rpm = 0 → return null.
     *
     * @param  float      $output   Kg/Hr
     * @param  float      $rpm
     * @return float|null
     */
    public function calculateYield(float $output, float $rpm): ?float
    {
        if ($rpm <= 0) {
            return null;
        }

        return round($output / $rpm, 3);
    }

    /**
     * Calculate BUR (Blow-Up Ratio).
     * effectiveSize = stabilizerSize if > 0, else dieHeadSize.
     * Guard: effectiveSize = 0 → return null.
     *
     * @param  float      $width
     * @param  float|null $stabilizerSize
     * @param  float      $dieHeadSize
     * @return float|null
     */
    public function calculateBUR(float $width, ?float $stabilizerSize, float $dieHeadSize): ?float
    {
        $effectiveSize = ($stabilizerSize !== null && $stabilizerSize > 0)
            ? $stabilizerSize
            : $dieHeadSize;

        if ($effectiveSize <= 0) {
            return null;
        }

        return round(($width / $effectiveSize) * 0.6368, 3);
    }

    // ─── Validation ──────────────────────────────────────────────────────────

    /**
     * Validate that output_kg_hr is within ±0.1% of the recalculated value.
     * Returns true if valid (or if submitted value is null).
     */
    public function isOutputValid(
        ?float $submittedOutput,
        int $layer,
        float $density,
        float $thickness,
        float $width,
        float $lineSpeed
    ): bool {
        if ($submittedOutput === null) {
            return true;
        }

        $expected = $this->calculateOutput($layer, $density, $thickness, $width, $lineSpeed);

        return $this->withinTolerance($submittedOutput, $expected);
    }

    /**
     * Validate that yield_value is within ±0.1% of the recalculated value.
     * Returns true if both are null, or if submitted value is null.
     */
    public function isYieldValid(
        ?float $submittedYield,
        float $output,
        float $rpm
    ): bool {
        $expected = $this->calculateYield($output, $rpm);

        // Both null → valid
        if ($expected === null && $submittedYield === null) {
            return true;
        }

        // Expected null but submitted non-null → invalid
        if ($expected === null) {
            return false;
        }

        // Submitted null but expected non-null → invalid
        if ($submittedYield === null) {
            return false;
        }

        return $this->withinTolerance($submittedYield, $expected);
    }

    /**
     * Validate that bur_value is within ±0.1% of the recalculated value.
     * Returns true if both are null, or if submitted value is null.
     */
    public function isBURValid(
        ?float $submittedBUR,
        float $width,
        ?float $stabilizerSize,
        float $dieHeadSize
    ): bool {
        $expected = $this->calculateBUR($width, $stabilizerSize, $dieHeadSize);

        // Both null → valid (e.g. die head size = 0)
        if ($expected === null && $submittedBUR === null) {
            return true;
        }

        if ($expected === null) {
            return false;
        }

        if ($submittedBUR === null) {
            return false;
        }

        return $this->withinTolerance($submittedBUR, $expected);
    }

    /**
     * Run all three calculations and return validation errors array.
     * Empty array = all valid.
     *
     * @return array<string, string[]>
     */
    public function validateAll(
        ?float $submittedOutput,
        ?float $submittedYield,
        ?float $submittedBUR,
        int $layer,
        float $density,
        float $thickness,
        float $width,
        float $lineSpeed,
        float $rpm,
        ?float $stabilizerSize,
        float $dieHeadSize
    ): array {
        $errors = [];

        if (!$this->isOutputValid($submittedOutput, $layer, $density, $thickness, $width, $lineSpeed)) {
            $expected = $this->calculateOutput($layer, $density, $thickness, $width, $lineSpeed);
            $errors['output_kg_hr'] = [
                sprintf(
                    'Output value is out of tolerance. Expected ~%.2f Kg/Hr (±0.1%%).',
                    $expected
                ),
            ];
        }

        $recalcOutput = $submittedOutput
            ?? $this->calculateOutput($layer, $density, $thickness, $width, $lineSpeed);

        if (!$this->isYieldValid($submittedYield, (float) $recalcOutput, $rpm)) {
            if ($rpm <= 0 && $submittedYield !== null) {
                $errors['yield_value'] = ['Yield must be null when RPM is 0.'];
            } else {
                $expected = $this->calculateYield((float) $recalcOutput, $rpm);
                $errors['yield_value'] = [
                    sprintf(
                        'Yield value is out of tolerance. Expected ~%.3f (±0.1%%).',
                        $expected ?? 0
                    ),
                ];
            }
        }

        if (!$this->isBURValid($submittedBUR, $width, $stabilizerSize, $dieHeadSize)) {
            $expected = $this->calculateBUR($width, $stabilizerSize, $dieHeadSize);
            $errors['bur_value'] = [
                sprintf(
                    'BUR value is out of tolerance. Expected ~%.3f (±0.1%%).',
                    $expected ?? 0
                ),
            ];
        }

        return $errors;
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    /**
     * Check if actual is within ±0.1% of expected.
     */
    private function withinTolerance(float $actual, float $expected): bool
    {
        if ($expected == 0) {
            return abs($actual) < 1e-9;
        }

        return abs(($actual - $expected) / $expected) <= self::TOLERANCE;
    }
}
