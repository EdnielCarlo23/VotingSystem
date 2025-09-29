<?php

include('database.php');

$page_title = "User Candidate List";

ob_start();

$query = "SELECT c.*, p.description AS position_name 
          FROM candidate c
          JOIN positions p ON c.position_id = p.id
          ORDER BY p.priority, c.lastname ASC"; 

$result = $conn->query($query);
include('header.php');
?>

<div class="p-4 sm:ml-64">
    <div class="p-4 border-2 border-gray-200 border-dashed rounded-lg mt-14">
        <h1 class="text-3xl font-bold mb-6 text-gray-800">Candidate List (From Ballot Position Logic)</h1>
        
        <div class="relative overflow-x-auto shadow-md sm:rounded-lg">
            <table class="w-full text-sm text-left text-gray-500">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3">Photo</th>
                        <th scope="col" class="px-6 py-3">Position</th>
                        <th scope="col" class="px-6 py-3">Candidate Name</th>
                        <th scope="col" class="px-6 py-3">Platform/Bio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($result && $result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            // Extract necessary fields
                            $candidate_name = htmlspecialchars($row['firstname'] . ' ' . $row['lastname']);
                            $position_name = htmlspecialchars($row['position_name']);
                            $platform = htmlspecialchars($row['platform']);
                            $photo_path = htmlspecialchars($row['photo']); 
                            ?>
                            <tr class="bg-white border-b hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <!-- Display Candidate Photo -->
                                    <img src="<?php echo $photo_path; ?>" alt="<?php echo $candidate_name; ?>" 
                                         class="w-12 h-12 object-cover rounded-full">
                                </td>
                                <th scope="row" class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">
                                    <?php echo $position_name; ?>
                                </th>
                                <td class="px-6 py-4">
                                    <?php echo $candidate_name; ?>
                                </td>
                                <td class="px-6 py-4 max-w-xs truncate">
                                    <?php echo $platform; ?>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr class="bg-white border-b"><td colspan="4" class="px-6 py-4 text-center text-gray-500">No candidates found in the database.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 
// Capture the buffered content
$content = ob_get_clean();

?>
