<?php

function authStorePath() {
    return __DIR__ . '/users.json';
}

function loadAuthUsers() {
    $path = authStorePath();
    $defaults = [
        'admin' => [
            'email' => 'admin@example.com',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'role' => 'admin',
            'created_at' => date('Y-m-d H:i:s'),
        ],
        'nurse' => [
            'email' => 'nurse@example.com',
            'password' => password_hash('nurse123', PASSWORD_DEFAULT),
            'role' => 'nurse',
            'created_at' => date('Y-m-d H:i:s'),
        ],
        'bhw' => [
            'email' => 'bhw@example.com',
            'password' => password_hash('bhw123', PASSWORD_DEFAULT),
            'role' => 'bhw',
            'created_at' => date('Y-m-d H:i:s'),
        ],
        'patient' => [
            'email' => 'patient@example.com',
            'password' => password_hash('patient123', PASSWORD_DEFAULT),
            'role' => 'patient',
            'created_at' => date('Y-m-d H:i:s'),
        ],
    ];

    if (!file_exists($path)) {
        saveAuthUsers($defaults);
        return $defaults;
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        return $defaults;
    }

    $users = json_decode($contents, true);
    if (!is_array($users)) {
        $users = [];
    }

    foreach ($defaults as $username => $user) {
        if (!isset($users[$username])) {
            $users[$username] = $user;
        }
    }

    return $users;
}

function saveAuthUsers(array $users) {
    $path = authStorePath();
    $directory = dirname($path);
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }

    file_put_contents($path, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function normalizeUsername($username) {
    return strtolower(trim((string) $username));
}

function normalizeUserRole($role) {
    return strtolower(trim((string) $role));
}

function getStoredUser($username) {
    $users = loadAuthUsers();
    $normalized = normalizeUsername($username);
    return $users[$normalized] ?? null;
}

function verifyStoredPassword($username, $password) {
    $user = getStoredUser($username);
    if (!$user) {
        return false;
    }

    return password_verify($password, $user['password'] ?? '');
}

function registerStoredUser($username, $email, $password, $role = 'bhw') {
    $users = loadAuthUsers();
    $normalized = normalizeUsername($username);

    if ($normalized === '' || isset($users[$normalized])) {
        return ['success' => false, 'message' => 'This username is already taken.'];
    }

    $email = trim((string) $email);
    foreach ($users as $existingUser) {
        if (($existingUser['email'] ?? '') === $email) {
            return ['success' => false, 'message' => 'An account with that email already exists.'];
        }
    }

    $users[$normalized] = [
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
        'created_at' => date('Y-m-d H:i:s'),
    ];

    saveAuthUsers($users);
    return ['success' => true, 'message' => 'Account created successfully.'];
}

function resetStoredPassword($username, $email, $password) {
    $users = loadAuthUsers();
    $normalized = normalizeUsername($username);
    $user = $users[$normalized] ?? null;

    if (!$user || (($user['email'] ?? '') !== trim((string) $email))) {
        return ['success' => false, 'message' => 'We could not find a matching account.'];
    }

    $users[$normalized]['password'] = password_hash($password, PASSWORD_DEFAULT);
    saveAuthUsers($users);
    return ['success' => true, 'message' => 'Password updated successfully.'];
}
