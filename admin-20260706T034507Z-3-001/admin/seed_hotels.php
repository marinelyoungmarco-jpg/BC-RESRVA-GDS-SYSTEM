<?php
/**
 * Seed Philippines Hotels for 2026
 * BC-RESERVA – GDS Booking Simulator
 * 
 * This script adds comprehensive Philippines hotels with real names and locations.
 * Includes hotels from major destinations across the Philippines.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Hotel.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Seed Philippines Hotels - BC-RESERVA</title>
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
        <h1>🏨 Seed Philippines Hotels</h1>";

try {
    $hotelModel = new Hotel();
    $database = new Database();
    $conn = $database->getConnection();
    
    // Delete all existing hotels first
    echo "<div class='info'>Deleting all existing hotels...</div>";
    $deleteQuery = "DELETE FROM HOTEL";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->execute();
    $deletedCount = $deleteStmt->rowCount();
    echo "<div class='info'>Deleted $deletedCount existing hotel(s).</div>";
    
    // Location metadata: Google Maps coordinates and links (based on real locations)
    $locationMeta = [
        'Manila (MNL)' => ['lat' => 14.5995, 'lng' => 120.9842, 'city' => 'Manila', 'country' => 'Philippines', 'address' => 'Metro Manila', 'maps' => 'https://www.google.com/maps/search/hotels+Manila+Philippines/@14.5995,120.9842,14z'],
        'Boracay (MPH)' => ['lat' => 11.9674, 'lng' => 121.9248, 'city' => 'Boracay', 'country' => 'Philippines', 'address' => 'Malay, Aklan', 'maps' => 'https://www.google.com/maps/search/hotels+Boracay+Philippines/@11.9674,121.9248,14z'],
        'Cebu (CEB)' => ['lat' => 10.3157, 'lng' => 123.8854, 'city' => 'Cebu City', 'country' => 'Philippines', 'address' => 'Cebu', 'maps' => 'https://www.google.com/maps/search/hotels+Cebu+Philippines/@10.3157,123.8854,14z'],
        'Davao (DVO)' => ['lat' => 7.0731, 'lng' => 125.6128, 'city' => 'Davao City', 'country' => 'Philippines', 'address' => 'Davao del Sur', 'maps' => 'https://www.google.com/maps/search/hotels+Davao+Philippines/@7.0731,125.6128,14z'],
        'Baguio' => ['lat' => 16.4023, 'lng' => 120.5960, 'city' => 'Baguio', 'country' => 'Philippines', 'address' => 'Benguet', 'maps' => 'https://www.google.com/maps/search/hotels+Baguio+Philippines/@16.4023,120.596,14z'],
        'Puerto Princesa (PPS)' => ['lat' => 9.7407, 'lng' => 118.7357, 'city' => 'Puerto Princesa', 'country' => 'Philippines', 'address' => 'Palawan', 'maps' => 'https://www.google.com/maps/search/hotels+Puerto+Princesa+Philippines/@9.7407,118.7357,14z'],
        'Iloilo (ILO)' => ['lat' => 10.7202, 'lng' => 122.5621, 'city' => 'Iloilo City', 'country' => 'Philippines', 'address' => 'Iloilo', 'maps' => 'https://www.google.com/maps/search/hotels+Iloilo+Philippines/@10.7202,122.5621,14z'],
        'Bacolod (BCD)' => ['lat' => 10.6407, 'lng' => 122.9686, 'city' => 'Bacolod', 'country' => 'Philippines', 'address' => 'Negros Occidental', 'maps' => 'https://www.google.com/maps/search/hotels+Bacolod+Philippines/@10.6407,122.9686,14z'],
        'Cagayan de Oro (CGY)' => ['lat' => 8.4542, 'lng' => 124.6319, 'city' => 'Cagayan de Oro', 'country' => 'Philippines', 'address' => 'Misamis Oriental', 'maps' => 'https://www.google.com/maps/search/hotels+Cagayan+de+Oro+Philippines/@8.4542,124.6319,14z'],
        'Zamboanga (ZAM)' => ['lat' => 6.9214, 'lng' => 122.0790, 'city' => 'Zamboanga City', 'country' => 'Philippines', 'address' => 'Zamboanga del Sur', 'maps' => 'https://www.google.com/maps/search/hotels+Zamboanga+Philippines/@6.9214,122.079,14z'],
        'Legazpi (DRP)' => ['lat' => 13.1394, 'lng' => 123.7442, 'city' => 'Daraga', 'country' => 'Philippines', 'address' => 'Albay', 'maps' => 'https://www.google.com/maps/search/hotels+Daraga+Philippines/@13.1394,123.7442,14z'],
        'Naga (WNP)' => ['lat' => 13.6192, 'lng' => 123.1814, 'city' => 'Naga City', 'country' => 'Philippines', 'address' => 'Camarines Sur', 'maps' => 'https://www.google.com/maps/search/hotels+Naga+Philippines/@13.6192,123.1814,14z'],
        'Tacloban (TAC)' => ['lat' => 11.2514, 'lng' => 125.0064, 'city' => 'Tacloban', 'country' => 'Philippines', 'address' => 'Leyte', 'maps' => 'https://www.google.com/maps/search/hotels+Tacloban+Philippines/@11.2514,125.0064,14z'],
        'Dumaguete (DGT)' => ['lat' => 9.3103, 'lng' => 123.3082, 'city' => 'Dumaguete', 'country' => 'Philippines', 'address' => 'Negros Oriental', 'maps' => 'https://www.google.com/maps/search/hotels+Dumaguete+Philippines/@9.3103,123.3082,14z'],
        'Tagbilaran (TAG)' => ['lat' => 9.6492, 'lng' => 123.8535, 'city' => 'Tagbilaran', 'country' => 'Philippines', 'address' => 'Bohol', 'maps' => 'https://www.google.com/maps/search/hotels+Bohol+Philippines/@9.6492,123.8535,14z'],
        'Kalibo (KLO)' => ['lat' => 11.7060, 'lng' => 122.3642, 'city' => 'Kalibo', 'country' => 'Philippines', 'address' => 'Aklan', 'maps' => 'https://www.google.com/maps/search/hotels+Kalibo+Philippines/@11.706,122.3642,14z'],
        'General Santos (GES)' => ['lat' => 6.1167, 'lng' => 125.1667, 'city' => 'General Santos', 'country' => 'Philippines', 'address' => 'South Cotabato', 'maps' => 'https://www.google.com/maps/search/hotels+General+Santos+Philippines/@6.1167,125.1667,14z'],
        'Butuan (BXU)' => ['lat' => 8.9492, 'lng' => 125.5436, 'city' => 'Butuan', 'country' => 'Philippines', 'address' => 'Agusan del Norte', 'maps' => 'https://www.google.com/maps/search/hotels+Butuan+Philippines/@8.9492,125.5436,14z'],
        'Surigao (SUG)' => ['lat' => 9.7853, 'lng' => 125.4930, 'city' => 'Surigao City', 'country' => 'Philippines', 'address' => 'Surigao del Norte', 'maps' => 'https://www.google.com/maps/search/hotels+Surigao+Philippines/@9.7853,125.493,14z'],
        'Roxas (RXS)' => ['lat' => 11.5853, 'lng' => 122.7511, 'city' => 'Roxas City', 'country' => 'Philippines', 'address' => 'Capiz', 'maps' => 'https://www.google.com/maps/search/hotels+Roxas+Philippines/@11.5853,122.7511,14z'],
        'Clark (CRK)' => ['lat' => 15.1853, 'lng' => 120.5312, 'city' => 'Clark', 'country' => 'Philippines', 'address' => 'Pampanga', 'maps' => 'https://www.google.com/maps/search/hotels+Clark+Philippines/@15.1853,120.5312,14z'],
    ];
    
    // Comprehensive Philippines hotels with real names, prices, and Google Maps data
    $philippinesHotels = [
        // Manila Hotels (near NAIA/MNL)
        ['hotel_name' => 'Manila Hotel', 'location' => 'Manila (MNL)', 'price' => 8500.00, 'category' => '5 Star', 'description' => 'Historic luxury hotel with bay views.'],
        ['hotel_name' => 'The Peninsula Manila', 'location' => 'Manila (MNL)', 'price' => 12000.00, 'category' => '5 Star', 'description' => 'Iconic 5-star hotel in Makati.'],
        ['hotel_name' => 'Shangri-La at the Fort', 'location' => 'Manila (MNL)', 'price' => 15000.00, 'category' => '5 Star', 'description' => 'Premium resort in BGC.'],
        ['hotel_name' => 'Solaire Resort & Casino', 'location' => 'Manila (MNL)', 'price' => 11000.00, 'category' => '5 Star', 'description' => 'Integrated resort and casino.'],
        ['hotel_name' => 'Okada Manila', 'location' => 'Manila (MNL)', 'price' => 13000.00, 'category' => '5 Star', 'description' => 'Luxury resort and entertainment.'],
        ['hotel_name' => 'Dusit Thani Manila', 'location' => 'Manila (MNL)', 'price' => 9500.00, 'category' => '5 Star', 'description' => 'Thai-inspired luxury in Makati.'],
        ['hotel_name' => 'Raffles Makati', 'location' => 'Manila (MNL)', 'price' => 16000.00, 'category' => '5 Star', 'description' => 'Ultimate luxury and service.'],
        ['hotel_name' => 'New World Manila Bay Hotel', 'location' => 'Manila (MNL)', 'price' => 7200.00, 'category' => '4 Star', 'description' => 'Bay views near entertainment.'],
        ['hotel_name' => 'Diamond Hotel Philippines', 'location' => 'Manila (MNL)', 'price' => 6800.00, 'category' => '4 Star', 'description' => 'Elegant stay by the bay.'],
        ['hotel_name' => 'Century Park Hotel', 'location' => 'Manila (MNL)', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Comfortable business hotel.'],
        ['hotel_name' => 'Makati Shangri-La', 'location' => 'Manila (MNL)', 'price' => 14000.00, 'category' => '5 Star', 'description' => 'Garden oasis in the city.'],
        ['hotel_name' => 'Fairmont Makati', 'location' => 'Manila (MNL)', 'price' => 11000.00, 'category' => '5 Star', 'description' => 'Raffles complex luxury.'],
        ['hotel_name' => 'Ascott Makati', 'location' => 'Manila (MNL)', 'price' => 8500.00, 'category' => '4 Star', 'description' => 'Serviced apartments.'],
        ['hotel_name' => 'Discovery Primea', 'location' => 'Manila (MNL)', 'price' => 9200.00, 'category' => '5 Star', 'description' => 'Boutique luxury in Makati.'],
        ['hotel_name' => 'Grand Hyatt Manila', 'location' => 'Manila (MNL)', 'price' => 13000.00, 'category' => '5 Star', 'description' => 'Landmark in BGC.'],
        ['hotel_name' => 'Seda Hotel Makati', 'location' => 'Manila (MNL)', 'price' => 6500.00, 'category' => '4 Star', 'description' => 'Modern comfort in Makati.'],
        ['hotel_name' => 'Crowne Plaza Manila Galleria', 'location' => 'Manila (MNL)', 'price' => 7500.00, 'category' => '4 Star', 'description' => 'Connected to mall.'],
        ['hotel_name' => 'Seda Vertis North', 'location' => 'Manila (MNL)', 'price' => 6200.00, 'category' => '4 Star', 'description' => 'Quezon City convenience.'],
        ['hotel_name' => 'Novotel Manila Araneta City', 'location' => 'Manila (MNL)', 'price' => 6800.00, 'category' => '4 Star', 'description' => 'Near Araneta Coliseum.'],
        ['hotel_name' => 'Marriott Hotel Manila', 'location' => 'Manila (MNL)', 'price' => 9800.00, 'category' => '5 Star', 'description' => 'Newport City resort.'],
        ['hotel_name' => 'Conrad Manila', 'location' => 'Manila (MNL)', 'price' => 10500.00, 'category' => '5 Star', 'description' => 'Solaire complex luxury.'],
        ['hotel_name' => 'Holiday Inn Express Manila Newport', 'location' => 'Manila (MNL)', 'price' => 4500.00, 'category' => '3 Star', 'description' => 'Value near NAIA.'],
        ['hotel_name' => 'Red Planet Manila Bay', 'location' => 'Manila (MNL)', 'price' => 3200.00, 'category' => 'Budget', 'description' => 'Affordable and clean.'],
        ['hotel_name' => 'Belmont Hotel Manila', 'location' => 'Manila (MNL)', 'price' => 7200.00, 'category' => '4 Star', 'description' => 'Newport City stay.'],
        ['hotel_name' => 'Jasmine Suites Manila', 'location' => 'Manila (MNL)', 'price' => 3800.00, 'category' => 'Budget', 'description' => 'Simple rooms near airport.'],
        ['hotel_name' => 'Hop Inn Hotel Ermita', 'location' => 'Manila (MNL)', 'price' => 2600.00, 'category' => 'Budget', 'description' => 'Central Ermita location.'],
        ['hotel_name' => 'Go Hotels Ermita', 'location' => 'Manila (MNL)', 'price' => 2400.00, 'category' => 'Budget', 'description' => 'No-frills comfort.'],
        ['hotel_name' => 'Winford Manila Resort', 'location' => 'Manila (MNL)', 'price' => 5200.00, 'category' => '4 Star', 'description' => 'Resort-style in the city.'],
        ['hotel_name' => 'Acacia Hotel Manila', 'location' => 'Manila (MNL)', 'price' => 7800.00, 'category' => '4 Star', 'description' => 'Alabang business hotel.'],
        // Boracay Hotels (near MPH/KLO airports)
        ['hotel_name' => 'Shangri-La Boracay', 'location' => 'Boracay (MPH)', 'price' => 18000.00, 'category' => '5 Star', 'description' => 'Private beach resort.'],
        ['hotel_name' => 'Discovery Shores Boracay', 'location' => 'Boracay (MPH)', 'price' => 15000.00, 'category' => '5 Star', 'description' => 'White sand luxury.'],
        ['hotel_name' => 'Crimson Resort and Spa Boracay', 'location' => 'Boracay (MPH)', 'price' => 12000.00, 'category' => '5 Star', 'description' => 'Clifftop resort and spa.'],
        ['hotel_name' => 'Henann Lagoon Resort', 'location' => 'Boracay (MPH)', 'price' => 8500.00, 'category' => '4 Star', 'description' => 'Pool and beach access.'],
        ['hotel_name' => 'Henann Garden Resort', 'location' => 'Boracay (MPH)', 'price' => 7200.00, 'category' => '4 Star', 'description' => 'Garden and beach.'],
        ['hotel_name' => 'Henann Prime Beach Resort', 'location' => 'Boracay (MPH)', 'price' => 9500.00, 'category' => '4 Star', 'description' => 'Station 2 beachfront.'],
        ['hotel_name' => 'Astoria Boracay', 'location' => 'Boracay (MPH)', 'price' => 8800.00, 'category' => '4 Star', 'description' => 'Modern beach resort.'],
        ['hotel_name' => 'The Lind Boracay', 'location' => 'Boracay (MPH)', 'price' => 11000.00, 'category' => '5 Star', 'description' => 'Luxury on White Beach.'],
        ['hotel_name' => 'Boracay Beach Resort', 'location' => 'Boracay (MPH)', 'price' => 5500.00, 'category' => '3 Star', 'description' => 'Beachfront value.'],
        ['hotel_name' => 'Paradise Garden Resort', 'location' => 'Boracay (MPH)', 'price' => 4800.00, 'category' => '3 Star', 'description' => 'Family-friendly resort.'],
        ['hotel_name' => 'Coast Boracay', 'location' => 'Boracay (MPH)', 'price' => 6200.00, 'category' => '4 Star', 'description' => 'Boutique beach hotel.'],
        ['hotel_name' => 'Le Soleil de Boracay', 'location' => 'Boracay (MPH)', 'price' => 5200.00, 'category' => '3 Star', 'description' => 'Quiet beach stay.'],
        ['hotel_name' => 'Boracay Haven Resort', 'location' => 'Boracay (MPH)', 'price' => 3800.00, 'category' => 'Budget', 'description' => 'Affordable island stay.'],
        
        // Cebu Hotels (near CEB airport)
        ['hotel_name' => 'Shangri-La Mactan Resort & Spa', 'location' => 'Cebu (CEB)', 'price' => 14000.00, 'category' => '5 Star', 'description' => 'Island resort and spa.'],
        ['hotel_name' => 'Marriott Hotel Cebu', 'location' => 'Cebu (CEB)', 'price' => 8500.00, 'category' => '5 Star', 'description' => 'Waterfront luxury.'],
        ['hotel_name' => 'Radisson Blu Cebu', 'location' => 'Cebu (CEB)', 'price' => 7200.00, 'category' => '4 Star', 'description' => 'Central business hotel.'],
        ['hotel_name' => 'Waterfront Cebu City Hotel', 'location' => 'Cebu (CEB)', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Casino and events.'],
        ['hotel_name' => 'Quest Hotel Cebu', 'location' => 'Cebu (CEB)', 'price' => 4500.00, 'category' => '4 Star', 'description' => 'Near Ayala Mall.'],
        ['hotel_name' => 'Bayfront Hotel Cebu', 'location' => 'Cebu (CEB)', 'price' => 4200.00, 'category' => '3 Star', 'description' => 'Harbor views.'],
        ['hotel_name' => 'Seda Ayala Center Cebu', 'location' => 'Cebu (CEB)', 'price' => 6800.00, 'category' => '4 Star', 'description' => 'Shopping and dining.'],
        ['hotel_name' => 'Cebu Parklane International Hotel', 'location' => 'Cebu (CEB)', 'price' => 4800.00, 'category' => '4 Star', 'description' => 'City center.'],
        ['hotel_name' => 'Crimson Resort and Spa Mactan', 'location' => 'Cebu (CEB)', 'price' => 11000.00, 'category' => '5 Star', 'description' => 'Beach resort Mactan.'],
        ['hotel_name' => 'Plantation Bay Resort & Spa', 'location' => 'Cebu (CEB)', 'price' => 9500.00, 'category' => '5 Star', 'description' => 'Lagoons and pools.'],
        ['hotel_name' => 'BE Resort Mactan', 'location' => 'Cebu (CEB)', 'price' => 5800.00, 'category' => '4 Star', 'description' => 'Boutique beach resort.'],
        ['hotel_name' => 'Costabella Tropical Beach Hotel', 'location' => 'Cebu (CEB)', 'price' => 5200.00, 'category' => '4 Star', 'description' => 'Mactan beach.'],
        
        // Davao Hotels (near DVO airport)
        ['hotel_name' => 'Marco Polo Davao', 'location' => 'Davao (DVO)', 'price' => 7500.00, 'category' => '5 Star', 'description' => 'Landmark city hotel.'],
        ['hotel_name' => 'Waterfront Insular Hotel Davao', 'location' => 'Davao (DVO)', 'price' => 6200.00, 'category' => '4 Star', 'description' => 'Waterfront resort.'],
        ['hotel_name' => 'Seda Abreeza Davao', 'location' => 'Davao (DVO)', 'price' => 5800.00, 'category' => '4 Star', 'description' => 'Mall-connected.'],
        ['hotel_name' => 'Grand Regal Hotel', 'location' => 'Davao (DVO)', 'price' => 4800.00, 'category' => '4 Star', 'description' => 'Business and events.'],
        ['hotel_name' => 'Apo View Hotel', 'location' => 'Davao (DVO)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Central Davao.'],
        ['hotel_name' => 'Royal Mandaya Hotel', 'location' => 'Davao (DVO)', 'price' => 4500.00, 'category' => '4 Star', 'description' => 'Comfort and value.'],
        ['hotel_name' => 'Park Inn by Radisson Davao', 'location' => 'Davao (DVO)', 'price' => 5200.00, 'category' => '4 Star', 'description' => 'Modern stay.'],
        ['hotel_name' => 'Davao Insular Hotel', 'location' => 'Davao (DVO)', 'price' => 4200.00, 'category' => '3 Star', 'description' => 'Garden hotel.'],
        ['hotel_name' => 'Go Hotels Davao', 'location' => 'Davao (DVO)', 'price' => 2600.00, 'category' => 'Budget', 'description' => 'Affordable Davao.'],
        
        // Baguio Hotels
        ['hotel_name' => 'The Manor at Camp John Hay', 'location' => 'Baguio', 'price' => 8500.00, 'category' => '5 Star', 'description' => 'Pine resort in Camp John Hay.'],
        ['hotel_name' => 'Baguio Country Club', 'location' => 'Baguio', 'price' => 7200.00, 'category' => '4 Star', 'description' => 'Club and golf.'],
        ['hotel_name' => 'Grand Sierra Pines Hotel', 'location' => 'Baguio', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Cool climate stay.'],
        ['hotel_name' => 'Hotel Elizabeth Baguio', 'location' => 'Baguio', 'price' => 4500.00, 'category' => '4 Star', 'description' => 'Session Road area.'],
        ['hotel_name' => 'Baguio Burnham Hotel', 'location' => 'Baguio', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Near Burnham Park.'],
        ['hotel_name' => 'Microtel by Wyndham Baguio', 'location' => 'Baguio', 'price' => 3200.00, 'category' => '3 Star', 'description' => 'Value stay.'],
        ['hotel_name' => 'Citylight Hotel Baguio', 'location' => 'Baguio', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Central Baguio.'],
        ['hotel_name' => 'G1 Lodge Baguio', 'location' => 'Baguio', 'price' => 2200.00, 'category' => 'Budget', 'description' => 'Budget-friendly.'],
        
        // Tagaytay (Manila area)
        ['hotel_name' => 'Taal Vista Hotel', 'location' => 'Manila (MNL)', 'price' => 7500.00, 'category' => '4 Star', 'description' => 'Taal view and cool breeze.'],
        ['hotel_name' => 'Discovery Country Suites', 'location' => 'Manila (MNL)', 'price' => 8500.00, 'category' => '4 Star', 'description' => 'Tagaytay country escape.'],
        ['hotel_name' => 'Sonya\'s Garden', 'location' => 'Manila (MNL)', 'price' => 5500.00, 'category' => '3 Star', 'description' => 'Garden and wellness.'],
        ['hotel_name' => 'Hotel Dominique', 'location' => 'Manila (MNL)', 'price' => 4800.00, 'category' => '3 Star', 'description' => 'Tagaytay ridge.'],
        ['hotel_name' => 'Nurture Wellness Village', 'location' => 'Manila (MNL)', 'price' => 6200.00, 'category' => '4 Star', 'description' => 'Spa and nature.'],
        ['hotel_name' => 'Crosswinds Resort Suites', 'location' => 'Manila (MNL)', 'price' => 6800.00, 'category' => '4 Star', 'description' => 'Swiss-inspired Tagaytay.'],
        
        // Puerto Princesa Hotels
        ['hotel_name' => 'Princess Garden Island Resort', 'location' => 'Puerto Princesa (PPS)', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Island resort Palawan.'],
        ['hotel_name' => 'Astoria Palawan', 'location' => 'Puerto Princesa (PPS)', 'price' => 6800.00, 'category' => '4 Star', 'description' => 'Modern Palawan stay.'],
        ['hotel_name' => 'Microtel by Wyndham Puerto Princesa', 'location' => 'Puerto Princesa (PPS)', 'price' => 4200.00, 'category' => '3 Star', 'description' => 'Airport proximity.'],
        ['hotel_name' => 'Canvas Boutique Hotel', 'location' => 'Puerto Princesa (PPS)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Boutique city hotel.'],
        ['hotel_name' => 'Go Hotels Puerto Princesa', 'location' => 'Puerto Princesa (PPS)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Value in PPS.'],
        ['hotel_name' => 'Palawan Uno Hotel', 'location' => 'Puerto Princesa (PPS)', 'price' => 3200.00, 'category' => 'Budget', 'description' => 'Simple and clean.'],
        
        // Iloilo Hotels
        ['hotel_name' => 'Richmonde Hotel Iloilo', 'location' => 'Iloilo (ILO)', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Business and leisure.'],
        ['hotel_name' => 'Seda Atria', 'location' => 'Iloilo (ILO)', 'price' => 6200.00, 'category' => '4 Star', 'description' => 'Iloilo business park.'],
        ['hotel_name' => 'Courtyard by Marriott Iloilo', 'location' => 'Iloilo (ILO)', 'price' => 6800.00, 'category' => '4 Star', 'description' => 'Marriott comfort.'],
        ['hotel_name' => 'Go Hotels Iloilo', 'location' => 'Iloilo (ILO)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'No-frills Iloilo.'],
        ['hotel_name' => 'Days Hotel Iloilo', 'location' => 'Iloilo (ILO)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Central Iloilo.'],
        ['hotel_name' => 'Urban Inn Iloilo', 'location' => 'Iloilo (ILO)', 'price' => 2400.00, 'category' => 'Budget', 'description' => 'Affordable stay.'],
        
        // Bacolod Hotels
        ['hotel_name' => 'L\'Fisher Hotel', 'location' => 'Bacolod (BCD)', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Landmark Bacolod.'],
        ['hotel_name' => 'Seda Capitol Central', 'location' => 'Bacolod (BCD)', 'price' => 6200.00, 'category' => '4 Star', 'description' => 'Capitol area.'],
        ['hotel_name' => 'Go Hotels Bacolod', 'location' => 'Bacolod (BCD)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Value Bacolod.'],
        ['hotel_name' => 'Sugarland Hotel', 'location' => 'Bacolod (BCD)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'City of Smiles.'],
        ['hotel_name' => 'Pension Bacolod', 'location' => 'Bacolod (BCD)', 'price' => 2200.00, 'category' => 'Budget', 'description' => 'Budget-friendly.'],
        
        // Cagayan de Oro Hotels
        ['hotel_name' => 'Seda Centrio', 'location' => 'Cagayan de Oro (CGY)', 'price' => 6200.00, 'category' => '4 Star', 'description' => 'Mall-connected.'],
        ['hotel_name' => 'Limketkai Luxe Hotel', 'location' => 'Cagayan de Oro (CGY)', 'price' => 6800.00, 'category' => '4 Star', 'description' => 'Luxury in CDO.'],
        ['hotel_name' => 'Mallberry Suites Business Hotel', 'location' => 'Cagayan de Oro (CGY)', 'price' => 4500.00, 'category' => '4 Star', 'description' => 'Business suites.'],
        ['hotel_name' => 'Red Planet Cagayan de Oro', 'location' => 'Cagayan de Oro (CGY)', 'price' => 3200.00, 'category' => 'Budget', 'description' => 'Smart value.'],
        ['hotel_name' => 'Chali Beach Resort', 'location' => 'Cagayan de Oro (CGY)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Beach and city.'],
        
        // Zamboanga Hotels
        ['hotel_name' => 'Grand Astoria Hotel', 'location' => 'Zamboanga (ZAM)', 'price' => 4800.00, 'category' => '4 Star', 'description' => 'City center.'],
        ['hotel_name' => 'Marcian Garden Hotel', 'location' => 'Zamboanga (ZAM)', 'price' => 4200.00, 'category' => '3 Star', 'description' => 'Garden hotel.'],
        ['hotel_name' => 'Lantaka Hotel', 'location' => 'Zamboanga (ZAM)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Seaside stay.'],
        ['hotel_name' => 'Hotel Camila', 'location' => 'Zamboanga (ZAM)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Affordable Zamboanga.'],
        
        // Daraga Hotels
        ['hotel_name' => 'The Oriental Daraga', 'location' => 'Legazpi (DRP)', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Mayon view.'],
        ['hotel_name' => 'Hotel St. Ellis', 'location' => 'Legazpi (DRP)', 'price' => 4200.00, 'category' => '3 Star', 'description' => 'Central Daraga.'],
        ['hotel_name' => 'La Piazza Hotel', 'location' => 'Legazpi (DRP)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Albay stay.'],
        ['hotel_name' => 'Avenue Plaza Daraga', 'location' => 'Legazpi (DRP)', 'price' => 3200.00, 'category' => 'Budget', 'description' => 'Value near Mayon.'],
        
        // Naga Hotels
        ['hotel_name' => 'Avenue Plaza Hotel', 'location' => 'Naga (WNP)', 'price' => 4500.00, 'category' => '4 Star', 'description' => 'Naga landmark.'],
        ['hotel_name' => 'Villa Caceres Hotel', 'location' => 'Naga (WNP)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Camarines Sur.'],
        ['hotel_name' => 'Naga City Hotel', 'location' => 'Naga (WNP)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Pilgrimage base.'],
        
        // Tacloban Hotels
        ['hotel_name' => 'Leyte Park Resort Hotel', 'location' => 'Tacloban (TAC)', 'price' => 4800.00, 'category' => '4 Star', 'description' => 'Resort and pool.'],
        ['hotel_name' => 'Go Hotels Tacloban', 'location' => 'Tacloban (TAC)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Value Tacloban.'],
        ['hotel_name' => 'Z Pad Residency', 'location' => 'Tacloban (TAC)', 'price' => 2200.00, 'category' => 'Budget', 'description' => 'Simple stay.'],
        
        // Dumaguete Hotels
        ['hotel_name' => 'Silliman University Beach Resort', 'location' => 'Dumaguete (DGT)', 'price' => 4200.00, 'category' => '3 Star', 'description' => 'Beach and campus.'],
        ['hotel_name' => 'Bethel Guest House', 'location' => 'Dumaguete (DGT)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Budget Dumaguete.'],
        ['hotel_name' => 'Hotel Nicanor', 'location' => 'Dumaguete (DGT)', 'price' => 3200.00, 'category' => '3 Star', 'description' => 'City of Gentle People.'],
        
        // Tagbilaran/Bohol Hotels
        ['hotel_name' => 'Bohol Beach Club', 'location' => 'Tagbilaran (TAG)', 'price' => 6800.00, 'category' => '4 Star', 'description' => 'Panglao beach.'],
        ['hotel_name' => 'Panglao Island Nature Resort', 'location' => 'Tagbilaran (TAG)', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Nature and beach.'],
        ['hotel_name' => 'Amarela Resort', 'location' => 'Tagbilaran (TAG)', 'price' => 7200.00, 'category' => '4 Star', 'description' => 'Bohol luxury.'],
        ['hotel_name' => 'South Palms Resort Panglao', 'location' => 'Tagbilaran (TAG)', 'price' => 6200.00, 'category' => '4 Star', 'description' => 'Long beach.'],
        ['hotel_name' => 'Bohol Sunside Resort', 'location' => 'Tagbilaran (TAG)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Panglao value.'],
        
        // Kalibo Hotels
        ['hotel_name' => 'Sampaguita Gardens Resort', 'location' => 'Kalibo (KLO)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Gateway to Boracay.'],
        ['hotel_name' => 'La Esperanza Hotel', 'location' => 'Kalibo (KLO)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Kalibo stay.'],
        ['hotel_name' => 'Sampaguita Suites', 'location' => 'Kalibo (KLO)', 'price' => 2200.00, 'category' => 'Budget', 'description' => 'Affordable Aklan.'],
        
        // General Santos Hotels
        ['hotel_name' => 'Microtel by Wyndham General Santos', 'location' => 'General Santos (GES)', 'price' => 4200.00, 'category' => '3 Star', 'description' => 'Tuna capital.'],
        ['hotel_name' => 'Greenleaf Hotel Gensan', 'location' => 'General Santos (GES)', 'price' => 4800.00, 'category' => '4 Star', 'description' => 'Gensan comfort.'],
        ['hotel_name' => 'East Asia Royale Hotel', 'location' => 'General Santos (GES)', 'price' => 3500.00, 'category' => '3 Star', 'description' => 'Business stay.'],
        
        // Butuan Hotels
        ['hotel_name' => 'Almont Inland Resort', 'location' => 'Butuan (BXU)', 'price' => 3800.00, 'category' => '3 Star', 'description' => 'Resort in Butuan.'],
        ['hotel_name' => 'Watergate Hotel', 'location' => 'Butuan (BXU)', 'price' => 3200.00, 'category' => '3 Star', 'description' => 'City center.'],
        ['hotel_name' => 'Prince Hotel Butuan', 'location' => 'Butuan (BXU)', 'price' => 2600.00, 'category' => 'Budget', 'description' => 'Value Butuan.'],
        
        // Surigao Hotels
        ['hotel_name' => 'Tavern Hotel Surigao', 'location' => 'Surigao (SUG)', 'price' => 3500.00, 'category' => '3 Star', 'description' => 'Surigao city.'],
        ['hotel_name' => 'Surigao Gateway Hotel', 'location' => 'Surigao (SUG)', 'price' => 2800.00, 'category' => 'Budget', 'description' => 'Gateway to Siargao.'],
        ['hotel_name' => 'Surigao By The Bay', 'location' => 'Surigao (SUG)', 'price' => 3200.00, 'category' => '3 Star', 'description' => 'Waterfront stay.'],
        
        // Roxas Hotels
        ['hotel_name' => 'Roxas City Capiz', 'location' => 'Roxas (RXS)', 'price' => 2800.00, 'category' => '3 Star', 'description' => 'Seafood capital.'],
        ['hotel_name' => 'Villa Consuelo Hotel', 'location' => 'Roxas (RXS)', 'price' => 2500.00, 'category' => 'Budget', 'description' => 'Roxas value.'],
        ['hotel_name' => 'Roxas President\'s Inn', 'location' => 'Roxas (RXS)', 'price' => 2200.00, 'category' => 'Budget', 'description' => 'Capiz stay.'],
        
        // Clark Hotels
        ['hotel_name' => 'Holiday Inn Express Clark', 'location' => 'Clark (CRK)', 'price' => 4500.00, 'category' => '4 Star', 'description' => 'Near Clark Airport.'],
        ['hotel_name' => 'Widus Hotel & Casino', 'location' => 'Clark (CRK)', 'price' => 5500.00, 'category' => '4 Star', 'description' => 'Clark entertainment.'],
        ['hotel_name' => 'Royce Hotel & Casino', 'location' => 'Clark (CRK)', 'price' => 6800.00, 'category' => '5 Star', 'description' => 'Luxury in Clark.'],
        ['hotel_name' => 'Clark Marriott Hotel', 'location' => 'Clark (CRK)', 'price' => 7200.00, 'category' => '5 Star', 'description' => 'Clark Freeport.'],
        ['hotel_name' => 'Quest Plus Conference Center', 'location' => 'Clark (CRK)', 'price' => 4200.00, 'category' => '3 Star', 'description' => 'Meetings and stay.'],
    ];
    
    $created = 0;
    $skipped = 0;
    
    echo "<div class='info'>Adding " . count($philippinesHotels) . " Philippines hotels...</div>";
    echo "<table><thead><tr><th>Hotel Name</th><th>Location</th><th>Price per Night</th><th>Status</th></tr></thead><tbody>";
    
    foreach ($philippinesHotels as $hotelData) {
        $loc = $hotelData['location'];
        $meta = $locationMeta[$loc] ?? null;
        
        $hotelModel->hotel_name = $hotelData['hotel_name'];
        $hotelModel->location = $loc;
        $hotelModel->price = $hotelData['price'];
        $hotelModel->available_rooms = rand(5, 50);
        $hotelModel->city = $meta['city'] ?? null;
        $hotelModel->country = $meta['country'] ?? 'Philippines';
        $hotelModel->latitude = $meta['lat'] ?? null;
        $hotelModel->longitude = $meta['lng'] ?? null;
        $hotelModel->google_maps_link = $meta['maps'] ?? ('https://www.google.com/maps/search/?api=1&query=' . urlencode($hotelData['hotel_name'] . ' ' . $loc . ' Philippines'));
        $hotelModel->address = ($meta['address'] ?? $loc) . ', Philippines';
        $hotelModel->category = $hotelData['category'] ?? null;
        $hotelModel->description = $hotelData['description'] ?? null;
        
        if ($hotelModel->create()) {
            $created++;
            echo "<tr><td>{$hotelData['hotel_name']}</td><td>{$hotelData['location']}</td><td>₱" . number_format($hotelData['price'], 2) . "</td><td style='color: green;'>✓ Created</td></tr>";
        } else {
            $skipped++;
            echo "<tr><td>{$hotelData['hotel_name']}</td><td>{$hotelData['location']}</td><td>₱" . number_format($hotelData['price'], 2) . "</td><td style='color: orange;'>⚠ Skipped</td></tr>";
        }
    }
    
    echo "</tbody></table>";
    
    echo "<div class='success'>
        <strong>✅ Successfully created $created hotel(s)!</strong><br>
        " . ($skipped > 0 ? "$skipped hotel(s) were skipped (may already exist).<br>" : "") . "
    </div>";
    
    echo "<div class='info'>
        <strong>ℹ️ Coverage:</strong><br>
        • Real Philippine hotels across major destinations<br>
        • Price range: ₱2,500 - ₱18,000 per night<br>
        • Locations: Manila, Makati, Quezon City, Pasay, Boracay, Cebu, Davao, Baguio, Tagaytay, and more<br>
        • Includes luxury resorts, business hotels, and budget accommodations
    </div>";
    
    echo "<div class='info' style='margin-top: 20px;'>
        <strong>Next Steps:</strong><br>
        1. Go to <a href='hotels.php'>Admin Hotels Page</a> to view all hotels<br>
        2. Students can now book these hotels from <a href='../student/book.php?tab=hotels'>Student Booking Page</a>
    </div>";

} catch (Exception $e) {
    echo "<div class='error'>
        <strong>Error:</strong><br>
        " . htmlspecialchars($e->getMessage()) . "<br><br>
        <strong>Common Solutions:</strong><br>
        1. Make sure the database is set up correctly<br>
        2. Check that the HOTEL table exists<br>
        3. Verify database connection settings in config/database.php
    </div>";
}

echo "</div></body></html>";
?>
