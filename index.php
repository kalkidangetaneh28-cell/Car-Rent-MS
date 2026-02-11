<?php
// index.php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get available cars count
$query = "SELECT COUNT(*) as count FROM cars WHERE status = 'available'";
$stmt = $db->prepare($query);
$stmt->execute();
$available_cars = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get active rentals count
$query = "SELECT COUNT(*) as count FROM rentals WHERE status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$active_rentals = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Rental Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-car"></i> Car Rental Management System</h1>
        
        <div class="nav-buttons">
            <a href="add_car.php" class="nav-btn"><i class="fas fa-plus"></i> Add New Car</a>
            <a href="rent_car.php" class="nav-btn"><i class="fas fa-key"></i> Rent a Car</a>
            <a href="manage_rentals.php" class="nav-btn"><i class="fas fa-clipboard-list"></i> Manage Rentals</a>
            <a href="view_cars.php" class="nav-btn"><i class="fas fa-car-side"></i> View All Cars</a>
        </div>
        
        <div class="card">
            <div class="form-row">
                <div class="form-col">
                    <div class="stat-card">
                        <h3><i class="fas fa-car"></i> Available Cars</h3>
                        <p class="stat-number"><?php echo $available_cars; ?></p>
                    </div>
                </div>
                <div class="form-col">
                    <div class="stat-card">
                        <h3><i class="fas fa-key"></i> Active Rentals</h3>
                        <p class="stat-number"><?php echo $active_rentals; ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>Recent Rentals</h2>
            <?php
            $query = "SELECT r.*, c.brand, c.model, cust.first_name, cust.last_name 
                     FROM rentals r 
                     JOIN cars c ON r.car_id = c.car_id 
                     JOIN customers cust ON r.customer_id = cust.customer_id 
                     ORDER BY r.created_at DESC LIMIT 5";
            $stmt = $db->prepare($query);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                echo '<table>';
                echo '<tr><th>Car</th><th>Customer</th><th>Rental Date</th><th>Return Date</th><th>Status</th></tr>';
                while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($row['brand']) . ' ' . htmlspecialchars($row['model']) . '</td>';
                    echo '<td>' . htmlspecialchars($row['first_name']) . ' ' . htmlspecialchars($row['last_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($row['rental_date']) . '</td>';
                    echo '<td>' . htmlspecialchars($row['return_date']) . '</td>';
                    echo '<td><span class="status-' . htmlspecialchars($row['status']) . '">' . ucfirst($row['status']) . '</span></td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p class="message">No rentals found.</p>';
            }
            ?>
        </div>
    </div>
</body>
</html>