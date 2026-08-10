<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// The full admin-managed class list (see admin/classes.php), ordered for display.
function all_class_levels(PDO $pdo) {
    return $pdo->query("SELECT name FROM classes ORDER BY sort_order, name")->fetchAll(PDO::FETCH_COLUMN);
}

// Class levels this staff/admin user may manage. Admins get every class; staff only
// the ones they've been assigned in Admin -> Class Teachers.
function accessible_class_levels(PDO $pdo, $user) {
    if ($user['role'] === 'admin') return all_class_levels($pdo);
    $st = $pdo->prepare("SELECT class_level FROM class_teachers WHERE user_id = ? ORDER BY class_level");
    $st->execute([$user['id']]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

function can_manage_class(PDO $pdo, $user, $classLevel) {
    return in_array($classLevel, accessible_class_levels($pdo, $user), true);
}

// Call at the top of a POST handler for a specific class_level; 403s if not permitted.
function require_class_access(PDO $pdo, $user, $classLevel) {
    if (!can_manage_class($pdo, $user, $classLevel)) {
        http_response_code(403);
        exit('You are not assigned to this class.');
    }
}

// Subjects defined for a class (see admin/results.php's "Manage Subjects" panel).
function class_subjects(PDO $pdo, $classLevel) {
    $st = $pdo->prepare("SELECT * FROM subjects WHERE class_level = ? ORDER BY sort_order, name");
    $st->execute([$classLevel]);
    return $st->fetchAll();
}