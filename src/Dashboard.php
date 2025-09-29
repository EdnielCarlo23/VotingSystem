<?php
require_once 'database.php';
session_start();

$web_upload_path = '/dev/src/img/'; 

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: index.php");
    exit();
} else {
    $username = $_SESSION['username'];
    $user_id = $_SESSION['user_id'] ?? null;

    $sql = "SELECT firstname, lastname, profile_pic FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username); 
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $firstname = $user['firstname'];
        $lastname = $user['lastname'];
        $profile_pic_filename = $user['profile_pic'];
        
        $profile_pic = !empty($profile_pic_filename) ? $web_upload_path . htmlspecialchars($profile_pic_filename) : null;
        $status = "Online";
        $fullname = $firstname . " " . $lastname;
    } else {
        $fullname = "Guest";
        session_destroy();
        header("Location: index.php");
        exit();
    }
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
       * { margin: 0; padding: 0; box-sizing: border-box; }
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
        .logo-section { display: flex; align-items: center; font-size: 1.5em; font-weight: 500; color: #ECF0F1; }
        .logo-section img { height: 40px; margin-right: 15px; border-radius:5px; }
        .navigation { display: flex; justify-content: center; align-items: center; margin-right:220px; }
        .navigation ul { list-style: none; display: flex; align-items: center; justify-content: center; }
        .navigation ul li { margin: 0 15px; }
        .navigation ul li a {
            display: flex;
            align-items: center;
            color: #BDC3C7; 
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 8px;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .navigation ul li a:hover { background-color: #34495E; color: #FFFFFF; }
        .navigation ul li a.active { background-color: #8A2BE2; color: #fff; font-weight: 500; box-shadow: 0 4px 8px rgba(138,43,226,0.3); }
        .navigation ul li a i { margin-right: 8px; font-size: 1em; color: #BDC3C7; }
        .main-content { flex-grow: 1; padding: 40px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
        .welcome-card { background-color: #ffffff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); max-width: 500px; width: 100%; }
        .welcome-card h3 { font-size: 1.8em; font-weight: 500; color: #333; margin-bottom: 15px; }
        .welcome-card p { font-size: 1em; color: #666; margin-bottom: 25px; }
        .go-to-ballot-btn {
            display: inline-block;
            padding: 15px 40px;
            background-color: #8A2BE2; 
            color:white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .go-to-ballot-btn:hover { background-color: #FEE100; color: #000080; transform: translateY(-2px); box-shadow: 0 6px 12px rgba(106, 130, 251, 0.3); }
        .go-to-ballot-btn i { margin-right: 10px; }
        .user-profile-menu { position: relative; display: inline-block; }
        .profile-button { background: none; border: none; padding: 0; cursor: pointer; }
        .profile-button img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid transparent; transition: border-color 0.2s ease-in-out; }
        .profile-button:hover img { border-color: #3b82f6; }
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
        .show { display: block; opacity: 1; transform: translateY(0); }
        .dropdown-content a { color: #4b5563; padding: 12px 16px; text-decoration: none; display: block; transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out; }
        .dropdown-content a:hover { background-color: #f3f4f6; color: #1f2937; }
        .dropdown-user-info { padding: 12px 16px; border-bottom: 1px solid #e5e7eb; }
        .dropdown-user-info p { font-weight: 500; font-size: 1rem; color: #1f2937; margin: 0; }
        .dropdown-user-info small { font-size: 0.8rem; color: #6b7280; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <header class="top-bar">
            <div class="header-top">
                <div class="logo-section">
                    <img id="logo" src="/dev/src/img/logo.png" alt="STI Logo">
                    <span>STI Voting System</span>
                </div>

                <nav class="navigation">
                    <ul>
                        <li><a href="Dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                        <li><a href="BallotPosition.php"><i class="fas fa-vote-yea"></i> Ballot Position</a></li>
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
                            <p><?php echo $fullname; ?></p>
                            <small><?php echo $status; ?></small>
                        </div>
                        <a href="Settings.php"><i class="fas fa-cog" style="margin-right:17px;"></i>Settings</a>
                        <a href="logout.php"><i class="fas fa-sign-out-alt" style="margin-right:13px;"></i> Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="main-content">
            <div class="welcome-card">
                <h3>Welcome, <?php echo htmlspecialchars($firstname); ?>!</h3>
                <p style="color: #28A745; font-weight: 700;"><i class="fas fa-check-circle"></i> Welcome to the election system!</p>
                <p>You can proceed to cast your vote anytime.</p>
                <a href="BallotPosition.php" class="go-to-ballot-btn">
                    <i class="fas fa-vote-yea"></i> Go to Ballot
                </a>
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
