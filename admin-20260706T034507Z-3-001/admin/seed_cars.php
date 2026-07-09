<?php
/**
 * Seed Philippines Car Rentals for 2026
 * BC-RESERVA – GDS Booking Simulator
 * 
 * This script adds comprehensive car rentals with real car models and Philippine locations.
 * Includes various car types from economy to luxury across major Philippine cities.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Car.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Seed Car Rentals - BC-RESERVA</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; border: 1px solid #c3e6cb; }
        .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; border: 1px solid #f5c6cb; }
        .info { color: #0c5460; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; border: 1px solid #bee5eb; }
        h1 { color: #333; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #0d6efd; color: white; }
        tr:hover { background-color: #f5f5f5; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🚗 Seed Car Rentals</h1>";

try {
    $carModel = new Car();
    $database = new Database();
    $conn = $database->getConnection();
    
    // Delete all existing cars first
    echo "<div class='info'>Deleting all existing car rentals...</div>";
    $deleteQuery = "DELETE FROM CAR";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->execute();
    $deletedCount = $deleteStmt->rowCount();
    echo "<div class='info'>Deleted $deletedCount existing car rental(s).</div>";
    
    // Comprehensive car rentals with real models and Philippine locations
    // All locations are real Philippine cities/airports/malls
    $carRentals = [
        // Economy Cars - Manila Area (MNL)
        ['model' => 'Toyota Vios', 'type' => 'Economy', 'price_per_day' => 1200.00, 'location' => 'Manila (MNL) - NAIA Terminal 1'],
        ['model' => 'Honda City', 'type' => 'Economy', 'price_per_day' => 1300.00, 'location' => 'Manila (MNL) - NAIA Terminal 2'],
        ['model' => 'Nissan Almera', 'type' => 'Economy', 'price_per_day' => 1150.00, 'location' => 'Manila (MNL) - NAIA Terminal 3'],
        ['model' => 'Mitsubishi Mirage', 'type' => 'Economy', 'price_per_day' => 1100.00, 'location' => 'Manila (MNL) - Ayala Center'],
        ['model' => 'Suzuki Swift', 'type' => 'Economy', 'price_per_day' => 1250.00, 'location' => 'Manila (MNL) - SM Mall of Asia'],
        ['model' => 'Hyundai Accent', 'type' => 'Economy', 'price_per_day' => 1180.00, 'location' => 'Manila (MNL) - SM North EDSA'],
        ['model' => 'Kia Rio', 'type' => 'Economy', 'price_per_day' => 1120.00, 'location' => 'Manila (MNL) - BGC'],
        
        // Compact Cars - Manila Area (MNL)
        ['model' => 'Toyota Corolla Altis', 'type' => 'Compact', 'price_per_day' => 1800.00, 'location' => 'Manila (MNL) - SM North EDSA'],
        ['model' => 'Honda Civic', 'type' => 'Compact', 'price_per_day' => 1900.00, 'location' => 'Manila (MNL) - Trinoma'],
        ['model' => 'Mazda 3', 'type' => 'Compact', 'price_per_day' => 1850.00, 'location' => 'Manila (MNL) - BGC'],
        ['model' => 'Nissan Sentra', 'type' => 'Compact', 'price_per_day' => 1750.00, 'location' => 'Manila (MNL) - SM Megamall'],
        ['model' => 'Hyundai Elantra', 'type' => 'Compact', 'price_per_day' => 1700.00, 'location' => 'Manila (MNL) - Greenbelt'],
        ['model' => 'Ford Focus', 'type' => 'Compact', 'price_per_day' => 1780.00, 'location' => 'Manila (MNL) - Glorietta'],
        
        // Sedan Cars - Manila & Cebu
        ['model' => 'Toyota Camry', 'type' => 'Sedan', 'price_per_day' => 2800.00, 'location' => 'Cebu (CEB) - Mactan Airport'],
        ['model' => 'Honda Accord', 'type' => 'Sedan', 'price_per_day' => 2900.00, 'location' => 'Cebu (CEB) - SM City Cebu'],
        ['model' => 'Nissan Altima', 'type' => 'Sedan', 'price_per_day' => 2700.00, 'location' => 'Cebu (CEB) - Ayala Center'],
        ['model' => 'Mazda 6', 'type' => 'Sedan', 'price_per_day' => 2750.00, 'location' => 'Cebu (CEB) - IT Park'],
        ['model' => 'Hyundai Sonata', 'type' => 'Sedan', 'price_per_day' => 2650.00, 'location' => 'Cebu (CEB) - Fuente Circle'],
        ['model' => 'Toyota Camry', 'type' => 'Sedan', 'price_per_day' => 2800.00, 'location' => 'Manila (MNL) - Robinsons Place'],
        ['model' => 'Honda Accord', 'type' => 'Sedan', 'price_per_day' => 2900.00, 'location' => 'Manila (MNL) - Glorietta'],
        
        // SUV Cars - Various Locations
        ['model' => 'Toyota Fortuner', 'type' => 'SUV', 'price_per_day' => 3500.00, 'location' => 'Davao (DVO) - Francisco Bangoy Airport'],
        ['model' => 'Honda CR-V', 'type' => 'SUV', 'price_per_day' => 3800.00, 'location' => 'Davao (DVO) - SM City Davao'],
        ['model' => 'Mitsubishi Montero Sport', 'type' => 'SUV', 'price_per_day' => 3600.00, 'location' => 'Davao (DVO) - Abreeza Mall'],
        ['model' => 'Nissan Terra', 'type' => 'SUV', 'price_per_day' => 3700.00, 'location' => 'Davao (DVO) - Gaisano Mall'],
        ['model' => 'Ford Everest', 'type' => 'SUV', 'price_per_day' => 3900.00, 'location' => 'Boracay (MPH) - Caticlan Port'],
        ['model' => 'Toyota RAV4', 'type' => 'SUV', 'price_per_day' => 3400.00, 'location' => 'Boracay (MPH) - Station 1'],
        ['model' => 'Mazda CX-5', 'type' => 'SUV', 'price_per_day' => 3650.00, 'location' => 'Boracay (MPH) - Station 2'],
        ['model' => 'Hyundai Tucson', 'type' => 'SUV', 'price_per_day' => 3300.00, 'location' => 'Boracay (MPH) - Station 3'],
        ['model' => 'Toyota Fortuner', 'type' => 'SUV', 'price_per_day' => 3500.00, 'location' => 'Manila (MNL) - NAIA Terminal 3'],
        ['model' => 'Honda CR-V', 'type' => 'SUV', 'price_per_day' => 3800.00, 'location' => 'Cebu (CEB) - Mactan Airport'],
        ['model' => 'Mitsubishi Montero Sport', 'type' => 'SUV', 'price_per_day' => 3600.00, 'location' => 'Baguio - SM City Baguio'],
        ['model' => 'Nissan Terra', 'type' => 'SUV', 'price_per_day' => 3700.00, 'location' => 'Manila (MNL) - Tagaytay'],
        
        // Van/Minivan
        ['model' => 'Toyota Hiace', 'type' => 'Van', 'price_per_day' => 4200.00, 'location' => 'Baguio - SM City Baguio'],
        ['model' => 'Nissan Urvan', 'type' => 'Van', 'price_per_day' => 4000.00, 'location' => 'Manila (MNL) - Tagaytay'],
        ['model' => 'Hyundai Starex', 'type' => 'Van', 'price_per_day' => 4100.00, 'location' => 'Manila (MNL) - Tagaytay Sky Ranch'],
        ['model' => 'Toyota Grandia', 'type' => 'Van', 'price_per_day' => 4500.00, 'location' => 'Puerto Princesa (PPS) - Airport'],
        ['model' => 'Toyota Hiace', 'type' => 'Van', 'price_per_day' => 4200.00, 'location' => 'Manila (MNL) - NAIA Terminal 1'],
        ['model' => 'Nissan Urvan', 'type' => 'Van', 'price_per_day' => 4000.00, 'location' => 'Cebu (CEB) - SM City Cebu'],
        ['model' => 'Hyundai Starex', 'type' => 'Van', 'price_per_day' => 4100.00, 'location' => 'Davao (DVO) - SM City Davao'],
        
        // Luxury Cars
        ['model' => 'Mercedes-Benz C-Class', 'type' => 'Luxury', 'price_per_day' => 6500.00, 'location' => 'Manila (MNL) - Robinsons Place'],
        ['model' => 'BMW 3 Series', 'type' => 'Luxury', 'price_per_day' => 6800.00, 'location' => 'Manila (MNL) - Glorietta'],
        ['model' => 'Audi A4', 'type' => 'Luxury', 'price_per_day' => 6600.00, 'location' => 'Iloilo (ILO) - SM City Iloilo'],
        ['model' => 'Lexus ES', 'type' => 'Luxury', 'price_per_day' => 7000.00, 'location' => 'Iloilo (ILO) - Airport'],
        ['model' => 'Mercedes-Benz E-Class', 'type' => 'Luxury', 'price_per_day' => 8500.00, 'location' => 'Bacolod (BCD) - SM City Bacolod'],
        ['model' => 'BMW 5 Series', 'type' => 'Luxury', 'price_per_day' => 8800.00, 'location' => 'Bacolod (BCD) - Airport'],
        ['model' => 'Mercedes-Benz C-Class', 'type' => 'Luxury', 'price_per_day' => 6500.00, 'location' => 'Cebu (CEB) - Mactan Airport'],
        ['model' => 'BMW 3 Series', 'type' => 'Luxury', 'price_per_day' => 6800.00, 'location' => 'Manila (MNL) - Ayala Center'],
        
        // Premium SUV
        ['model' => 'Toyota Land Cruiser', 'type' => 'Premium SUV', 'price_per_day' => 7500.00, 'location' => 'Cagayan de Oro (CGY) - Limketkai Mall'],
        ['model' => 'Mercedes-Benz GLC', 'type' => 'Premium SUV', 'price_per_day' => 7200.00, 'location' => 'Cagayan de Oro (CGY) - Airport'],
        ['model' => 'BMW X3', 'type' => 'Premium SUV', 'price_per_day' => 7400.00, 'location' => 'Zamboanga (ZAM) - SM City Zamboanga'],
        ['model' => 'Lexus RX', 'type' => 'Premium SUV', 'price_per_day' => 7800.00, 'location' => 'Legazpi (DRP) - LCC Mall'],
        ['model' => 'Audi Q5', 'type' => 'Premium SUV', 'price_per_day' => 7300.00, 'location' => 'Naga (WNP) - SM City Naga'],
        ['model' => 'Toyota Land Cruiser', 'type' => 'Premium SUV', 'price_per_day' => 7500.00, 'location' => 'Manila (MNL) - NAIA Terminal 3'],
        ['model' => 'Mercedes-Benz GLC', 'type' => 'Premium SUV', 'price_per_day' => 7200.00, 'location' => 'Cebu (CEB) - Ayala Center'],
        ['model' => 'BMW X5', 'type' => 'Premium SUV', 'price_per_day' => 8500.00, 'location' => 'Manila (MNL) - Glorietta'],
        
        // Pickup Trucks
        ['model' => 'Toyota Hilux', 'type' => 'Pickup', 'price_per_day' => 3200.00, 'location' => 'Manila (MNL) - Batangas Port'],
        ['model' => 'Ford Ranger', 'type' => 'Pickup', 'price_per_day' => 3300.00, 'location' => 'Clark (CRK) - Freeport Zone'],
        ['model' => 'Nissan Navara', 'type' => 'Pickup', 'price_per_day' => 3100.00, 'location' => 'Clark (CRK) - SM City Clark'],
        ['model' => 'Mitsubishi Strada', 'type' => 'Pickup', 'price_per_day' => 3000.00, 'location' => 'Clark (CRK) - Airport'],
        ['model' => 'Isuzu D-Max', 'type' => 'Pickup', 'price_per_day' => 3050.00, 'location' => 'Puerto Princesa (PPS) - Robinsons Place'],
        ['model' => 'Toyota Hilux', 'type' => 'Pickup', 'price_per_day' => 3200.00, 'location' => 'Davao (DVO) - SM City Davao'],
        ['model' => 'Ford Ranger', 'type' => 'Pickup', 'price_per_day' => 3300.00, 'location' => 'Cebu (CEB) - Mactan Airport'],
        ['model' => 'Nissan Navara', 'type' => 'Pickup', 'price_per_day' => 3100.00, 'location' => 'Manila (MNL) - NAIA Terminal 2'],
        
        // Additional Economy & Compact - Regional Cities
        ['model' => 'Toyota Vios', 'type' => 'Economy', 'price_per_day' => 1200.00, 'location' => 'Iloilo (ILO) - Airport'],
        ['model' => 'Honda City', 'type' => 'Economy', 'price_per_day' => 1300.00, 'location' => 'Bacolod (BCD) - SM City Bacolod'],
        ['model' => 'Nissan Almera', 'type' => 'Economy', 'price_per_day' => 1150.00, 'location' => 'Tacloban (TAC) - Airport'],
        ['model' => 'Toyota Corolla Altis', 'type' => 'Compact', 'price_per_day' => 1800.00, 'location' => 'Cagayan de Oro (CGY) - Limketkai Mall'],
        ['model' => 'Honda Civic', 'type' => 'Compact', 'price_per_day' => 1900.00, 'location' => 'Zamboanga (ZAM) - SM City Zamboanga'],
        ['model' => 'Mazda 3', 'type' => 'Compact', 'price_per_day' => 1850.00, 'location' => 'Legazpi (DRP) - Airport'],
        
        // Additional SUV - Regional Cities
        ['model' => 'Toyota Fortuner', 'type' => 'SUV', 'price_per_day' => 3500.00, 'location' => 'Iloilo (ILO) - SM City Iloilo'],
        ['model' => 'Honda CR-V', 'type' => 'SUV', 'price_per_day' => 3800.00, 'location' => 'Bacolod (BCD) - Airport'],
        ['model' => 'Mitsubishi Montero Sport', 'type' => 'SUV', 'price_per_day' => 3600.00, 'location' => 'Tacloban (TAC) - Airport'],
        ['model' => 'Nissan Terra', 'type' => 'SUV', 'price_per_day' => 3700.00, 'location' => 'Cagayan de Oro (CGY) - Airport'],
        ['model' => 'Ford Everest', 'type' => 'SUV', 'price_per_day' => 3900.00, 'location' => 'Zamboanga (ZAM) - SM City Zamboanga'],
        ['model' => 'Toyota RAV4', 'type' => 'SUV', 'price_per_day' => 3400.00, 'location' => 'Legazpi (DRP) - LCC Mall'],
        
        // Additional Van - Regional Cities
        ['model' => 'Toyota Hiace', 'type' => 'Van', 'price_per_day' => 4200.00, 'location' => 'Iloilo (ILO) - SM City Iloilo'],
        ['model' => 'Nissan Urvan', 'type' => 'Van', 'price_per_day' => 4000.00, 'location' => 'Bacolod (BCD) - SM City Bacolod'],
        ['model' => 'Hyundai Starex', 'type' => 'Van', 'price_per_day' => 4100.00, 'location' => 'Cagayan de Oro (CGY) - Limketkai Mall'],
        
        // Additional Pickup - Regional Cities
        ['model' => 'Toyota Hilux', 'type' => 'Pickup', 'price_per_day' => 3200.00, 'location' => 'Iloilo (ILO) - Airport'],
        ['model' => 'Ford Ranger', 'type' => 'Pickup', 'price_per_day' => 3300.00, 'location' => 'Bacolod (BCD) - SM City Bacolod'],
        ['model' => 'Nissan Navara', 'type' => 'Pickup', 'price_per_day' => 3100.00, 'location' => 'Cagayan de Oro (CGY) - Airport'],
    ];
    
    $created = 0;
    $skipped = 0;
    
    echo "<div class='info'>Adding " . count($carRentals) . " car rentals...</div>";
    echo "<table><thead><tr><th>Model</th><th>Type</th><th>Price per Day</th><th>Location</th><th>Status</th></tr></thead><tbody>";
    
    foreach ($carRentals as $carData) {
        $carModel->model = $carData['model'];
        $carModel->type = $carData['type'];
        $carModel->price_per_day = $carData['price_per_day'];
        $carModel->location = $carData['location'] ?? null;
        
        if ($carModel->create()) {
            $created++;
            echo "<tr><td>{$carData['model']}</td><td>{$carData['type']}</td><td>₱" . number_format($carData['price_per_day'], 2) . "</td><td>" . htmlspecialchars($carData['location'] ?? 'N/A') . "</td><td style='color: green;'>✓ Created</td></tr>";
        } else {
            $skipped++;
            echo "<tr><td>{$carData['model']}</td><td>{$carData['type']}</td><td>₱" . number_format($carData['price_per_day'], 2) . "</td><td>" . htmlspecialchars($carData['location'] ?? 'N/A') . "</td><td style='color: orange;'>⚠ Skipped</td></tr>";
        }
    }
    
    echo "</tbody></table>";
    
    echo "<div class='success'>
        <strong>✅ Successfully created $created car rental(s)!</strong><br>
        " . ($skipped > 0 ? "$skipped car rental(s) were skipped (may already exist).<br>" : "") . "
    </div>";
    
    echo "<div class='info'>
        <strong>ℹ️ Coverage:</strong><br>
        • Real car models available in the Philippines<br>
        • Price range: ₱1,100 - ₱8,800 per day<br>
        • Types: Economy, Compact, Sedan, SUV, Van, Luxury, Premium SUV, Pickup<br>
        • Locations: Major airports, malls, and cities across the Philippines<br>
        • Includes Toyota, Honda, Nissan, Mitsubishi, Ford, Mercedes-Benz, BMW, Audi, Lexus, and more
    </div>";
    
    echo "<div class='info' style='margin-top: 20px;'>
        <strong>Next Steps:</strong><br>
        1. Go to <a href='cars.php'>Admin Cars Page</a> to view all car rentals<br>
        2. Students can now book these cars from <a href='../student/car_results.php'>Student Car Search Page</a>
    </div>";

} catch (Exception $e) {
    echo "<div class='error'>
        <strong>Error:</strong><br>
        " . htmlspecialchars($e->getMessage()) . "<br><br>
        <strong>Common Solutions:</strong><br>
        1. Make sure the database is set up correctly<br>
        2. Check that the CAR table exists<br>
        3. Verify database connection settings in config/database.php
    </div>";
}

echo "</div></body></html>";
?>
