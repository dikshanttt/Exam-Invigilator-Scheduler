<?php
/**
 * Unit Tests for Core Validation & Scheduling Helpers (Offline / No Database Required)
 *
 * Run via CLI:
 *   php tests/validation_test.php
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}\n");
    }
}

// 1. Time overlap tests (existing_start < new_end AND new_start < existing_end)
assert_true(times_overlap('09:30', '12:30', '11:00', '14:00') === true, 'Overlapping afternoon/morning slots conflict');
assert_true(times_overlap('09:30', '12:30', '09:30', '12:30') === true, 'Identical time slots conflict');
assert_true(times_overlap('09:30', '12:30', '12:30', '15:30') === false, 'Back-to-back touching slots do NOT conflict');
assert_true(times_overlap('14:00', '17:00', '09:00', '12:00') === false, 'Disjoint slots do NOT conflict');

// 2. Own-subject restriction tests (case-insensitive, trimmed, collapsed spaces)
assert_true(subjects_match('Data Structures', 'data structures') === true, 'Case-insensitive subject match detected');
assert_true(subjects_match('  Discrete   Mathematics ', 'discrete mathematics') === true, 'Extra whitespace trimmed/collapsed in subject match');
assert_true(subjects_match('Data Structures', 'Database Management Systems') === false, 'Different subjects do NOT match');

// 3. Date & time validation tests
assert_true(is_valid_date('2026-12-18') === true, 'Valid YYYY-MM-DD date accepted');
assert_true(is_valid_date('2026-02-30') === false, 'Invalid calendar date rejected');
assert_true(normalize_time('09:30') === '09:30:00', 'HH:MM time normalized to HH:MM:SS');
assert_true(normalize_time('25:99') === null, 'Invalid time rejected');

// 4. XSS escaping helper test
assert_true(e('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', 'HTML escaping neutralizes script tags');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
