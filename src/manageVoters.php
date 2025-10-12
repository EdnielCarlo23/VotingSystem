<?php 
session_start();

// 1. SECURITY CHECK
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: adminLogin.php');
    exit();
}

include('database.php');
include('header.php');
$message = '';
$message_type = '';
$voters_exist = false; 

// Check for any action parameter
if (isset($_GET['action'])) {
    
    // Handle Global Vote Reset
    if ($_GET['action'] === 'reset_votes' && isset($_GET['confirm']) && $_GET['confirm'] === 'true') {
        
        $update_sql = "UPDATE users SET voted_status = 0";

        if ($conn->query($update_sql)) {
            $_SESSION['success_message'] = "All voters' status successfully reset.";
        } else {
            $_SESSION['error_message'] = "Error resetting votes: " . $conn->error;
        }
        
        header('Location: manageVoters.php');
        exit();
    }

    // Handle Individual Voter Deletion
    if ($_GET['action'] === 'delete_voter' && isset($_GET['id']) && is_numeric($_GET['id'])) {
        $voter_id = (int) $_GET['id'];
        
        // Use a prepared statement for secure deletion
        $delete_sql = "DELETE FROM users WHERE user_ID = ?";
        
        // checks if the query is successful
        if ($stmt = $conn->prepare($delete_sql)) {

            $stmt->bind_param("i", $voter_id);
            
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Voter ID: $voter_id deleted successfully.";
            } else {
                $_SESSION['error_message'] = "Error deleting voter: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $_SESSION['error_message'] = "Database error preparing deletion.";
        }
        
        header('Location: manageVoters.php');
        exit();
    }
}
// --- END ACTION HANDLING ---


// SESSION MESSAGE HANDLING
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $message_type = 'success';
    unset($_SESSION['success_message']);
} elseif (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $message_type = 'error';
    unset($_SESSION['error_message']);
}

// DATA FETCHING
$sql = "SELECT user_ID, firstname, lastname, voted_status FROM users ORDER BY lastname, firstname ASC";
$result = $conn->query($sql);

if($result && $result->num_rows > 0) {
    $voters_exist = true; 
} else {
    $voters_exist = false; 
}
 
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Voters</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
        body { margin: 0; padding:0; box-sizing:border-box; font-family: sans-serif; background-color: #f4f6f9; }
        .container { max-width: 75%; margin: 0 auto; padding: 0 30px; }
        .card { background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05); padding: 25px; margin-bottom: 20px; margin-top: 50px; }
        .card-header { font-size: 1.5rem; font-weight: bold; color: #333; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .voters-scroll-container { max-height: 400px; overflow-y: auto; padding-right: 5px; margin-bottom: 15px; }
        .voters-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.95rem; }
        .voters-table th, .voters-table td { padding: 12px; vertical-align: middle; border-bottom: 1px solid #eee; }
        .voters-table th { position: sticky; top: 0; background-color: #f7f7f7; z-index: 10; border-bottom: 2px solid #ddd; font-weight: bold; color: #333; }
        .btn-action { font-size: 0.8rem; border: none; padding: 5px 10px; border-radius: 4px; text-decoration: none; color: white; display: inline-block; cursor: pointer; }
        .btn-danger { background-color: #dc3545; }
        .btn-reset-votes { background-color: #ff9800; color: white; padding: 10px 15px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 4px; text-align: center; }
        .alert.success { color: #155724; background-color: #d4edda; }
        .alert.error { color: #721c24; background-color: #f8d7da; }
        .modal-overlay { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); justify-content: center; align-items: center; }
        .modal-content { background-color: #fff; padding: 20px; border-radius: 8px; max-width: 400px; text-align: center; }
        .modal-content h3 { color: #dc3545; margin-bottom: 15px; }
        .modal-content p { margin-bottom: 25px; }
        .modal-content a, .modal-content button { padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 1rem; margin: 0 5px; transition: background-color 0.3s; text-decoration: none; display: inline-block; }
        .modal-content .btn-cancel { background-color: #6c757d; color: white; border: none; }
        .modal-content .btn-delete-confirm { background-color: #dc3545; color: white; border: none; }
        .status-pill { padding: 5px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; }
        .status-voted { background-color: #e6ffed; color: #00873c; }
        .status-pending { background-color: #fff3cd; color: #856404; }
</style>
</head>
<body>

    <?php if ($message): ?>
    <div class="alert <?php echo $message_type; ?>" style="max-width: 75%; margin: 20px auto;">
        <i class="fas fa-<?php echo ($message_type === 'success' ? 'check-circle' : 'exclamation-triangle'); ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>
    <div class="container">
        
        <div class="card">
            <div class="card-header">
                Manage Voters
                <button onclick="openResetModal()" class="btn-reset-votes">
                    <i class="fas fa-sync-alt"></i> Reset All Votes
                </button>
            </div>
            
            <?php if ($voters_exist): ?>
            <div class="voters-scroll-container"> 
                <div class="table-responsive">
                    <table class="voters-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Voter ID</th>
                                <th>FirstName</th>
                                <th>Lastname</th>
                                <th>Voted Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $count = 1;
                            while ($voter = $result->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?php echo $count; ?></td>
                                <td><?php echo htmlspecialchars($voter['user_ID']); ?></td>
                                <td><?php echo htmlspecialchars($voter['firstname']); ?></td>
                                <td><?php echo htmlspecialchars($voter['lastname']); ?></td>
                                
                                <td>
                                    <?php if ($voter['voted_status'] == 1): ?>
                                        <span class="status-pill status-voted"><i class="fas fa-check-circle"></i> Voted</span>
                                    <?php else: ?>
                                        <span class="status-pill status-pending"><i class="fas fa-clock"></i> Pending</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <button onclick="openDeleteModal(
                                        <?php echo htmlspecialchars($voter['user_ID']); ?>, 
                                        '<?php echo addslashes(htmlspecialchars($voter['firstname'] . ' ' . $voter['lastname'])); ?>'
                                    )" class="btn-action btn-danger">
                                        <i class="fas fa-trash-alt"></i> Delete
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
            <div class="alert-info" style="text-align:center;">
                <i class="fas fa-info-circle"></i> No voters registered.
            </div>
            <?php endif; ?>
        </div> 
    </div>

    <div id="deleteModal" class="modal-overlay">
        <div class="modal-content">
            <h3><i class="fas fa-trash-alt"></i> Confirm Deletion</h3>
            <p>Delete voter **<span id="voterNameSpan"></span>**?</p>
            <p style="color: #dc3545; font-weight: bold;">Cannot be undone.</p>
            <button class="btn-action btn-cancel" onclick="closeModal('deleteModal')">Cancel</button>
            <a id="deleteConfirmLink" class="btn-action btn-danger" href="#">Delete</a>
        </div>
    </div>
    
    <div id="resetModal" class="modal-overlay">
        <div class="modal-content">
            <h3><i class="fas fa-exclamation-triangle"></i> WARNING: Reset Votes</h3>
            <p>**Reset the voting status for ALL voters?**</p>
            <p style="color: #dc3545; font-weight: bold;">This sets `voted_status` to 0 for everyone.</p>
            <button class="btn-action btn-cancel" onclick="closeModal('resetModal')">Cancel</button>
            <a id="resetConfirmLink" class="btn-action btn-reset-votes" style="background-color: #ff9800;" href="manageVoters.php?action=reset_votes&confirm=true">Reset Votes</a>
        </div>
    </div>

    <script>
        
        // Finds a modal element by its ID and sets its display to 'none'.
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Sets up the delete modal with the correct voter info and action URL.
        function openDeleteModal(voterId, voterName) {
            const deleteModal = document.getElementById('deleteModal');
            
            // Update the name in the modal text
            document.getElementById('voterNameSpan').textContent = voterName;
            
            // Set the 'Delete' button's URL
            document.getElementById('deleteConfirmLink').href = 
                `manageVoters.php?action=delete_voter&id=${voterId}`;
            
            // Show the modal
            deleteModal.style.display = 'flex';
        }

        // Shows the global vote reset modal.
        function openResetModal() {
            document.getElementById('resetModal').style.display = 'flex';
        }

        // Closes the modal if the user clicks outside of it.
        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                closeModal(event.target.id);
            }
        };
    </script>
    </body>
</html>