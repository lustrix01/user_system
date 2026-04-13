<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require "db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, "error", "Method Not Allowed. Use POST request");
}

// Get inputs
$action = $_POST['action'] ?? '';
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$id = $_POST['id'] ?? '';

function respond($http_code, $status, $message, $data = null) {
    http_response_code($http_code);
    echo json_encode([
        "status" => $status,
        "message" => $message,
        "data" => $data
    ]);
    exit;
}

// REGISTER 
if ($action === "register") {
    if (!$username || !$password)
        respond(400, "error", "Please fill all fields");

    $check = $conn->prepare("SELECT id FROM users WHERE username=?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0)
        respond(409, "error", "Username already exists");

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users(username,password) VALUES(?,?)");
    $stmt->bind_param("ss", $username, $hash);

    $stmt->execute()
        ? respond(201, "success", "Account created successfully")
        : respond(500, "error", "Registration failed");
}

// LOGIN
elseif ($action === "login") {
    if (!$username || !$password)
        respond(400, "error", "Please fill all fields");

    $stmt = $conn->prepare("SELECT id,password FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows == 0)
        respond(404, "error", "User not found");

    $user = $res->fetch_assoc();

    if (password_verify($password, $user['password'])) {
        respond(200, "success", "Login successful", [
            "user_id" => $user['id'],
            "username" => $username
        ]);
    } else {
        respond(401, "error", "Incorrect password");
    }
}

// GET USERS (ADMIN)
elseif ($action === "get_users") {
    $res = $conn->query("SELECT id, username FROM users");
    $data = [];
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
    respond(200, "success", "Users retrieved", $data);
}

// UPDATE USER
elseif ($action === "update_user") {
    if (!$id || !$username)
        respond(400, "error", "Missing user info");

    $stmt = $conn->prepare("UPDATE users SET username=? WHERE id=?");
    $stmt->bind_param("si", $username, $id);

    $stmt->execute()
        ? respond(200, "success", "User updated successfully")
        : respond(500, "error", "Update failed");
}

// DELETE USER
elseif ($action === "delete_user") {
    if (!$id)
        respond(400, "error", "User ID required");

    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $id);

    $stmt->execute()
        ? respond(200, "success", "User deleted")
        : respond(500, "error", "Delete failed");
}

// ADD PET
elseif ($action === "add_pet") {
    $user_id = $_POST['user_id'] ?? '';
    $pet_name = $_POST['pet_name'] ?? '';
    $pet_type = $_POST['pet_type'] ?? '';

    if (!$user_id || !$pet_name || !$pet_type)
        respond(400, "error", "Please complete pet details");

    $stmt = $conn->prepare("INSERT INTO pets(user_id,pet_name,pet_type) VALUES(?,?,?)");
    $stmt->bind_param("iss", $user_id, $pet_name, $pet_type);

    $stmt->execute()
        ? respond(201, "success", "Pet added successfully")
        : respond(500, "error", "Failed to add pet");
}

// UPDATE PET
elseif ($action === "update_pet") {
    $id = $_POST['id'] ?? '';
    $pet_name = $_POST['pet_name'] ?? '';
    $pet_type = $_POST['pet_type'] ?? '';

    if (!$id || !$pet_name || !$pet_type)
        respond(400, "error", "Please complete pet details");

    $stmt = $conn->prepare("UPDATE pets SET pet_name=?, pet_type=? WHERE id=?");
    $stmt->bind_param("ssi", $pet_name, $pet_type, $id);

    $stmt->execute()
        ? respond(200, "success", "Pet updated successfully")
        : respond(500, "error", "Update failed");
}

// DELETE PET
elseif ($action === "delete_pet") {
    $id = $_POST['id'] ?? '';

    if (!$id)
        respond(400, "error", "Select a pet to delete");

    $stmt = $conn->prepare("DELETE FROM pets WHERE id=?");
    $stmt->bind_param("i", $id);

    $stmt->execute()
        ? respond(200, "success", "Pet deleted successfully")
        : respond(500, "error", "Delete failed");
}

// GET PETS
elseif ($action === "get_pets") {
    $user_id = $_POST['user_id'] ?? null;

    if ($user_id) {
        $stmt = $conn->prepare("SELECT pets.id, users.username, pet_name, pet_type FROM pets JOIN users ON pets.user_id = users.id WHERE pets.user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query("SELECT pets.id, users.username, pet_name, pet_type FROM pets JOIN users ON pets.user_id = users.id");
    }

    $data = [];
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }

    respond(200, "success", "Pets retrieved", $data);
}

// INVALID
else {
    respond(400, "error", "Invalid request action");
}

$conn->close();
?>