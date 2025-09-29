<?php 
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

include('header.php');
include('database.php'); 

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
}

$candidates_exist = false;
$query = "SELECT candidate_id, name, position, picture_path FROM candidate ORDER BY position, name";

$result = $conn->query($query);

if ($result) {
    if ($result->num_rows > 0) {
        $candidates_exist = true;
    }
} else {
    die("Query failed: " . $conn->error); 
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Candidates</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
        body {
            margin: 0;
            padding:0;
            box-sizing:border-box;
            font-family: 'Poppins', sans-serif;
            background-color: #f4f6f9;
        }
        .container {
            max-width: 65%; 
            margin: 0 auto; 
            padding: 0 30px;
        }
        .card {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            padding: 25px;
            margin-bottom: 20px;
            margin-top: 50px; 
        }
        .card-header {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            display: flex; 
            justify-content: space-between; 
            align-items: center;
        }

        /* --- Table Scroll Styles --- */
        .candidates-scroll-container {
            max-height: 400px; 
            overflow-y: auto;  
            padding-right: 5px; 
            margin-bottom: 15px; 
        }
        
        .candidates-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            margin-top: 5px; 
            font-size: 0.95rem;
        }
        .candidates-table th, .candidates-table td {
            padding: 12px;
            vertical-align: middle;
        }
        .candidates-table thead tr {
            background-color: #f7f7f7;
        }
        .candidates-table th {
            position: sticky; 
            top: 0; 
            background-color: #f7f7f7; 
            z-index: 10;
            border-bottom: 2px solid #ddd;
            font-weight: bold;
            color: #333;
        }
        .candidates-table td {
            border-bottom: 1px solid #eee;
        }
        .candidate-thumb {
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            object-fit: cover; 
            border: 1px solid #ccc;
        }
        .btn-action {
            font-size: 0.8rem;
            cursor: pointer;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
            color: white;
            transition: background-color 0.3s;
            display: inline-block;
        }
        .btn-purple {
            background-color: #9c27b0; 
        }
        .btn-purple:hover {
            background-color: #7b1fa2;
        }
        .btn-danger {
            background-color: #dc3545; 
            margin-left: 5px;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .alert-info {
            padding: 20px;
            background-color: #f0f8ff;
            border: 1px solid #cce5ff;
            color: #004085;
            border-radius: 5px;
            text-align: center;
            font-weight: 500;
        }

        /* --- Message Styles --- */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
            text-align: center;
        }
        .alert.success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        .alert.error {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        .modal-overlay {
            display: none; 
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6); 
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fefefe;
            padding: 20px;
            border: 1px solid #888;
            max-width: 400px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            text-align: center;
        }
        .modal-content h3 {
            color: #dc3545;
            margin-bottom: 15px;
        }
        .modal-content p {
            margin-bottom: 25px;
        }
        .modal-content button, .modal-content a {
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            margin: 0 5px;
            transition: background-color 0.3s;
            text-decoration: none; 
            display: inline-block;
        }
        .modal-content .btn-cancel {
            background-color: #6c757d;
            color: white;
            border: none;
        }
        .modal-content .btn-cancel:hover {
            background-color: #5a6268;
        }
        .modal-content .btn-delete-confirm {
            background-color: #dc3545;
            color: white;
            border: none;
        }
        .modal-content .btn-delete-confirm:hover {
            background-color: #c82333;
        }
</style>
</head>
<body>

    <?php if ($message): ?>
    <div class="alert <?php echo $message_type; ?>" style="max-width: 65%; margin: 20px auto;">
        <i class="fas fa-<?php echo ($message_type === 'success' ? 'check-circle' : 'exclamation-triangle'); ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>
    <div class="container">
        
        <div class="card">
            <div class="card-header">
                Manage Candidates
            </div>
            
            <?php if ($candidates_exist): ?>
            
            <div class="candidates-scroll-container"> 
                
                <div class="table-responsive">
                    <table class="candidates-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Picture</th>
                                <th>Candidate Name</th>
                                <th>Position</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                            
                            <?php 
                            $count = 1;
                            while ($candidate = $result->fetch_assoc()): 
                            ?>
                            <tr>

                                <td>
                                    <?php echo $count; ?>
                                </td>

                                <td>
                                    <img src="<?php echo htmlspecialchars($candidate['picture_path']); ?>" alt="<?php echo htmlspecialchars($candidate['name']); ?>" class="candidate-thumb">
                                </td>
                                
                                <td>
                                    <?php echo htmlspecialchars($candidate['name']); ?>
                                </td>

                                <td style="font-weight: bold; color: #333;">
                                    <?php echo htmlspecialchars($candidate['position']); ?></td>
                                <td>
                                    <a href="edit_candidate.php?id=<?php echo $candidate['candidate_id']; ?>" class="btn-action btn-purple">
                                        Edit
                                    </a>

                                    <button onclick="openDeleteModal(<?php echo $candidate['candidate_id']; ?>, '<?php echo addslashes($candidate['name']); ?>')" class="btn-action btn-danger">
                                        Delete
                                    </button>

                                </td>

                            </tr>

                            <?php 
                            $count++;
                            endwhile; 
                            ?>
                            
                        </tbody>
                    </table>
                </div>
            
            </div>
            <?php else: ?>
            
            <div class="alert-info">
                <i class="fas fa-info-circle"></i> **No candidates have been created yet.** The table will appear here once candidates are added.
            </div>
            
            <?php endif; ?>
            
        </div> 
    
    </div>

    <div id="deleteModal" class="modal-overlay">
        <div class="modal-content">
            <h3><i class="fas fa-trash-alt"></i> Confirm Deletion</h3>
            <p>Are you sure you want to delete candidate **<span id="candidateNameSpan"></span>**?</p>
            <p style="color: #dc3545; font-weight: bold;">This action cannot be undone and will delete the associated picture file.</p>
            <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            <a id="deleteConfirmLink" class="btn-delete-confirm" href="#">Delete</a>
        </div>
    </div>

    <script>
        let currentCandidateId = null; 
        let currentCandidateName = '';

        function openDeleteModal(candidateId, candidateName) {
            currentCandidateId = candidateId;
            currentCandidateName = candidateName;
            
            // 1. Update the modal text
            document.getElementById('candidateNameSpan').textContent = currentCandidateName;
            
            // 2. Set the 'Delete' button's URL to point to delete_candidate.php
            const deleteLink = document.getElementById('deleteConfirmLink');
            deleteLink.href = `delete_candidate.php?id=${currentCandidateId}`;
            
            // 3. Display the modal
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>