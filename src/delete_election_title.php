<?php
session_start();

// 1. Authentication Check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

include('database.php'); 

// Get the Election ID from the URL
$election_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($election_id === 0) {
    $_SESSION['error_message'] = "Invalid election ID specified for deletion.";
    header('Location: manage_election_title.php');
    exit();
}

// Start Transaction (Good practice)
$conn->begin_transaction();
$deleted_title = '';

try {
    // 2. Fetch the title FIRST (for success message)
    $stmt = $conn->prepare("SELECT title FROM election WHERE election_id = ?");
    $stmt->bind_param("i", $election_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Election title not found.");
    }
    
    $deleted_title = $result->fetch_assoc()['title'];
    $stmt->close();
    
    // 3. DELETE from the database
    $stmt = $conn->prepare("DELETE FROM election WHERE election_id = ?");
    $stmt->bind_param("i", $election_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Database deletion failed: " . $stmt->error);
    }
    $stmt->close();
    
    // Commit the transaction
    $conn->commit();
    
    $_SESSION['success_message'] = "Election Title '{$deleted_title}' has been deleted successfully.";
    header('Location: manage_election_title.php');
    exit();

} catch (Exception $e) {
    // Rollback on any error
    $conn->rollback();
    
    $_SESSION['error_message'] = "Failed to delete election title: " . $e->getMessage();
    header('Location: manage_election_title.php');
    exit();
}

$conn->close();
?>