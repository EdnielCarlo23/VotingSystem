<?php 
session_start();

// --- Configuration ---
$web_upload_path = '/dev/src/img/'; 
$database_file = 'database.php'; 

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: index.php");
    exit();
}

// NOTE: Re-including database.php here, assuming it contains the $conn object setup.
if (!file_exists($database_file)) {
    die("Error: Missing database connection file '{$database_file}'");
}
include($database_file); 

// --- Message Handling ---
$message = '';
$message_type = '';
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $message_type = 'success';
    unset($_SESSION['success_message']);
} elseif (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $message_type = 'error';
    unset($_SESSION['error_message']);
} elseif (isset($_SESSION['info_message'])) { 
    $message = $_SESSION['info_message'];
    $message_type = 'info';
    unset($_SESSION['info_message']);
}

$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'] ?? null; 

// --- Fetch User Info ---
if (!$user_id) {
    $_SESSION['error_message'] = "User ID not found. Please log in again.";
    header("Location: index.php");
    exit();
}

// Check for existing user status and redirect if already voted (using voted_status)
$user_has_voted = false; // Initialize the primary status variable

// Check the definitive user status from the 'users' table
// *** FIX IMPLEMENTED HERE: Using 'voted_status' ***
$status_query = "SELECT voted_status FROM users WHERE user_id = ?";
$status_stmt = $conn->prepare($status_query);

if ($status_stmt) {
    $status_stmt->bind_param("i", $user_id);
    $status_stmt->execute();
    $status_result = $status_stmt->get_result();
    
    if ($status_row = $status_result->fetch_assoc()) {
        if ((int)$status_row['voted_status'] === 1) {
            $user_has_voted = true;
            // Immediate redirection for voted users
            $_SESSION['info_message'] = "You have already cast your vote for this election. If you need to change your vote, please contact the administrator.";
            header("Location: VoteCompleted.php"); // Assuming you have a "Vote Completed" page
            exit();
        }
    }
    $status_stmt->close();
} else {
    error_log("Database Error: Failed to check user status (" . $conn->error . ")");
}


$sql = "SELECT firstname, lastname, profile_pic FROM users WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username); 
$stmt->execute();
$user_result = $stmt->get_result(); 

if ($user_result->num_rows === 1) {
    $user = $user_result->fetch_assoc();
    $firstname = $user['firstname'];
    $lastname = $user['lastname'];
    $profile_pic_filename = $user['profile_pic'];
    
    $profile_pic = !empty($profile_pic_filename) ? $web_upload_path . htmlspecialchars($profile_pic_filename) : null;
    $status = "Online";
    $fullname = $firstname . " " . $lastname;
} else {
    // Should not happen if check at start is correct, but safe fallback
    $fullname = "Guest";
    session_destroy();
    header("Location: index.php");
    exit();
}
$stmt->close();

// --- Fetch and Group Candidates ---
$candidates_by_position = [];
$candidates_exist = false;
$query = "SELECT candidate_id, name, position, picture_path FROM candidate ORDER BY position, name";

$candidate_result = $conn->query($query);

if ($candidate_result) {
    if ($candidate_result->num_rows > 0) {
        $candidates_exist = true;
        while ($candidate = $candidate_result->fetch_assoc()) {
            $position = htmlspecialchars($candidate['position']);
            // Group candidates by their position
            if (!isset($candidates_by_position[$position])) {
                $candidates_by_position[$position] = [];
            }
            $candidates_by_position[$position][] = $candidate;
        }
    }
    $candidate_result->free();
} else {
    error_log("Query failed: " . $conn->error); 
}

$total_positions = count($candidates_by_position);

// --- Fetch User's Current Votes (Only if they haven't been marked as fully voted) ---
// This part is now mainly for pre-filling the ballot if the user is interrupted mid-vote.
$voted_candidates = [];
if (!$user_has_voted && $user_id) {
    $voted_query = "
        SELECT c.position, v.candidate_id 
        FROM votes v
        JOIN candidate c ON v.candidate_id = c.candidate_id
        WHERE v.user_id = ?
    ";
    
    $voted_stmt = $conn->prepare($voted_query);
    if ($voted_stmt) {
        $voted_stmt->bind_param("i", $user_id);
        $voted_stmt->execute();
        $voted_result = $voted_stmt->get_result();
        while ($row = $voted_result->fetch_assoc()) {
            $voted_candidates[$row['position']] = $row['candidate_id'];
        }
        $voted_stmt->close();
    }
}


// The detailed 'full ballot' check is less critical now, but kept for partial vote tracking:
$voted_count = count($voted_candidates);
// If $user_has_voted is true (from the initial 'users' table check), we keep it true.
// Otherwise, we check if they completed a full ballot based on recorded votes.
if (!$user_has_voted) {
    $user_has_voted = ($voted_count >= $total_positions) && $total_positions > 0;
}

if ($conn) $conn->close(); // Close DB connection now that all queries are done
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ballot Position</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        :root {
            --primary-purple: #8A2BE2;
            --light-purple: #f7f3ff;
            --green-success: #2ecc71;
            --red-danger: #e74c3c;
            --text-dark: #2C3E50;
            --bg-light: #f0f4f8;
            --font-body: 'Inter', sans-serif;
            --font-header: 'Roboto', sans-serif;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: var(--font-body);
            background-color: var(--bg-light); 
            display: flex;
            flex-direction: column;
            min-height: 100vh; 
        }
        .top-bar {
            background-color: #2C3E50; 
            color: #ECF0F1;
            padding: 20px 30px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .header-top { display: flex; justify-content: space-between; align-items: center; width: 100%; }
        .logo-section { display: flex; align-items: center; font-size: 1.5em; font-weight: 500; color: #ECF0F1; }
        .logo-section img { height: 40px; margin-right: 15px; border-radius:5px; }
        .navigation { display: flex; justify-content: center; align-items: center; margin-right:220px; } 
        .navigation ul { list-style: none; display: flex; align-items: center; justify-content: center; }
        .navigation ul li { margin: 0 15px; }
        .navigation ul li a {
            display: flex; align-items: center; color: #BDC3C7; text-decoration: none;
            padding: 8px 12px; border-radius: 8px; transition: background-color 0.3s ease, color 0.3s ease;
        }
        .navigation ul li a:hover { background-color: #34495E; color: #FFFFFF; }
        .navigation ul li a.active-page { background-color: var(--primary-purple); color: #fff; font-weight: 500; box-shadow: 0 4px 8px rgba(138,43,226,0.3); }
        .navigation ul li a i { margin-right: 8px; font-size: 1em; color: inherit; }
        
        .user-profile-menu { position: relative; display: inline-block; }
        .profile-button { background: none; border: none; padding: 0; cursor: pointer; }
        .profile-button img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid transparent; transition: border-color 0.2s ease-in-out; }
        .profile-button:hover img { border-color: var(--primary-purple); }
        .dropdown-content {
            display: none; position: absolute; top: 50px; right: 0; background-color: #ffffff;
            min-width: 160px; box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.1); z-index: 1000;
            border-radius: 8px; overflow: hidden; opacity: 0; transform: translateY(-10px);
            transition: opacity 0.2s ease-in-out, transform 0.2s ease-in-out; padding: 5px 0;
        }
        .show { display: block; opacity: 1; transform: translateY(0); }
        .dropdown-content a { color: #4b5563; padding: 12px 16px; text-decoration: none; display: block; transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out; }
        .dropdown-content a:hover { background-color: #f3f4f6; color: #1f2937; }
        .dropdown-user-info { padding: 12px 16px; border-bottom: 1px solid #e5e7eb; }
        .dropdown-user-info p { font-weight: 500; font-size: 1rem; color: #1f2937; margin: 0; }
        .dropdown-user-info small { font-size: 0.8rem; color: #6b7280; }

        .main-content { flex-grow: 1; padding: 40px 20px; }
        .container { max-width: 800px; width: 100%; margin: 0 auto; }
        .page-header { margin-bottom: 40px; }
        .page-title { font-size: 2.5rem; font-weight: 700; color: var(--text-dark); margin-top: 0; margin-bottom: 5px; }
        .page-subtitle { color: #7F8C8D; font-size: 1.1rem; }

        /* --- Position Section Card --- */
        .position-section {
            background-color: #ffffff; border-radius: 12px; box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 35px; padding: 30px;
        }
        .position-title {
            font-size: 1.8rem; color: var(--primary-purple); border-bottom: 2px solid #EEE;
            padding-bottom: 15px; margin-bottom: 25px; font-weight: 600; display: flex; align-items: center;
        }
        .position-title i { margin-right: 12px; color: var(--primary-purple); }

        /* --- Candidate Card Redesign --- */
        .candidate-card-wrapper { display: flex; flex-direction: column; gap: 15px; }
        .candidate-card {
            display: flex; align-items: center; padding: 15px 20px; border-radius: 10px;
            border: 2px solid #EAEAEA; cursor: pointer; transition: all 0.3s ease;
            position: relative; background-color: #fff;
        }
        .candidate-card:hover { border-color: #ccc; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); }

        /* Highlight state for selected candidate */
        .candidate-card.selected {
            border-color: var(--primary-purple); background-color: var(--light-purple);
            box-shadow: 0 0 15px rgba(138, 43, 226, 0.2); transform: translateY(-2px);
        }

        .candidate-info-details { padding-left: 20px; }
        .candidate-info-details strong { font-size: 1.1rem; color: var(--text-dark); font-weight: 500; display: block; }

        .candidate-thumb {
            width: 55px; height: 55px; border-radius: 50%; object-fit: cover;
            border: 3px solid #ddd; transition: border-color 0.3s; flex-shrink: 0;
        }
        .candidate-card.selected .candidate-thumb { border-color: var(--primary-purple); }

        /* Custom Checkmark/Indicator */
        .custom-radio {
            width: 20px; height: 20px; border: 2px solid #AAA; border-radius: 50%;
            margin-right: 15px; transition: all 0.2s; display: flex;
            align-items: center; justify-content: center; flex-shrink: 0;
        }
        .custom-radio::after {
            content: ''; width: 10px; height: 10px; background: var(--primary-purple);
            border-radius: 50%; opacity: 0; transform: scale(0); transition: all 0.2s;
        }
        .candidate-card.selected .custom-radio { border-color: var(--primary-purple); background-color: var(--primary-purple); }
        .candidate-card.selected .custom-radio::after { opacity: 1; transform: scale(1); background: white; }
        
        /* Hidden Radio Button (Kept visibility: hidden for accessibility/form submission) */
        .candidate-card input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
        
        /* Action Button Group */
        .button-group {
            margin-top: 40px; padding: 20px 0; text-align: center; display: flex;
            justify-content: center; gap: 20px; background-color: #ffffff;
            border-radius: 12px; box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
        }
        .btn {
            padding: 12px 30px; border: none; border-radius: 8px; font-size: 1.1rem;
            font-weight: 600; cursor: pointer; transition: background-color 0.3s, transform 0.1s, box-shadow 0.3s;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn-submit { background-color: var(--green-success); color: white; }
        .btn-submit:hover { background-color: #27ae60; transform: translateY(-2px); box-shadow: 0 6px 8px rgba(46, 204, 113, 0.3); }
        .btn-reset { background-color: var(--red-danger); color: white; }
        .btn-reset:hover { background-color: #c0392b; transform: translateY(-2px); box-shadow: 0 6px 8px rgba(231, 76, 60, 0.3); }
        .btn:disabled { background-color: #bdc3c7; cursor: not-allowed; box-shadow: none; transform: none; }
        .btn i { margin-right: 8px; }

        /* --- System Message/Alert Styles --- */
        .alert {
            position: relative; padding: 15px; border-radius: 8px; margin-bottom: 20px;
            font-weight: 500; display: flex; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .alert i { margin-right: 10px; }
        .alert.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert.info { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }

        /* --- Already Voted Message --- */
        .already-voted-msg {
            padding: 40px; background-color: var(--light-purple); border: 2px dashed var(--primary-purple);
            border-radius: 12px; text-align: center; font-size: 1.3rem; color: var(--primary-purple);
            font-weight: 600; margin: 20px 0 40px; box-shadow: 0 4px 10px rgba(138, 43, 226, 0.1);
        }
        
        /* --- Custom UI for Alerts and Confirmations --- */
        .mock-alert {
            position: fixed; top: 20px; right: 20px; padding: 1rem; border-radius: 8px; 
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); 
            color: white; z-index: 50; transition: opacity 0.3s ease-in-out; 
            opacity: 0; pointer-events: none; min-width: 300px;
        }
        .mock-alert i { margin-right: 8px; }
        .mock-alert.visible { opacity: 1; }
        .mock-alert.success-alert-bg { background-color: var(--green-success); }
        .mock-alert.error-alert-bg { background-color: var(--red-danger); }
        .mock-alert.info-alert-bg { background-color: #3498db; }

        .confirmation-modal-backdrop {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.6); display: flex; align-items: center;
            justify-content: center; z-index: 1000; opacity: 0; pointer-events: none;
            transition: opacity 0.3s ease-in-out;
        }
        .confirmation-modal-backdrop.active { opacity: 1; pointer-events: auto; }
        .confirmation-modal-content {
            background-color: white; padding: 30px; border-radius: 12px; max-width: 450px;
            width: 90%; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3); transform: scale(0.9);
            transition: transform 0.3s ease-in-out;
        }
        .confirmation-modal-backdrop.active .confirmation-modal-content { transform: scale(1); }
        .confirmation-modal-content h3 {
            color: var(--text-dark); font-size: 1.5rem; margin-bottom: 15px;
            border-bottom: 1px solid #eee; padding-bottom: 10px;
        }
        .confirmation-modal-content p { color: #555; margin-bottom: 25px; line-height: 1.5; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; }
        .modal-btn {
            padding: 10px 20px; border: none; border-radius: 6px; font-weight: 500;
            cursor: pointer; transition: background-color 0.2s;
        }
        .modal-btn.confirm { background-color: var(--primary-purple); color: white; }
        .modal-btn.confirm:hover { background-color: #7B24D0; }
        .modal-btn.cancel { background-color: #ECF0F1; color: var(--text-dark); }
        .modal-btn.cancel:hover { background-color: #DDE1E5; }

        /* Responsive adjustments */
        @media (max-width: 1024px) { .navigation { margin-right: 0; } }
        @media (max-width: 768px) {
            .header-top { flex-direction: column; align-items: flex-start; }
            .navigation { width: 100%; margin: 15px 0 0 0; }
            .navigation ul { flex-direction: column; align-items: flex-start; width: 100%; }
            .navigation ul li { margin: 5px 0; width: 100%; }
            .navigation ul li a { justify-content: flex-start; padding: 10px; }
            .user-profile-menu { position: absolute; top: 20px; right: 20px; }
            .candidate-card { padding: 10px 15px; }
            .candidate-thumb { width: 45px; height: 45px; }
            .candidate-info-details { padding-left: 15px; }
        }
    </style>
</head>
<body>
    
    <header class="top-bar">
        <div class="header-top">
            <div class="logo-section">
                <img id="logo" src="/dev/src/img/logo.png" alt="STI Logo">
                <span>STI Voting System</span>
            </div>

            <nav class="navigation">
                <ul>
                    <li><a href="Dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="BallotPosition.php" class="active-page"><i class="fas fa-vote-yea"></i> Ballot Position</a></li>
                    <li><a href="Result.php"><i class="fas fa-chart-bar"></i> View Results</a></li>
                </ul>
            </nav>

            <div class="user-profile-menu">
                <button class="profile-button" onclick="toggleDropdown()">
                    <?php if ($profile_pic): ?>
                        <img src="<?php echo $profile_pic; ?>" alt="User Profile">
                    <?php else: ?>
                        <img src="https://placehold.co/100x100/8A2BE2/ffffff?text=<?php echo substr($firstname, 0, 1); ?>" alt="User Profile">
                    <?php endif; ?>
                </button>
                
                <div class="dropdown-content" id="profileDropdown">
                    <div class="dropdown-user-info">
                        <p><?php echo htmlspecialchars($fullname); ?></p>
                        <small><?php echo htmlspecialchars($status); ?></small>
                    </div>
                    <a href="Settings.php"><i class="fas fa-cog" style="margin-right:17px;"></i>Settings</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt" style="margin-right:13px;"></i> Logout</a>
                </div>
            </div>
        </div>
    </header>
    
    <main class="main-content">

        <div class="container">
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo ($message_type === 'success' ? 'check-circle' : ($message_type === 'error' ? 'exclamation-triangle' : 'info-circle')); ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="page-header">
                <h1 class="page-title">Cast Your Vote 🗳️</h1>
                <p class="page-subtitle">Please select one candidate for each position below.</p>
            </div>
        </div>

        <form action="vote_actions.php" method="POST" id="ballotForm" onsubmit="event.preventDefault(); validateBallot()">
            <div class="container">
                
                <?php if ($user_has_voted): ?>
                    <div class="already-voted-msg">
                        <p><i class="fas fa-check-double"></i> You have already cast your ballot! Thank you for voting.</p>
                        <p style="font-size: 0.9rem; margin-top: 15px; font-weight: 400; color: #666;">
                            Your vote is recorded and cannot be changed.
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($candidates_exist): ?>
                    <?php foreach ($candidates_by_position as $position => $candidates): ?>
                        <div class="position-section">
                            <h2 class="position-title"><i class="fas fa-user-tie"></i> <?php echo $position; ?></h2>
                            
                            <div class="candidate-card-wrapper">
                                <?php foreach ($candidates as $candidate): ?>
                                    <?php
                                        $candidate_id = $candidate['candidate_id'];
                                        // Check if this specific candidate_id is the one voted for this position
                                        $is_voted = isset($voted_candidates[$position]) && $voted_candidates[$position] == $candidate_id;
                                        $candidate_card_class = $is_voted ? 'candidate-card selected' : 'candidate-card';
                                        $radio_checked = $is_voted ? 'checked' : '';
                                        
                                        // Generate name attribute with underscores instead of spaces
                                        $radio_name = 'position_' . str_replace(' ', '_', $position);
                                    ?>
                                    <label 
                                        for="candidate_<?php echo $candidate_id; ?>" 
                                        class="<?php echo $candidate_card_class; ?>"
                                    >
                                        <div class="custom-radio"></div>
                                        <img 
                                            src="<?php echo htmlspecialchars($candidate['picture_path']); ?>" 
                                            alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                                            class="candidate-thumb"
                                            onerror="this.onerror=null; this.src='https://placehold.co/55x55/CCCCCC/333333?text=N/A'"
                                        >
                                        
                                        <div class="candidate-info-details">
                                            <strong><?php echo htmlspecialchars($candidate['name']); ?></strong>
                                        </div>
                                        
                                        <input 
                                            type="radio" 
                                            name="<?php echo $radio_name; ?>" 
                                            id="candidate_<?php echo $candidate_id; ?>" 
                                            value="<?php echo $candidate_id; ?>"
                                            required 
                                            onchange="highlightCard(this)"
                                            <?php echo $user_has_voted ? 'disabled' : ''; // Disable voting if already voted ?>
                                            <?php echo $radio_checked; ?>
                                        >
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert info">
                        <i class="fas fa-info-circle"></i> **No candidates have been posted yet.**
                    </div>
                <?php endif; ?>
                
                <?php if ($candidates_exist && !$user_has_voted): ?>
                    <div class="button-group">
                        <button type="submit" class="btn btn-submit">
                            <i class="fas fa-check"></i> Submit Ballot
                        </button>

                    </div>
                <?php endif; ?>
            </div>
        </form>
    </main>
    
    <div class="confirmation-modal-backdrop" id="confirmationModal">
        <div class="confirmation-modal-content">
            <h3 id="modalTitle"></h3>
            <p id="modalMessage"></p>
            <div class="modal-actions">
                <button class="modal-btn cancel" onclick="closeModal()">Cancel</button>
                <button class="modal-btn confirm" id="modalConfirmBtn">Confirm</button>
            </div>
        </div>
    </div>

    <script>
        // Store PHP value for total positions
        const TOTAL_POSITIONS = <?php echo $total_positions; ?>;

        // Toggles the profile dropdown menu
        function toggleDropdown() {
            const dropdown = document.getElementById("profileDropdown");
            dropdown.classList.toggle("show");
        }
        window.onclick = function(event) {
            if (!event.target.matches('.profile-button') && !event.target.closest('.user-profile-menu')) {
                const dropdowns = document.getElementsByClassName("dropdown-content");
                for (let i = 0; i < dropdowns.length; i++) {
                    const openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }

        // Highlights the selected candidate card
        function highlightCard(radio) {
            const positionSection = radio.closest('.position-section');
            const cards = positionSection.querySelectorAll('.candidate-card');
            
            // 1. Remove 'selected' class from all cards in the same position group
            cards.forEach(card => card.classList.remove('selected'));

            // 2. Add 'selected' class to the card containing the checked radio button
            radio.closest('.candidate-card').classList.add('selected');
        }

        // --- Custom Alert System (Replaces window.alert) ---
        function alertUser(type, message) {
            let existingAlert = document.querySelector('.mock-alert');
            if (existingAlert) { existingAlert.remove(); }

            const iconMap = {
                'success': 'fas fa-check-circle',
                'error': 'fas fa-exclamation-triangle',
                'info': 'fas fa-info-circle'
            };

            const alertDiv = document.createElement('div');
            
            const bgClass = type === 'success' ? 'success-alert-bg' : (type === 'error' ? 'error-alert-bg' : 'info-alert-bg');
            alertDiv.className = `mock-alert ${bgClass}`;
            alertDiv.innerHTML = `<i class="${iconMap[type]}"></i> ${message}`;
            
            document.body.appendChild(alertDiv);

            setTimeout(() => alertDiv.classList.add('visible'), 10);
            
            setTimeout(() => {
                alertDiv.classList.remove('visible');
                setTimeout(() => alertDiv.remove(), 300);
            }, 5000);
        }

        const modalBackdrop = document.getElementById('confirmationModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalMessage = document.getElementById('modalMessage');
        const modalConfirmBtn = document.getElementById('modalConfirmBtn');

        function showConfirmationModal(title, message, confirmCallback) {
            modalTitle.textContent = title;
            modalMessage.textContent = message;

            modalConfirmBtn.onclick = () => {
                closeModal();
                confirmCallback();
            };
            modalBackdrop.classList.add('active');
        }

        function closeModal() {
            modalBackdrop.classList.remove('active');
            modalConfirmBtn.onclick = null; 
        }
        
        function validateBallot() {
            if (document.querySelector('.btn-submit').disabled) {
                alertUser('info', "You have already cast your vote and cannot submit again.");
                return;
            }

            const positions = document.querySelectorAll('.position-section');
            let votesCast = 0;

            positions.forEach(position => {
                const radioGroup = position.querySelector('input[type="radio"]:checked');
                if (radioGroup) {
                    votesCast++;
                }
            });

            if (votesCast === TOTAL_POSITIONS && TOTAL_POSITIONS > 0) {
                const message = "Are you sure you want to submit your final vote? You cannot undo this action.";
                showConfirmationModal("Final Ballot Submission", message, () => {
                    const form = document.getElementById('ballotForm');
                    form.action = 'vote_actions.php'; // Ensure correct action
                    form.submit();
                });
            } else if (TOTAL_POSITIONS === 0) {
                alertUser('info', 'There are no positions to vote for at this time.');
            } else {
                const remaining = TOTAL_POSITIONS - votesCast;
                alertUser('error', `You must vote for all positions. ${remaining} position(s) unvoted.`);
            }
        }

        // Initial highlights on page load if user has already voted
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
                highlightCard(radio);
            });
        });
    </script>
</body>
</html>
