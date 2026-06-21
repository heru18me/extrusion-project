<?php
$layer = 3;
$density = 0.923;
$thickness = 25.0;
$width = 1200.0;
$lineSpeed = 32.0;
$rpm = 75.0;

// Hitung output
$output = ($layer * $density * $thickness * $width * 60 * $lineSpeed) / 1000000;
echo "Output: $output\n";

// Hitung yield
$yield = $output / $rpm;
echo "Yield: $yield\n";

// Hitung BUR
$dieHead = 150.0;
$bur = ($width / $dieHead) * 0.6368;
echo "BUR: $bur\n";
