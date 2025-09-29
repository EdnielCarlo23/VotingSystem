<?php
session_start();

// 1. Authentication Check & Method Check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: adminLogin.php');
    exit();
}

include('database.php'); 

// Get and sanitize form data
$election_id = isset($_POST['election_id']) ? intval($_POST['election_id']) : 0;
$election_title = isset($_POST['election_title']) ? trim($_POST['election_title']) : '';
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';

// 2. Server-Side Validation
if ($election_id === 0 || empty($election_title) || empty($start_date) || empty($end_date)) {
    $_SESSION['error_message'] = "Invalid data or missing required fields.";
    // Redirect back to edit page if possible, otherwise to manager
    $redirect_url = ($election_id !== 0) ? "edit_election_title.php?id=" . $election_id : "manage_election_title.php";
    header('Location: ' . $redirect_url);
    exit();
}

// Check date validity
if ($start_date > $end_date) {
    $_SESSION['error_message'] = "The End Date cannot be before the Start Date.";
    header('Location: edit_election_title.php?id=' . $election_id);
    exit();
}

// 3. Database Update
$sql = "UPDATE election SET title = ?, start_date = ?, end_date = ? WHERE election_id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    $_SESSION['error_message'] = "Database error: Could not prepare statement for update. " . $conn->error;
    header('Location: edit_election_title.php?id=' . $election_id);
    exit();
}

$stmt->bind_param("sssi", $election_title, $start_date, $end_date, $election_id);

if ($stmt->execute()) {
    $_SESSION['success_message'] = "Election Title '{$election_title}' updated successfully.";
    header('Location: manage_election_title.php');
} else {
    $_SESSION['error_message'] = "Failed to update election title: " . $stmt->error;
    header('Location: edit_election_title.php?id=' . $election_id);
}

$stmt->close();
$conn->close();
exit();
?>