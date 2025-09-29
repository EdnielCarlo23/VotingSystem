<?php
    require_once 'database.php';
    session_start();
    
    $server_upload_dir = 'C:/xampp/htdocs/dev/src/img/'; 
    
    $web_upload_path = '/dev/src/img/'; 

    $error_message = '';
    $success_message = '';

    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        $status = "Offline";
        header("Location: login.php");
        exit();
    } else {
        $username = $_SESSION['username'];

        function fetchUserData($conn, $username) {
            $sql = "SELECT firstname, lastname, profile_pic FROM users WHERE username = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username); 
            $stmt->execute();
            $result = $stmt->get_result();
            return $result->num_rows === 1 ? $result->fetch_assoc() : null;
        }

        $user_data = fetchUserData($conn, $username);

        if ($user_data) {
            $firstname = $user_data['firstname'];
            $lastname = $user_data['lastname'];
            
            $profile_pic_filename = $user_data['profile_pic'];
            $profile_pic = !empty($profile_pic_filename) ? $web_upload_path . htmlspecialchars($profile_pic_filename) : null; 
            $status = "Online";
            $fullname = $firstname . " " . $lastname;
        } else {
            $fullname = "Guest";
            $status = "Offline";
            session_destroy();
            header("Location: login.php");
            exit();
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_firstname = trim($_POST['firstname'] ?? $firstname);
    $new_lastname  = trim($_POST['lastname'] ?? $lastname);

    $update_query   = "UPDATE users SET ";
    $update_values  = [];
    $update_types   = '';
    $error_message  = '';
    $success_message = '';

    // Check if first name changed
    if ($new_firstname !== $firstname) {
        $update_query .= "firstname = ?, ";
        $update_values[] = $new_firstname;
        $update_types   .= 's';
    }

    // Check if last name changed
    if ($new_lastname !== $lastname) {
        $update_query .= "lastname = ?, ";
        $update_values[] = $new_lastname;
        $update_types   .= 's';
    }

    // Profile picture handling
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {

        $file = $_FILES['profile_pic'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];

        if (!in_array($ext, $allowed)) {
            $error_message = "❌ Only JPG, JPEG, PNG, and GIF are allowed."; // need to ask about this
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error_message = "❌ File too large (max 5MB).";
        } else {
            $new_file = uniqid('profile_', true) . "." . $ext;
            $destination = $server_upload_dir . $new_file;

            if (!is_dir($server_upload_dir)) mkdir($server_upload_dir, 0777, true);

            if (move_uploaded_file($file['tmp_name'], $destination)) {
    
                if (!empty($user_data['profile_pic'])) {
                    $old_file = $server_upload_dir . $user_data['profile_pic'];
                    if (file_exists($old_file)) unlink($old_file);
                }
                $update_query .= "profile_pic = ?, ";
                $update_values[] = $new_file;
                $update_types   .= 's';
            } else {
                $error_message = "❌ Could not save uploaded file.";
            }
        }
    }

    if (empty($error_message) && !empty($update_values)) {
        
        $update_query = rtrim($update_query, ", ") . " WHERE username = ?";
        $update_values[] = $username;
        $update_types   .= 's';

        $stmt = $conn->prepare($update_query);
        $stmt->bind_param($update_types, ...$update_values);

        if ($stmt->execute()) {
            $success_message = "✅ Profile updated successfully!";
        } else {
            $error_message = "❌ Database update failed: " . $conn->error;
        }
        $stmt->close();
    }


    if (!empty($success_message)) {
        $updated_user_data = fetchUserData($conn, $username);
        if ($updated_user_data) {
            $firstname = $updated_user_data['firstname'];
            $lastname  = $updated_user_data['lastname'];
            $profile_pic_filename = $updated_user_data['profile_pic'];
            $profile_pic = !empty($profile_pic_filename) ? $web_upload_path . htmlspecialchars($profile_pic_filename) : null;
            $fullname = $firstname . " " . $lastname;
        }
    }
}

    
    $currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings</title>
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
            background-color: #F4F6F9;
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
            margin-bottom: 20px;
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
        }

        .navigation {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right:210px;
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
            display: grid;
            place-items: center;
        }

        .settings-container {
            width: 100%;
            max-width: 600px;
            padding: 30px;
            background-color: #FFFFFF;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .settings-container h4 {
            font-size: 1.5rem;
            color: #2C3E50;
            margin-bottom: 25px;
            border-bottom: 2px solid #8A2BE2;
            padding-bottom: 10px;
        }
        
        .profile-picture-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .profile-picture-section img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #8A2BE2;
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }

        .form-group input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s ease;
        }

        .form-group input[type="text"]:focus {
            outline: none;
            border-color: #8A2BE2;
        }
        
        /* Style for the hidden file input */
        .form-group input[type="file"] {
            display: none;
        }

        /* Custom style for the file upload button */
        .custom-file-upload {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 8px;
            background-color: #3498DB; /* Blue color for the button */
            color: #fff;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .custom-file-upload:hover {
            background-color: #2980B9;
            transform: translateY(-2px);
        }
        
        .custom-file-upload i {
            margin-right: 8px;
        }

        .btn-update {
            display: inline-block;
            padding: 15px 40px;
            background-color: #8A2BE2;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
            box-shadow: 0 6px 12px rgba(138,43,226,0.3);
        }

        .btn-update:hover {
            background-color: #6A1EAE;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(138,43,226,0.3);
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
            background-color: #FFFFFF;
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

        /* New styles for notifications */
        .notification-success {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid #c3e6cb;
        }
        .notification-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid #f5c6cb;
        }


        /* Responsive Styles */
        @media (max-width: 768px) {
            .top-bar {
                padding: 15px 20px;
            }
            .header-top {
                flex-direction: column;
                align-items: flex-start;
                margin-bottom: 15px;
            }
            .logo-section {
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
            .breadcrumbs-container {
                justify-content: flex-start;
                margin-top: 10px;
            }
            .settings-container {
                padding: 20px;
            }
        }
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
                        <li><a href="Dashboard.php" class="<?php echo ($currentPage == 'Dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-home"></i> Dashboard</a></li>
                        <li><a href="BallotPosition.php" class="<?php echo ($currentPage == 'BallotPosition.php') ? 'active' : ''; ?>"><i class="fas fa-vote-yea"></i> Ballot Position</a></li>
                        <li><a href="Result.php" class="<?php echo ($currentPage == 'Result.php') ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> View Results</a></li>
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
            
            <div class="breadcrumbs-container">
                <div class="breadcrumbs">
                    <span>Dashboard</span><i class="fas fa-angle-right"></i> <span> Settings</span>
                </div>
            </div>
        </header>

        <main class="main-content">
            <div class="settings-container">
                <h4>Profile Settings</h4>
                
                <?php if (!empty($error_message)): ?>
                    <div class="notification-error"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>

                <?php if (!empty($success_message)): ?>
                    <div class="notification-success"><?php echo htmlspecialchars($success_message); ?></div>
                <?php endif; ?>

                <form action="Settings.php" method="POST" enctype="multipart/form-data">
                    <div class="profile-picture-section">
                        <?php if ($profile_pic): ?>
                             <img src="<?php echo $profile_pic; ?>" alt="User Profile Picture">
                        <?php else: ?>
                            <img src="https://placehold.co/120x120/8A2BE2/ffffff?text=<?php echo substr($firstname, 0, 1); ?>" alt="User Profile Picture">
                        <?php endif; ?>
                        
                        <div class="form-group" style="width: 100%;">
                            <input type="file" id="profile_pic" name="profile_pic" accept="image/*">
                            <label for="profile_pic" class="custom-file-upload" style="color:white;">
                                <i class="fas fa-camera"></i> Upload Image
                            </label>
                            <small style="display:block; margin-top:5px; color:#777;">Max file size: 5MB (JPG, PNG, GIF)</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="firstname">First Name</label>
                        <input type="text" id="firstname" name="firstname" value="<?php echo htmlspecialchars($firstname); ?>">
                    </div>
                    <div class="form-group">
                        <label for="lastname">Last Name</label>
                        <input type="text" id="lastname" name="lastname" value="<?php echo htmlspecialchars($lastname); ?>">
                    </div>
                    <button type="submit" class="btn-update"><i class="fas fa-save"></i> Save Changes</button>
                </form>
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