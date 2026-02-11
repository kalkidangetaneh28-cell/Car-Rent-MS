<?php
// add_car.php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$message = '';

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $year = $_POST['year'];
    $color = $_POST['color'];
    $license_plate = $_POST['license_plate'];
    $daily_rate = $_POST['daily_rate'];
    $status = $_POST['status'];
    
    // Check if license plate already exists
    $check_query = "SELECT car_id FROM cars WHERE license_plate = :license_plate";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':license_plate', $license_plate);
    $check_stmt->execute();
    
    if($check_stmt->rowCount() > 0) {
        $message = '<div class="message error">Error: License plate already exists!</div>';
    } else {
        // Insert new car
        $query = "INSERT INTO cars (brand, model, year, color, license_plate, daily_rate, status) 
                 VALUES (:brand, :model, :year, :color, :license_plate, :daily_rate, :status)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':brand', $brand);
        $stmt->bindParam(':model', $model);
        $stmt->bindParam(':year', $year);
        $stmt->bindParam(':color', $color);
        $stmt->bindParam(':license_plate', $license_plate);
        $stmt->bindParam(':daily_rate', $daily_rate);
        $stmt->bindParam(':status', $status);
        
        if($stmt->execute()) {
            $message = '<div class="message success">Car added successfully!</div>';
            // Clear form fields
            $_POST = array();
        } else {
            $message = '<div class="message error">Error adding car. Please try again.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Car - Car Rental System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-car"></i> Add New Car</h1>
        
        <div class="nav-buttons">
            <a href="index.php" class="nav-btn"><i class="fas fa-home"></i> Home</a>
            <a href="view_cars.php" class="nav-btn"><i class="fas fa-list"></i> View Cars</a>
        </div>
        
        <div class="card">
            <?php echo $message; ?>
            
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="brand">Brand *</label>
                            <input type="text" id="brand" name="brand" value="<?php echo isset($_POST['brand']) ? htmlspecialchars($_POST['brand']) : ''; ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="model">Model *</label>
                            <input type="text" id="model" name="model" value="<?php echo isset($_POST['model']) ? htmlspecialchars($_POST['model']) : ''; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="year">Year *</label>
                            <input type="number" id="year" name="year" min="2000" max="<?php echo date('Y') + 1; ?>" value="<?php echo isset($_POST['year']) ? htmlspecialchars($_POST['year']) : date('Y'); ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="color">Color</label>
                            <input type="text" id="color" name="color" value="<?php echo isset($_POST['color']) ? htmlspecialchars($_POST['color']) : ''; ?>">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="license_plate">License Plate *</label>
                            <input type="text" id="license_plate" name="license_plate" value="<?php echo isset($_POST['license_plate']) ? htmlspecialchars($_POST['license_plate']) : ''; ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="daily_rate">Daily Rate ($) *</label>
                            <input type="number" id="daily_rate" name="daily_rate" step="0.01" min="0" value="<?php echo isset($_POST['daily_rate']) ? htmlspecialchars($_POST['daily_rate']) : ''; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="status">Status *</label>
                    <select id="status" name="status" required>
                        <option value="available" <?php echo (isset($_POST['status']) && $_POST['status'] == 'available') ? 'selected' : ''; ?>>Available</option>
                        <option value="maintenance" <?php echo (isset($_POST['status']) && $_POST['status'] == 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                    </select>
                </div>
                
                <button type="submit" class="btn">Add Car</button>
            </form>
        </div>
    </div>
</body>
</html>