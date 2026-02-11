<?php
// rent_car.php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$message = '';

// Get available cars
$cars_query = "SELECT car_id, brand, model, license_plate, daily_rate FROM cars WHERE status = 'available' ORDER BY brand, model";
$cars_stmt = $db->prepare($cars_query);
$cars_stmt->execute();
$available_cars = $cars_stmt->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER["REQUEST_METHOD"] == "POST") {
    // First, check if customer exists
    $email = $_POST['email'];
    $check_customer = "SELECT customer_id FROM customers WHERE email = :email";
    $check_stmt = $db->prepare($check_customer);
    $check_stmt->bindParam(':email', $email);
    $check_stmt->execute();
    
    if($check_stmt->rowCount() > 0) {
        // Customer exists
        $customer = $check_stmt->fetch(PDO::FETCH_ASSOC);
        $customer_id = $customer['customer_id'];
    } else {
        // Create new customer
        $insert_customer = "INSERT INTO customers (first_name, last_name, email, phone, address, driver_license) 
                           VALUES (:first_name, :last_name, :email, :phone, :address, :driver_license)";
        $cust_stmt = $db->prepare($insert_customer);
        $cust_stmt->bindParam(':first_name', $_POST['first_name']);
        $cust_stmt->bindParam(':last_name', $_POST['last_name']);
        $cust_stmt->bindParam(':email', $_POST['email']);
        $cust_stmt->bindParam(':phone', $_POST['phone']);
        $cust_stmt->bindParam(':address', $_POST['address']);
        $cust_stmt->bindParam(':driver_license', $_POST['driver_license']);
        
        if($cust_stmt->execute()) {
            $customer_id = $db->lastInsertId();
        } else {
            $message = '<div class="message error">Error creating customer record.</div>';
        }
    }
    
    // Calculate total amount
    $car_id = $_POST['car_id'];
    $rental_date = $_POST['rental_date'];
    $return_date = $_POST['return_date'];
    
    // Get daily rate
    $rate_query = "SELECT daily_rate FROM cars WHERE car_id = :car_id";
    $rate_stmt = $db->prepare($rate_query);
    $rate_stmt->bindParam(':car_id', $car_id);
    $rate_stmt->execute();
    $car = $rate_stmt->fetch(PDO::FETCH_ASSOC);
    
    $daily_rate = $car['daily_rate'];
    $days = (strtotime($return_date) - strtotime($rental_date)) / (60 * 60 * 24);
    $total_amount = $days * $daily_rate;
    
    // Create rental record
    $rental_query = "INSERT INTO rentals (car_id, customer_id, rental_date, return_date, total_amount, status) 
                    VALUES (:car_id, :customer_id, :rental_date, :return_date, :total_amount, 'active')";
    
    $rental_stmt = $db->prepare($rental_query);
    $rental_stmt->bindParam(':car_id', $car_id);
    $rental_stmt->bindParam(':customer_id', $customer_id);
    $rental_stmt->bindParam(':rental_date', $rental_date);
    $rental_stmt->bindParam(':return_date', $return_date);
    $rental_stmt->bindParam(':total_amount', $total_amount);
    
    // Update car status
    $update_car = "UPDATE cars SET status = 'rented' WHERE car_id = :car_id";
    $update_stmt = $db->prepare($update_car);
    $update_stmt->bindParam(':car_id', $car_id);
    
    try {
        $db->beginTransaction();
        
        if($rental_stmt->execute() && $update_stmt->execute()) {
            $db->commit();
            $message = '<div class="message success">Car rented successfully! Total amount: $' . number_format($total_amount, 2) . '</div>';
            $_POST = array();
        } else {
            $db->rollBack();
            $message = '<div class="message error">Error processing rental.</div>';
        }
    } catch(PDOException $e) {
        $db->rollBack();
        $message = '<div class="message error">Error: ' . $e->getMessage() . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rent a Car - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-key"></i> Rent a Car</h1>
        
        <div class="nav-buttons">
            <a href="index.php" class="nav-btn"><i class="fas fa-home"></i> Home</a>
            <a href="manage_rentals.php" class="nav-btn"><i class="fas fa-clipboard-list"></i> Manage Rentals</a>
        </div>
        
        <div class="card">
            <?php echo $message; ?>
            
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <h3>Customer Information</h3>
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="phone">Phone *</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="2"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="driver_license">Driver License Number *</label>
                    <input type="text" id="driver_license" name="driver_license" value="<?php echo isset($_POST['driver_license']) ? htmlspecialchars($_POST['driver_license']) : ''; ?>" required>
                </div>
                
                <h3>Rental Information</h3>
                <div class="form-group">
                    <label for="car_id">Select Car *</label>
                    <select id="car_id" name="car_id" required>
                        <option value="">-- Select a Car --</option>
                        <?php foreach($available_cars as $car): ?>
                            <option value="<?php echo $car['car_id']; ?>" 
                                <?php echo (isset($_POST['car_id']) && $_POST['car_id'] == $car['car_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'] . ' - ' . $car['license_plate'] . ' ($' . $car['daily_rate'] . '/day)'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row date-inputs">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="rental_date">Rental Date *</label>
                            <input type="date" id="rental_date" name="rental_date" value="<?php echo isset($_POST['rental_date']) ? htmlspecialchars($_POST['rental_date']) : date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="return_date">Return Date *</label>
                            <input type="date" id="return_date" name="return_date" value="<?php echo isset($_POST['return_date']) ? htmlspecialchars($_POST['return_date']) : date('Y-m-d', strtotime('+3 days')); ?>" required>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn">Rent Car</button>
            </form>
        </div>
    </div>
    
    <script>
        // Set minimum dates
        document.getElementById('rental_date').min = new Date().toISOString().split('T')[0];
        document.getElementById('return_date').min = new Date().toISOString().split('T')[0];
        
        // Update return date minimum when rental date changes
        document.getElementById('rental_date').addEventListener('change', function() {
            document.getElementById('return_date').min = this.value;
        });
    </script>
</body>
</html>