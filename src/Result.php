<?php
    require_once 'database.php';
    session_start();

    // The user authentication block remains the same
    $web_upload_path = '/dev/src/img/'; 

    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        $status = "Offline";
        header("Location: login.php");
        exit();
    } else {
        $username = $_SESSION['username'];
        
        // Fetch user data (kept for header display)
        $sql = "SELECT firstname, lastname, profile_pic FROM users WHERE username = ?";
    
        $stmt = $conn->prepare($sql);
        
        $stmt->bind_param("s", $username); 
        
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            
            $user = $result->fetch_assoc();

            $profile_pic_filename = $user['profile_pic'];
            
            $profile_pic = !empty($profile_pic_filename) ? $web_upload_path . htmlspecialchars($profile_pic_filename) : null;

            $firstname = $user['firstname'];
            $lastname = $user['lastname'];
            $status = "Online";
            
            $fullname = $firstname . " " . $lastname;
        } else {
            $fullname = "Guest";
            $status = "Offline";
            session_destroy();
            header("Location: login.php");
            exit();
        }
        $stmt->close(); 
    }

// ----------------------------------------------------------------------
// --- UPDATED FUNCTION 1: Check Results Release Status (Uses 'election' table) ---
// ----------------------------------------------------------------------
    function getResultsReleaseStatus($conn) {
        // Query the 'election' table for the 'results_released' status.
        // Assuming there is only one active election entry, or we take the first one.
        $query = "SELECT results_released FROM election ORDER BY election_id DESC LIMIT 1";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            // Returns true if results_released is 1, false otherwise.
            return (bool)$row['results_released'];
        }
        // Default to false if no election data is found
        return false;
    }

// ----------------------------------------------------------------------
// --- FUNCTION 2: Fetch Live Vote Counts from DB (FIXED) ---
// ----------------------------------------------------------------------
    function getLiveResults($conn) {
        $results = [];

        // CORRECTED Query: Uses the column names confirmed by manageResults.php
        $query = "
            SELECT
                -- Use 'c.position' from the candidate table for the position name
                c.position AS position_name, 
                -- Use 'c.name' from the candidate table for the full candidate name
                c.name AS candidate_name,
                -- COUNT the number of rows in the 'votes' table using vote_id
                COUNT(v.vote_id) AS vote_count
            FROM candidate c
            -- Use the correct JOIN columns (candidate_id from votes, and candidate_id from candidate)
            LEFT JOIN votes v ON v.candidate_id = c.candidate_id
            -- We GROUP BY the position and candidate name to get the vote count for each
            GROUP BY c.candidate_id, c.position, c.name
            -- ORDER BY position ASC, vote_count DESC to group positions and put the winner first
            ORDER BY c.position ASC, vote_count DESC
        ";

        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $position = $row['position_name'];
                $candidate_name = $row['candidate_name']; // Now using the correct column name
                $vote_count = $row['vote_count'];

                if (!isset($results[$position])) {
                    // Initialize array for position if not set
                    $results[$position] = [];
                }
                
                // Store candidate name and vote count
                $results[$position][$candidate_name] = $vote_count;
            }
        }
        return $results;
    }

    // --- Main Logic Execution ---
    $is_released = getResultsReleaseStatus($conn);
    $results = [];
    
    if ($is_released) {
        // Only fetch results if they are released
        $results = getLiveResults($conn);
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: #ebe8e8ff; 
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

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .logo-section {
            display: flex;
            align-items: center;
            font-size: 1.5em;
            font-weight: 500;
            color: #ECF0F1;
        }

        .logo-section img {
            height: 40px;
            margin-right: 15px;
            border-radius:5px;
        }

        .navigation {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right:220px;
        }

        .navigation ul {
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .navigation ul li {
            margin: 0 15px;
        }

        .navigation ul li a {
            display: flex;
            align-items: center;
            color: #BDC3C7;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 8px;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .navigation ul li a:hover {
            background-color: #34495E; 
            color: #FFFFFF; 
        }

        .navigation ul li a.active {
            background-color: #8A2BE2; 
            color: #fff;
            font-weight: 500;
            box-shadow: 0 4px 8px rgba(138,43,226,0.3);
        }

        .navigation ul li a.active i {
            color: #fff;
        }

        .navigation ul li a i {
            margin-right: 8px;
            font-size: 1em;
            color: #BDC3C7; 
        }

        .navigation ul li a.active:hover {
            background-color: #8A2BE2; 
            color: #fff;
        }
        
        .breadcrumbs-container {
            width: 100%;
            display: flex;
            justify-content: flex-end; 
            align-items: center;
            margin-top: 10px;
        }

        .breadcrumbs {
            color: #BDC3C7; 
            font-size: 0.9em;
            text-align: right;
        }

        .breadcrumbs i {
            margin: 0 8px;
            color: #7F8C8D; 
        }

        /* Main Content Styling */
        .main-content {
            flex-grow: 1; 
            padding: 40px;
            display: flex;
            justify-content: center;
        }

        .results-container {
            width: 100%;
            max-width: 800px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            padding: 20px;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .results-card {
            background-color: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
        }

        .results-card h4 {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #8A2BE2; 
            padding-bottom: 10px;
        }

        .candidate-result {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .candidate-result:last-child {
            border-bottom: none;
        }

        .candidate-name {
            font-weight: 500;
            font-size: 1.1rem;
            color: #333;
        }

        .candidate-votes {
            font-weight: 700;
            font-size: 1.2rem;
            color: #8A2BE2; 
        }

        .user-profile-menu {
            position: relative;
            display: inline-block;
        }

        .profile-button {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
        }

        .profile-button img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid transparent;
            transition: border-color 0.2s ease-in-out;
        }

        .profile-button:hover img {
            border-color: #8A2BE2; 
        }

        .dropdown-content {
            display: none;
            position: absolute;
            top: 50px;
            right: 0;
            background-color: #ffffff;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.1);
            z-index: 1000;
            border-radius: 8px;
            overflow: hidden;
            opacity: 0;
            transform: translateY(-10px);
            transition: opacity 0.2s ease-in-out, transform 0.2s ease-in-out;
            padding: 5px 0;
        }

        .show {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        .dropdown-content a {
            color: #7F8C8D;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
        }

        .dropdown-content a:hover {
            background-color: #EFEFEF;
            color: #2C3E50;
        }

        .dropdown-user-info {
            padding: 12px 16px;
            border-bottom: 1px solid #EFEFEF;
        }

        .dropdown-user-info p {
            font-weight: 500;
            font-size: 1rem;
            color: #2C3E50;
            margin: 0;
        }

        .dropdown-user-info small {
            font-size: 0.8rem;
            color: #7F8C8D;
        }
        
        .hidden-results-message {
            padding: 40px;
            text-align: center;
            background-color: #fce4e4; /* Light Red/Pink */
            border: 1px solid #ef9a9a; /* Red Border */
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            width: 100%;
        }

        .hidden-results-message h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #c62828; /* Dark Red */
            margin-bottom: 15px;
        }

        .hidden-results-message p {
            font-size: 1.1rem;
            color: #424242;
        }


        /* Responsive Styles */
        @media (max-width: 768px) {
            .header-top {
                flex-direction: column;
                align-items: flex-start;
                margin-bottom: 15px;
            }
            .logo-section {
                margin-bottom: 15px;
            }
            .top-bar {
                padding: 15px 20px;
            }
            .user-nav-container {
                flex-direction: column;
                align-items: flex-start;
                margin-bottom: 15px;
            }
            .user-profile {
                margin-bottom: 15px;
            }
            .navigation ul {
                flex-wrap: wrap;
                justify-content: center;
                margin: 0;
            }
            .navigation ul li {
                margin: 0 10px 10px 10px;
            }
            .main-content {
                padding: 20px;
            }
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 0;
                margin-bottom: 20px;
            }
            .main-header h2 {
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <header class="top-bar">
        
            <div class="header-top">
                <div class="logo-section">
                    <img id="logo" src="/STI VOTING SYSTEM/src/img/logo.png" alt="STI Logo">
                    <span>STI Voting System</span>
                </div>

                <nav class="navigation">
                    <ul>
                        <li><a href="Dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                        <li><a href="BallotPosition.php"><i class="fas fa-vote-yea"></i> Ballot Position</a></li>
                        <li><a href="Result.php" class="active"><i class="fas fa-chart-bar"></i> View Results</a></li>
                    </ul>
                </nav>

                <div class="user-profile-menu">
                    <button class="profile-button" onclick="toggleDropdown()">
                        <?php if ($profile_pic): ?>
                               <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="User Profile">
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
            <div class="results-container">
                <?php if ($is_released): ?>
                    <!-- Content shown only if the Admin has released the results -->
                    <h2 style="font-size: 2rem; font-weight: 700; color: #2C3E50; text-align: center; margin-bottom: 30px;">Official Election Results</h2>
                    
                    <?php if (!empty($results)): ?>
                        <?php foreach ($results as $position => $candidates): ?>
                            <div class="results-card">
                                <h4><?php echo htmlspecialchars($position); ?></h4>
                                <?php foreach ($candidates as $name => $votes): ?>
                                    <div class="candidate-result">
                                        <span class="candidate-name"><?php echo htmlspecialchars($name); ?></span>
                                        <span class="candidate-votes"><?php echo htmlspecialchars($votes); ?> Votes</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Case where results are released but no votes were recorded -->
                        <div class="hidden-results-message" style="background-color: #fff3cd; border-color: #ffeeba;">
                            <h2 style="color: #856404;"><i class="fas fa-info-circle mr-2"></i> No Votes Recorded</h2>
                            <p>The results have been released, but the system shows no votes have been cast yet.</p>
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- Content shown if the Admin has NOT released the results -->
                    <div class="hidden-results-message">
                        <h2><i class="fas fa-lock mr-2"></i> Results Not Available</h2>
                        <p>The election results are currently pending administrative review and have not been officially posted yet. Please check back later!</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>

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
        
    </script>
</body>
</html>
