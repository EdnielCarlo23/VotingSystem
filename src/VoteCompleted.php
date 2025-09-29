<?php
session_start();

// Redirect to login if the user isn't authenticated (optional but good practice)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: index.php");
    exit();
}

// 1. Get the success message and clear it from the session so it doesn't show again.
// Default message if something goes wrong, but we expect a successful one.
$message = $_SESSION['success_message'] ?? "Your vote has been counted successfully.";
unset($_SESSION['success_message']); 

// If there was an error message, redirect the user back or show a generic message.
$is_error = false;
if (isset($_SESSION['error_message'])) {
    // If an error exists, the user should probably not be on this page.
    $message = "Vote status confirmed, but an error occurred during submission. Check the database manually.";
    unset($_SESSION['error_message']); 
    $is_error = true;
}

// Add basic HTML structure
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote Confirmed</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        :root {
            --success-green: #2ecc71;
            --light-green: #e9f8f0;
            --primary-blue: #3498db;
            --danger-red: #e74c3c;
            --text-dark: #34495e;
            --bg-light: #f9f9f9;
        }

        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-light); 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            margin: 0; 
            text-rendering: optimizeLegibility;
        }
        
        .container { 
            background-color: white; 
            padding: 50px 30px; 
            border-radius: 16px; 
            box-shadow: 0 15px 30px rgba(0,0,0,0.1); 
            text-align: center; 
            max-width: 450px; 
            width: 90%; 
            border-top: 5px solid var(--success-green);
            transition: transform 0.3s ease;
        }
        .container:hover {
            transform: translateY(-3px);
        }

        /* Icon Styling */
        .icon-box {
            font-size: 3.5rem; 
            color: var(--success-green); 
            margin-bottom: 20px; 
            display: inline-block;
            animation: bounceIn 0.8s ease-out;
        }
        
        /* Typography */
        h1 { 
            color: var(--text-dark); 
            margin-bottom: 10px; 
            font-weight: 700;
            font-size: 2rem;
        }
        p { 
            color: #7f8c8d; 
            margin-bottom: 35px; 
            font-size: 1.1rem;
            line-height: 1.6;
        }

        /* Action Links */
        .actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }
        .action-link { 
            display: inline-flex; 
            align-items: center;
            padding: 12px 25px; 
            background-color: var(--primary-blue); 
            color: white; 
            text-decoration: none; 
            border-radius: 8px; 
            font-weight: 600;
            transition: all 0.3s ease; 
            box-shadow: 0 4px 6px rgba(50, 100, 150, 0.2);
            border: none;
        }
        .action-link i {
            margin-right: 8px;
        }
        .action-link:hover { 
            background-color: #2980b9; 
            box-shadow: 0 6px 10px rgba(50, 100, 150, 0.3);
            transform: translateY(-1px);
        }
        
        /* Specific Styles for Logout Button */
        .logout-link { 
            background-color: var(--danger-red); 
        }
        .logout-link:hover {
            background-color: #c0392b;
        }
        
        /* Keyframe Animation */
        @keyframes bounceIn {
            0% { transform: scale(0.1); opacity: 0; }
            60% { transform: scale(1.1); opacity: 1; }
            100% { transform: scale(1); }
        }

        /* Error state adjustment */
        .error-state {
            border-top-color: var(--danger-red);
        }
        .error-state .icon-box {
            color: var(--danger-red);
        }

    </style>
</head>
<body class="<?php echo $is_error ? 'error-state' : ''; ?>">
    <div class="container">
        
        <div class="icon-box">
            <?php if ($is_error): ?>
                <i class="fas fa-exclamation-circle"></i>
            <?php else: ?>
                <i class="fas fa-check-circle"></i> 
            <?php endif; ?>
        </div> 

        <h1>
            <?php echo $is_error ? 'Submission Alert!' : 'Vote Submitted!'; ?>
        </h1>
        
        <p>
            <?php echo htmlspecialchars($message); ?>
        </p>
        
        <div class="actions">
            <a href="dashboard.php" class="action-link">
                <i class="fas fa-home"></i> Go to Dashboard
            </a>
            <a href="logout.php" class="action-link logout-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</body>
</html>
