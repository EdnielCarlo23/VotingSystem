<?php
session_start();

// Authentication Check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: adminLogin.php');
    exit();
}

include('database.php'); 

// 1. Get & Validate Form Data
$candidate_id = isset($_POST['candidate_id']) ? intval($_POST['candidate_id']) : 0;
$candidateName = $conn->real_escape_string($_POST['candidateName']);
$candidatePosition = $conn->real_escape_string($_POST['candidate-position']);
$old_picture_path = $conn->real_escape_string($_POST['old_picture_path']);

if ($candidate_id === 0) {
    $_SESSION['error_message'] = "Invalid candidate ID.";
    header('Location: manageCandidates.php');
    exit();
}

// Default path remains the old one
$new_picture_path = $old_picture_path;
$update_picture = false;

// 2. FILE UPLOAD HANDLING (If a new file is uploaded)
if (isset($_FILES['candidatePicture']) && $_FILES['candidatePicture']['error'] == 0) {
    
    $target_dir = "dev/candidate_images/"; 
    $file_extension = pathinfo($_FILES['candidatePicture']['name'], PATHINFO_EXTENSION);
    $new_filename = uniqid('candidate_', true) . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;

    if (move_uploaded_file($_FILES['candidatePicture']['tmp_name'], $target_file)) {
        $new_picture_path = $target_file; 
        $update_picture = true;
    } else {
        $_SESSION['error_message'] = "Error uploading new picture. Candidate details NOT updated.";
        header("Location: edit_candidate.php?id=" . $candidate_id);
        exit();
    }
}

// 3. SQL UPDATE QUERY
if ($update_picture) {
    // Update name, position, AND picture path
    $sql = "UPDATE candidate SET name = ?, position = ?, picture_path = ? WHERE candidate_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $candidateName, $candidatePosition, $new_picture_path, $candidate_id);
} else {
    // Only update name and position
    $sql = "UPDATE candidate SET name = ?, position = ? WHERE candidate_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $candidateName, $candidatePosition, $candidate_id);
}

if ($stmt->execute()) {
    
    // 4. Delete Old Image File (ONLY if a new one was successfully uploaded)
    if ($update_picture && !empty($old_picture_path) && file_exists($old_picture_path)) {
        if (!unlink($old_picture_path)) {
            // Log error but proceed, as update is successful
            error_log("Failed to delete old candidate picture file: " . $old_picture_path);
        }
    }
    
    $_SESSION['success_message'] = "Candidate '{$candidateName}' updated successfully.";
    header('Location: manageCandidates.php');
    exit();
    
} else {
    $_SESSION['error_message'] = "Database Update Failed: " . $stmt->error;
    header("Location: edit_candidate.php?id=" . $candidate_id);
    exit();
}

$stmt->close();
$conn->close();
?>