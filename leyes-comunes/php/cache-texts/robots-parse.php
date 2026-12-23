<?php
declare(strict_types=1);

// robots.txt: the token we answer to, parsing and matching the rules.

require_once __DIR__ . '/../csv.php';

/** Product token sent in the User-Agent and matched against robots.txt groups. */
function robotsToken(): string
{
    return strtolower((string) strtok(USER_AGENT, '/'));
}

/**
 * Rules of the robots.txt group that applies to us (RFC 9309): the groups naming our
 * product token, merged, or else the `*` groups.
 *
 * @return array{rules: list<array{allow: bool, path: string}>, delay: float}
 */
function parseRobots(string $body, string $token): array
{
    $groups = [];   // list of ['agents' => list<string>, 'rules' => list, 'delay' => float]
    $current = null;
    $lastWasAgent = false;
    $body = stripUtf8Bom($body); // a UTF-8 byte-order mark would hide the first line
    foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
        $line = trim((string) preg_replace('/#.*/', '', $line));
        if (!preg_match('/^([A-Za-z-]+)\s*:\s*(.*)$/', $line, $m)) {
            continue;
        }
        $field = strtolower($m[1]);
        $value = trim($m[2]);
        if ($field === 'user-agent') {
            if (!$lastWasAgent || $current === null) {
                $groups[] = ['agents' => [], 'rules' => [], 'delay' => 0.0];
                $current = array_key_last($groups);
            }
            $groups[$current]['agents'][] = strtolower($value);
            $lastWasAgent = true;
            continue;
        }
        $lastWasAgent = false;
        if ($current === null) {
            continue; // rules before any user-agent line belong to no group
        }
        if (($field === 'allow' || $field === 'disallow') && $value !== '') {
            $groups[$current]['rules'][] = ['allow' => $field === 'allow', 'path' => $value];
        } elseif ($field === 'crawl-delay' && is_numeric($value)) {
            $groups[$current]['delay'] = max($groups[$current]['delay'], (float) $value);
        }
    }

    foreach ([$token, '*'] as $wanted) {
        $matching = array_filter($groups, static fn(array $g): bool => in_array($wanted, $g['agents'], true));
        if ($matching) {
            return [
                'rules' => array_merge(...array_map(static fn(array $g): array => $g['rules'], array_values($matching))),
                'delay' => max(array_map(static fn(array $g): float => $g['delay'], $matching)),
            ];
        }
    }
    return ['rules' => [], 'delay' => 0.0];
}

/** Longest matching rule wins; on a tie, Allow wins; no match means allowed. */
function robotsAllows(array $rules, string $path): bool
{
    $best = null;
    foreach ($rules as $rule) {
        $pattern = $rule['path'];
        $anchored = str_ends_with($pattern, '$');
        $regex = '#^' . str_replace('\*', '.*', preg_quote($anchored ? substr($pattern, 0, -1) : $pattern, '#')) . ($anchored ? '$' : '') . '#';
        if (!preg_match($regex, $path)) {
            continue;
        }
        $length = strlen($pattern);
        if ($best === null || $length > $best['length'] || ($length === $best['length'] && $rule['allow'])) {
            $best = ['length' => $length, 'allow' => $rule['allow']];
        }
    }
    return $best === null || $best['allow'];
}
