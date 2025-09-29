<?php

include('database.php'); 

$total_voters = 0;
$query_voters = "SELECT COUNT(user_id) AS total_voters FROM users"; 
$result_voters = $conn->query($query_voters);
if ($result_voters && $result_voters->num_rows > 0) {
    $row_voters = $result_voters->fetch_assoc();
    $total_voters = $row_voters['total_voters'];
}

$conn->close();
?>