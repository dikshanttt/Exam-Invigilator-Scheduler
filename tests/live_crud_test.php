<?php
// Live PostgreSQL CRUD checks. All test rows are rolled back.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/app.php';
require BASE_PATH . '/config/database.php';

function expectCrud(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "PASS {$label}" . PHP_EOL;
}

$db = null;
$failed = false;
try {
    $db = get_db_connection();
    $db->beginTransaction();
    echo "Connected; transaction started." . PHP_EOL;

    $run = function (string $sql, array $values = []) use ($db): PDOStatement {
        $statement = $db->prepare($sql);
        $statement->execute($values);
        return $statement;
    };

    $tag = 'CRUD-' . date('YmdHis') . '-' . getmypid();
    $teacher = (int) $run('INSERT INTO teachers (name, subject) VALUES (?, ?) RETURNING teacher_id',
        [$tag . ' Teacher', 'Mathematics'])->fetchColumn();
    $hall = (int) $run('INSERT INTO exam_halls (hall_name, capacity) VALUES (?, ?) RETURNING hall_id',
        [$tag . ' A', 40])->fetchColumn();
    $hallB = (int) $run('INSERT INTO exam_halls (hall_name, capacity) VALUES (?, ?) RETURNING hall_id',
        [$tag . ' B', 35])->fetchColumn();
    expectCrud($teacher > 0 && $hall > 0 && $hallB > 0, 'Teacher and halls inserted');

    $run('UPDATE teachers SET name = ? WHERE teacher_id = ?', [$tag . ' Updated', $teacher]);
    $run('UPDATE exam_halls SET capacity = ? WHERE hall_id = ?', [45, $hall]);
    expectCrud($run('SELECT name FROM teachers WHERE teacher_id = ?', [$teacher])->fetchColumn() === $tag . ' Updated',
        'Teacher updated and retrieved');
    expectCrud((int) $run('SELECT capacity FROM exam_halls WHERE hall_id = ?', [$hall])->fetchColumn() === 45,
        'Hall updated and retrieved');

    $date = '2099-01-15';
    $insertExam = 'INSERT INTO exam_schedule (subject, exam_date, start_time, end_time, hall_id)
        VALUES (?, ?, ?, ?, ?) RETURNING exam_id';
    $exam = (int) $run($insertExam, ['Physics', $date, '10:00', '12:00', $hall])->fetchColumn();
    $otherExam = (int) $run($insertExam, ['Chemistry', $date, '11:00', '13:00', $hallB])->fetchColumn();
    expectCrud($exam > 0 && $otherExam > 0, 'Examinations inserted');
    $run('UPDATE exam_schedule SET subject = ? WHERE exam_id = ?', ['Applied Physics', $exam]);
    expectCrud($run('SELECT subject FROM exam_schedule WHERE exam_id = ?', [$exam])->fetchColumn() === 'Applied Physics',
        'Examination updated and retrieved');

    $hallConflict = $run("SELECT count(*) FROM exam_schedule
        WHERE hall_id = ? AND exam_date = ? AND status = 'Scheduled'
        AND start_time < ? AND ? < end_time", [$hall, $date, '11:30', '10:30'])->fetchColumn();
    expectCrud((int) $hallConflict === 1, 'Hall overlap query detects conflict');
    $adjacent = $run("SELECT count(*) FROM exam_schedule
        WHERE hall_id = ? AND exam_date = ? AND status = 'Scheduled'
        AND start_time < ? AND ? < end_time", [$hall, $date, '14:00', '12:00'])->fetchColumn();
    expectCrud((int) $adjacent === 0, 'Adjacent examination time is available');

    $duty = (int) $run('INSERT INTO duty_assignments (teacher_id, exam_id, assigned_date)
        VALUES (?, ?, CURRENT_DATE) RETURNING assignment_id', [$teacher, $exam])->fetchColumn();
    expectCrud($duty > 0, 'Duty inserted');
    expectCrud((int) $run("SELECT count(*) FROM duty_assignments
        WHERE teacher_id = ? AND exam_id = ? AND status = 'Assigned'", [$teacher, $exam])->fetchColumn() === 1,
        'Active duty retrieved');
    $teacherConflict = $run("SELECT count(*) FROM duty_assignments d
        JOIN exam_schedule e ON e.exam_id = d.exam_id
        WHERE d.teacher_id = ? AND d.status = 'Assigned' AND e.status = 'Scheduled'
        AND e.exam_date = ? AND e.start_time < ? AND ? < e.end_time",
        [$teacher, $date, '13:00', '11:00'])->fetchColumn();
    expectCrud((int) $teacherConflict === 1, 'Teacher overlap query detects conflict');
    expectCrud((int) $run('SELECT count(*) FROM teachers WHERE teacher_id = ?
        AND lower(trim(subject)) = lower(trim(?))', [$teacher, ' mathematics '])->fetchColumn() === 1,
        'Own-subject comparison matches');

    $db->exec('SAVEPOINT duplicate_duty');
    try {
        $run('INSERT INTO duty_assignments (teacher_id, exam_id, assigned_date) VALUES (?, ?, CURRENT_DATE)',
            [$teacher, $exam]);
        throw new RuntimeException('Duplicate duty unexpectedly accepted');
    } catch (PDOException $error) {
        $db->exec('ROLLBACK TO SAVEPOINT duplicate_duty');
        expectCrud($error->getCode() === '23505', 'Duplicate active duty rejected');
    }
    $run("UPDATE duty_assignments SET status = 'Cancelled' WHERE assignment_id = ?", [$duty]);
    expectCrud((int) $run("SELECT count(*) FROM duty_assignments
        WHERE teacher_id = ? AND status = 'Assigned'", [$teacher])->fetchColumn() === 0,
        'Cancelled duty excluded from active count');
    $run("UPDATE exam_schedule SET status = 'Cancelled' WHERE exam_id = ?", [$exam]);
    $run("UPDATE teachers SET status = 'Inactive' WHERE teacher_id = ?", [$teacher]);
    $run("UPDATE exam_halls SET status = 'Inactive' WHERE hall_id = ?", [$hall]);
    expectCrud($run('SELECT status FROM exam_schedule WHERE exam_id = ?', [$exam])->fetchColumn() === 'Cancelled',
        'Examination cancelled');
    expectCrud($run('SELECT status FROM teachers WHERE teacher_id = ?', [$teacher])->fetchColumn() === 'Inactive'
        && $run('SELECT status FROM exam_halls WHERE hall_id = ?', [$hall])->fetchColumn() === 'Inactive',
        'Teacher and hall deactivated');
} catch (Throwable $error) {
    $failed = true;
    fwrite(STDERR, 'CRUD check failed: ' . ($db === null ? 'Database connection did not complete.' : get_class($error)) . PHP_EOL);
} finally {
    if ($db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
        echo "Test transaction rolled back." . PHP_EOL;
    }
}
exit($failed ? 1 : 0);
