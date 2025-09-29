<?php

    error_reporting(E_ALL); 
    ini_set('display_errors', 1);
    
    session_start();

    $voter_id = $_SESSION['voter_id'] ?? null;

    if (!$voter_id || ($_SESSION['is_voted'] ?? false) === true) {
        die("Error: Voter is not logged in or has already voted. Stopping submission.");
    }
    
    echo "--- DEBUG START ---\n<br>";
    echo "Voter ID: " . htmlspecialchars($voter_id) . "\n<br>";
    
    include('database.php'); 

    $errors = [];
    $votes_cast_count = 0;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        // --- DEBUG: Show what data the script received from the form ---
        echo "POST Data Received:\n<pre>";
        var_dump($_POST);
        echo "</pre>\n<br>";

        // Start a transaction
        $conn->begin_transaction();

        try {
            // A. PREPARE STATEMENTS
            $stmt_insert = $conn->prepare("INSERT INTO votes (voter_id, candidate_id) VALUES (?, ?)");
            $stmt_insert->bind_param("ii", $voter_id_param, $candidate_id_param);
            $voter_id_param = $voter_id; 

            // Statement to update the candidate's local count (if 'vote' column exists)
            $stmt_update_candidate = $conn->prepare("UPDATE candidate SET vote = vote + 1 WHERE candidate_id = ?");
            $stmt_update_candidate->bind_param("i", $candidate_id_param); 
            
            echo "Starting Vote Loop...\n<br>";

            // B. VALIDATE AND RECORD VOTES
            foreach ($_POST as $key => $candidate_id) {
                if (is_numeric($candidate_id) && $candidate_id > 0) {
                    
                    $candidate_id_param = intval($candidate_id);
                    echo "Processing vote for candidate ID: $candidate_id_param...<br>";
                    
                    // Execute vote insertion (Primary record)
                    if (!$stmt_insert->execute()) {
                        throw new Exception("Error inserting vote record: " . $stmt_insert->error);
                    }
                    echo "Record inserted into 'votes' table.<br>";
                    
                    // Execute candidate count increment (Denormalized update)
                    if (!$stmt_update_candidate->execute()) {
                        // THIS is the line that must succeed for candidate.vote to increment
                        throw new Exception("Error updating candidate vote count: " . $stmt_update_candidate->error);
                    }
                    echo "Candidate count in 'candidate' table updated.<br>";
                    
                    $votes_cast_count++;
                }
            }

            $stmt_insert->close();
            $stmt_update_candidate->close();

            // C. UPDATE VOTER STATUS
            $stmt_update_voter = $conn->prepare("UPDATE voter SET voted = 1 WHERE voter_id = ?");
            $stmt_update_voter->bind_param("i", $voter_id);

            if (!$stmt_update_voter->execute()) {
                 throw new Exception("Database error while updating voter status: " . $stmt_update_voter->error);
            }
            $stmt_update_voter->close();
            echo "Voter marked as Voted.<br>";

            // D. COMMIT AND CONFIRM
            $conn->commit();
            $_SESSION['is_voted'] = true;

            // --- TEMPORARILY DISPLAY SUCCESS INSTEAD OF REDIRECTING ---
            die("<h1 style='color: green;'>✅ SUCCESS! Vote Transaction Complete!</h1>Votes Cast: $votes_cast_count");

        } catch (Exception $e) {
            // Rollback the transaction and display the error
            $conn->rollback();
            $error_message = $e->getMessage();
            error_log("Voting Error: " . $error_message);

            // --- TEMPORARILY DISPLAY ERROR INSTEAD OF REDIRECTING ---
            die("<h1 style='color: red;'>❌ FAILED! Vote Transaction Rolled Back.</h1><p>Database Error Details: " . htmlspecialchars($error_message) . "</p>");
        }

    } else {
        die("Error: Invalid access method. Use the ballot form.");
    }

    $conn->close();

?>
