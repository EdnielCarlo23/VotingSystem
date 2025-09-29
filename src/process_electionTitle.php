<?php
session_start();

// 1. Authentication Check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: adminLogin.php');
    exit();
}

// Include database connection
include('database.php'); 

// Get and sanitize form data
$election_title = isset($_POST['election_title']) ? trim($_POST['election_title']) : '';
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';

// 2. Simple Server-Side Validation
if (empty($election_title) || empty($start_date) || empty($end_date)) {
    $_SESSION['error_message'] = "All fields are required. Please check your input.";
    header('Location: manage_election_title.php');
    exit();
}

// Check date validity
if ($start_date > $end_date) {
    $_SESSION['error_message'] = "The End Date cannot be before the Start Date.";
    header('Location: manage_election_title.php');
    exit();
}

$sql = "INSERT INTO election (title, start_date, end_date) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    $_SESSION['error_message'] = "Database error: Could not prepare statement. " . $conn->error;
    header('Location: manage_election_title.php');
    exit();
}

// Bind parameters and execute
$stmt->bind_param("sss", $election_title, $start_date, $end_date);

if ($stmt->execute()) {
    $_SESSION['success_message'] = "Election Title '{$election_title}' created successfully.";
    header('Location: manage_election_title.php');
} else {
    $_SESSION['error_message'] = "Failed to create election title: " . $stmt->error;
    header('Location: manage_election_title.php');
}

$stmt->close();
$conn->close();
exit();
?>