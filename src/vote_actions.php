<?php
session_start();

// --- Configuration ---
$database_file = 'database.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $_SESSION['error_message'] = "Please log in to cast your vote.";
    header("Location: index.php");
    exit();
}

// NOTE: Re-including database.php here, assuming it contains the $conn object setup.
if (!file_exists($database_file)) {
    $_SESSION['error_message'] = "System Error: Missing database connection file.";
    header("Location: BallotPosition.php");
    exit();
}
include($database_file); 

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    $_SESSION['error_message'] = "Security Error: User ID not found. Please log in again.";
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: BallotPosition.php");
    exit();
}

$conn->begin_transaction();
$success = true;

try {
    // 1. Determine all valid positions from the database
    $position_query = "SELECT DISTINCT position FROM candidate";
    $position_result = $conn->query($position_query);
    $valid_positions = [];
    if ($position_result) {
        while ($row = $position_result->fetch_assoc()) {
            $valid_positions[] = $row['position'];
        }
        $position_result->free();
    }

    if (empty($valid_positions)) {
        throw new Exception("No positions found to vote for.");
    }

    // 2. Validate that a vote was received for every position
    $received_votes = 0;
    $votes_to_insert = [];

    foreach ($valid_positions as $position) {
        $post_key = 'position_' . str_replace(' ', '_', $position);
        
        if (isset($_POST[$post_key]) && is_numeric($_POST[$post_key])) {
            $candidate_id = intval($_POST[$post_key]);
            $votes_to_insert[] = $candidate_id;
            $received_votes++;
        }
    }

    if ($received_votes !== count($valid_positions)) {
        throw new Exception("Please ensure you have selected a candidate for ALL (" . count($valid_positions) . ") positions.");
    }

    // --- LOGIC FOR UPDATING DENORMALIZED VOTE COUNTS ---
    
    // A. Decrement the old vote counts from the 'candidate' table before deleting records
    $old_votes_query = "SELECT candidate_id FROM votes WHERE user_id = ?";
    $old_votes_stmt = $conn->prepare($old_votes_query);
    if (!$old_votes_stmt) {
        throw new Exception("Failed to prepare old votes query: " . $conn->error);
    }
    $old_votes_stmt->bind_param("i", $user_id);
    $old_votes_stmt->execute();
    $old_votes_result = $old_votes_stmt->get_result();
    $old_votes_stmt->close();

    if ($old_votes_result->num_rows > 0) {
        $decrement_sql = "UPDATE candidate SET vote = vote - 1 WHERE candidate_id = ?";
        $decrement_stmt = $conn->prepare($decrement_sql);
        if (!$decrement_stmt) {
            throw new Exception("Failed to prepare decrement statement: " . $conn->error);
        }
        
        while ($row = $old_votes_result->fetch_assoc()) {
            $old_candidate_id = $row['candidate_id'];
            $decrement_stmt->bind_param("i", $old_candidate_id);
            if (!$decrement_stmt->execute()) {
                throw new Exception("Failed to decrement old candidate count for ID: " . $old_candidate_id . " (" . $decrement_stmt->error . ")");
            }
        }
        $decrement_stmt->close();
    }
    
    // 3. Delete existing votes for the user from the 'votes' table
    $delete_sql = "DELETE FROM votes WHERE user_id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    if (!$delete_stmt) {
        throw new Exception("Failed to prepare delete statement: " . $conn->error);
    }
    $delete_stmt->bind_param("i", $user_id);
    if (!$delete_stmt->execute()) {
        throw new Exception("Failed to delete existing votes: " . $delete_stmt->error);
    }
    $delete_stmt->close();


    // 4. Insert new votes and Increment Candidate Counts
    $insert_sql = "INSERT INTO votes (user_id, candidate_id) VALUES (?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    
    $increment_sql = "UPDATE candidate SET vote = vote + 1 WHERE candidate_id = ?";
    $increment_stmt = $conn->prepare($increment_sql);

    if (!$insert_stmt || !$increment_stmt) {
        throw new Exception("Failed to prepare insert/increment statements: " . $conn->error);
    }

    foreach ($votes_to_insert as $candidate_id) {
        // Insert into votes table
        $insert_stmt->bind_param("ii", $user_id, $candidate_id);
        if (!$insert_stmt->execute()) {
            throw new Exception("Failed to cast vote record for candidate ID " . $candidate_id . ": " . $insert_stmt->error);
        }
        
        // Increment the vote count in the candidate table
        $increment_stmt->bind_param("i", $candidate_id);
        if (!$increment_stmt->execute()) {
            throw new Exception("Failed to increment candidate vote count for ID " . $candidate_id . ": " . $increment_stmt->error);
        }
    }
    $insert_stmt->close();
    $increment_stmt->close();

    // 6. Mark User as Voted (Final Step - CORRECTED COLUMN NAME)
    // The column name is 'voted_status', not 'voted'.
    $mark_voted_sql = "UPDATE users SET voted_status = 1 WHERE user_id = ?";
    $mark_voted_stmt = $conn->prepare($mark_voted_sql);
    
    if (!$mark_voted_stmt) {
        // If the statement failed to prepare, throw an exception for better debugging.
        throw new Exception("Database structure error during finalization. Check if 'users' table has a 'voted_status' column. SQL Error: " . $conn->error);
    }
    
    $mark_voted_stmt->bind_param("i", $user_id);
    
    if (!$mark_voted_stmt->execute()) {
        throw new Exception("Failed to finalize vote status: " . $mark_voted_stmt->error);
    }
    $mark_voted_stmt->close();

    // 7. Commit the transaction
    $conn->commit();
    $_SESSION['success_message'] = "Your ballot has been successfully submitted! Thank you for voting.";

} catch (Exception $e) {
    // 8. Rollback on any failure
    $conn->rollback();
    $success = false;
    // Show a helpful error message to the user
    $_SESSION['error_message'] = "Ballot submission failed due to a system error. Please try again. (Error: " . $e->getMessage() . ")";
}

if ($conn) $conn->close();

// Redirect back to the ballot page
header("Location: BallotPosition.php");
exit();

?>
