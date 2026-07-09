<?php
/**
 * Admin Cars Management
 * BC-RESERVA – GDS Booking Simulator
 *
 * CRUD interface for managing car rental information.
 * Uses templates and dropdowns for realistic, easy management.
 */

require_once __DIR__ . '/auth_middleware.php';
$admin = requireAdminAccess();
$pageTitle = 'Manage Cars';

require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../includes/admin_location_filter_options.php';

// Dropdown options (single source of truth)
$CAR_BRANDS = ['Toyota', 'Honda', 'Mitsubishi', 'Nissan', 'Kia', 'Hyundai', 'Suzuki', 'Ford'];
$CAR_MODELS_BY_BRAND = [
    'Toyota' => ['Vios', 'Camry', 'Innova', 'Fortuner', 'Hilux', 'Hiace', 'Rush', 'Wigo', 'Corolla Cross', 'Avanza', 'Land Cruiser', 'RAV4'],
    'Honda' => ['City', 'Civic', 'BR-V', 'CR-V', 'HR-V', 'Brio', 'Accord', 'Mobilio', 'Jazz'],
    'Mitsubishi' => ['Mirage', 'Xpander', 'Montero Sport', 'Strada', 'L300', 'Triton', 'Eclipse Cross', 'Outlander'],
    'Nissan' => ['Navara', 'Terra', 'Urvan', 'Almera', 'Livina', 'Kicks', 'Patrol', 'GT-R'],
    'Kia' => ['Stonic', 'Seltos', 'Sportage', 'Sorento', 'Carnival', 'K2500', 'Picanto', 'Rio'],
    'Hyundai' => ['Accent', 'Elantra', 'Tucson', 'Santa Fe', 'Starex', 'Creta', 'Kona', 'H-100'],
    'Suzuki' => ['Ertiga', 'APV', 'Dzire', 'Swift', 'Vitara', 'Jimny', 'Carry', 'XL7'],
    'Ford' => ['Ranger', 'Everest', 'Territory', 'Transit', 'F-150', 'EcoSport', 'Maverick'],
];
$CAR_TYPES = ['Sedan', 'Hatchback', 'SUV', 'Van', 'Pickup'];
$TRANSMISSIONS = ['Automatic', 'Manual'];
$FUEL_TYPES = ['Gasoline', 'Diesel', 'Hybrid', 'Electric'];
$SEATING_OPTIONS = ['4', '5', '7', '10+'];

$carModel = new Car();
$message = '';
$messageType = '';

// Check for update success message
if (isset($_GET['updated']) && $_GET['updated'] == '1') {
    $message = 'Car updated successfully.';
    $messageType = 'success';
}
if (isset($_GET['duplicated']) && $_GET['duplicated'] == '1') {
    $message = 'Car duplicated. Change location or other details, then save.';
    $messageType = 'success';
}

// Filters (from query string; used for list + preserving filters on duplicate POST)
$filter_type = isset($_GET['filter_type']) ? trim($_GET['filter_type']) : '';
$filter_location = isset($_GET['filter_location']) ? trim($_GET['filter_location']) : '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $carModel->brand = trim($_POST['brand'] ?? '') ?: null;
        $carModel->model = trim($_POST['model'] ?? '');
        $carModel->type = trim($_POST['type'] ?? '');
        $carModel->transmission = trim($_POST['transmission'] ?? '') ?: null;
        $carModel->fuel_type = trim($_POST['fuel_type'] ?? '') ?: null;
        $carModel->seating_capacity = trim($_POST['seating_capacity'] ?? '') ?: null;
        $carModel->location = trim($_POST['location'] ?? '') ?: null;
        // Availability status and with_driver: always default (not editable in form)
        if ($action === 'create') {
            $carModel->availability_status = 'Available';
            $carModel->with_driver = 'No';
        } else {
            $tempCar = new Car();
            $existingRow = $tempCar->readOne((int)($_POST['car_id'] ?? 0));
            $carModel->availability_status = $existingRow ? ($existingRow['availability_status'] ?? 'Available') : 'Available';
            $carModel->with_driver = $existingRow ? ($existingRow['with_driver'] ?? 'No') : 'No';
        }
        $price_raw = $_POST['price_per_day'] ?? '';
        $carModel->price_per_day = is_numeric($price_raw) ? (float)$price_raw : 0;
        $phone_raw = trim($_POST['phone'] ?? '');
        $carModel->phone = $phone_raw !== '' ? $phone_raw : null;
        $carModel->address = !empty($_POST['address']) ? trim($_POST['address']) : null;
        $carModel->terms = Car::DEFAULT_TERMS;
        $carModel->remarks = Car::DEFAULT_REMARKS;

        $validation_error = null;
        if (empty($carModel->model)) {
            $validation_error = 'Model is required.';
        } elseif (empty($carModel->brand)) {
            $validation_error = 'Brand is required.';
        } elseif (empty($carModel->type)) {
            $validation_error = 'Type is required.';
        } elseif (empty($carModel->location)) {
            $validation_error = 'Location is required.';
        } elseif (empty($carModel->transmission)) {
            $validation_error = 'Transmission is required.';
        } elseif (empty($carModel->fuel_type)) {
            $validation_error = 'Fuel type is required.';
        } elseif (empty($carModel->seating_capacity)) {
            $validation_error = 'Seating capacity is required.';
        } elseif ($carModel->price_per_day <= 0 || !is_numeric($price_raw)) {
            $validation_error = 'Price per day must be a number greater than 0.';
        }

        if ($validation_error) {
            $message = $validation_error;
            $messageType = 'error';
        } else {
            $car_id = null;
            if ($action === 'create') {
                if ($carModel->create()) {
                    $car_id = $carModel->car_id;
                    $message = 'Car created successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to create car.';
                    $messageType = 'error';
                }
            } else {
                $car_id = (int)($_POST['car_id'] ?? 0);
                $carModel->car_id = $car_id;
                if ($carModel->update()) {
                    // Redirect to close edit modal and show success message
                    $redirect_url = 'cars.php?updated=1';
                    // Preserve filters if present
                    if (isset($_GET['filter_type']) && $_GET['filter_type'] !== '') {
                        $redirect_url .= '&filter_type=' . urlencode($_GET['filter_type']);
                    }
                    if (isset($_GET['filter_location']) && $_GET['filter_location'] !== '') {
                        $redirect_url .= '&filter_location=' . urlencode($_GET['filter_location']);
                    }
                    header('Location: ' . $redirect_url);
                    exit();
                } else {
                    $message = 'Failed to update car.';
                    $messageType = 'error';
                }
            }

            if ($car_id) {
                $upload_dir = __DIR__ . '/../storage/cars/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                // Single image per car: the one admin adds (car_{id}.jpg only, do not duplicate)
                $target_file = $upload_dir . 'car_' . $car_id . '.jpg';

                if (isset($_FILES['car_image']) && $_FILES['car_image']['error'] === UPLOAD_ERR_OK) {
                    $file_extension = strtolower(pathinfo($_FILES['car_image']['name'], PATHINFO_EXTENSION));
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                    if (in_array($file_extension, $allowed_extensions)) {
                        if ($file_extension !== 'jpg' && $file_extension !== 'jpeg') {
                            $image = null;
                            switch ($file_extension) {
                                case 'png': $image = imagecreatefrompng($_FILES['car_image']['tmp_name']); break;
                                case 'gif': $image = imagecreatefromgif($_FILES['car_image']['tmp_name']); break;
                            }
                            if ($image) {
                                imagejpeg($image, $target_file, 85);
                                imagedestroy($image);
                            }
                        } else {
                            move_uploaded_file($_FILES['car_image']['tmp_name'], $target_file);
                        }
                    }
                } elseif ($action === 'create') {
                    $default_image = $upload_dir . 'default_car.jpg';
                    if (file_exists($default_image) && !file_exists($target_file)) {
                        copy($default_image, $target_file);
                    }
                }
            }
        }
    } elseif ($action === 'duplicate') {
        $source_id = (int)($_POST['car_id'] ?? 0);
        $dup_filter_type = trim($_POST['filter_type'] ?? '');
        $dup_filter_location = trim($_POST['filter_location'] ?? '');
        $sourceCar = new Car();
        $source = $sourceCar->readOne($source_id);
        if (!$source) {
            $message = 'Car not found.';
            $messageType = 'error';
        } else {
            $newCar = new Car();
            $newCar->brand = $source['brand'] ?? null;
            $newCar->model = $source['model'];
            $newCar->type = $source['type'];
            $newCar->transmission = $source['transmission'] ?? null;
            $newCar->fuel_type = $source['fuel_type'] ?? null;
            $newCar->seating_capacity = $source['seating_capacity'] ?? null;
            $newCar->location = $source['location'] ?? null;
            $newCar->availability_status = $source['availability_status'] ?? 'Available';
            $newCar->with_driver = $source['with_driver'] ?? 'No';
            $newCar->price_per_day = (float)$source['price_per_day'];
            $newCar->phone = $source['phone'] ?? null;
            $newCar->address = $source['address'] ?? null;
            $newCar->terms = $source['terms'] ?? Car::DEFAULT_TERMS;
            $newCar->remarks = $source['remarks'] ?? Car::DEFAULT_REMARKS;
            if ($newCar->create()) {
                $new_id = (int)$newCar->car_id;
                $upload_dir = __DIR__ . '/../storage/cars/';
                $src_img = $upload_dir . 'car_' . $source_id . '.jpg';
                $dst_img = $upload_dir . 'car_' . $new_id . '.jpg';
                if (file_exists($src_img) && !file_exists($dst_img)) {
                    @copy($src_img, $dst_img);
                }
                $redirect_url = 'cars.php?duplicated=1&edit=' . $new_id;
                if ($dup_filter_type !== '') {
                    $redirect_url .= '&filter_type=' . urlencode($dup_filter_type);
                }
                if ($dup_filter_location !== '') {
                    $redirect_url .= '&filter_location=' . urlencode($dup_filter_location);
                }
                header('Location: ' . $redirect_url);
                exit();
            }
            $message = 'Failed to duplicate car.';
            $messageType = 'error';
        }
    } elseif ($action === 'delete') {
        $car_id = $_POST['car_id'] ?? 0;
        if ($carModel->delete($car_id)) {
            $message = 'Car deleted successfully.';
            $messageType = 'success';
        } else {
            $message = 'Failed to delete car.';
            $messageType = 'error';
        }
    }
}

require_once __DIR__ . '/includes/admin_header.php';

$all_cars = $carModel->readAll();
$filter_location_options = admin_merged_location_filter_options($all_cars);

$cars = $all_cars;
if ($filter_type !== '') {
    $cars = array_values(array_filter($cars, function ($c) use ($filter_type) {
        return ($c['type'] ?? '') === $filter_type;
    }));
}
if ($filter_location !== '') {
    $filter_city = admin_normalize_location_to_city($filter_location);
    $cars = array_values(array_filter($cars, function ($c) use ($filter_city) {
        return admin_normalize_location_to_city($c['location'] ?? '') === $filter_city;
    }));
}

$editCar = null;
if (isset($_GET['edit'])) {
    $editCar = $carModel->readOne((int)$_GET['edit']);
}
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Manage Cars</h1>
        <p class="text-gray-600">Add, edit, and manage car rental options</p>
    </div>
    <button onclick="openAddModal()"
            class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-2 rounded-lg transition">
        + Add New Car
    </button>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- Filters -->
<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h2 class="text-lg font-bold text-gray-800 mb-4">Filter Cars</h2>
    <form method="GET" action="cars.php" class="grid grid-cols-1 md:grid-cols-2 gap-4" autocomplete="off">
        <?php if (isset($_GET['edit'])): ?>
            <input type="hidden" name="edit" value="<?php echo (int)$_GET['edit']; ?>">
        <?php endif; ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
            <select name="filter_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                <option value="">All Types</option>
                <?php foreach ($CAR_TYPES as $t): ?>
                    <option value="<?php echo htmlspecialchars($t); ?>" <?php echo $filter_type === $t ? 'selected' : ''; ?>><?php echo htmlspecialchars($t); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
            <select name="filter_location" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                <option value="">All Locations</option>
                <?php foreach ($filter_location_options as $loc): ?>
                    <option value="<?php echo htmlspecialchars($loc); ?>" <?php echo $filter_location === $loc ? 'selected' : ''; ?>><?php echo htmlspecialchars($loc); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-2 flex gap-2">
            <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-2 rounded-md font-medium">Apply Filters</button>
            <a href="cars.php<?php echo isset($_GET['edit']) ? '?edit=' . (int)$_GET['edit'] : ''; ?>" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-md font-medium">Clear Filters</a>
            <?php if ($filter_type !== '' || $filter_location !== ''): ?>
                <span class="flex items-center text-sm text-gray-600">Showing <?php echo count($cars); ?> car(s)</span>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="admin-table-wrap bg-white rounded-lg shadow-md overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Image</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Car ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Brand + Model</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price/Day</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Seats</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Transmission</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php if (empty($cars)): ?>
                <tr><td colspan="9" class="px-6 py-4 text-center text-gray-500">No cars found.</td></tr>
            <?php else: ?>
                <?php foreach ($cars as $car):
                    $image_path = __DIR__ . '/../storage/cars/car_' . $car['car_id'] . '.jpg';
                    $has_image = file_exists($image_path);
                    $display_label = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? ''));
                    if ($display_label === '') $display_label = $car['model'] ?? '—';
                    $status = $car['availability_status'] ?? 'Available';
                    $status_class = $status === 'Available' ? 'bg-green-100 text-green-800' : ($status === 'Rented' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800');
                ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($has_image): ?>
                                <img src="../storage/cars/car_<?php echo $car['car_id']; ?>.jpg" alt="<?php echo htmlspecialchars($display_label); ?>"
                                     class="w-16 h-16 object-cover rounded border border-gray-300">
                            <?php else: ?>
                                <div class="w-16 h-16 bg-gray-200 rounded border border-gray-300 flex items-center justify-center">
                                    <span class="text-gray-400 text-xs">No image</span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">#<?php echo $car['car_id']; ?></td>
                        <td class="px-6 py-4 text-sm max-w-[12rem] break-words"><?php echo htmlspecialchars($display_label); ?></td>
                        <td class="px-6 py-4 text-sm max-w-[10rem] break-words"><?php echo htmlspecialchars($car['location'] ?? '—'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">₱<?php echo number_format($car['price_per_day'], 2); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($car['seating_capacity'] ?? '—'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($car['transmission'] ?? '—'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs rounded-full <?php echo $status_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                        </td>
                        <td class="px-6 py-4 text-sm font-medium">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <a href="?edit=<?php echo $car['car_id']; ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                <form method="POST" class="inline" title="Copy this car, then edit (e.g. new location)">
                                    <input type="hidden" name="action" value="duplicate">
                                    <input type="hidden" name="car_id" value="<?php echo $car['car_id']; ?>">
                                    <?php if ($filter_type !== ''): ?>
                                        <input type="hidden" name="filter_type" value="<?php echo htmlspecialchars($filter_type); ?>">
                                    <?php endif; ?>
                                    <?php if ($filter_location !== ''): ?>
                                        <input type="hidden" name="filter_location" value="<?php echo htmlspecialchars($filter_location); ?>">
                                    <?php endif; ?>
                                    <button type="submit" class="text-teal-600 hover:text-teal-900">Duplicate</button>
                                </form>
                                <form method="POST" class="inline" onsubmit="return adminConfirmSubmit(event, 'Delete this car?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="car_id" value="<?php echo $car['car_id']; ?>">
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

<!-- Modal: Add / Edit Car -->
<div id="addModal" class="<?php echo $editCar ? '' : 'hidden'; ?> fixed inset-0 bg-gray-600 bg-opacity-50 h-screen w-screen z-50 flex items-start justify-center px-4 py-2 overflow-hidden">
    <div class="relative mx-auto p-4 w-full max-w-3xl shadow-xl rounded-xl bg-white h-[88vh] max-h-[88vh] overflow-hidden flex flex-col">
        <h3 class="text-xl font-semibold text-gray-900 mb-6"><?php echo $editCar ? 'Edit Car' : 'Add New Car'; ?></h3>
        <form method="POST" enctype="multipart/form-data" id="carForm" autocomplete="off" class="flex-1 min-h-0 overflow-y-auto pr-1">
            <input type="hidden" name="action" value="<?php echo $editCar ? 'update' : 'create'; ?>">
            <?php if ($editCar): ?><input type="hidden" name="car_id" value="<?php echo $editCar['car_id']; ?>"><?php endif; ?>

            <div class="mb-6 pb-4 border-b border-gray-200">
                <h4 class="text-sm font-semibold text-gray-800 mb-3">Car Image <span class="text-gray-400 font-normal">(optional)</span></h4>
                <?php if ($editCar):
                    $edit_image_path = __DIR__ . '/../storage/cars/car_' . $editCar['car_id'] . '.jpg';
                    if (file_exists($edit_image_path)):
                ?>
                    <div class="mb-2">
                        <img src="../storage/cars/car_<?php echo $editCar['car_id']; ?>.jpg" alt="Current" class="w-32 h-32 object-cover rounded border border-gray-300">
                        <p class="text-xs text-gray-500 mt-1">Current image. Upload a new file to replace.</p>
                    </div>
                <?php endif; endif; ?>
                <input type="file" name="car_image" accept="image/jpeg,image/jpg,image/png,image/gif"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                <p class="text-xs text-gray-500 mt-1">JPG, PNG, or GIF. If omitted, default placeholder is used.</p>
            </div>

            <div class="mb-6 pb-4 border-b border-gray-200">
                <h4 class="text-sm font-semibold text-gray-800 mb-4">Vehicle Information</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Brand <span class="text-red-500">*</span></label>
                    <select name="brand" id="brand" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">Select brand</option>
                        <?php foreach ($CAR_BRANDS as $b): ?>
                            <option value="<?php echo htmlspecialchars($b); ?>" <?php echo ($editCar['brand'] ?? '') === $b ? 'selected' : ''; ?>><?php echo htmlspecialchars($b); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Model <span class="text-red-500">*</span></label>
                    <select name="model" id="model" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">Select brand first</option>
                    </select>
                    <div id="model_other_wrap" class="mt-2 hidden">
                        <label class="block text-xs text-gray-600 mb-1">Other model name</label>
                        <input type="text" id="model_other" placeholder="Type model name" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Type <span class="text-red-500">*</span></label>
                    <select name="type" id="type" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">Select type</option>
                        <?php foreach ($CAR_TYPES as $t): ?>
                            <option value="<?php echo htmlspecialchars($t); ?>" <?php echo ($editCar['type'] ?? '') === $t ? 'selected' : ''; ?>><?php echo htmlspecialchars($t); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Location <span class="text-red-500">*</span></label>
                    <input type="text" name="location" id="location" required list="location_suggestions" value="<?php echo htmlspecialchars($editCar['location'] ?? ''); ?>"
                           placeholder="e.g. Manila, Cebu, Davao..." class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <datalist id="location_suggestions">
                        <?php foreach ($filter_location_options as $loc): ?>
                            <option value="<?php echo htmlspecialchars($loc); ?>">
                        <?php endforeach; ?>
                    </datalist>
                    <p class="text-xs text-gray-500 mt-1">Type or select from suggestions</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Transmission <span class="text-red-500">*</span></label>
                    <select name="transmission" id="transmission" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">Select transmission</option>
                        <?php foreach ($TRANSMISSIONS as $tr): ?>
                            <option value="<?php echo htmlspecialchars($tr); ?>" <?php echo ($editCar['transmission'] ?? '') === $tr ? 'selected' : ''; ?>><?php echo htmlspecialchars($tr); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Fuel Type <span class="text-red-500">*</span></label>
                    <select name="fuel_type" id="fuel_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">Select fuel type</option>
                        <?php foreach ($FUEL_TYPES as $ft): ?>
                            <option value="<?php echo htmlspecialchars($ft); ?>" <?php echo ($editCar['fuel_type'] ?? '') === $ft ? 'selected' : ''; ?>><?php echo htmlspecialchars($ft); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Seating Capacity <span class="text-red-500">*</span></label>
                    <select name="seating_capacity" id="seating_capacity" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">Select seats</option>
                        <?php foreach ($SEATING_OPTIONS as $se): ?>
                            <option value="<?php echo htmlspecialchars($se); ?>" <?php echo ($editCar['seating_capacity'] ?? '') === $se ? 'selected' : ''; ?>><?php echo htmlspecialchars($se); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Price Per Day (₱) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="price_per_day" id="price_per_day" required value="<?php echo isset($editCar['price_per_day']) ? (float)$editCar['price_per_day'] : ''; ?>"
                           placeholder="e.g. 2500.00" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
            </div>
            </div>

            <div class="mt-6 pb-4 border-b border-gray-200">
                <h4 class="text-sm font-semibold text-gray-800 mb-4">Contact & Location</h4>
                <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                <input type="text" name="phone" id="car_phone" value="<?php echo htmlspecialchars($editCar['phone'] ?? ''); ?>"
                       placeholder="e.g. 09123456789" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500">
                <p class="text-xs text-gray-500 mt-1">Contact number (any format)</p>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                <textarea name="address" rows="2" placeholder="Full rental location address"
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500"><?php echo htmlspecialchars($editCar['address'] ?? ''); ?></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-6 border-t border-gray-200">
                <button type="button" onclick="<?php echo isset($_GET['edit']) ? "window.location.href='cars.php';" : "closeAddModal();"; ?>"
                        class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-medium transition">Cancel</button>
                <button type="submit" class="px-5 py-2.5 bg-purple-600 text-white rounded-lg hover:bg-purple-700 font-medium transition">
                    <?php echo $editCar ? 'Update Car' : 'Create Car'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    function openAddModal() {
        var modal = document.getElementById('addModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeAddModal() {
        var modal = document.getElementById('addModal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    window.openAddModal = openAddModal;
    window.closeAddModal = closeAddModal;

    var CAR_MODELS = <?php echo json_encode($CAR_MODELS_BY_BRAND); ?>;
    
    // Model to Type mapping (auto-fill type based on model)
    var MODEL_TYPES = {
        // Toyota
        'Vios': 'Sedan', 'Camry': 'Sedan', 'Corolla Cross': 'SUV', 'Innova': 'Van', 'Fortuner': 'SUV', 
        'Hilux': 'Pickup', 'Hiace': 'Van', 'Rush': 'SUV', 'Wigo': 'Hatchback', 'Avanza': 'Van', 
        'Land Cruiser': 'SUV', 'RAV4': 'SUV',
        // Honda
        'City': 'Sedan', 'Civic': 'Sedan', 'BR-V': 'SUV', 'CR-V': 'SUV', 'HR-V': 'SUV', 
        'Brio': 'Hatchback', 'Accord': 'Sedan', 'Mobilio': 'Van', 'Jazz': 'Hatchback',
        // Mitsubishi
        'Mirage': 'Hatchback', 'Xpander': 'Van', 'Montero Sport': 'SUV', 'Strada': 'Pickup', 
        'L300': 'Van', 'Triton': 'Pickup', 'Eclipse Cross': 'SUV', 'Outlander': 'SUV',
        // Nissan
        'Navara': 'Pickup', 'Terra': 'SUV', 'Urvan': 'Van', 'Almera': 'Sedan', 
        'Livina': 'Van', 'Kicks': 'SUV', 'Patrol': 'SUV', 'GT-R': 'Sedan',
        // Kia
        'Stonic': 'SUV', 'Seltos': 'SUV', 'Sportage': 'SUV', 'Sorento': 'SUV', 
        'Carnival': 'Van', 'K2500': 'Pickup', 'Picanto': 'Hatchback', 'Rio': 'Hatchback',
        // Hyundai
        'Accent': 'Sedan', 'Elantra': 'Sedan', 'Tucson': 'SUV', 'Santa Fe': 'SUV', 
        'Starex': 'Van', 'Creta': 'SUV', 'Kona': 'SUV', 'H-100': 'Pickup',
        // Suzuki
        'Ertiga': 'Van', 'APV': 'Van', 'Dzire': 'Sedan', 'Swift': 'Hatchback', 
        'Vitara': 'SUV', 'Jimny': 'SUV', 'Carry': 'Van', 'XL7': 'SUV',
        // Ford
        'Ranger': 'Pickup', 'Everest': 'SUV', 'Territory': 'SUV', 'Transit': 'Van', 
        'F-150': 'Pickup', 'EcoSport': 'SUV', 'Maverick': 'Pickup'
    };
    
    var brandSelect = document.getElementById('brand');
    var modelSelect = document.getElementById('model');
    var typeSelect = document.getElementById('type');
    var modelOtherWrap = document.getElementById('model_other_wrap');
    var modelOtherInput = document.getElementById('model_other');
    var form = document.getElementById('carForm');

    function updateModelOptions() {
        var brand = brandSelect.value;
        var currentModel = modelSelect.dataset.currentModel || '';
        modelSelect.innerHTML = '';
        modelSelect.removeAttribute('data-current-model');

        if (!brand) {
            modelSelect.innerHTML = '<option value="">Select brand first</option>';
            modelOtherWrap.classList.add('hidden');
            modelSelect.removeAttribute('required');
            return;
        }
        modelSelect.setAttribute('required', 'required');

        var models = CAR_MODELS[brand] || [];
        modelSelect.innerHTML = '<option value="">Select model</option>';
        models.forEach(function(m) {
            var opt = document.createElement('option');
            opt.value = m;
            opt.textContent = m;
            if (m === currentModel) opt.selected = true;
            modelSelect.appendChild(opt);
        });
        var otherOpt = document.createElement('option');
        otherOpt.value = '__other__';
        otherOpt.textContent = 'Other (type below)';
        if (currentModel && models.indexOf(currentModel) === -1) otherOpt.selected = true;
        modelSelect.appendChild(otherOpt);

        if (modelSelect.value === '__other__') {
            modelOtherWrap.classList.remove('hidden');
            if (modelOtherInput && !modelOtherInput.value && currentModel) modelOtherInput.value = currentModel;
        } else {
            modelOtherWrap.classList.add('hidden');
            modelOtherInput.value = '';
        }
    }

    function syncModelValue() {
        if (modelSelect.value === '__other__' && modelOtherInput.value.trim()) {
            modelSelect.options[modelSelect.selectedIndex].value = modelOtherInput.value.trim();
            var o = modelSelect.options[modelSelect.selectedIndex];
            o.value = modelOtherInput.value.trim();
            o.textContent = modelOtherInput.value.trim();
        }
    }

    brandSelect.addEventListener('change', function() {
        updateModelOptions();
    });

    modelSelect.addEventListener('change', function() {
        if (this.value === '__other__') {
            modelOtherWrap.classList.remove('hidden');
            modelOtherInput.focus();
        } else {
            modelOtherWrap.classList.add('hidden');
            modelOtherInput.value = '';
            // Auto-fill type based on model
            if (this.value && MODEL_TYPES[this.value]) {
                typeSelect.value = MODEL_TYPES[this.value];
            }
        }
    });

    form.addEventListener('submit', function(e) {
        var price = parseFloat(document.getElementById('price_per_day')?.value);
        if (isNaN(price) || price <= 0) {
            e.preventDefault();
            alert('Price per day must be a number greater than 0.');
            document.getElementById('price_per_day').focus();
            return false;
        }
        if (modelSelect.value === '__other__') {
            var otherVal = modelOtherInput.value.trim();
            if (!otherVal) {
                e.preventDefault();
                alert('Please enter the model name under Other.');
                modelOtherInput.focus();
                return false;
            }
            var otherOpt = modelSelect.querySelector('option[value="__other__"]');
            if (otherOpt) { otherOpt.value = otherVal; otherOpt.textContent = otherVal; }
        } else {
            var otherOpt = modelSelect.querySelector('option[value="__other__"]');
            if (otherOpt) { otherOpt.value = '__other__'; otherOpt.textContent = 'Other (type below)'; }
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        var addModal = document.getElementById('addModal');
        if (addModal && !addModal.classList.contains('hidden')) {
            document.body.classList.add('overflow-hidden');
        }

        var editBrand = <?php echo json_encode($editCar['brand'] ?? ''); ?>;
        var editModel = <?php echo json_encode($editCar['model'] ?? ''); ?>;
        if (editBrand) {
            if (editModel) modelSelect.dataset.currentModel = editModel;
            brandSelect.dispatchEvent(new Event('change'));
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
