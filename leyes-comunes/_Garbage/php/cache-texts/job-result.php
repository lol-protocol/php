<?php
declare(strict_types=1);

// From failedEntry(), before its echo. main.php started it with 'problems' => [] in $run.

// @deprecated since 2026-12-23: written and never read, the reason is already printed below. Kept as a reference.
$run['problems'][] = "$label: $reason";
