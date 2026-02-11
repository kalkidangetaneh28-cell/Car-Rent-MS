<?php
// view_cars.php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle car status update
if(isset($_GET['update_status'])) {
    $car_id = $_GET['car_id'];
    $status = $_GET['status'];
    
    $query = "UPDATE cars SET status = :status WHERE car_id = :car_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':car_id', $car_id);
    
    if($stmt->execute()) {
        $message = '<div class="message success">Car status updated successfully!</div>';
    } else {
        $message = '<div class="message error">Error updating car status.</div>';
    }
}

// Handle car deletion
if(isset($_GET['delete_car'])) {
    $car_id = $_GET['car_id'];
    
    // Check if car has active rentals
    $check_query = "SELECT rental_id FROM rentals WHERE car_id = :car_id AND status = 'active'";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':car_id', $car_id);
    $check_stmt->execute();
    
    if($check_stmt->rowCount() > 0) {
        $message = '<div class="message error">Cannot delete car with active rentals!</div>';
    } else {
        $query = "DELETE FROM cars WHERE car_id = :car_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':car_id', $car_id);
        
        if($stmt->execute()) {
            $message = '<div class="message success">Car deleted successfully!</div>';
        } else {
            $message = '<div class="message error">Error deleting car.</div>';
        }
    }
}

// Get all cars
$query = "SELECT * FROM cars ORDER BY status, brand, model";
$stmt = $db->prepare($query);
$stmt->execute();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View All Cars - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-car-side"></i> All Cars</h1>
        
        <div class="nav-buttons">
            <a href="index.php" class="nav-btn"><i class="fas fa-home"></i> Home</a>
            <a href="add_car.php" class="nav-btn"><i class="fas fa-plus"></i> Add New Car</a>
        </div>
        
        <div class="card">
            <?php if(isset($message)) echo $message; ?>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Year</th>
                            <th>Color</th>
                            <th>License Plate</th>
                            <th>Daily Rate</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if($stmt->rowCount() > 0) {
                            while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo '<tr>';
                                echo '<td>' . htmlspecialchars($row['car_id']) . '</td>';
                                echo '<td>' . htmlspecialchars($row['brand']) . '</td>';
                                echo '<td>' . htmlspecialchars($row['model']) . '</td>';
                                echo '<td>' . htmlspecialchars($row['year']) . '</td>';
                                echo '<td>' . htmlspecialchars($row['color']) . '</td>';
                                echo '<td>' . htmlspecialchars($row['license_plate']) . '</td>';
                                echo '<td>$' . number_format($row['daily_rate'], 2) . '</td>';
                                echo '<td><span class="status-' . htmlspecialchars($row['status']) . '">' . ucfirst($row['status']) . '</span></td>';
                                echo '<td>';
                                echo '<div style="display: flex; gap: 5px;">';
                                echo '<a href="?update_status=true&car_id=' . $row['car_id'] . '&status=available" class="btn" style="padding: 5px 10px; font-size: 12px;">Available</a>';
                                echo '<a href="?update_status=true&car_id=' . $row['car_id'] . '&status=maintenance" class="btn" style="padding: 5px 10px; font-size: 12px; background: #ffc107;">Maintenance</a>';
                                echo '<a href="?delete_car=true&car_id=' . $row['car_id'] . '" class="btn" style="padding: 5px 10px; font-size: 12px; background: #dc3545;" onclick="return confirm(\'Are you sure you want to delete this car?\')">Delete</a>';
                                echo '</div>';
                                echo '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="9" style="text-align: center;">No cars found.</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>