<?php
/**
 * Seed Flights Logic – Generate Philippines flights for a short period
 * BC-RESERVA – GDS Booking Simulator
 *
 * Reusable logic: deletes all existing flights and creates new ones
 * for the next N months (default 12 for one-year generation). Used by seed_flights.php and admin flights.php.
 *
 * @param PDO $conn Database connection
 * @param Flight $flightModel Flight model instance
 * @param int $months Number of months to generate (default 12 for one year)
 * @return array ['deleted' => int, 'created' => int]
 */

if (!defined('BC_RESERVA_SEED_FLIGHTS_LOGIC')) {
    define('BC_RESERVA_SEED_FLIGHTS_LOGIC', true);
}
if (!function_exists('bc_reserva_ident')) {
    require_once __DIR__ . '/../config/database.php';
}
if (!class_exists('FlightSeat')) {
    @include_once __DIR__ . '/../models/FlightSeat.php';
}

function generateFlightsForOneYear(PDO $conn, $flightModel, $months = 12) {
    @set_time_limit(600); // 10 minutes for flight + seat generation
    $deleted = 0;
    $created = 0;

    if (!bc_reserva_has_table('flight')) {
        throw new RuntimeException(
            'The flight table does not exist in this database. On Hostinger, open phpMyAdmin for your site database, ' .
            'import sql/schema.sql (skip CREATE DATABASE / USE if you already selected the DB), then run the SQL migrations ' .
            'under sql/ in a sensible order (or use the admin migrate_*.php scripts locally, then export the full DB).'
        );
    }

    $flightTable = bc_reserva_ident('flight');
    // Delete all existing flights (FLIGHT_FARE and FLIGHT_SEAT CASCADE)
    $stmt = $conn->prepare('DELETE FROM ' . $flightTable);
    $stmt->execute();
    $deleted = $stmt->rowCount();

    $airlines = [
        'Philippine Airlines' => ['base_price_multiplier' => 1.0, 'price_variance' => 0.15],
        'Cebu Pacific' => ['base_price_multiplier' => 0.75, 'price_variance' => 0.20],
        'AirAsia Philippines' => ['base_price_multiplier' => 0.70, 'price_variance' => 0.25]
    ];

    $routePrices = [
        'Manila (MNL)' => [
            'Cebu (CEB)' => 4500, 'Davao (DVO)' => 8500, 'Boracay (MPH)' => 4500, 'Puerto Princesa (PPS)' => 6200,
            'Iloilo (ILO)' => 3800, 'Bacolod (BCD)' => 3800, 'Clark (CRK)' => 2100, 'Cagayan de Oro (CGY)' => 7200,
            'Zamboanga (ZAM)' => 7800, 'Legazpi (DRP)' => 3200, 'Tacloban (TAC)' => 4200, 'Kalibo (KLO)' => 4800,
            'Tagbilaran (TAG)' => 4100, 'Dumaguete (DGT)' => 4500, 'Butuan (BXU)' => 6800, 'Surigao (SUG)' => 7200,
            'Roxas (RXS)' => 3600, 'General Santos (GES)' => 8200, 'Laoag (LAO)' => 4500, 'Tuguegarao (TUG)' => 5200,
            'Cauayan (CYZ)' => 4800, 'San Jose (SJI)' => 4200, 'Busuanga (USU)' => 5800, 'El Nido (ENI)' => 6500,
            'Siargao (IAO)' => 7500, 'Camiguin (CGM)' => 6800, 'Cotabato (CBO)' => 7800
        ],
        'Cebu (CEB)' => [
            'Manila (MNL)' => 4500, 'Davao (DVO)' => 4200, 'Boracay (MPH)' => 3900, 'Iloilo (ILO)' => 3100,
            'Bacolod (BCD)' => 3200, 'Puerto Princesa (PPS)' => 5800, 'Tagbilaran (TAG)' => 1800, 'Dumaguete (DGT)' => 2200,
            'Tacloban (TAC)' => 2800, 'Cagayan de Oro (CGY)' => 3800, 'Zamboanga (ZAM)' => 4500, 'General Santos (GES)' => 4800,
            'Butuan (BXU)' => 3500, 'Surigao (SUG)' => 3800, 'Siargao (IAO)' => 4200, 'Camiguin (CGM)' => 3200,
            'Legazpi (DRP)' => 3500
        ],
        'Davao (DVO)' => [
            'Manila (MNL)' => 8500, 'Cebu (CEB)' => 4200, 'General Santos (GES)' => 2800, 'Cagayan de Oro (CGY)' => 3500,
            'Zamboanga (ZAM)' => 4200, 'Butuan (BXU)' => 2500, 'Surigao (SUG)' => 3200, 'Cotabato (CBO)' => 2800
        ],
        'Boracay (MPH)' => [ 'Manila (MNL)' => 4500, 'Cebu (CEB)' => 3900, 'Kalibo (KLO)' => 1200 ],
        'Iloilo (ILO)' => [ 'Manila (MNL)' => 3800, 'Cebu (CEB)' => 3100, 'Bacolod (BCD)' => 1800 ],
        'Bacolod (BCD)' => [ 'Manila (MNL)' => 3800, 'Cebu (CEB)' => 3200, 'Iloilo (ILO)' => 1800 ],
        'Puerto Princesa (PPS)' => [ 'Manila (MNL)' => 6200, 'Cebu (CEB)' => 5800, 'El Nido (ENI)' => 2800, 'Busuanga (USU)' => 3200 ],
        'Cagayan de Oro (CGY)' => [ 'Manila (MNL)' => 7200, 'Cebu (CEB)' => 3800, 'Davao (DVO)' => 3500, 'Butuan (BXU)' => 1800 ],
        'Clark (CRK)' => [ 'Manila (MNL)' => 2100, 'Cebu (CEB)' => 4200, 'Boracay (MPH)' => 4200 ],
        'General Santos (GES)' => [ 'Manila (MNL)' => 8200, 'Cebu (CEB)' => 4800, 'Davao (DVO)' => 2800 ],
        'Zamboanga (ZAM)' => [ 'Manila (MNL)' => 7800, 'Cebu (CEB)' => 4500, 'Davao (DVO)' => 4200 ],
        'Legazpi (DRP)' => [ 'Manila (MNL)' => 3200, 'Cebu (CEB)' => 3500, 'Clark (CRK)' => 2800 ]
    ];

    $routeDurations = [
        'Manila (MNL)' => [
            'Cebu (CEB)' => 90, 'Davao (DVO)' => 120, 'Boracay (MPH)' => 75, 'Puerto Princesa (PPS)' => 105,
            'Iloilo (ILO)' => 75, 'Bacolod (BCD)' => 75, 'Clark (CRK)' => 30, 'Cagayan de Oro (CGY)' => 110,
            'Zamboanga (ZAM)' => 130, 'Legazpi (DRP)' => 60, 'Tacloban (TAC)' => 85, 'Kalibo (KLO)' => 80,
            'Tagbilaran (TAG)' => 80, 'Dumaguete (DGT)' => 90, 'Butuan (BXU)' => 100, 'Surigao (SUG)' => 110,
            'Roxas (RXS)' => 70, 'General Santos (GES)' => 125, 'Laoag (LAO)' => 75, 'Tuguegarao (TUG)' => 85,
            'Cauayan (CYZ)' => 80, 'San Jose (SJI)' => 70, 'Busuanga (USU)' => 95, 'El Nido (ENI)' => 100,
            'Siargao (IAO)' => 115, 'Camiguin (CGM)' => 105, 'Cotabato (CBO)' => 130
        ],
        'Cebu (CEB)' => [
            'Manila (MNL)' => 90, 'Davao (DVO)' => 90, 'Boracay (MPH)' => 60, 'Iloilo (ILO)' => 45, 'Bacolod (BCD)' => 50,
            'Puerto Princesa (PPS)' => 120, 'Tagbilaran (TAG)' => 30, 'Dumaguete (DGT)' => 40, 'Tacloban (TAC)' => 55,
            'Cagayan de Oro (CGY)' => 70, 'Zamboanga (ZAM)' => 85, 'General Santos (GES)' => 95, 'Butuan (BXU)' => 65,
            'Surigao (SUG)' => 70, 'Siargao (IAO)' => 80, 'Camiguin (CGM)' => 60, 'Legazpi (DRP)' => 75
        ],
        'Davao (DVO)' => [
            'Manila (MNL)' => 120, 'Cebu (CEB)' => 90, 'General Santos (GES)' => 45, 'Cagayan de Oro (CGY)' => 60,
            'Zamboanga (ZAM)' => 70, 'Butuan (BXU)' => 50, 'Surigao (SUG)' => 55, 'Cotabato (CBO)' => 40
        ],
        'Boracay (MPH)' => [ 'Manila (MNL)' => 75, 'Cebu (CEB)' => 60, 'Kalibo (KLO)' => 25 ],
        'Iloilo (ILO)' => [ 'Manila (MNL)' => 75, 'Cebu (CEB)' => 45, 'Bacolod (BCD)' => 30 ],
        'Bacolod (BCD)' => [ 'Manila (MNL)' => 75, 'Cebu (CEB)' => 50, 'Iloilo (ILO)' => 30 ],
        'Puerto Princesa (PPS)' => [ 'Manila (MNL)' => 105, 'Cebu (CEB)' => 120, 'El Nido (ENI)' => 45, 'Busuanga (USU)' => 50 ],
        'Cagayan de Oro (CGY)' => [ 'Manila (MNL)' => 110, 'Cebu (CEB)' => 70, 'Davao (DVO)' => 60, 'Butuan (BXU)' => 35 ],
        'Clark (CRK)' => [ 'Manila (MNL)' => 30, 'Cebu (CEB)' => 85, 'Boracay (MPH)' => 70 ],
        'General Santos (GES)' => [ 'Manila (MNL)' => 125, 'Cebu (CEB)' => 95, 'Davao (DVO)' => 45 ],
        'Zamboanga (ZAM)' => [ 'Manila (MNL)' => 130, 'Cebu (CEB)' => 85, 'Davao (DVO)' => 70 ],
        'Legazpi (DRP)' => [ 'Manila (MNL)' => 60, 'Cebu (CEB)' => 75, 'Clark (CRK)' => 55 ]
    ];

    $departureTimes = ['06:00', '07:30', '09:00', '10:30', '12:00', '13:30', '15:00', '16:30', '18:00', '19:30', '21:00'];

    // Ensure all locations have both directions by filling missing reverse routes.
    foreach ($routePrices as $origin => $destinations) {
        foreach ($destinations as $destination => $basePrice) {
            if (!isset($routePrices[$destination])) {
                $routePrices[$destination] = [];
            }
            if (!isset($routePrices[$destination][$origin])) {
                $routePrices[$destination][$origin] = $basePrice;
            }
            if (!isset($routeDurations[$destination])) {
                $routeDurations[$destination] = [];
            }
            if (!isset($routeDurations[$destination][$origin])) {
                $routeDurations[$destination][$origin] = $routeDurations[$origin][$destination] ?? 90;
            }
        }
    }

    $philippinesFlights = [];
    $start = new DateTime('today');
    $end = new DateTime('today +' . (int)$months . ' months');
    $interval = new DateInterval('P1M');
    $period = new DatePeriod($start, $interval, $end);

    // Stagger route schedules so dates are alternated per location pair.
    $daysBetweenFlights = 4; // ~2 flights per week per route

    $routeIndex = 0;
    foreach ($period as $dt) {
        $year = (int)$dt->format('Y');
        $month = (int)$dt->format('n');
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

        foreach ($routePrices as $origin => $destinations) {
            foreach ($destinations as $destination => $basePrice) {
                $routeOffset = $routeIndex % $daysBetweenFlights;
                for ($day = 1 + $routeOffset; $day <= $daysInMonth; $day += $daysBetweenFlights) {
                    $day = (int)$day;
                    if ($day > $daysInMonth) break;

                    $airlineName = array_rand($airlines);
                    $airlineData = $airlines[$airlineName];
                    $variance = rand(-20, 20) / 100;
                    $finalPrice = round($basePrice * $airlineData['base_price_multiplier'] * (1 + $variance), 2);
                    $departureTime = $departureTimes[array_rand($departureTimes)];
                    $durationMinutes = $routeDurations[$origin][$destination] ?? 90;

                    $departureDateTime = sprintf('%04d-%02d-%02d %s:00', $year, $month, $day, $departureTime);
                    $departureTimestamp = strtotime($departureDateTime);
                    if ($departureTimestamp < $start->getTimestamp()) continue;
                    if ($departureTimestamp > $end->getTimestamp()) continue;

                    $arrivalTimestamp = $departureTimestamp + ($durationMinutes * 60);
                    $philippinesFlights[] = [
                        'airline' => $airlineName,
                        'origin' => $origin,
                        'destination' => $destination,
                        'price' => $finalPrice,
                        'departure_date' => date('Y-m-d H:i:s', $departureTimestamp),
                        'arrival_date' => date('Y-m-d H:i:s', $arrivalTimestamp),
                        'stops' => 0
                    ];
                }
                $routeIndex++;
            }
        }
    }

    $connectingRoutes = [
        ['origin' => 'Manila (MNL)', 'stop' => 'Cebu (CEB)', 'destination' => 'Davao (DVO)', 'base_price' => 7200],
        ['origin' => 'Manila (MNL)', 'stop' => 'Cebu (CEB)', 'destination' => 'Boracay (MPH)', 'base_price' => 4800],
        ['origin' => 'Davao (DVO)', 'stop' => 'Cebu (CEB)', 'destination' => 'Manila (MNL)', 'base_price' => 7500],
        ['origin' => 'Cebu (CEB)', 'stop' => 'Manila (MNL)', 'destination' => 'Puerto Princesa (PPS)', 'base_price' => 5800],
        ['origin' => 'Iloilo (ILO)', 'stop' => 'Cebu (CEB)', 'destination' => 'Davao (DVO)', 'base_price' => 6500]
    ];
    $maxConnecting = min(25, (int)(count($philippinesFlights) * 0.05)); // cap connecting flights for speed
    $daysInRange = min(365, $months * 31);
    for ($i = 0; $i < $maxConnecting; $i++) {
        $route = $connectingRoutes[array_rand($connectingRoutes)];
        $dt = clone $start;
        $dt->modify('+' . rand(0, max(1, $daysInRange - 1)) . ' days');
        if ($dt > $end) $dt = clone $end;
        $month = (int)$dt->format('n');
        $year = (int)$dt->format('Y');
        $day = min((int)$dt->format('j'), cal_days_in_month(CAL_GREGORIAN, $month, $year));
        $departureTime = $departureTimes[array_rand($departureTimes)];
        $airlineName = array_rand($airlines);
        $airlineData = $airlines[$airlineName];
        $finalPrice = round($route['base_price'] * $airlineData['base_price_multiplier'] * (1 + (rand(-15, 15) / 100)), 2);
        $departureDateTime = sprintf('%04d-%02d-%02d %s:00', $year, $month, $day, $departureTime);
        $departureTimestamp = strtotime($departureDateTime);
        if ($departureTimestamp < $start->getTimestamp() || $departureTimestamp > $end->getTimestamp()) continue;
        $firstLegDuration = $routeDurations[$route['origin']][$route['stop']] ?? 90;
        $stopArrival = $departureTimestamp + ($firstLegDuration * 60);
        $layover = rand(60, 180) * 60;
        $stopDeparture = $stopArrival + $layover;
        $secondLegDuration = $routeDurations[$route['stop']][$route['destination']] ?? 90;
        $arrivalTimestamp = $stopDeparture + ($secondLegDuration * 60);
        $philippinesFlights[] = [
            'airline' => $airlineName,
            'origin' => $route['origin'],
            'destination' => $route['destination'],
            'price' => $finalPrice,
            'departure_date' => date('Y-m-d H:i:s', $departureTimestamp),
            'arrival_date' => date('Y-m-d H:i:s', $arrivalTimestamp),
            'stops' => 1,
            'stop_1_airport' => $route['stop'],
            'stop_1_arrival' => date('Y-m-d H:i:s', $stopArrival),
            'stop_1_departure' => date('Y-m-d H:i:s', $stopDeparture)
        ];
    }

    // Default aircraft for generated flights so FLIGHT_SEAT can be created (all seats available)
    $default_aircraft_id = null;
    $default_total_seats = null;
    try {
        $aircraftTable = bc_reserva_ident('aircraft');
        $ar = $conn->query('SELECT aircraft_id, capacity FROM ' . $aircraftTable . ' LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if ($ar) {
            $default_aircraft_id = (int)$ar['aircraft_id'];
            $default_total_seats = (int)$ar['capacity'];
        }
    } catch (Exception $e) {
        // ignore
    }

    $useFlightSeat = class_exists('FlightSeat');
    foreach ($philippinesFlights as $flightData) {
        $flightModel->airline = $flightData['airline'];
        $flightModel->origin = $flightData['origin'];
        $flightModel->destination = $flightData['destination'];
        $flightModel->price = $flightData['price'];
        $flightModel->departure_date = $flightData['departure_date'];
        $flightModel->arrival_date = $flightData['arrival_date'];
        $flightModel->stops = $flightData['stops'] ?? 0;
        $flightModel->stop_1_airport = $flightData['stop_1_airport'] ?? null;
        $flightModel->stop_1_arrival = $flightData['stop_1_arrival'] ?? null;
        $flightModel->stop_1_departure = $flightData['stop_1_departure'] ?? null;
        $flightModel->stop_2_airport = null;
        $flightModel->stop_2_arrival = null;
        $flightModel->stop_2_departure = null;
        $flightModel->aircraft_id = $default_aircraft_id;
        $flightModel->total_seats = $default_total_seats;
        // Default included baggage: 1pc hand-carry (7 kg), 1pc checked (20 kg)
        $flightModel->cabin_baggage_kg = 7;
        $flightModel->checked_baggage_kg = 20;
        if ($flightModel->create()) {
            $created++;
            if ($useFlightSeat && $default_aircraft_id) {
                try {
                    $flightSeat = new FlightSeat();
                    // Pass only flight_id so all seats are created as available (no occupancy)
                    $flightSeat->generateForFlight($flightModel->flight_id);
                } catch (Exception $e) {
                    error_log('Flight seat generation failed: ' . $e->getMessage());
                }
            }
        }
    }

    return ['deleted' => $deleted, 'created' => $created];
}
