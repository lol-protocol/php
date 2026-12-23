<?php

declare(strict_types=1);

// Running an external program (pdftotext, the browser) with limits.

/**
 * Runs a program without a shell and returns what it printed and its exit code. Null when it cannot start, takes more
 * than `$seconds` or prints more than four downloads' worth: then it is killed.
 *
 * @param list<string> $command
 * @return array{output: string, exit: int}|null
 */
function runProgram(array $command, int $seconds): ?array
{
    $process = @proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        return null;
    }
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $output = '';
    $deadline = microtime(true) + $seconds;
    do {
        // The state first, then the pipes: what it printed just before ending is still read.
        $status = proc_get_status($process);
        $output .= (string) stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        $tooMuch = strlen($output) > 4 * MAX_DOWNLOAD_BYTES || microtime(true) > $deadline;
        if ($status['running'] && !$tooMuch) {
            usleep(20_000);
        }
    } while ($status['running'] && !$tooMuch);
    if ($status['running']) {
        proc_terminate($process, 9);
    }
    fclose($pipes[1]);
    fclose($pipes[2]);
    $closed = proc_close($process);
    if ($status['running']) {
        return null;
    }
    return ['output' => $output, 'exit' => $status['exitcode'] >= 0 ? $status['exitcode'] : $closed];
}
