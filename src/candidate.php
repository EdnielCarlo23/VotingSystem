<?php 
require_once 'database.php';
session_start(); 
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $election_id = $_POST['election_id'] ?? null;
    $name = $_POST['name'] ?? null;
    $position = $_POST['position'] ?? null;
    
    // Simple validation (you should add more robust checks)
    if (empty($election_id) || empty($name) || empty($position) || !isset($_FILES['candidate_picture'])) {
        $error_message = "All fields and the picture are required.";
    } else {
        
        $target_dir = "uploads/candidates/";
        
        // Ensure the directory exists
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_name = basename($_FILES["candidate_picture"]["name"]);
        $imageFileType = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $new_file_name = uniqid('candidate_', true) . "." . $imageFileType;
        $target_file = $target_dir . $new_file_name;
        $uploadOk = 1;

        if ($_FILES["candidate_picture"]["size"] > 5000000) {
            $error_message = "Sorry, your file is too large (max 5MB).";
            $uploadOk = 0;
        }

        if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg") {
            $error_message = "Sorry, only JPG, JPEG, & PNG files are allowed.";
            $uploadOk = 0;
        }
        
        if ($uploadOk == 1) {
            if (move_uploaded_file($_FILES["candidate_picture"]["tmp_name"], $target_file)) {
                $picture_path = $target_file; 
               
                $safe_election_id = intval($election_id); 
                $safe_name = $conn->real_escape_string($name);
                $safe_position = $conn->real_escape_string($position);
                $safe_picture_path = $conn->real_escape_string($picture_path);
                
                $sql = "INSERT INTO candidate (election_id, name, position, picture_path) 
                        VALUES ('$safe_election_id', '$safe_name', '$safe_position', '$safe_picture_path')";
                
                if ($conn->query($sql) === TRUE) {
                    $success_message = "✅ New candidate **" . htmlspecialchars($name) . "** created successfully!";
                    
                    $_POST = array(); 
                } else {
                    $error_message = "Error inserting record: " . $conn->error;
                }
                
            } else {
                $error_message = "Sorry, there was an error uploading your file.";
            }
        }
    }
}
include('header.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Candidate - STI Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Base styles from dashboard for consistency */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f9; /* Light gray background from dashboard */
            margin: 0;
            padding: 0;
        }
        
        /* Main Content Area */
        .container {
            padding: 40px 20px;
        }
        
        /* Message Alert Styling */
        .alert {
            max-width: 600px;
            margin: 10px auto 20px auto;
            padding: 15px;
            border-radius: 6px;
            font-weight: 600;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Card container for the form (using the dashboard's .card style) */
        .form-card {
            max-width: 600px; 
            margin: 0 auto; 
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.08); /* Consistent shadow */
        }
        
        /* Form Heading - Matching the overall dashboard's professional look */
        .content-heading {
            color: #1a2a40; /* Darker text for titles */
            font-size: 1.8rem;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee; /* Separator line */
            text-align: left;
        }

        /* Form Groups and Labels */
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #495057;
        }

        /* Inputs, Selects, and Files */
        input[type="text"],
        input[type="number"],
        input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 1em;
            transition: border-color 0.2s;
        }
        
        /* Focus state using the dashboard's blue color */
        input:focus {
            border-color: #3498db; 
            outline: none;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.5); 
        }

        /* File input specific styling */
        input[type="file"] {
             padding-top: 8px;
             padding-bottom: 8px;
        }
        
        .form-text-muted {
            font-size: 0.85rem;
            color: #888;
            margin-top: 5px;
            display: block;
        }

        /* Action Buttons */
        .form-actions {
            padding-top: 15px;
            text-align: right;
        }
        
        .button {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: background-color 0.2s;
        }
        
        /* Primary Button color (Using the card-green color from your dashboard) */
        .button.primary {
            background-color: #2ecc71; /* Green */
            color: white;
        }
        .button.primary:hover {
            background-color: #27ae60;
        }
        
        /* Responsive adjustments */
        @media (max-width: 650px) {
            .container {
                padding: 20px 10px;
            }
            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <?php 
        // Display success or error message
        if (isset($success_message)) {
            echo '<div class="alert alert-success">' . $success_message . '</div>';
        }
        if (isset($error_message)) {
            echo '<div class="alert alert-error">❌ ' . $error_message . '</div>';
        }
        ?>

        <div class="form-card">
            
            <h2 class="content-heading"><i class="fas fa-user-plus"></i> Add New Candidate</h2>

            <form action="candidate.php" method="POST" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label for="election_id">Election ID:</label>
                    <input type="number" id="election_id" name="election_id" required min="1" placeholder="Enter ID of the active election" value="<?php echo htmlspecialchars($election_id ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="name">Candidate Full Name:</label>
                    <input type="text" id="name" name="name" required placeholder="Full Name (e.g., Juan Dela Cruz)" value="<?php echo htmlspecialchars($name ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="position">Position:</label>
                    <input type="text" id="position" name="position" required placeholder="e.g., President, Treasurer" value="<?php echo htmlspecialchars($position ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="picture_path">Candidate Picture:</label>
                    <input type="file" id="picture_path" name="candidate_picture" accept="image/*" required>
                    <small class="form-text-muted">Required: Upload a clear image (JPG/PNG).</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="button primary">Create Candidate</button>
                </div>
            </form>
        </div>

    </div>
</body>
</html>

<?php
if (isset($conn)) {
    $conn->close();
}
?>