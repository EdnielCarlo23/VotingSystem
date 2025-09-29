<?php
// Note: database.php must be accessible from this file's location.
// Adjust path (e.g., include('../database.php');) if needed.
include('database.php'); 

// 1. Fetch Total Registered Voters (from the 'users' table)
$total_voters = 0;
$query_voters = "SELECT COUNT(user_id) AS total_voters FROM users"; 
$result_voters = $conn->query($query_voters);
if ($result_voters && $result_voters->num_rows > 0) {
    $row_voters = $result_voters->fetch_assoc();
    $total_voters = $row_voters['total_voters'];
}

// 2. Fetch Total Candidates (from the 'candidate' table)
$total_candidates = 0;
$query_candidates = "SELECT COUNT(candidate_id) AS total_candidates FROM candidate";
$result_candidates = $conn->query($query_candidates);
if ($result_candidates && $result_candidates->num_rows > 0) {
    $row_candidates = $result_candidates->fetch_assoc();
    $total_candidates = $row_candidates['total_candidates'];
}

// 3. Fetch Total Votes Cast (summing 'vote' column in 'candidate' table)
$total_votes_cast = 0;
$query_votes = "SELECT SUM(vote) AS total_votes_cast FROM candidate";
$result_votes = $conn->query($query_votes);
if ($result_votes && $result_votes->num_rows > 0) {
    $row_votes = $result_votes->fetch_assoc();
    // Use null coalescing operator (??) for safety
    $total_votes_cast = $row_votes['total_votes_cast'] ?? 0;
}

// 4. Close the database connection once all data is fetched
$conn->close();

?>