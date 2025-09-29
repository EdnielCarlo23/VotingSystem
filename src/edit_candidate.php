<?php

session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

include('database.php'); 
include('header.php'); 

$candidate_id = isset($_GET['id']) ? intval($_GET['id']) : 0; 

if ($candidate_id === 0) {
    $_SESSION['error_message'] = "Invalid candidate ID specified for editing.";
    header('Location: manageCandidates.php');
    exit();
}

$stmt = $conn->prepare("SELECT candidate_id, election_id, name, position, picture_path FROM candidate WHERE candidate_id = ?");

if ($stmt === false) {
    $_SESSION['error_message'] = "Database error preparing statement: " . $conn->error;
    $conn->close();
    header('Location: manageCandidates.php');
    exit();
}

$stmt->bind_param("i", $candidate_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Candidate not found
    $_SESSION['error_message'] = "Candidate not found.";
    $stmt->close();
    $conn->close();
    header('Location: manageCandidates.php');
    exit();
}

$candidate = $result->fetch_assoc();

// Clean up
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Candidate: <?php echo htmlspecialchars($candidate['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f6f9; padding:0; margin:0; box-sizing:border-box; }
        .container { max-width: 600px; margin: 50px auto; padding: 0 30px; }
        .card { background-color: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); padding: 25px; }
        .card-header { font-size: 1.5rem; font-weight: bold; color: #333; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 8px; color: #555; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 1rem; }
        .form-control:focus { border-color: #007bff; outline: none; box-shadow: 0 0 5px rgba(0, 123, 255, 0.2); }
        .current-picture { text-align: center; margin-bottom: 20px; }
        .current-picture img { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 2px solid #ccc; }
        .btn-update { background-color: #28a745; color: white; padding: 12px 25px; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; transition: background-color 0.3s; }
        .btn-update:hover { background-color: #218838; }
        .btn-cancel { background-color: #6c757d; color: white; padding: 12px 25px; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; margin-left: 10px; text-decoration: none; display: inline-block;}
        .alert.error { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; padding: 15px; margin-bottom: 20px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                Edit Candidate
            </div>
            
            <form action="update_candidate.php" method="POST" enctype="multipart/form-data">
                
                <input type="hidden" name="candidate_id" value="<?php echo htmlspecialchars($candidate['candidate_id']); ?>">
                <input type="hidden" name="old_picture_path" value="<?php echo htmlspecialchars($candidate['picture_path']); ?>">

                <div class="form-group">
                    <label for="candidateName">Candidate Name</label>
                    <input type="text" id="candidateName" name="candidateName" class="form-control" required 
                            value="<?php echo htmlspecialchars($candidate['name']); ?>">
                </div>

                <div class="form-group">
                    <label for="candidate-position">Candidate Position</label>
                    <select id="candidate-position" name="candidate-position" class="form-control" required>
                        <option value="President" <?php if ($candidate['position'] == 'President') echo 'selected'; ?>>President</option>
                        <option value="Vice President" <?php if ($candidate['position'] == 'Vice President') echo 'selected'; ?>>Vice President</option>
                        <option value="Secretary" <?php if ($candidate['position'] == 'Secretary') echo 'selected'; ?>>Secretary</option>
                        <option value="Treasurer" <?php if ($candidate['position'] == 'Treasurer') echo 'selected'; ?>>Treasurer</option>
                        </select>
                </div>
                
                <div class="form-group current-picture">
                    <label>Current Picture</label>
                    <img src="<?php echo htmlspecialchars($candidate['picture_path']); ?>" alt="Current Candidate Picture">
                    <p style="font-size: 0.8rem; color: #888; margin-top: 5px;">Upload a new image below to replace it.</p>
                </div>

                <div class="form-group">
                    <label for="candidatePicture">Upload New Picture (Optional)</label>
                    <input type="file" id="candidatePicture" name="candidatePicture" class="form-control" accept="image/*">
                </div>
                
                <button type="submit" class="btn-update">Update Candidate</button>
                <a href="manageCandidates.php" class="btn-cancel">Cancel</a>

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