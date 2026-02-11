<?php
// manage_rentals.php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle return car
if(isset($_GET['return_car'])) {
    $rental_id = $_GET['rental_id'];
    $actual_return_date = date('Y-m-d');
    
    // Get rental info
    $query = "SELECT r.*, c.car_id, c.daily_rate FROM rentals r 
              JOIN cars c ON r.car_id = c.car_id 
              WHERE r.rental_id = :rental_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':rental_id', $rental_id);
    $stmt->execute();
    $rental = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculate extra days if any
    $return_date = strtotime($rental['return_date']);
    $actual_return = strtotime($actual_return_date);
    $extra_days = max(0, ($actual_return - $return_date) / (60 * 60 * 24));
    
    if($extra_days > 0) {
        $extra_charge = $extra_days * $rental['daily_rate'];
        $total_amount = $rental['total_amount'] + $extra_charge;
        $status = 'overdue';
    } else {
        $total_amount = $rental['total_amount'];
        $status = 'completed';
    }
    
    // Update rental
    $update_rental = "UPDATE rentals SET 
                      actual_return_date = :actual_return_date,
                      total_amount = :total_amount,
                      status = :status 
                      WHERE rental_id = :rental_id";
    
    $update_stmt = $db->prepare($update_rental);
    $update_stmt->bindParam(':actual_return_date', $actual_return_date);
    $update_stmt->bindParam(':total_amount', $total_amount);
    $update_stmt->bindParam(':status', $status);
    $update_stmt->bindParam(':rental_id', $rental_id);
    
    // Update car status
    $update_car = "UPDATE cars SET status = 'available' WHERE car_id = :car_id";
    $car_stmt = $db->prepare($update_car);
    $car_stmt->bindParam(':car_id', $rental['car_id']);
    
    try {
        $db->beginTransaction();
        if($update_stmt->execute() && $car_stmt->execute()) {
            $db->commit();
            $message = '<div class="message success">Car returned successfully!' . 
                      ($extra_days > 0 ? ' Extra charge for ' . $extra_days . ' day(s): $' . number_format($extra_charge, 2) : '') . '</div>';
        }
    } catch(PDOException $e) {
        $db->rollBack();
        $message = '<div class="message error">Error: ' . $e->getMessage() . '</div>';
    }
}

// Get all rentals
$query = "SELECT r.*, c.brand, c.model, c.license_plate, 
          cust.first_name, cust.last_name, cust.email 
          FROM rentals r 
          JOIN cars c ON r.car_id = c.car_id 
          JOIN customers cust ON r.customer_id = cust.customer_id 
          ORDER BY r.status, r.rental_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rentals - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-clipboard-list"></i> Manage Rentals</h1>
        
        <div class="nav-buttons">
            <a href="index.php" class="nav-btn"><i class="fas fa-home"></i> Home</a>
            <a href="rent_car.php" class="nav-btn"><i class="fas fa-key"></i> Rent a Car</a>
        </div>
        
        <div class="card">
            <?php if(isset($message)) echo $message; ?>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Rental ID</th>
                            <th>Car</th>
                            <th>Customer</th>
                            <th>Rental Date</th>
                            <th>Return Date</th>
                            <th>Actual Return</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if($stmt->rowCount() > 0) {
                            while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo '<tr>';
                                echo '<td>' . htmlspecialchars($row['rental_id']) . '</td>';
                                echo '<td>' . htmlspecialchars($row['brand'] . ' ' . $row['model'] . ' (' . $row['license_plate'] . ')') . '</td>';
                                echo '<td>' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '<br><small>' . htmlspecialchars($row['email']) . '</small></td>';
                                echo '<td>' . htmlspecialchars($row['rental_date']) . '</td>';
                                echo '<td>' . htmlspecialchars($row['return_date']) . '</td>';
                                echo '<td>' . ($row['actual_return_date'] ? htmlspecialchars($row['actual_return_date']) : '-') . '</td>';
                                echo '<td>$' . number_format($row['total_amount'], 2) . '</td>';
                                echo '<td><span class="status-' . htmlspecialchars($row['status']) . '">' . ucfirst($row['status']) . '</span></td>';
                                echo '<td>';
                                if($row['status'] == 'active') {
                                    echo '<a href="?return_car=true&rental_id=' . $row['rental_id'] . '" class="btn" style="padding: 5px 10px; font-size: 12px;">Return Car</a>';
                                } else {
                                    echo '<span style="color: #666;">Completed</span>';
                                }
                                echo '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="9" style="text-align: center;">No rentals found.</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>