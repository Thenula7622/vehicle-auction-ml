<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json');

// ---------------------------
// Configuration (edit these)
// ---------------------------
$dbHost = 'localhost';
$dbName = 'auction_db';
$dbUser = 'db_user';
$dbPass = 'db_password';
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

// ---------------------------
// Helpers
// ---------------------------
function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}
function sanitize(string $value): string {
    return trim($value);
}
function is_valid_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}
function min_length(string $value, int $min): bool {
    return mb_strlen($value) >= $min;
}

// ---------------------------
// Method check
// ---------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'error' => 'Method Not Allowed']);
}

// ---------------------------
// Read and validate input
// ---------------------------
$username = sanitize($_POST['username'] ?? '');
$email    = sanitize($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role     = sanitize($_POST['role'] ?? '');

$errors = [];

if ($username === '') {
    $errors[] = 'Please enter a username.';
} elseif (!min_length($username, 3)) {
    $errors[] = 'Username must be at least 3 characters.';
}

if ($email === '') {
    $errors[] = 'Please enter an email.';
} elseif (!is_valid_email($email)) {
    $errors[] = 'Please enter a valid email address.';
}

if ($password === '') {
    $errors[] = 'Please enter a password.';
} elseif (!min_length($password, 6)) {
    $errors[] = 'Password must be at least 6 characters.';
}

if ($role === '') {
    $errors[] = 'Please select a role.';
} elseif (!in_array($role, ['admin', 'user'], true)) {
    $errors[] = 'Invalid role selected.';
}

if (!empty($errors)) {
    respond(422, ['ok' => false, 'errors' => $errors]);
}

// ---------------------------
// Persist user
// ---------------------------
try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Check duplicates
    $check = $pdo->prepare("SELECT 1 FROM users WHERE email = :email OR username = :username LIMIT 1");
    $check->execute([':email' => $email, ':username' => $username]);
    if ($check->fetch()) {
        respond(409, ['ok' => false, 'error' => 'Username or email already exists.']);
    }

    // Insert
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare("
        INSERT INTO users (username, email, password_hash, role)
        VALUES (:username, :email, :password_hash, :role)
    ");
    $insert->execute([
        ':username'      => $username,
        ':email'         => $email,
        ':password_hash' => $hash,
        ':role'          => $role,
    ]);

    // Minimal session info
    $_SESSION['user'] = [
        'username' => $username,
        'email'    => $email,
        'role'     => $role,
    ];

    // Return redirect target for clients to handle
    $redirect = $role === 'admin' ? 'admindashboard.html' : null;

    respond(201, [
        'ok' => true,
        'message' => $role === 'admin' ? 'Admin signup successful.' : 'Signup successful.',
        'redirect' => $redirect
    ]);
} catch (Throwable $e) {
    // In production, log $e->getMessage() securely
    respond(500, ['ok' => false, 'error' => 'A server error occurred. Please try again later.']);
}
