<?php
/**
 * Seed Philippines Flights – 1 year availability
 * BC-RESERVA – GDS Booking Simulator
 *
 * Generates flights for the next 12 months from today.
 * Deletes all existing flights first, then creates new ones.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/seed_flights_logic.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Seed Flights (1 Year) - BC-RESERVA</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; border: 1px solid #c3e6cb; }
        .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; border: 1px solid #f5c6cb; }
        .info { color: #0c5460; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; border: 1px solid #bee5eb; }
        h1 { color: #333; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>✈️ Seed Philippines Flights – 1 Year</h1>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    $flightModel = new Flight();

    $result = generateFlightsForOneYear($conn, $flightModel);
    $deleted = $result['deleted'];
    $created = $result['created'];

    $start = date('M j, Y', strtotime('today'));
    $end = date('M j, Y', strtotime('today +12 months'));

    echo "<div class='success'>
        <strong>✅ Done.</strong><br>
        Deleted $deleted existing flight(s). Created $created new flight(s).<br>
        Flights are available from <strong>$start</strong> to <strong>$end</strong> (1 year).
    </div>";
    echo "<div class='info'>
        <strong>ℹ️ Coverage:</strong><br>
        • Major Philippine airports and routes<br>
        • Philippine Airlines, Cebu Pacific, AirAsia Philippines<br>
        • Direct and connecting flights
    </div>";
    echo "<div class='info' style='margin-top: 20px;'>
        <a href='flights.php'>← Back to Admin Flights</a> &nbsp;|&nbsp;
        <a href='../student/book.php'>Student Booking</a>
    </div>";

} catch (Exception $e) {
    echo "<div class='error'>
        <strong>Error:</strong><br>" . htmlspecialchars($e->getMessage()) . "
    </div>";
}

echo "</div></body></html>";
