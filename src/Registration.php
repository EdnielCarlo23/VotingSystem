<?php
require_once 'database.php';

// checks if the form action is set to POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Declare variables.
    $firstname = $_POST['first_name'];
    $lastname = $_POST['last_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $gender = $_POST['gender'];
    
    // check if fields or forms are empty and return a warning message to user.
    if (empty($firstname) || empty($lastname) || empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($gender)) {
        $warning = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $warning = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $warning = "Passwords do not match.";
    } else {

        // declaring hashesd pass variable for extra layer of security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // inserting values into users table 
        $sql = "INSERT INTO users (firstname, lastname, username, email, password, gender) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        $stmt->bind_param("ssssss", $firstname, $lastname, $username, $email, $hashed_password, $gender);

        try {

            // checks if the query is successful
            if ($stmt->execute()) {
                header("Location: index.php");
                exit();
            } else {
                $warning = "Error: " . $stmt->error;
            }
        } catch (Exception $e) {
            $warning = "Error: " . $e->getMessage();
        }

        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Page</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #041d67ff;
            padding: 20px;
            box-sizing: border-box;
            position: relative; 
        }
        
        .registration-container {
            background-color: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 800px;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .registration-header {
            font-size: 2.2em;
            font-weight: 600;
            color: #1A237E;
            margin-bottom: 20px;
            text-align: center;
        }

        .form-content {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }
        
        @media (min-width: 768px) {
            .form-content {
                grid-template-columns: 1fr 1fr;
            }
        }

        .input-group {
            position: relative;
            margin-bottom: 0;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
            font-size: 0.95em;
        }

        .input-group input,
        .input-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            color: #333;
            box-sizing: border-box;
            transition: border-color 0.3s ease;
        }

        .input-group input:focus,
        .input-group select:focus {
            border-color: #2B5EA8;
            outline: none;
            box-shadow: 0 0 0 3px rgba(43, 94, 168, 0.2);
        }

        .input-group select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12"><path fill="%232B5EA8" d="M6 9l-4-4h8z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 10px;
        }

        button.create-account-btn {
            width: 100%;
            padding: 15px;
            background-color: #1A237E;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
            margin-top: 23px;
        }

        button.create-account-btn:hover {
            background-color: #0D47A1;
            transform: translateY(-2px);
        }

        .login-link {
            text-decoration: none;
            color: #2B5EA8;
            font-weight: 600;
            text-align: center;
            margin-top: 25px;
            display: block;
            transition: color 0.3s ease;
        }

        .login-link:hover {
            color: #1A237E;
        }

        .toast {
            visibility: hidden;
            min-width: 250px;
            background-color: #d9534f;
            color: #fff;
            text-align: center;
            border-radius: 8px;
            padding: 16px;
            position: fixed;
            z-index: 1;
            top: 30px;
            left: 50%;
            transform: translateX(-50%);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: visibility 0s, opacity 0.5s linear;
            opacity: 0;
        }

        .toast.show {
            visibility: visible;
            opacity: 1;
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <div class="registration-header">Create an Account</div>

        <form action="Registration.php" method="post">
            <div class="form-content">
                <div class="input-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" placeholder="" required>
                </div>
                <div class="input-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" placeholder="" required>
                </div>
                <div class="input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="" required>
                </div>
                <div class="input-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="" required>
                </div>
                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="input-group">
                    <label for="confirm-password">Confirm Password</label>
                    <input type="password" id="confirm-password" name="confirm_password" required>
                </div>
                <div class="input-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" required>
                        <option value="" disabled selected>Select your gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                        <option value="prefer_not_say">Prefer not to say</option>
                    </select>
                </div>
                <button type="submit" class="create-account-btn">Create Account</button>
            </div>
            <a href="index.php" class="login-link">Already have an account?</a>
        </form>
    </div>
    <div id="toast"></div>
    
    <script>
    
    // displays error
    <?php if (isset($warning)): ?>
        function showToast(message) {
            var toast = document.getElementById("toast");
            toast.className = "toast show";
            toast.innerHTML = message;
            setTimeout(function(){ toast.className = toast.className.replace("show", ""); }, 3000);
        }
        window.onload = function() {
            showToast("<?php echo htmlspecialchars($warning); ?>");
        };
    <?php endif; ?>

    </script>
</body>
</html>
