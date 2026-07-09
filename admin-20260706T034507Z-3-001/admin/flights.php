<?php
/**
 * Admin Flights Management
 * BC-RESERVA – GDS Booking Simulator
 * 
 * CRUD interface for managing flight information.
 * Allows admin to add, edit, delete, and view all flights.
 */

require_once __DIR__ . '/auth_middleware.php';

$admin = requireAdminAccess();
$pageTitle = 'Manage Flights';

require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/Aircraft.php';
require_once __DIR__ . '/../models/FlightSeat.php';

$flightModel = new Flight();
$aircraftList = [];
try {
    $aircraftModel = new Aircraft();
    $aircraftList = $aircraftModel->readAll();
} catch (Exception $e) {
    $aircraftList = [];
}
$message = '';
$messageType = '';

// Check for success message from redirect
if (isset($_GET['success'])) {
    $message = isset($_GET['generated']) && (int)$_GET['generated'] > 0
        ? 'Flights generated successfully. ' . (int)$_GET['generated'] . ' new flight(s) added for 1 year from today. All previous flights were removed.'
        : 'Flight operation completed successfully.';
    $messageType = 'success';
}

// Handle airline image upload FIRST (separate from flight CRUD)
$is_airline_image_upload = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_airline_image') {
    $is_airline_image_upload = true;
    $airline_name = trim($_POST['airline_name'] ?? '');
    if (!empty($airline_name) && isset($_FILES['airline_image']) && $_FILES['airline_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../storage/airlines/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['airline_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            // Single image per airline: the one admin adds (airline_{sanitized}.jpg only, do not duplicate)
            $sanitized_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($airline_name));
            $target_file = $upload_dir . 'airline_' . $sanitized_name . '.jpg';
            $gd_available = function_exists('imagecreatefrompng') && function_exists('imagejpeg');

            if ($file_extension === 'jpg' || $file_extension === 'jpeg') {
                move_uploaded_file($_FILES['airline_image']['tmp_name'], $target_file);
                $message = 'Airline image uploaded successfully.';
                $messageType = 'success';
            } elseif ($gd_available) {
                // Convert PNG/GIF to JPG using GD
                $image = null;
                if ($file_extension === 'png') {
                    $image = @imagecreatefrompng($_FILES['airline_image']['tmp_name']);
                } elseif ($file_extension === 'gif') {
                    $image = @imagecreatefromgif($_FILES['airline_image']['tmp_name']);
                }
                if ($image) {
                    imagejpeg($image, $target_file, 85);
                    imagedestroy($image);
                    $message = 'Airline image uploaded successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Could not process image. Please upload a JPG image.';
                    $messageType = 'error';
                }
            } else {
                $message = 'PNG/GIF conversion is not available on this server (GD extension missing). Please upload a JPG/JPEG image.';
                $messageType = 'error';
            }
        } else {
            $message = 'Invalid file format. Please upload JPG, PNG, or GIF.';
            $messageType = 'error';
        }
    } else {
        if (empty($airline_name)) {
            $message = 'Please select an airline.';
            $messageType = 'error';
        } elseif (!isset($_FILES['airline_image']) || $_FILES['airline_image']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Please select an image file to upload.';
            $messageType = 'error';
        }
    }
}

// Handle form submissions (only if not airline image upload)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_airline_image_upload) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $airline_select = trim($_POST['airline'] ?? '');
        $airline_from_other = trim($_POST['airline_other'] ?? '');
        $flightModel->airline = $airline_from_other !== '' ? $airline_from_other : $airline_select;
        $flightModel->origin = trim($_POST['origin'] ?? '');
        $flightModel->destination = trim($_POST['destination'] ?? '');
        $useMultiCabinPost = $flightModel->hasFlightFareTable();
        $cabinFares = [];
        if ($useMultiCabinPost && !empty($_POST['cabin_fare_class'])) {
            foreach ((array)$_POST['cabin_fare_class'] as $i => $fc) {
                $fc = trim($fc);
                if ($fc === '') continue;
                $cabinFares[] = [
                    'fare_class' => $fc,
                    'price' => isset($_POST['cabin_fare_price'][$i]) ? (float)$_POST['cabin_fare_price'][$i] : 0,
                    'meal' => !empty($_POST['cabin_fare_meal'][$i]) ? trim($_POST['cabin_fare_meal'][$i]) : 'Snack Only',
                    'cabin_baggage_kg' => isset($_POST['cabin_fare_cabin_kg'][$i]) && $_POST['cabin_fare_cabin_kg'][$i] !== '' ? (int)$_POST['cabin_fare_cabin_kg'][$i] : null,
                    'checked_baggage_kg' => isset($_POST['cabin_fare_checked_kg'][$i]) && $_POST['cabin_fare_checked_kg'][$i] !== '' ? (int)$_POST['cabin_fare_checked_kg'][$i] : null,
                ];
            }
        }
        if ($useMultiCabinPost && !empty($cabinFares)) {
            $first = $cabinFares[0];
            $flightModel->price = (float)$first['price'];
            $flightModel->fare_class = $first['fare_class'];
        } else {
            $flightModel->price = isset($_POST['price']) ? (float)$_POST['price'] : null;
            $flightModel->fare_class = !empty($_POST['fare_class']) ? trim($_POST['fare_class']) : 'Economy';
        }
        // Convert datetime-local format (YYYY-MM-DDTHH:MM) to MySQL DATETIME (YYYY-MM-DD HH:MM:SS)
        $dep = $_POST['departure_date'] ?? '';
        $arr = $_POST['arrival_date'] ?? '';
        $flightModel->departure_date = $dep ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $dep))) : '';
        $flightModel->arrival_date = $arr ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $arr))) : '';
        $flightModel->stops = isset($_POST['stops']) ? (int)$_POST['stops'] : 0;
        $flightModel->stop_1_airport = !empty($_POST['stop_1_airport']) ? trim($_POST['stop_1_airport']) : null;
        $s1a = $_POST['stop_1_arrival'] ?? '';
        $s1d = $_POST['stop_1_departure'] ?? '';
        $flightModel->stop_1_arrival = $s1a ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $s1a))) : null;
        $flightModel->stop_1_departure = $s1d ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $s1d))) : null;
        $flightModel->stop_2_airport = !empty($_POST['stop_2_airport']) ? trim($_POST['stop_2_airport']) : null;
        $s2a = $_POST['stop_2_arrival'] ?? '';
        $s2d = $_POST['stop_2_departure'] ?? '';
        $flightModel->stop_2_arrival = $s2a ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $s2a))) : null;
        $flightModel->stop_2_departure = $s2d ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $s2d))) : null;
        $flightModel->aircraft_id = !empty($_POST['aircraft_id']) ? (int)$_POST['aircraft_id'] : null;
        $flightModel->aircraft = null; // Display name comes from Aircraft table when needed
        $flightModel->total_seats = isset($_POST['total_seats']) && $_POST['total_seats'] !== '' ? (int)$_POST['total_seats'] : null;
        $flightModel->seat = 'N/A';
        if ($useMultiCabinPost && !empty($cabinFares)) {
            $flightModel->meal = !empty($cabinFares[0]['meal']) ? trim($cabinFares[0]['meal']) : 'Snack Only';
            $flightModel->cabin_baggage_kg = $cabinFares[0]['cabin_baggage_kg'];
            $flightModel->checked_baggage_kg = $cabinFares[0]['checked_baggage_kg'];
        } else {
            $flightModel->fare_class = !empty($_POST['fare_class']) ? trim($_POST['fare_class']) : 'Economy';
            $flightModel->meal = 'Snack Only';
            $flightModel->cabin_baggage_kg = null;
            $flightModel->checked_baggage_kg = null;
            if ($action === 'update' && !empty($_POST['flight_id'])) {
                $tempF = new Flight();
                $existing = $tempF->readOne((int)$_POST['flight_id']);
                if ($existing) {
                    $flightModel->meal = $existing['meal'] ?? 'Snack Only';
                    $flightModel->cabin_baggage_kg = isset($existing['cabin_baggage_kg']) ? (int)$existing['cabin_baggage_kg'] : null;
                    $flightModel->checked_baggage_kg = isset($existing['checked_baggage_kg']) ? (int)$existing['checked_baggage_kg'] : null;
                }
            }
        }
        if (!$useMultiCabinPost || empty($cabinFares)) {
            $flightModel->fare_class = !empty($_POST['fare_class']) ? trim($_POST['fare_class']) : 'Economy';
        }
        // Flight status: always 'Scheduled' for new flights, preserve existing status for updates
        if ($action === 'create') {
            $flightModel->flight_status = 'Scheduled';
        } else {
            // For updates, preserve the existing flight status (status is managed automatically via archiving)
            // Use a separate instance - readOne() overwrites the model, which would discard our form data
            $tempFlight = new Flight();
            $existingRow = $tempFlight->readOne((int)($_POST['flight_id'] ?? 0));
            $flightModel->flight_status = $existingRow ? ($existingRow['flight_status'] ?? 'Scheduled') : 'Scheduled';
        }
        
        if (empty($flightModel->airline) || $flightModel->airline === '__other__' || empty($flightModel->origin) ||
            empty($flightModel->destination) || empty($flightModel->departure_date) ||
            empty($flightModel->arrival_date)) {
            $message = ($flightModel->airline === '__other__' ? 'Please enter airline name when selecting Other. ' : '') . 'Please fill in all required fields including departure and arrival times.';
            $messageType = 'error';
        } elseif ($useMultiCabinPost && empty($cabinFares)) {
            $message = 'Please add at least one cabin fare (e.g. Economy with price).';
            $messageType = 'error';
        } elseif ($flightModel->price === null || $flightModel->price < 0) {
            $message = 'Please set a valid price (at least one cabin with price ≥ 0).';
            $messageType = 'error';
        } elseif ($flightModel->stops > 0 && empty($flightModel->stop_1_airport)) {
            $message = 'Please provide stop 1 airport for connecting flights.';
            $messageType = 'error';
        } elseif ($flightModel->stops == 2 && empty($flightModel->stop_2_airport)) {
            $message = 'Please provide stop 2 airport for 2-stop flights.';
            $messageType = 'error';
        } elseif (strtotime($flightModel->arrival_date) <= strtotime($flightModel->departure_date)) {
            $message = 'Arrival time must be later than departure time. Same date is allowed, but arrival time must be after departure.';
            $messageType = 'error';
        } else {
            if ($action === 'create') {
                try {
                    if ($flightModel->create()) {
                        $flight_id_created = $flightModel->flight_id;
                        if ($useMultiCabinPost && !empty($cabinFares)) {
                            $flightModel->setFares($flight_id_created, $cabinFares);
                        }
                        try {
                            $flightSeat = new FlightSeat();
                            $flightSeat->generateForFlight($flight_id_created);
                        } catch (Exception $e) {
                            error_log('Flight seat generation failed: ' . $e->getMessage());
                        }
                        $message = 'Flight created successfully.';
                        $messageType = 'success';
                        // Redirect and re-open Add modal so user can add another flight
                        header('Location: flights.php?success=1&open_add=1');
                        exit();
                    } else {
                        $message = 'Failed to create flight. Please check all required fields are filled correctly.';
                        $messageType = 'error';
                    }
                } catch (Exception $e) {
                    $message = 'Error creating flight: ' . $e->getMessage();
                    $messageType = 'error';
                }
            } else {
                $flightModel->flight_id = $_POST['flight_id'] ?? 0;
                try {
                    if ($flightModel->update()) {
                        if ($useMultiCabinPost && !empty($cabinFares)) {
                            $flightModel->setFares($flightModel->flight_id, $cabinFares);
                        }
                        $message = 'Flight updated successfully.';
                        $messageType = 'success';
                        // Clear edit mode
                        header('Location: flights.php?success=1');
                        exit();
                    } else {
                        $message = 'Failed to update flight. Please check all required fields are filled correctly.';
                        $messageType = 'error';
                    }
                } catch (Exception $e) {
                    $message = 'Error updating flight: ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
        }
    } elseif ($action === 'delete') {
        $flight_id = $_POST['flight_id'] ?? 0;
        if ($flightModel->delete($flight_id)) {
            $message = 'Flight deleted successfully.';
            $messageType = 'success';
        } else {
            $message = 'Failed to delete flight.';
            $messageType = 'error';
        }
    } elseif ($action === 'generate_flights') {
        try {
            require_once __DIR__ . '/../config/database.php';
            require_once __DIR__ . '/seed_flights_logic.php';
            $database = new Database();
            $conn = $database->getConnection();
            $result = generateFlightsForOneYear($conn, $flightModel);
            header('Location: flights.php?success=1&generated=' . (int)$result['created']);
            exit();
        } catch (Exception $e) {
            $message = 'Failed to generate flights: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Search filters
$filter_origin = isset($_GET['filter_origin']) ? trim($_GET['filter_origin']) : '';
$filter_destination = isset($_GET['filter_destination']) ? trim($_GET['filter_destination']) : '';
$filter_airline = isset($_GET['filter_airline']) ? trim($_GET['filter_airline']) : '';
$filter_date_from = isset($_GET['filter_date_from']) ? trim($_GET['filter_date_from']) : '';
$filter_date_to = isset($_GET['filter_date_to']) ? trim($_GET['filter_date_to']) : '';

// Get flights: future / active only (past Completed flights are not listed here)
$flights = $flightModel->readAllForAdmin(false, false, $filter_origin ?: null, $filter_destination ?: null, $filter_airline ?: null, $filter_date_from ?: null, $filter_date_to ?: null);
$editFlight = null;
$useMultiCabin = $flightModel->hasFlightFareTable();
$editFlightFares = [];
if (isset($_GET['edit'])) {
    $editFlight = $flightModel->readOne((int)$_GET['edit']);
    if ($editFlight && $useMultiCabin) {
        $editFlightFares = $flightModel->readFares($editFlight['flight_id']);
    }
    if ($editFlight && empty($editFlightFares)) {
        $editFlightFares = [['fare_class' => $editFlight['fare_class'] ?? 'Economy', 'price' => $editFlight['price'] ?? 0, 'cabin_baggage_kg' => $editFlight['cabin_baggage_kg'] ?? null, 'checked_baggage_kg' => $editFlight['checked_baggage_kg'] ?? null]];
    }
}

// Get unique airlines for image management and for dropdown
$unique_airlines = array_unique(array_column($flights, 'airline'));
// Template flight names: common airlines (dropdown for creating flights)
$template_airlines = [
    'Philippine Airlines',
    'Cebu Pacific',
    'AirAsia Philippines',
    'PAL Express',
    'SkyJet Airlines',
    'Cebgo',
];
$airline_dropdown_list = array_unique(array_merge($template_airlines, $unique_airlines));
sort($airline_dropdown_list);
// When editing, ensure current airline is in the list
if ($editFlight && !empty($editFlight['airline']) && !in_array($editFlight['airline'], $airline_dropdown_list)) {
    $airline_dropdown_list[] = $editFlight['airline'];
    sort($airline_dropdown_list);
}
// When filtering by airline, ensure it appears in the dropdown
if ($filter_airline !== '' && !in_array($filter_airline, $airline_dropdown_list)) {
    $airline_dropdown_list[] = $filter_airline;
    sort($airline_dropdown_list);
}
// Build query string to preserve filters in links
$filter_query = '';
if ($filter_origin !== '') $filter_query .= '&filter_origin=' . urlencode($filter_origin);
if ($filter_destination !== '') $filter_query .= '&filter_destination=' . urlencode($filter_destination);
if ($filter_airline !== '') $filter_query .= '&filter_airline=' . urlencode($filter_airline);
if ($filter_date_from !== '') $filter_query .= '&filter_date_from=' . urlencode($filter_date_from);
if ($filter_date_to !== '') $filter_query .= '&filter_date_to=' . urlencode($filter_date_to);
$filter_query = $filter_query ? ('?' . ltrim($filter_query, '&')) : '';

// Philippine domestic airports for departure/destination suggestions
$ph_airports = [
    'Bacolod (BCD)',
    'Baguio (BAG)',
    'Basco, Batanes (BSO)',
    'Bongao, Tawi-Tawi (TWT)',
    'Busuanga/Coron (USU)',
    'Butuan (BXU)',
    'Cagayan de Oro (CGY)',
    'Caticlan/Boracay (MPH)',
    'Cauayan, Isabela (CYZ)',
    'Cebu (CEB)',
    'Clark (CRK)',
    'Camiguin (CGM)',
    'Cotabato (CBO)',
    'Davao (DVO)',
    'Legazpi (DRP)',
    'Dipolog (DPL)',
    'Dumaguete (DGT)',
    'General Santos (GES)',
    'Iloilo (ILO)',
    'Jolo (JOL)',
    'Kalibo (KLO)',
    'Laoag (LAO)',
    'Manila (MNL)',
    'Marinduque (MRQ)',
    'Naga (WNP)',
    'Ozamiz (OZC)',
    'Pagadian (PAG)',
    'Puerto Princesa (PPS)',
    'Roxas (RXS)',
    'San Jose, Mindoro (SJI)',
    'Siargao (IAO)',
    'Surigao (SUG)',
    'Tablas/Romblon (TBH)',
    'Tacloban (TAC)',
    'Tagbilaran, Bohol (TAG)',
    'Tuguegarao (TUG)',
    'Virac (VRC)',
    'Zamboanga (ZAM)',
];

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="mb-8 flex justify-between items-center flex-wrap gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Manage Flights</h1>
        <p class="text-gray-600">Add, edit, and manage flight information</p>
    </div>
    <div class="flex items-center gap-3">
        <form method="POST" action="flights.php" class="inline" onsubmit="return adminConfirmSubmit(event, 'This will DELETE all current flights and generate new flights for the next 1 year. Continue?');">
            <input type="hidden" name="action" value="generate_flights">
            <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-5 py-2 rounded-lg transition font-medium">
                Generate New Flights (1 year)
            </button>
        </form>
        <button onclick="openAddModal()" 
                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition">
            + Add New Flight
        </button>
    </div>
</div>

<!-- Flights availability -->
<div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
    <p class="text-sm font-medium text-blue-800">Flights availability</p>
    <p class="text-sm text-blue-700 mt-1">Flights are generated for <strong>1 year</strong> from today. Use &quot;Generate New Flights (1 year)&quot; to replace all current flights with a new set (all configured Philippine route pairs, multiple airlines, alternating dates per route).</p>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- Flight list filters and search -->
<div class="mb-4 p-4 bg-gray-50 border border-gray-200 rounded-lg">
    <p class="text-sm font-medium text-gray-700 mb-3">Filters &amp; Search</p>
    <form method="GET" action="flights.php" class="space-y-4" autocomplete="off">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Origin</label>
                <select name="filter_origin" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <option value="">All origins</option>
                    <?php foreach ($ph_airports as $ap): ?>
                        <option value="<?php echo htmlspecialchars($ap); ?>" <?php echo $filter_origin === $ap ? 'selected' : ''; ?>><?php echo htmlspecialchars($ap); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Destination</label>
                <select name="filter_destination" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <option value="">All destinations</option>
                    <?php foreach ($ph_airports as $ap): ?>
                        <option value="<?php echo htmlspecialchars($ap); ?>" <?php echo $filter_destination === $ap ? 'selected' : ''; ?>><?php echo htmlspecialchars($ap); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Airline</label>
                <select name="filter_airline" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <option value="">All airlines</option>
                    <?php foreach ($airline_dropdown_list as $a): ?>
                        <option value="<?php echo htmlspecialchars($a); ?>" <?php echo $filter_airline === $a ? 'selected' : ''; ?>><?php echo htmlspecialchars($a); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Departure from</label>
                <input type="date" name="filter_date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Departure to</label>
                <input type="date" name="filter_date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700">Apply filters</button>
            <a href="flights.php" class="px-4 py-2 text-sm text-gray-700 bg-gray-200 rounded-md hover:bg-gray-300">Clear search</a>
        </div>
    </form>
    <p class="text-xs text-gray-500 mt-2">Filter by origin, destination, airline, or departure date range. The list shows upcoming and active flights only (not completed / past).</p>
</div>

<!-- Manage Airline Images (top) -->
<div class="mb-8 bg-white rounded-lg shadow-md p-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">Manage Airline Images</h2>
    <p class="text-gray-600 mb-4">Upload images for airlines. All flights with the same airline will use the same image.</p>
    
    <form method="POST" enctype="multipart/form-data" class="bg-gray-50 p-4 rounded-lg" autocomplete="off">
        <input type="hidden" name="action" value="upload_airline_image">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Select Airline</label>
                <select name="airline_name" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Select Airline --</option>
                    <?php foreach ($unique_airlines as $airline): 
                        $sanitized_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($airline));
                        $image_path = __DIR__ . '/../storage/airlines/airline_' . $sanitized_name . '.jpg';
                        $has_image = file_exists($image_path);
                    ?>
                        <option value="<?php echo htmlspecialchars($airline); ?>">
                            <?php echo htmlspecialchars($airline); ?> <?php echo $has_image ? '✓' : ''; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Upload Image</label>
                <input type="file" name="airline_image" accept="image/jpeg,image/jpg,image/png,image/gif" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-xs text-gray-500 mt-1">JPG, PNG, or GIF. Will be saved as JPG.</p>
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md font-medium">
                Upload Airline Image
            </button>
        </div>
    </form>
    
    <!-- Display existing airline images -->
    <div class="mt-6">
        <h3 class="text-lg font-semibold text-gray-700 mb-3">Existing Airline Images</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php foreach ($unique_airlines as $airline): 
                $sanitized_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($airline));
                $image_path = __DIR__ . '/../storage/airlines/airline_' . $sanitized_name . '.jpg';
                if (file_exists($image_path)):
            ?>
                <div class="border border-gray-200 rounded-lg p-2">
                    <img src="../storage/airlines/airline_<?php echo htmlspecialchars($sanitized_name); ?>.jpg" 
                         alt="<?php echo htmlspecialchars($airline); ?>"
                         class="w-full h-24 object-cover rounded mb-2">
                    <p class="text-xs text-center text-gray-600"><?php echo htmlspecialchars($airline); ?></p>
                </div>
            <?php endif; endforeach; ?>
        </div>      
    </div>
</div>

<!-- Flights Table -->
<div class="admin-table-wrap bg-white rounded-lg shadow-md overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Flight ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Airline</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Route</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stops</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Departure</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php if (empty($flights)): ?>
                <tr>
                    <td colspan="9" class="px-6 py-4 text-center text-gray-500">No flights found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($flights as $flight): 
                    // Get airline image
                    $sanitized_airline = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($flight['airline']));
                    // Single image per airline: airline_{sanitized}.jpg
                    $airline_image_path = __DIR__ . '/../storage/airlines/airline_' . $sanitized_airline . '.jpg';
                    $airline_image_url = file_exists($airline_image_path) 
                        ? '../storage/airlines/airline_' . $sanitized_airline . '.jpg'
                        : null;
                ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($airline_image_url): ?>
                                <img src="<?php echo htmlspecialchars($airline_image_url); ?>" 
                                     alt="<?php echo htmlspecialchars($flight['airline']); ?>"
                                     class="w-12 h-12 object-contain">
                            <?php else: ?>
                                <div class="w-12 h-12 bg-gray-200 rounded border border-gray-300 flex items-center justify-center">
                                    <span class="text-gray-400 text-xs">✈️</span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            #<?php echo $flight['flight_id']; ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900 max-w-[10rem] break-words"><?php echo htmlspecialchars($flight['airline']); ?></td>
                        <td class="px-6 py-4 text-sm text-gray-900 max-w-[12rem] break-words"><?php echo htmlspecialchars($flight['origin']); ?> → <?php echo htmlspecialchars($flight['destination']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                            ₱ <?php echo number_format($flight['price'] ?? 0, 2); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php 
                            $stops = $flight['stops'] ?? 0;
                            if ($stops == 0) {
                                echo '<span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded">Direct</span>';
                            } elseif ($stops == 1) {
                                echo '<span class="px-2 py-1 text-xs bg-yellow-100 text-yellow-800 rounded">1 Stop</span>';
                            } else {
                                echo '<span class="px-2 py-1 text-xs bg-orange-100 text-orange-800 rounded">2 Stops</span>';
                            }
                            ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php 
                            // Calculate duration from departure and arrival times
                            if (isset($flight['arrival_date']) && $flight['arrival_date']) {
                                $departure = new DateTime($flight['departure_date']);
                                $arrival = new DateTime($flight['arrival_date']);
                                $diff = $departure->diff($arrival);
                                $hours = $diff->h + ($diff->days * 24);
                                $minutes = $diff->i;
                                if ($minutes > 0) {
                                    echo $hours . 'h ' . $minutes . 'm';
                                } else {
                                    echo $hours . 'h';
                                }
                            } elseif (isset($flight['duration'])) {
                                // Fallback to duration if arrival_date doesn't exist yet
                                $duration = $flight['duration'] ?? 1.00;
                                $hours = floor($duration);
                                $minutes = round(($duration - $hours) * 60);
                                if ($minutes > 0) {
                                    echo $hours . 'h ' . $minutes . 'm';
                                } else {
                                    echo $hours . 'h';
                                }
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo date('M d, Y H:i', strtotime($flight['departure_date'])); ?>
                        </td>
                        <td class="px-6 py-4 text-sm font-medium">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <a href="?edit=<?php echo $flight['flight_id']; ?><?php echo $filter_query ? str_replace('?', '&', $filter_query) : ''; ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                <form method="POST" class="inline" onsubmit="return adminConfirmSubmit(event, 'Delete this flight?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="flight_id" value="<?php echo $flight['flight_id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit Modal -->
<div id="addModal" class="<?php echo $editFlight ? '' : 'hidden'; ?> fixed inset-0 bg-gray-600 bg-opacity-50 h-screen w-screen z-50 flex items-start justify-center px-4 py-2 overflow-hidden">
    <div class="relative mx-auto p-4 w-full max-w-3xl shadow-xl rounded-xl bg-white h-[88vh] max-h-[88vh] overflow-hidden flex flex-col">
        <h3 class="text-xl font-semibold text-gray-900 mb-6">
            <?php echo $editFlight ? 'Edit Flight' : 'Add New Flight'; ?>
        </h3>
        
        <form method="POST" action="flights.php" autocomplete="off" class="flex-1 min-h-0 overflow-y-auto pr-1">
                <input type="hidden" name="action" value="<?php echo $editFlight ? 'update' : 'create'; ?>">
                <?php if ($editFlight): ?>
                    <input type="hidden" name="flight_id" value="<?php echo $editFlight['flight_id']; ?>">
                <?php endif; ?>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Airline</label>
                    <select name="airline" id="airline-select" onchange="toggleAirlineOther()" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select airline</option>
                        <?php foreach ($airline_dropdown_list as $a): 
                            $current = $editFlight['airline'] ?? '';
                            $selected = ($current !== '' && $current === $a) ? 'selected' : '';
                        ?>
                            <option value="<?php echo htmlspecialchars($a); ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($a); ?></option>
                        <?php endforeach; ?>
                        <option value="__other__" <?php echo ($editFlight && !in_array($editFlight['airline'] ?? '', $airline_dropdown_list) && ($editFlight['airline'] ?? '') !== '') ? 'selected' : ''; ?>>Other (type below)</option>
                    </select>
                    <div id="airline-other-wrap" class="mt-2" style="display: <?php echo ($editFlight && !in_array($editFlight['airline'] ?? '', $airline_dropdown_list) && ($editFlight['airline'] ?? '') !== '') ? 'block' : 'none'; ?>;">
                        <input type="text" name="airline_other" id="airline-other-input" placeholder="Enter airline name"
                               value="<?php echo ($editFlight && !in_array($editFlight['airline'] ?? '', $airline_dropdown_list)) ? htmlspecialchars($editFlight['airline'] ?? '') : ''; ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Departure</label>
                        <input type="text" name="origin" required list="ph-airports-departure"
                               value="<?php echo htmlspecialchars($editFlight['origin'] ?? ''); ?>"
                               placeholder="e.g. Manila (MNL)"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <datalist id="ph-airports-departure">
                            <?php foreach ($ph_airports as $airport): ?>
                                <option value="<?php echo htmlspecialchars($airport); ?>">
                            <?php endforeach; ?>
                        </datalist>
                        <p class="text-xs text-gray-500 mt-1">Philippine airports</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Destination</label>
                        <input type="text" name="destination" required list="ph-airports-destination"
                               value="<?php echo htmlspecialchars($editFlight['destination'] ?? ''); ?>"
                               placeholder="e.g. Cebu (CEB)"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <datalist id="ph-airports-destination">
                            <?php foreach ($ph_airports as $airport): ?>
                                <option value="<?php echo htmlspecialchars($airport); ?>">
                            <?php endforeach; ?>
                        </datalist>
                        <p class="text-xs text-gray-500 mt-1">Philippine airports</p>
                    </div>
                </div>
                
                <?php if ($useMultiCabin): ?>
                <div class="mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-gray-700">Cabin fares (multi-cabin)</label>
                        <button type="button" id="add-cabin-fare-btn" class="text-sm text-blue-600 hover:text-blue-800 font-medium">+ Add cabin</button>
                    </div>
                    <p class="text-xs text-gray-500 mb-2">Define one or more cabins with price, meal, and baggage. Same flight can have different options per cabin.</p>
                    <div id="cabin-fares-container" class="space-y-3">
                        <?php
                        $fareOptions = ['Economy', 'Premium Economy', 'Business', 'First Class'];
                        $mealOptions = ['No Meal', 'Snack Only', 'Light Meal', 'Full Meal'];
                        $showFares = $editFlightFares;
                        if (empty($showFares)) {
                            $showFares = [['fare_class' => 'Economy', 'price' => '', 'meal' => 'Snack Only', 'cabin_baggage_kg' => null, 'checked_baggage_kg' => null]];
                        }
                        foreach ($showFares as $idx => $row):
                            $fc = $row['fare_class'] ?? 'Economy';
                            $pr = isset($row['price']) ? number_format((float)$row['price'], 2, '.', '') : '';
                            $mealVal = $row['meal'] ?? 'Snack Only';
                            if ($mealVal === 'Snack') $mealVal = 'Snack Only';
                            $cb = isset($row['cabin_baggage_kg']) && $row['cabin_baggage_kg'] !== '' && $row['cabin_baggage_kg'] !== null ? (int)$row['cabin_baggage_kg'] : '';
                            $ch = isset($row['checked_baggage_kg']) && $row['checked_baggage_kg'] !== '' && $row['checked_baggage_kg'] !== null ? (int)$row['checked_baggage_kg'] : '';
                        ?>
                        <div class="cabin-fare-row flex flex-wrap items-end gap-2 p-3 bg-gray-50 rounded-lg border border-gray-200">
                            <div class="flex-1 min-w-[100px]">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Cabin</label>
                                <select name="cabin_fare_class[]" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm">
                                    <?php foreach ($fareOptions as $opt): ?>
                                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo $fc === $opt ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="w-24">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Price (₱)</label>
                                <input type="number" name="cabin_fare_price[]" step="0.01" min="0" value="<?php echo htmlspecialchars($pr); ?>" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm" placeholder="0">
                            </div>
                            <div class="min-w-[100px]">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Meal service</label>
                                <select name="cabin_fare_meal[]" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm">
                                    <?php foreach ($mealOptions as $mo): ?>
                                        <option value="<?php echo htmlspecialchars($mo); ?>" <?php echo $mealVal === $mo ? 'selected' : ''; ?>><?php echo htmlspecialchars($mo); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="w-20">
                                <label class="block text-xs font-medium text-gray-600 mb-1">1pc hand-carry bag (kg)</label>
                                <input type="number" name="cabin_fare_cabin_kg[]" min="0" value="<?php echo $cb !== '' ? $cb : ''; ?>" placeholder="7" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm">
                            </div>
                            <div class="w-20">
                                <label class="block text-xs font-medium text-gray-600 mb-1">1pc checked baggage (kg)</label>
                                <input type="number" name="cabin_fare_checked_kg[]" min="0" value="<?php echo $ch !== '' ? $ch : ''; ?>" placeholder="20" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm">
                            </div>
                            <button type="button" class="cabin-fare-remove px-2 py-1.5 text-red-600 hover:bg-red-50 rounded text-sm">Remove</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <template id="cabin-fare-tpl">
                        <div class="cabin-fare-row flex flex-wrap items-end gap-2 p-3 bg-gray-50 rounded-lg border border-gray-200">
                            <div class="flex-1 min-w-[100px]">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Cabin</label>
                                <select name="cabin_fare_class[]" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm">
                                    <?php foreach ($fareOptions as $opt): ?>
                                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="w-24">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Price (₱)</label>
                                <input type="number" name="cabin_fare_price[]" step="0.01" min="0" value="" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm" placeholder="0">
                            </div>
                            <div class="min-w-[100px]">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Meal service</label>
                                <select name="cabin_fare_meal[]" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm">
                                    <?php foreach ($mealOptions as $mo): ?>
                                        <option value="<?php echo htmlspecialchars($mo); ?>"><?php echo htmlspecialchars($mo); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="w-20">
                                <label class="block text-xs font-medium text-gray-600 mb-1">1pc hand-carry bag (kg)</label>
                                <input type="number" name="cabin_fare_cabin_kg[]" min="0" value="" placeholder="7" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm">
                            </div>
                            <div class="w-20">
                                <label class="block text-xs font-medium text-gray-600 mb-1">1pc checked baggage (kg)</label>
                                <input type="number" name="cabin_fare_checked_kg[]" min="0" value="" placeholder="20" class="w-full px-2 py-1.5 border border-gray-300 rounded text-sm">
                            </div>
                            <button type="button" class="cabin-fare-remove px-2 py-1.5 text-red-600 hover:bg-red-50 rounded text-sm">Remove</button>
                        </div>
                    </template>
                </div>
                <?php else: ?>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Fare Class</label>
                    <select name="fare_class" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="Economy" <?php echo ($editFlight['fare_class'] ?? 'Economy') === 'Economy' ? 'selected' : ''; ?>>Economy</option>
                        <option value="Premium Economy" <?php echo ($editFlight['fare_class'] ?? '') === 'Premium Economy' ? 'selected' : ''; ?>>Premium Economy</option>
                        <option value="Business" <?php echo ($editFlight['fare_class'] ?? '') === 'Business' ? 'selected' : ''; ?>>Business</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Price (₱) *</label>
                    <input type="number" name="price" step="0.01" min="0" required
                           placeholder="e.g. 12589.57"
                           value="<?php echo isset($editFlight['price']) ? number_format($editFlight['price'], 2, '.', '') : ''; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <?php endif; ?>
                
                <div class="border-t border-gray-200 pt-4 mb-4">
                    <h4 class="text-sm font-semibold text-gray-800 mb-3">Schedule</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Departure Date & Time *</label>
                            <input type="datetime-local" name="departure_date" id="departure-date" required
                                   value="<?php echo $editFlight ? date('Y-m-d\TH:i', strtotime($editFlight['departure_date'])) : ''; ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Arrival Date & Time *</label>
                            <input type="datetime-local" name="arrival_date" id="arrival-date" required
                                   value="<?php echo $editFlight && isset($editFlight['arrival_date']) ? date('Y-m-d\TH:i', strtotime($editFlight['arrival_date'])) : ''; ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Arrival time must be later than departure. Duration is calculated automatically.</p>
                </div>
                
                <div class="border-t border-gray-200 pt-4 mb-4">
                    <h4 class="text-sm font-semibold text-gray-800 mb-3">Connecting Flights</h4>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Number of Stops</label>
                    <select name="stops" id="stops-select" onchange="toggleStopFields()" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="0" <?php echo ($editFlight['stops'] ?? 0) == 0 ? 'selected' : ''; ?>>Direct (0 stops)</option>
                        <option value="1" <?php echo ($editFlight['stops'] ?? 0) == 1 ? 'selected' : ''; ?>>1 Stop</option>
                        <option value="2" <?php echo ($editFlight['stops'] ?? 0) == 2 ? 'selected' : ''; ?>>2 Stops</option>
                    </select>
                </div>
                
                <datalist id="ph-airports-stop">
                    <?php foreach ($ph_airports as $airport): ?>
                        <option value="<?php echo htmlspecialchars($airport); ?>">
                    <?php endforeach; ?>
                </datalist>
                
                <!-- Stop 1 Fields -->
                <div id="stop1-fields" class="mb-4 border-t pt-4" style="display: <?php echo ($editFlight['stops'] ?? 0) >= 1 ? 'block' : 'none'; ?>;">
                    <h4 class="font-semibold text-gray-700 mb-3">First Stop</h4>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stop 1 Airport</label>
                        <input type="text" name="stop_1_airport" list="ph-airports-stop"
                               value="<?php echo htmlspecialchars($editFlight['stop_1_airport'] ?? ''); ?>"
                               placeholder="e.g. Cebu (CEB)"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Suggested: Philippine airports</p>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stop 1 Arrival</label>
                        <input type="datetime-local" name="stop_1_arrival" 
                               value="<?php echo $editFlight && isset($editFlight['stop_1_arrival']) ? date('Y-m-d\TH:i', strtotime($editFlight['stop_1_arrival'])) : ''; ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stop 1 Departure</label>
                        <input type="datetime-local" name="stop_1_departure" 
                               value="<?php echo $editFlight && isset($editFlight['stop_1_departure']) ? date('Y-m-d\TH:i', strtotime($editFlight['stop_1_departure'])) : ''; ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                
                <!-- Stop 2 Fields -->
                <div id="stop2-fields" class="mb-4 mt-4 pt-4 border-t border-gray-100" style="display: <?php echo ($editFlight['stops'] ?? 0) == 2 ? 'block' : 'none'; ?>;">
                    <h4 class="font-semibold text-gray-700 mb-3">Second Stop</h4>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stop 2 Airport</label>
                        <input type="text" name="stop_2_airport" list="ph-airports-stop"
                               value="<?php echo htmlspecialchars($editFlight['stop_2_airport'] ?? ''); ?>"
                               placeholder="e.g. Davao (DVO)"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Suggested: Philippine airports</p>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stop 2 Arrival</label>
                        <input type="datetime-local" name="stop_2_arrival" 
                               value="<?php echo $editFlight && isset($editFlight['stop_2_arrival']) ? date('Y-m-d\TH:i', strtotime($editFlight['stop_2_arrival'])) : ''; ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stop 2 Departure</label>
                        <input type="datetime-local" name="stop_2_departure" 
                               value="<?php echo $editFlight && isset($editFlight['stop_2_departure']) ? date('Y-m-d\TH:i', strtotime($editFlight['stop_2_departure'])) : ''; ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                </div>
                
                <div class="border-t border-gray-200 pt-4 mb-4">
                    <h4 class="text-sm font-semibold text-gray-800 mb-3">Aircraft & Seats</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Aircraft <span class="text-red-500">*</span></label>
                            <?php if (empty($aircraftList)): ?>
                                <p class="text-amber-600 text-sm mb-2">No aircraft options. Run <a href="migrate_add_aircraft_table.php" class="underline">migration</a> first.</p>
                            <?php endif; ?>
                            <select name="aircraft_id" id="aircraft-id" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select aircraft type --</option>
                                <?php foreach ($aircraftList as $a): 
                                    $current_id = isset($editFlight['aircraft_id']) && $editFlight['aircraft_id'] !== '' ? (int)$editFlight['aircraft_id'] : null;
                                    $selected = ($current_id && (int)$a['aircraft_id'] === $current_id) ? 'selected' : '';
                                ?>
                                    <option value="<?php echo (int)$a['aircraft_id']; ?>" data-capacity="<?php echo (int)$a['capacity']; ?>" data-seat-layout="<?php echo htmlspecialchars($a['seat_layout'] ?? 'A-F'); ?>" <?php echo $selected; ?>>
                                        <?php echo htmlspecialchars($a['name']); ?> (<?php echo (int)$a['capacity']; ?> seats)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Seat capacity</label>
                            <input type="number" name="total_seats" id="total-seats" min="1" step="1" readonly
                                   value="<?php echo isset($editFlight['total_seats']) && $editFlight['total_seats'] !== '' && $editFlight['total_seats'] !== null ? (int)$editFlight['total_seats'] : ''; ?>"
                                   placeholder="Select aircraft above"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 focus:outline-none">
                            <p class="text-xs text-gray-500 mt-1">Auto-filled from aircraft selection</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                    <button type="button" onclick="<?php echo isset($_GET['edit']) ? "window.location.href='flights.php';" : "closeAddModal();"; ?>" 
                            class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-medium transition">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-5 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium transition">
                        <?php echo $editFlight ? 'Update Flight' : 'Create Flight'; ?>
                    </button>
                </div>
            </form>
    </div>
</div>

<script>
function openAddModal() {
    const modal = document.getElementById('addModal');
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeAddModal() {
    const modal = document.getElementById('addModal');
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

function toggleAirlineOther() {
    const select = document.getElementById('airline-select');
    const wrap = document.getElementById('airline-other-wrap');
    const input = document.getElementById('airline-other-input');
    if (select.value === '__other__') {
        wrap.style.display = 'block';
        input.required = true;
        input.focus();
    } else {
        wrap.style.display = 'none';
        input.required = false;
        input.value = '';
    }
}
function updateTotalSeatsFromAircraft() {
    const aircraftSelect = document.getElementById('aircraft-id');
    const totalSeatsInput = document.getElementById('total-seats');
    if (!aircraftSelect || !totalSeatsInput) return;
    const option = aircraftSelect.options[aircraftSelect.selectedIndex];
    if (option && option.value) {
        const capacity = option.getAttribute('data-capacity');
        totalSeatsInput.value = capacity || '';
        totalSeatsInput.readOnly = true;
    } else {
        totalSeatsInput.value = '';
        totalSeatsInput.readOnly = true;
    }
}
document.addEventListener('DOMContentLoaded', function() {
    const addModal = document.getElementById('addModal');
    if (addModal && !addModal.classList.contains('hidden')) {
        document.body.classList.add('overflow-hidden');
    }

    const aircraftSelect = document.getElementById('aircraft-id');
    if (aircraftSelect) {
        aircraftSelect.addEventListener('change', updateTotalSeatsFromAircraft);
        updateTotalSeatsFromAircraft();
    }
    // Arrival time must be later than departure (same date allowed)
    const depInput = document.getElementById('departure-date');
    const arrInput = document.getElementById('arrival-date');
    function addMinutesToDatetimeLocal(str, delta) {
        if (!str || !str.match(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/)) return str;
        var parts = str.split(/[-T:]/);
        var y = parseInt(parts[0], 10), mo = parseInt(parts[1], 10) - 1, d = parseInt(parts[2], 10);
        var h = parseInt(parts[3], 10), min = parseInt(parts[4], 10);
        var date = new Date(y, mo, d, h, min, 0, 0);
        date.setMinutes(date.getMinutes() + delta);
        var m = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        var hr = String(date.getHours()).padStart(2, '0');
        var mn = String(date.getMinutes()).padStart(2, '0');
        return date.getFullYear() + '-' + m + '-' + day + 'T' + hr + ':' + mn;
    }
    if (depInput && arrInput) {
        function setArrivalMin() {
            if (depInput.value) {
                var minVal = addMinutesToDatetimeLocal(depInput.value, 1);
                arrInput.min = minVal;
                if (arrInput.value && arrInput.value <= depInput.value) {
                    arrInput.value = minVal;
                }
            } else arrInput.min = '';
        }
        function setDepartureMax() {
            if (arrInput.value) {
                var maxVal = addMinutesToDatetimeLocal(arrInput.value, -1);
                depInput.max = maxVal;
                if (depInput.value && depInput.value >= arrInput.value) {
                    depInput.value = maxVal;
                }
            } else depInput.max = '';
        }
        depInput.addEventListener('change', setArrivalMin);
        depInput.addEventListener('input', setArrivalMin);
        arrInput.addEventListener('change', setDepartureMax);
        arrInput.addEventListener('input', setDepartureMax);
        setArrivalMin();
        setDepartureMax();
    }
    // After adding a flight, re-open Add modal so user can add another
    const params = new URLSearchParams(window.location.search);
    if (params.get('open_add') === '1') {
        const modal = document.getElementById('addModal');
        if (modal) {
            openAddModal();
            // Reset the form so user can add another flight
            const form = modal.querySelector('form');
            if (form) {
                form.reset();
                // Reset stop fields visibility
                const stopsSelect = document.getElementById('stops-select');
                if (stopsSelect) {
                    stopsSelect.value = '0';
                    toggleStopFields();
                }
                // Reset airline other field visibility
                const airlineOtherWrap = document.getElementById('airline-other-wrap');
                if (airlineOtherWrap) {
                    airlineOtherWrap.style.display = 'none';
                }
                // Reset aircraft selection and seat capacity
                const aircraftSelect = document.getElementById('aircraft-id');
                const totalSeatsInput = document.getElementById('total-seats');
                if (aircraftSelect) aircraftSelect.value = '';
                if (totalSeatsInput) totalSeatsInput.value = '';
            }
        }
        const clean = new URLSearchParams();
        clean.set('success', '1');
        history.replaceState({}, '', window.location.pathname + '?' + clean.toString());
    }
    // Multi-cabin: Add cabin fare row
    const addCabinBtn = document.getElementById('add-cabin-fare-btn');
    const cabinContainer = document.getElementById('cabin-fares-container');
    const cabinTpl = document.getElementById('cabin-fare-tpl');
    if (addCabinBtn && cabinContainer && cabinTpl) {
        addCabinBtn.addEventListener('click', function() {
            const clone = cabinTpl.content.cloneNode(true);
            cabinContainer.appendChild(clone);
        });
    }
    document.getElementById('cabin-fares-container') && document.getElementById('cabin-fares-container').addEventListener('click', function(e) {
        if (e.target.classList.contains('cabin-fare-remove')) {
            const row = e.target.closest('.cabin-fare-row');
            const rows = document.querySelectorAll('.cabin-fare-row');
            if (rows.length > 1 && row) row.remove();
        }
    });
});
function toggleStopFields() {
    const stopsSelect = document.getElementById('stops-select');
    const stop1Fields = document.getElementById('stop1-fields');
    const stop2Fields = document.getElementById('stop2-fields');
    const stops = parseInt(stopsSelect.value);
    
    if (stops >= 1) {
        stop1Fields.style.display = 'block';
    } else {
        stop1Fields.style.display = 'none';
    }
    
    if (stops == 2) {
        stop2Fields.style.display = 'block';
    } else {
        stop2Fields.style.display = 'none';
    }
}
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>

