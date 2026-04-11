<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "POST method required"]);
    exit;
}

// FILE STORAGE
$file = 'users.json';

if (!file_exists($file)) {
    file_put_contents($file, json_encode([]));
}

$users = json_decode(file_get_contents($file), true);

// GET POST DATA
$action = $_POST['action'] ?? '';
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

// RESPONSE FUNCTION
function respond($status, $message, $data = null) {
    echo json_encode([
        "status" => $status,
        "message" => $message,
        "data" => $data
    ]);
    exit;
}

// REGISTER
if ($action === "register") {

    if (!$username || !$password) {
        respond("error", "All fields required");
    }

    foreach ($users as $user) {
        if ($user['username'] === $username) {
            respond("error", "User already exists");
        }
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $users[] = [
        "username" => $username,
        "password" => $hashedPassword
    ];

    file_put_contents($file, json_encode($users));

    respond("success", "User registered successfully");
}

// LOGIN 
elseif ($action === "login") {

    if (!$username || !$password) {
        respond("error", "All fields required");
    }

    foreach ($users as $user) {
        if ($user['username'] === $username &&
            password_verify($password, $user['password'])) {

            respond("success", "Login successful");
        }
    }

    respond("error", "Invalid credentials");
}

// GET USERS
elseif ($action === "get_users") {

    $safeUsers = array_map(function($u) {
        return ["username" => $u["username"]];
    }, $users);

    respond("success", "User list", $safeUsers);
}

// INVALID 
else {
    respond("error", "Invalid action");
}
?>