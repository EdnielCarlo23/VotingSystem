<?php

include('database.php'); 

$total_voters = 0;
$query_voters = "SELECT COUNT(user_id) AS total_voters FROM users"; 
$result_voters = $conn->query($query_voters);
if ($result_voters && $result_voters->num_rows > 0) {
    $row_voters = $result_voters->fetch_assoc();
    $total_voters = $row_voters['total_voters'];
}

$total_candidates = 0;
$query_candidates = "SELECT COUNT(candidate_id) AS total_candidates FROM candidate";
$result_candidates = $conn->query($query_candidates);
if ($result_candidates && $result_candidates->num_rows > 0) {
    $row_candidates = $result_candidates->fetch_assoc();
    $total_candidates = $row_candidates['total_candidates'];
}


$conn->close();
?>