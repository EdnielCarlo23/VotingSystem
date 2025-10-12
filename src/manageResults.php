<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

include('database.php');
include('header.php');

$message = '';

$election_id = 0;
$latestElectionQuery = "SELECT election_id FROM election ORDER BY election_id DESC LIMIT 1";
$latestElectionResult = $conn->query($latestElectionQuery);

if ($latestElectionResult && $latestElectionResult->num_rows > 0) {
    $election_id = $latestElectionResult->fetch_assoc()['election_id'];
}

    $results_released = 0; 
    $total_votes_cast = 0;

    if (isset($_POST['release_results']) && $election_id > 0) {
        $new_status = ($_POST['release_results'] == 'release') ? 1 : 0;
        
        $sql = "UPDATE election SET results_released = ? WHERE election_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $new_status, $election_id);
        
        if ($stmt->execute()) {
            if ($new_status == 1) {
                $message = "✅ Poll results have been officially released and are now public!";
            } else {
                $message = "🔄 Poll results have been hidden (retracted) from the public view.";
            }
        } else {
            $message = "❌ Error managing results status: " . $stmt->error;
        }
        $stmt->close();
    }


    if ($election_id > 0) {
        $status_query = "SELECT results_released FROM election WHERE election_id = ?";
        $stmt_status = $conn->prepare($status_query);
        $stmt_status->bind_param("i", $election_id);
        $stmt_status->execute();
        $status_result = $stmt_status->get_result();

        if ($status_result && $status_result->num_rows > 0) {
            $results_released = $status_result->fetch_assoc()['results_released'] ?? 0;
        } 
        $stmt_status->close();
    }

    $results_query = "
        SELECT
            c.position AS position_name, 
            c.name, 
            -- COUNT the number of rows in the 'votes' table for this candidate
            COUNT(v.vote_id) AS vote_count  
        FROM candidate c
        LEFT JOIN votes v ON v.candidate_id = c.candidate_id 
        GROUP BY c.candidate_id, c.position, c.name 
        ORDER BY c.position ASC, vote_count DESC
    ";
    
    // Execute and collect results
    $resultsListObject = $conn->query($results_query);

    $resultsList = false; // will hold array of rows or false
    if ($resultsListObject) {
        $resultsList = $resultsListObject->fetch_all(MYSQLI_ASSOC);
    }

    // Basic error check for SQL query
    if ($resultsListObject === false) {
        error_log("SQL Error: " . $conn->error);
        $message = "❌ Database Error: Could not retrieve results. Check your SQL query structure. MySQL Error: " . $conn->error;
    }


    // ----------------------------------------------------------------------
    // --- CALCULATE TOTAL VOTES CAST (Count rows in 'votes' table) ---
    // ----------------------------------------------------------------------
    $votesQuery = "SELECT COUNT(vote_id) AS total_votes FROM votes";
    $votesResult = $conn->query($votesQuery);

    if ($votesResult && $votesResult->num_rows > 0) {
        $total_votes_cast = $votesResult->fetch_assoc()['total_votes'] ?? 0;
    }

    $conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Poll Results</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            box-sizing:border-box;
        }
        .container { 
            padding: 30px; 
            max-width: 900px; 
            margin: 40px auto; 
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        #title {
            font-size: 2.5em;
            font-weight: 700;
            color: #1a2a40;
            padding-bottom: 15px; 
            border-bottom: 3px solid #f4f6f9;
            margin-bottom: 20px;
        }
        .alert { 
            padding: 18px; 
            margin-bottom: 25px; 
            border-radius: 10px; 
            font-weight: 600; 
            display: flex;
            align-items: center;
            font-size: 1.05em;
        }
        .alert i { margin-right: 15px; font-size: 1.5em; }
        .alert-success { background-color: #e6ffed; color: #008744; border: 1px solid #b3e6c3; }
        .alert-info { background-color: #e5f6ff; color: #005a99; border: 1px solid #b3d9ff; }
        .alert-warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }

        .release-actions { 
            margin-bottom: 40px; 
            padding: 25px; 
            background-color: #f9f9fa; 
            border-radius: 12px;
            border: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .release-actions > div {
            flex-grow: 1;
        }
        .release-actions form {
            flex-shrink: 0;
            margin-left: 20px;
        }

        .release-btn, .retract-btn { 
            padding: 14px 30px; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            transition: background-color 0.3s, transform 0.1s; 
            font-weight: 700; 
            color: white;
            font-size: 1.05rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        /* Icon-only variant for compact action buttons */
        .icon-only-btn {
            padding: 12px; 
            width: 56px;
            height: 56px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
        }
        /* Remove extra margin when using inline SVG/icons */
        .release-btn i, .retract-btn i { margin-right: 0; }
        .release-btn { background-color: #3498db; } 
        .retract-btn { background-color: #e74c3c; } 
        .release-btn:hover { background-color: #2980b9; transform: translateY(-1px); }
        .retract-btn:hover { background-color: #c0392b; transform: translateY(-1px); }
        .release-btn i, .retract-btn i { margin-right: 8px; }

        .status-text { margin-bottom: 15px; color: #555; }

        .results-section h2 { 
            margin-top: 30px; 
            margin-bottom: 15px; 
            font-size: 1.8em; 
            color: #34495e;
            padding-bottom: 10px;
        }
        table { 
            width: 100%; 
            border-collapse: separate; 
            border-spacing: 0;
            margin-top: 20px; 
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        th, td { 
            padding: 15px; 
            text-align: left; 
        }
        th { 
            background-color: #1a2a40; 
            color: white; 
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9em;
        }
        tr:nth-child(even) { background-color: #f7f7f7; }
        tr:hover { background-color: #f0f0f0; }
        
        .total-votes-container {
            margin-top: 30px;
            text-align: right;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }
        .total-votes-container h2 {
            font-size: 1.5em;
            color: #34495e;
            display: inline-block;
            margin: 0;
        }
        .total-votes { 
            font-weight: 700; 
            color: #8A2BE2; 
            font-size: 1.2em;
        }

        .position-separator td {
            background-color: #dde1e5 !important;
            height: 5px;
            padding: 0;
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
                margin: 20px auto;
            }
            #title {
                font-size: 1.8em;
            }
            .release-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .release-actions form {
                margin-left: 0;
                margin-top: 15px;
            }
            .release-btn, .retract-btn {
                width: 100%;
            }
            th, td {
                padding: 10px;
                font-size: 0.9em;
            }
        }
    </style>
</head>
<body>
    
    <div class="container">
        <h1 id="title">Manage Poll Results (Admin Panel)</h1>

        <?php if (isset($message) && $message != ''): ?>
            <div class="alert <?php echo (strpos($message, '✅') !== false) ? 'alert-success' : (strpos($message, '❌') !== false ? 'alert-danger' : 'alert-info'); ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="release-actions">
            <div>
                <?php if ($results_released == 1): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        Results Status: **PUBLICLY RELEASED** (Visible to all voters).
                    </div>
                    <p class="status-text">To hide the results from the public, click the button on the side.</p>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Results Status: **HIDDEN** (Voters cannot see the final count).
                    </div>
                    <p class="status-text">Click the button below to officially make the final results public for all voters.</p>
                <?php endif; ?>
            </div>
            
            <form method="POST">
                <?php if ($results_released == 1): ?>
                    <button type="submit" name="release_results" value="retract" class="retract-btn icon-only-btn" title="Hide results" aria-label="Hide results">
                        <!-- Eye-slash SVG (icon-only) -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-5 0-9.27-3.11-11-7a11 11 0 0 1 4.35-5.03"></path>
                            <path d="M1 1l22 22"></path>
                            <path d="M9.53 9.53A3 3 0 0 0 14.47 14.47"></path>
                            <path d="M15 12a3 3 0 0 0-3-3"></path>
                        </svg>
                    </button>
                <?php else: ?>
                    <button type="submit" name="release_results" value="release" class="release-btn icon-only-btn" title="Release final results" aria-label="Release final results">
                        <!-- Bullhorn / megaphone SVG (icon-only) -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <path d="M3 11v2a2 2 0 0 0 2 2h3l6 3V6L8 9H5a2 2 0 0 0-2 2z"></path>
                            <path d="M19 7a4 4 0 0 1 0 10"></path>
                        </svg>
                    </button>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="results-section">
            <h2>Live Results Summary</h2>
            <table>
                <thead>
                    <tr>
                        <th style="width: 30%;">Position</th>
                        <th style="width: 50%;">Candidate</th>
                        <th style="width: 20%;">Votes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($resultsList && count($resultsList) > 0): 
                        $current_position = null; 
                        foreach($resultsList as $row): 
                            // Add a separator row if the position changes
                            if ($current_position !== null && $current_position !== $row['position_name']) {
                                echo '<tr class="position-separator"><td colspan="3"></td></tr>';
                            }
                            $current_position = $row['position_name'];
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['position_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td> 
                            <td class="total-votes"><?php echo htmlspecialchars($row['vote_count']); ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                    else: 
                    ?>
                        <tr><td colspan="3" style="text-align: center; color: #888; padding: 20px;">No candidates recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="total-votes-container">
                <h2>Total Votes Cast: <span class="total-votes"><?php echo $total_votes_cast; ?></span></h2>
            </div>

            <div></div>
        </div>
    </div>

</body>
</html>
