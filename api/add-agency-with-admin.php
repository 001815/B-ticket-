<?php
require_once __DIR__ . "/bootstrap.php";
require_role("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["error" => "Invalid request method."], 405);
}

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$address = trim($_POST["address"] ?? "");
$status = $_POST["status"] ?? "Active";

$adminName = trim($_POST["admin_name"] ?? "");
$adminEmail = trim($_POST["admin_email"] ?? "");
$adminPassword = $_POST["admin_password"] ?? "";

if (!$name || !$email || !$phone || !$adminName || !$adminEmail || !$adminPassword) {
    json_response(["error" => "Please fill in all required fields."], 400);
}

// Make sure neither the agency email nor the admin email/account already exists
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->execute([$adminEmail]);
if ($check->rowCount() > 0) {
    json_response(["error" => "That admin email is already in use."], 409);
}

// Generate a unique agency code from the name, e.g. "Buca Voyages" -> BUC-4821
$base = strtoupper(substr(preg_replace("/[^A-Za-z]/", "", $name), 0, 3));
if ($base === "") $base = "AGY";
do {
    $code = $base . "-" . random_int(1000, 9999);
    $c = $conn->prepare("SELECT id FROM agencies WHERE code = ?");
    $c->execute([$code]);
} while ($c->rowCount() > 0);

// Handle logo upload (optional)
$logoName = "";
if (!empty($_FILES["logo"]["name"])) {
    $uploadDir = __DIR__ . "/../uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $ext = strtolower(pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION));
    $allowed = ["jpg", "jpeg", "png", "webp"];
    if (in_array($ext, $allowed) && is_valid_image_upload("logo")) {
        $logoName = "agency_" . time() . "_" . random_int(1000, 9999) . "." . $ext;
        move_uploaded_file($_FILES["logo"]["tmp_name"], $uploadDir . $logoName);
    }
}

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare("
        INSERT INTO agencies (name, code, email, phone, address, logo, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $code, $email, $phone, $address, $logoName, $status]);
    $agencyId = (int) $conn->lastInsertId();

    // Default settings row
    $conn->prepare("INSERT INTO agency_settings (agency_id) VALUES (?)")->execute([$agencyId]);

    // Split admin_name into first/last-ish full_name is fine as-is
    $hashed = password_hash($adminPassword, PASSWORD_DEFAULT);
    $adminPhone = $phone; // fallback if no separate admin phone field exists in the form

    $stmt = $conn->prepare("
        INSERT INTO users (full_name, email, phone, password, role, agency_id, status)
        VALUES (?, ?, ?, ?, 'agency', ?, ?)
    ");
    $stmt->execute([$adminName, $adminEmail, $adminPhone, $hashed, $agencyId, $status]);

    log_activity($conn, $agencyId, require_login(), "Agency \"$name\" was created.");

    $conn->commit();

    json_response(["message" => "Agency created successfully.", "id" => $agencyId]);

} catch (PDOException $e) {
    $conn->rollBack();

    // Duplicate phone number on users table is the most likely conflict
    if ($e->getCode() == 23000) {
        json_response(["error" => "That phone number is already registered to another account."], 409);
    }

    json_response(["error" => "Could not create the agency. Please try again."], 500);
}
