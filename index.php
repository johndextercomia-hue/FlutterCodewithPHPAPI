<?php
// ============================================================
//  index.php  —  single entry point for ALL requests
//
//  Route via ?r=<resource>/<action>
//
//  auth/login      POST  username, password
//  auth/register   POST  firstname, lastname, username, password
//  students/all    GET
//  students/create POST  id, name
//  students/update POST  id, name
//  students/delete POST  id
// ============================================================

require_once 'core.php';

// ── Route table ───────────────────────────────────────────────
$routes = [
    'auth/login'      => 'authLogin',
    'auth/register'   => 'authRegister',
    'students/all'    => 'studentsAll',
    'students/create' => 'studentsCreate',
    'students/update' => 'studentsUpdate',
    'students/delete' => 'studentsDelete',
];

$route = g('r');
if (!isset($routes[$route])) out(false, "Unknown route: $route", 404);

call_user_func($routes[$route]);

// ════════════════════════════════════════════════════════════
//  AUTH
// ════════════════════════════════════════════════════════════

function authLogin(): never {
    mustPost();
    need('username', 'password');

    $stmt = db()->prepare('SELECT * FROM members WHERE username = ? LIMIT 1');
    $stmt->execute([p('username')]);
    $row = $stmt->fetch();

    if (!$row || !password_verify(p('password'), $row['password']))
        out(false, 'Incorrect username or password', 401);

    out(true, 'Welcome back, ' . $row['firstname'] . '!', 200, [
        'user' => [
            'id'        => $row['id'],
            'firstname' => $row['firstname'],
            'lastname'  => $row['lastname'],
            'username'  => $row['username'],
        ],
    ]);
}

function authRegister(): never {
    mustPost();
    need('firstname', 'lastname', 'username', 'password');

    $db    = db();
    $check = $db->prepare('SELECT id FROM members WHERE username = ? LIMIT 1');
    $check->execute([p('username')]);
    if ($check->fetch()) out(false, 'Username already taken', 409);

    $db->prepare(
        'INSERT INTO members (firstname, lastname, username, password)
         VALUES (?, ?, ?, ?)'
    )->execute([
        p('firstname'), p('lastname'), p('username'),
        password_hash(p('password'), PASSWORD_BCRYPT),
    ]);

    out(true, 'Account created! Welcome, ' . p('firstname') . '.');
}

// ════════════════════════════════════════════════════════════
//  STUDENTS
// ════════════════════════════════════════════════════════════

function studentsAll(): never {
    $rows = db()->query('SELECT id, name FROM students ORDER BY name')->fetchAll();
    echo json_encode($rows);
    exit;
}

function studentsCreate(): never {
    mustPost();
    need('id', 'name');

    $db  = db();
    $dup = $db->prepare('SELECT id FROM students WHERE id = ? LIMIT 1');
    $dup->execute([p('id')]);
    if ($dup->fetch()) out(false, 'Student ID already exists', 409);

    $db->prepare('INSERT INTO students (id, name) VALUES (?, ?)')
       ->execute([p('id'), p('name')]);

    out(true, 'Student added.');
}

function studentsUpdate(): never {
    mustPost();
    need('id', 'name');

    $stmt = db()->prepare('UPDATE students SET name = ? WHERE id = ?');
    $stmt->execute([p('name'), p('id')]);

    $stmt->rowCount() ? out(true, 'Student updated.') : out(false, 'Not found', 404);
}

function studentsDelete(): never {
    mustPost();
    need('id');

    $stmt = db()->prepare('DELETE FROM students WHERE id = ?');
    $stmt->execute([p('id')]);

    $stmt->rowCount() ? out(true, 'Student removed.') : out(false, 'Not found', 404);
}
