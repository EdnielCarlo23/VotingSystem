<?php
session_start();

// 1. Authentication Check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

// Include database connection (assuming it's one level up)
include('database.php'); 

// Get the Candidate ID from the URL
$candidate_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($candidate_id === 0) {
    $_SESSION['error_message'] = "Invalid candidate ID specified for deletion.";
    header('Location: manageCandidates.php');
    exit();
}

// Start Transaction (good practice for multi-step operations)
$conn->begin_transaction();
$deleted_name = '';

try {
    // 2. Fetch the picture_path FIRST (Needed to delete the file)
    $stmt = $conn->prepare("SELECT name, picture_path FROM candidate WHERE candidate_id = ?");
    $stmt->bind_param("i", $candidate_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Candidate not found.");
    }
    
    $candidate = $result->fetch_assoc();
    $picture_path = $candidate['picture_path'];
    $deleted_name = $candidate['name'];
    $stmt->close();
    
    // 3. DELETE from the database
    $stmt = $conn->prepare("DELETE FROM candidate WHERE candidate_id = ?");
    $stmt->bind_param("i", $candidate_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Database deletion failed: " . $stmt->error);
    }
    $stmt->close();

    // Checks if the path is not empty, is a string, and exists on the filesystem.
    // The strpos check is a basic security measure to ensure you don't delete files outside the intended folder.
    if (!empty($picture_path) && is_string($picture_path) && strpos($picture_path, 'dev/candidate_images/') === 0 && file_exists($picture_path)) {
        if (!unlink($picture_path)) {
             // If file deletion fails, log it but commit the DB change as the critical data is gone.
             error_log("Failed to delete candidate picture file: " . $picture_path);
        }
    }
    
    // 4. DELETE associated votes
    $stmt = $conn->prepare("DELETE FROM votes WHERE candidate_id = ?");
    $stmt->bind_param("i", $candidate_id);
    if (!$stmt->execute()) {
        throw new Exception("Failed to delete associated votes: " . $stmt->error);
    }

    // Commit the transaction
    $conn->commit();
    
    $_SESSION['success_message'] = "Candidate '{$deleted_name}' and associated data have been deleted successfully.";
    header('Location: manageCandidates.php');
    exit();

} catch (Exception $e) {
    // Rollback on any error
    $conn->rollback();
    
    $_SESSION['error_message'] = "Failed to delete candidate: " . $e->getMessage();
    header('Location: manageCandidates.php');
    exit();
}

$conn->close();
?>