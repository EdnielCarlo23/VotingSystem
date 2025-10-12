<?php
session_start();

require_once 'database.php'; 

$errorMessage = '';

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: adminDashboard.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $loginIdentifier = trim($_POST['username'] ?? ''); 
    $inputPassword = trim($_POST['password'] ?? ''); 

    if (empty($loginIdentifier) || empty($inputPassword)) {
        $errorMessage = 'Please enter both username/email and password.';
    } 
    elseif (!isset($conn) || $conn->connect_error) {
        $errorMessage = "Could not connect to the database. Please check configuration.";
    }
    else {

        $sql = "SELECT admin_id, password FROM admins WHERE username = ? OR email = ?";
        
        $stmt = $conn->prepare($sql);
        
        $stmt->bind_param("ss", $loginIdentifier, $loginIdentifier); 
        
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();

        if ($result->num_rows === 1) {
            
            $admin = $result->fetch_assoc();
            $storedHash = $admin['password'];

            if (password_verify($inputPassword, $storedHash)) {
        
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_logged_in'] = true;
                
                header("Location: adminDashboard.php");
                exit();
            } else {
                $errorMessage = 'Invalid username/email or password.';
            }
        } else {
            $errorMessage = 'Invalid username/email or password.';
        }
    }
}

// Close connection at the very end
if (isset($conn) && !isset($conn->connect_error)) {
    $conn->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { height: 100vh; display: flex; justify-content: center; align-items: center; background: linear-gradient(135deg, #141e30, #243b55); }
        .login-box { 
            background: rgba(255, 255, 255, 0.1); 
            backdrop-filter: blur(12px); 
            border-radius: 15px; 
            padding: 2.5rem; 
            width: 100%; 
            max-width: 360px; 
            color: white; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.3); 
        }
        h1 { margin-bottom: 1.5rem; font-size: 1.8rem; text-align: center; }
        .error-message {
            color: #ff4d4d; 
            text-align: center;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            font-weight: 600;
        }
        input { 
            width: 100%; padding: 12px; margin: 0.5rem 0 1rem; border: none; 
            border-radius: 8px; background: rgba(255, 255, 255, 0.2); 
            color: white; font-size: 1rem; 
        }
        input::placeholder { color: #ddd; }
        button { 
            width: 100%; padding: 12px; background: #00c6ff; color: #141e30; 
            border: none; border-radius: 8px; font-size: 1.1rem; cursor: pointer; 
            font-weight: 600; transition: 0.3s; 
        }
        button:hover { background: #0072ff; color: white; }

        .register-link {
            display: block; 
            text-align: center; 
            color: #00c6ff; 
            text-decoration: none; 
            font-size: 0.9rem; 
            margin-top: 20px; 
            transition: color 0.3s;
        }
        .register-link:hover {
            color: #0072ff;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>Admin Log in</h1>
        
        <?php if ($errorMessage):?>
        <div class="error-message">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
        <?php endif; ?>

        <form action="adminLogin.php" method="post">
            
            <input type="text" id="username" name="username" placeholder="Enter username or email" 
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
            
            <input type="password" id="password" name="password" placeholder="Enter password" required>
            
            <button type="submit" class="login-btn">Sign in</button>
            <a href="adminRegister.php" class="register-link">Don't have an account yet?</a>
        </form>
    </div>
</body>
</html>