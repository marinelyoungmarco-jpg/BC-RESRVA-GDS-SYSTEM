<?php
/**
 * Admin Hotels Management
 * BC-RESERVA – GDS Booking Simulator
 * 
 * CRUD interface for managing hotel information.
 * Manual hotel entry for tourism simulator.
 */

require_once __DIR__ . '/auth_middleware.php';

$admin = requireAdminAccess();

/**
 * Save uploaded hotel image as hotel_{id}.jpg.
 * JPG only. Returns null on success, or a user-facing alert message.
 */
function saveHotelImageAsJpg(int $hotel_id, array $uploadedFile): ?string
{
    if ($hotel_id <= 0 || !isset($uploadedFile['tmp_name'], $uploadedFile['name'])) {
        return 'Image upload skipped due to invalid upload data.';
    }

    $upload_dir = __DIR__ . '/../storage/hotels/';
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
        return 'Failed to create hotel image directory.';
    }

    $file_extension = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
    if ($file_extension !== 'jpg' && $file_extension !== 'jpeg') {
        return 'Only JPG image is allowed. Hotel details were saved without changing the image.';
    }

    $target_file = $upload_dir . 'hotel_' . $hotel_id . '.jpg';

    if (!move_uploaded_file($uploadedFile['tmp_name'], $target_file)) {
        return 'Hotel image upload failed.';
    }

    return null;
}

// Process POST requests BEFORE any output (for redirects)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../models/Hotel.php';
    require_once __DIR__ . '/../models/RoomType.php';
    
    $hotelModel = new Hotel();
    $roomTypeModel = new RoomType();
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        // For update, get existing hotel data first to preserve fields
        $existingHotel = null;
        if ($action === 'update') {
            $hotel_id_for_read = $_POST['hotel_id'] ?? 0;
            if ($hotel_id_for_read) {
                $existingHotel = $hotelModel->readOne($hotel_id_for_read);
            }
        }
        
        $hotelModel->hotel_name = trim($_POST['hotel_name'] ?? '');
        $hotelModel->city = trim($_POST['city'] ?? '');
        $hotelModel->country = trim($_POST['country'] ?? '');
        
        // Set location: use city+country if both provided, otherwise use existing location or POST location
        if (!empty($hotelModel->city) && !empty($hotelModel->country)) {
            $hotelModel->location = $hotelModel->city . ', ' . $hotelModel->country;
        } elseif ($action === 'update' && $existingHotel) {
            // For updates, preserve existing location if city/country not provided
            $hotelModel->location = !empty($existingHotel['location']) 
                ? $existingHotel['location'] 
                : (trim($_POST['location'] ?? '') ?: ($hotelModel->city . ', ' . $hotelModel->country));
        } else {
            $hotelModel->location = trim($_POST['location'] ?? '');
        }
        
        // Ensure location is never empty (required field)
        if (empty($hotelModel->location)) {
            $hotelModel->location = 'Unknown Location';
        }
        
        $hotelModel->google_maps_link = trim($_POST['google_maps_link'] ?? '') ?: null;
        $hotelModel->latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
        $hotelModel->longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;
        $hotelModel->category = trim($_POST['category'] ?? '');
        $hotelModel->description = trim($_POST['description'] ?? '');
        $hotelModel->check_in_time = !empty($_POST['check_in_time']) ? $_POST['check_in_time'] : '14:00:00';
        $hotelModel->check_out_time = !empty($_POST['check_out_time']) ? $_POST['check_out_time'] : '12:00:00';
        $hotelModel->status = $_POST['status'] ?? 'active';
        $hotelModel->price = $_POST['price'] ?? 0;
        // Available rooms removed - now managed by room types
        $hotelModel->available_rooms = null; // Set to null, availability comes from room types
        $phone_raw = trim($_POST['phone'] ?? '');
        $hotelModel->phone = $phone_raw !== '' ? $phone_raw : null;
        if (!empty($_POST['email']) && trim((string)$_POST['email']) !== '') {
            $hotelModel->email = trim($_POST['email']);
        } elseif ($action === 'update' && $existingHotel) {
            $hotelModel->email = isset($existingHotel['email']) && $existingHotel['email'] !== ''
                ? trim($existingHotel['email'])
                : null;
        } else {
            $hotelModel->email = null;
        }
        $hotelModel->address = !empty($_POST['address']) ? trim($_POST['address']) : null;
        $hotelModel->terms = !empty($_POST['terms']) ? trim($_POST['terms']) : 'Room requested';
        $hotelModel->remarks = !empty($_POST['remarks']) ? trim($_POST['remarks']) : 'CMN-NC';
        
        // Validation
        $validation_error = null;
        if (empty($hotelModel->hotel_name)) {
            $validation_error = 'Hotel name is required.';
        } elseif ($hotelModel->price <= 0) {
            $validation_error = 'Price must be greater than 0.';
        }
        
        if ($validation_error) {
            // Redirect back with error message
            $redirect_url = 'hotels.php';
            if ($action === 'update' && !empty($_POST['hotel_id'])) {
                $redirect_url .= '?edit=' . (int)$_POST['hotel_id'] . '&error=' . urlencode($validation_error);
            } else {
                $redirect_url .= '?error=' . urlencode($validation_error);
            }
            header('Location: ' . $redirect_url);
            exit();
        }
        
        $hotel_id = null;
        if ($action === 'create') {
            if ($hotelModel->create()) {
                $hotel_id = $hotelModel->hotel_id;
                $image_upload_error = null;
                // Handle image upload for create action
                if ($hotel_id && isset($_FILES['hotel_image']) && $_FILES['hotel_image']['error'] === UPLOAD_ERR_OK) {
                    $image_upload_error = saveHotelImageAsJpg((int)$hotel_id, $_FILES['hotel_image']);
                } elseif ($hotel_id) {
                    // Assign default image only when admin did not upload (single image per hotel)
                    $default_image = __DIR__ . '/../storage/hotels/default_hotel.jpg';
                    $target_file = __DIR__ . '/../storage/hotels/hotel_' . $hotel_id . '.jpg';
                    if (file_exists($default_image) && !file_exists($target_file)) {
                        copy($default_image, $target_file);
                    }
                }
                if (!empty($image_upload_error)) {
                    header('Location: hotels.php?edit=' . (int)$hotel_id . '&error=' . urlencode($image_upload_error));
                    exit();
                }
                header('Location: hotels.php?success=' . urlencode('Hotel created successfully.'));
                exit();
            } else {
                header('Location: hotels.php?error=' . urlencode('Failed to create hotel.'));
                exit();
            }
        } else {
            // Update action
            $hotel_id = $_POST['hotel_id'] ?? 0;
            if (!$hotel_id) {
                header('Location: hotels.php?error=' . urlencode('Hotel ID is required.'));
                exit();
            }
            
            $hotelModel->hotel_id = $hotel_id;
            
            if ($hotelModel->update()) {
                $image_upload_error = null;
                // Handle image upload before redirect
                if ($hotel_id && isset($_FILES['hotel_image']) && $_FILES['hotel_image']['error'] === UPLOAD_ERR_OK) {
                    $image_upload_error = saveHotelImageAsJpg((int)$hotel_id, $_FILES['hotel_image']);
                }
                // Redirect back to hotels list after successful update
                if (!empty($image_upload_error)) {
                    header('Location: hotels.php?edit=' . (int)$hotel_id . '&error=' . urlencode($image_upload_error));
                    exit();
                }
                header('Location: hotels.php?success=' . urlencode('Hotel updated successfully.'));
                exit();
            } else {
                // Update failed - redirect back to edit with error
                $error_details = 'Failed to update hotel.';
                // Try to get more details if possible
                if (empty($hotelModel->hotel_name)) {
                    $error_details .= ' Hotel name is missing.';
                }
                if ($hotelModel->price <= 0) {
                    $error_details .= ' Price is invalid.';
                }
                header('Location: hotels.php?edit=' . $hotel_id . '&error=' . urlencode($error_details));
                exit();
            }
        }
    } elseif ($action === 'delete') {
        require_once __DIR__ . '/../models/Hotel.php';
        $hotelModel = new Hotel();
        $hotel_id = $_POST['hotel_id'] ?? 0;
        if ($hotelModel->delete($hotel_id)) {
            header('Location: hotels.php?success=Hotel deleted successfully.');
            exit();
        }
    } elseif ($action === 'create_room_type' || $action === 'update_room_type') {
        require_once __DIR__ . '/../models/RoomType.php';
        $roomTypeModel = new RoomType();
        $hotel_id = $_POST['hotel_id'] ?? 0;
        if ($hotel_id) {
            $roomTypeModel->hotel_id = $hotel_id;
            $roomTypeModel->type_name = trim($_POST['type_name'] ?? '');
            $roomTypeModel->description = trim($_POST['description'] ?? '');
            // Handle bed type: use "Other" value if selected, otherwise use dropdown value
            $bed_type_selected = trim($_POST['bed_type'] ?? '');
            if ($bed_type_selected === '__other__') {
                $roomTypeModel->bed_type = trim($_POST['bed_type_other'] ?? '');
            } else {
                $roomTypeModel->bed_type = $bed_type_selected;
            }
            $roomTypeModel->max_occupancy = !empty($_POST['max_occupancy']) ? (int)$_POST['max_occupancy'] : 2;
            $roomTypeModel->size = trim($_POST['size'] ?? '');
            
            $amenities = [];
            if (!empty($_POST['amenities'])) {
                $amenities = is_array($_POST['amenities']) ? $_POST['amenities'] : explode(',', $_POST['amenities']);
                $amenities = array_map('trim', $amenities);
                $amenities = array_filter($amenities);
            }
            $roomTypeModel->amenities = $amenities;
            
            $roomTypeModel->price_per_night = !empty($_POST['price_per_night']) ? (float)$_POST['price_per_night'] : 0;
            // Status: always 'active' for new room types, preserve existing status for updates
            if ($action === 'create_room_type') {
                $roomTypeModel->status = 'active';
            } else {
                $tempRoomType = new RoomType();
                $existingRow = $tempRoomType->readOne((int)($_POST['room_type_id'] ?? 0));
                $roomTypeModel->status = $existingRow ? ($existingRow['status'] ?? 'active') : 'active';
            }
            // Display order: not used anymore, ordering is by price (lower price first)
            $roomTypeModel->display_order = 0;
            
            if (!empty($roomTypeModel->type_name) && $roomTypeModel->price_per_night > 0) {
                if ($action === 'create_room_type') {
                    if ($roomTypeModel->create()) {
                        header('Location: hotels.php?edit=' . $hotel_id . '&success=Room type created successfully.');
                        exit();
                    }
                } else {
                    $roomTypeModel->room_type_id = $_POST['room_type_id'] ?? 0;
                    if ($roomTypeModel->update()) {
                        header('Location: hotels.php?edit=' . $hotel_id . '&success=Room type updated successfully.');
                        exit();
                    }
                }
            }
        }
    } elseif ($action === 'delete_room_type') {
        require_once __DIR__ . '/../models/RoomType.php';
        $roomTypeModel = new RoomType();
        $room_type_id = $_POST['room_type_id'] ?? 0;
        $hotel_id = $_POST['hotel_id'] ?? 0;
        if ($roomTypeModel->delete($room_type_id)) {
            header('Location: hotels.php?edit=' . $hotel_id . '&success=Room type deleted successfully.');
            exit();
        }
    }
}

// Now include header and continue with normal page rendering
require_once __DIR__ . '/includes/admin_header.php';

$pageTitle = 'Manage Hotels';

require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/RoomType.php';

// Load Google Maps config if it exists (optional for map preview)
$googleMapsApiKey = '';
if (file_exists(__DIR__ . '/../config/google_maps_config.php')) {
    $googleMapsConfig = require __DIR__ . '/../config/google_maps_config.php';
    $googleMapsApiKey = $googleMapsConfig['api_key'] ?? '';
}

$hotelModel = new Hotel();
$roomTypeModel = new RoomType();
require_once __DIR__ . '/../includes/admin_location_filter_options.php';
$message = '';
$messageType = '';

// Check for success/error messages from redirect
if (isset($_GET['success'])) {
    $message = $_GET['success'];
    $messageType = 'success';
} elseif (isset($_GET['error'])) {
    $message = $_GET['error'];
    $messageType = 'error';
}

$filter_location = isset($_GET['filter_location']) ? trim((string)$_GET['filter_location']) : '';
$locationOptions = admin_merged_location_filter_options();
$hotels = $hotelModel->readAll();
if ($filter_location !== '') {
    $filter_city = admin_normalize_location_to_city($filter_location);
    $hotels = array_values(array_filter($hotels, function ($h) use ($filter_city) {
        return admin_normalize_location_to_city($h['location'] ?? '') === $filter_city;
    }));
}
$hotelsQuery = [];
if ($filter_location !== '') {
    $hotelsQuery['filter_location'] = $filter_location;
}
$hotelsListUrl = 'hotels.php' . (!empty($hotelsQuery) ? '?' . http_build_query($hotelsQuery) : '');

$editHotel = null;
$editRoomTypes = [];
$editRoomType = null;
if (isset($_GET['edit'])) {
    $editHotel = $hotelModel->readOne((int)$_GET['edit']);
    if ($editHotel) {
        $editRoomTypes = $roomTypeModel->readByHotel($editHotel['hotel_id']);
    }
}
if (isset($_GET['edit_room_type'])) {
    $editRoomType = $roomTypeModel->readOne((int)$_GET['edit_room_type']);
    if ($editRoomType && isset($_GET['edit'])) {
        $editHotel = $hotelModel->readOne((int)$_GET['edit']);
        if ($editHotel) {
            $editRoomTypes = $roomTypeModel->readByHotel($editHotel['hotel_id']);
        }
    }
}
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Manage Hotels</h1>
        <p class="text-gray-600">Add, edit, and manage hotel listings for tourism simulator</p>
    </div>
    <button onclick="openAddModal()" 
            class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition">
        + Add New Hotel
    </button>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- Filters -->
<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h2 class="text-lg font-bold text-gray-800 mb-4">Filter Hotels</h2>
    <form method="GET" action="hotels.php" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-4" autocomplete="off">
        <?php if (isset($_GET['edit'])): ?>
            <input type="hidden" name="edit" value="<?php echo (int)$_GET['edit']; ?>">
        <?php endif; ?>
        <div class="flex-1 min-w-[12rem]">
            <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
            <select name="filter_location" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                <option value="">All Locations</option>
                <?php foreach ($locationOptions as $loc): ?>
                    <option value="<?php echo htmlspecialchars($loc); ?>" <?php echo $filter_location === $loc ? 'selected' : ''; ?>><?php echo htmlspecialchars($loc); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md font-medium">Apply</button>
            <?php if ($filter_location !== '' || isset($_GET['filter_location'])): ?>
                <a href="hotels.php<?php echo isset($_GET['edit']) ? '?edit=' . (int)$_GET['edit'] : ''; ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="admin-table-wrap bg-white rounded-lg shadow-md overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Image</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hotel ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hotel Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Location</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rooms</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php if (empty($hotels)): ?>
                <tr><td colspan="8" class="px-6 py-4 text-center text-gray-500">No hotels found.</td></tr>
            <?php else: ?>
                <?php foreach ($hotels as $hotel): 
                    $image_path = __DIR__ . '/../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg';
                    $has_image = file_exists($image_path);
                ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($has_image): ?>
                                <img src="../storage/hotels/hotel_<?php echo $hotel['hotel_id']; ?>.jpg" 
                                     alt="<?php echo htmlspecialchars($hotel['hotel_name']); ?>"
                                     class="w-16 h-16 object-cover rounded border border-gray-300">
                            <?php else: ?>
                                <div class="w-16 h-16 bg-gray-200 rounded border border-gray-300 flex items-center justify-center">
                                    <span class="text-gray-400 text-xs">No image</span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">#<?php echo $hotel['hotel_id']; ?></td>
                        <td class="px-6 py-4 text-sm max-w-[14rem] break-words"><?php echo htmlspecialchars($hotel['hotel_name']); ?></td>
                        <td class="px-6 py-4 text-sm max-w-[12rem] break-words"><?php echo htmlspecialchars($hotel['location'] ?? ($hotel['city'] ?? '') . ', ' . ($hotel['country'] ?? '')); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($hotel['category'] ?? '-'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">₱<?php echo number_format($hotel['price'], 2); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <?php 
                            // Count room types for this hotel
                            $roomTypeCount = 0;
                            if (isset($hotel['hotel_id'])) {
                                $tempRoomTypes = $roomTypeModel->readByHotel($hotel['hotel_id'], true);
                                $roomTypeCount = count($tempRoomTypes);
                            }
                            echo $roomTypeCount > 0 ? $roomTypeCount . ' room type' . ($roomTypeCount != 1 ? 's' : '') : 'No room types';
                            ?>
                        </td>
                        <td class="px-6 py-4 text-sm font-medium">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <a href="<?php echo htmlspecialchars('hotels.php?' . http_build_query(array_merge(['edit' => $hotel['hotel_id']], $hotelsQuery))); ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                <form method="POST" class="inline" onsubmit="return adminConfirmSubmit(event, 'Delete this hotel?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="hotel_id" value="<?php echo $hotel['hotel_id']; ?>">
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

<!-- Modal -->
<div id="addModal" class="<?php echo $editHotel ? '' : 'hidden'; ?> fixed inset-0 bg-gray-600 bg-opacity-50 h-screen w-screen z-50 flex items-start justify-center px-4 py-2 overflow-hidden">
    <div class="relative mx-auto p-4 w-full max-w-4xl shadow-xl rounded-xl bg-white h-[88vh] max-h-[88vh] overflow-hidden flex flex-col">
        <h3 class="text-xl font-semibold text-gray-900 mb-6"><?php echo $editHotel ? 'Edit Hotel' : 'Add New Hotel'; ?></h3>
        <form method="POST" enctype="multipart/form-data" id="hotelForm" autocomplete="off" class="flex-1 min-h-0 overflow-y-auto pr-1">
            <input type="hidden" name="action" value="<?php echo $editHotel ? 'update' : 'create'; ?>">
            <?php if ($editHotel): ?><input type="hidden" name="hotel_id" value="<?php echo $editHotel['hotel_id']; ?>"><?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Left Column: Basic Info -->
                <div class="space-y-4">
                    <h4 class="text-sm font-semibold text-gray-800 border-b border-gray-200 pb-2">Basic Information</h4>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Hotel Name <span class="text-red-500">*</span></label>
                        <input type="text" name="hotel_name" id="hotel_name" required value="<?php echo htmlspecialchars($editHotel['hotel_name'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div class="mb-4 grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">City</label>
                            <input type="text" name="city" id="city" value="<?php echo htmlspecialchars($editHotel['city'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                            <input type="text" name="country" id="country" value="<?php echo htmlspecialchars($editHotel['country'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>
                    
                    <!-- Google Maps Link -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Google Maps Link</label>
                        <input type="url" name="google_maps_link" id="google_maps_link" 
                               value="<?php echo htmlspecialchars($editHotel['google_maps_link'] ?? ''); ?>"
                               placeholder="https://maps.google.com/... or https://goo.gl/maps/..."
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <!-- Hidden fields for coordinates (optional, extracted from link if available) -->
                    <input type="hidden" name="latitude" id="latitude" value="<?php echo htmlspecialchars($editHotel['latitude'] ?? ''); ?>">
                    <input type="hidden" name="longitude" id="longitude" value="<?php echo htmlspecialchars($editHotel['longitude'] ?? ''); ?>">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Hotel Category / Star Rating</label>
                        <select name="category" id="category" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="">Select category</option>
                            <option value="Budget" <?php echo ($editHotel['category'] ?? '') === 'Budget' ? 'selected' : ''; ?>>Budget</option>
                            <option value="2-star" <?php echo ($editHotel['category'] ?? '') === '2-star' ? 'selected' : ''; ?>>2-star</option>
                            <option value="3-star" <?php echo ($editHotel['category'] ?? '') === '3-star' ? 'selected' : ''; ?>>3-star</option>
                            <option value="4-star" <?php echo ($editHotel['category'] ?? '') === '4-star' ? 'selected' : ''; ?>>4-star</option>
                            <option value="5-star" <?php echo ($editHotel['category'] ?? '') === '5-star' ? 'selected' : ''; ?>>5-star</option>
                            <option value="Luxury" <?php echo ($editHotel['category'] ?? '') === 'Luxury' ? 'selected' : ''; ?>>Luxury</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price (per night) <span class="text-red-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="price" id="price" required value="<?php echo $editHotel['price'] ?? ''; ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                </div>
                
                <!-- Right Column: Details & Media -->
                <div class="space-y-4">
                    <h4 class="text-sm font-semibold text-gray-800 border-b border-gray-200 pb-2">Details & Contact</h4>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Short Description</label>
                        <textarea name="description" id="description" rows="4"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500"
                                  placeholder="Brief description of the hotel"><?php echo htmlspecialchars($editHotel['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-4 grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Check-in Time</label>
                            <input type="time" name="check_in_time" id="check_in_time" value="<?php echo $editHotel['check_in_time'] ?? '14:00'; ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Check-out Time</label>
                            <input type="time" name="check_out_time" id="check_out_time" value="<?php echo $editHotel['check_out_time'] ?? '12:00'; ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Hotel Image</label>
                        <?php if ($editHotel): 
                            $image_path = __DIR__ . '/../storage/hotels/hotel_' . $editHotel['hotel_id'] . '.jpg';
                            if (file_exists($image_path)):
                        ?>
                            <div class="mb-2">
                                <img src="../storage/hotels/hotel_<?php echo $editHotel['hotel_id']; ?>.jpg" 
                                     alt="Current hotel image" 
                                     class="w-32 h-32 object-cover rounded border border-gray-300">
                                <p class="text-xs text-gray-500 mt-1">Current image</p>
                            </div>
                        <?php endif; endif; ?>
                        <input type="file" name="hotel_image" accept="image/jpeg,image/jpg"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                        <p class="text-xs text-gray-500 mt-1">Upload hotel image (JPG only). Optional - default image will be assigned if not provided.</p>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="text" name="phone" id="hotel_phone" value="<?php echo htmlspecialchars($editHotel['phone'] ?? ''); ?>"
                               placeholder="e.g. 09123456789"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500">
                        <p class="text-xs text-gray-500 mt-1">Contact number (any format)</p>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                        <textarea name="address" id="address" rows="2"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500"
                                  placeholder="Full hotel address"><?php echo htmlspecialchars($editHotel['address'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Room Types Management Section (only show when editing existing hotel) -->
            <?php if ($editHotel): ?>
            <div class="mt-8 pt-6 border-t border-gray-200">
                <div class="flex justify-between items-center mb-4">
                    <h4 class="text-lg font-semibold text-gray-800">Room Types</h4>
                    <button type="button" onclick="openRoomTypeModal()" 
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm">
                        + Add Room Type
                    </button>
                </div>
                
                <?php if (empty($editRoomTypes)): ?>
                    <p class="text-gray-500 text-sm mb-4">No room types added yet. Add room types so students can select them when booking.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($editRoomTypes as $rt): ?>
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <h5 class="font-semibold text-gray-800"><?php echo htmlspecialchars($rt['type_name']); ?></h5>
                                        <span class="px-2 py-1 text-xs rounded-full <?php echo $rt['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                            <?php echo ucfirst($rt['status']); ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($rt['description'])): ?>
                                        <p class="text-sm text-gray-600 mb-1"><?php echo htmlspecialchars($rt['description']); ?></p>
                                    <?php endif; ?>
                                    <div class="text-sm text-gray-600 space-x-4">
                                        <?php if (!empty($rt['bed_type'])): ?>
                                            <span>Bed: <?php echo htmlspecialchars($rt['bed_type']); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($rt['size'])): ?>
                                            <span>Size: <?php echo htmlspecialchars($rt['size']); ?></span>
                                        <?php endif; ?>
                                        <span>Max Occupancy: <?php echo $rt['max_occupancy']; ?></span>
                                        <span class="font-semibold text-indigo-600">₱<?php echo number_format($rt['price_per_night'], 2); ?>/night</span>
                                    </div>
                                    <?php if (!empty($rt['amenities']) && is_array($rt['amenities'])): ?>
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            <?php foreach ($rt['amenities'] as $amenity): ?>
                                                <span class="px-2 py-1 bg-white text-gray-700 rounded text-xs border border-gray-200"><?php echo htmlspecialchars($amenity); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="ml-4 flex gap-2">
                                    <a href="?edit=<?php echo $editHotel['hotel_id']; ?>&edit_room_type=<?php echo $rt['room_type_id']; ?>" 
                                       class="text-blue-600 hover:text-blue-800 text-sm">Edit</a>
                                    <button type="button" onclick="deleteRoomType(<?php echo $rt['room_type_id']; ?>, <?php echo $editHotel['hotel_id']; ?>)" 
                                            class="text-red-600 hover:text-red-800 text-sm">Delete</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="flex justify-end space-x-3 mt-6 pt-4 border-t border-gray-200">
                <button type="button" onclick="<?php echo isset($_GET['edit']) ? "window.location.href='" . htmlspecialchars($hotelsListUrl, ENT_QUOTES) . "';" : "closeAddModal();"; ?>" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editHotel ? 'Update' : 'Create'; ?>
                </button>
            </div>
        </form>
        
        <!-- Hidden form for room type deletion (outside main form to avoid nesting) -->
        <form method="POST" id="deleteRoomTypeForm" style="display:none;">
            <input type="hidden" name="action" value="delete_room_type">
            <input type="hidden" name="room_type_id" id="delete_room_type_id">
            <input type="hidden" name="hotel_id" id="delete_hotel_id">
        </form>
    </div>
</div>

<!-- Room Type Templates -->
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

const roomTypeTemplates = {
    'standard': {
        type_name: 'Standard Room',
        description: 'Comfortable room with basic amenities',
        bed_type: '1 Double Bed or 2 Single Beds',
        max_occupancy: 2,
        size: '25 sqm',
        amenities: 'Free WiFi, Air Conditioning, TV, Private Bathroom',
        price_per_night: <?php echo isset($editHotel['price']) ? $editHotel['price'] : 0; ?>
    },
    'deluxe': {
        type_name: 'Deluxe Room',
        description: 'Spacious room with upgraded amenities',
        bed_type: '1 King Bed or 2 Double Beds',
        max_occupancy: 3,
        size: '35 sqm',
        amenities: 'Free WiFi, Air Conditioning, TV, Private Bathroom, Mini Bar, City View',
        price_per_night: <?php echo isset($editHotel['price']) ? ($editHotel['price'] * 1.3) : 0; ?>
    },
    'suite': {
        type_name: 'Suite',
        description: 'Luxury suite with separate living area',
        bed_type: '1 King Bed',
        max_occupancy: 4,
        size: '50 sqm',
        amenities: 'Free WiFi, Air Conditioning, TV, Private Bathroom, Mini Bar, City View, Living Area, Balcony',
        price_per_night: <?php echo isset($editHotel['price']) ? ($editHotel['price'] * 1.8) : 0; ?>
    },
    'family': {
        type_name: 'Family Room',
        description: 'Spacious room perfect for families',
        bed_type: '2 Double Beds or 1 King Bed + Sofa Bed',
        max_occupancy: 4,
        size: '40 sqm',
        amenities: 'Free WiFi, Air Conditioning, TV, Private Bathroom, Mini Bar, Extra Beds Available',
        price_per_night: <?php echo isset($editHotel['price']) ? ($editHotel['price'] * 1.5) : 0; ?>
    },
    'executive': {
        type_name: 'Executive Room',
        description: 'Premium room with business amenities',
        bed_type: '1 King Bed',
        max_occupancy: 2,
        size: '30 sqm',
        amenities: 'Free WiFi, Air Conditioning, TV, Private Bathroom, Work Desk, Coffee Maker, City View',
        price_per_night: <?php echo isset($editHotel['price']) ? ($editHotel['price'] * 1.4) : 0; ?>
    },
    'presidential': {
        type_name: 'Presidential Suite',
        description: 'Ultra-luxury suite with premium amenities',
        bed_type: '1 King Bed',
        max_occupancy: 4,
        size: '80 sqm',
        amenities: 'Free WiFi, Air Conditioning, TV, Private Bathroom, Mini Bar, Living Area, Dining Area, Balcony, Jacuzzi, Butler Service',
        price_per_night: <?php echo isset($editHotel['price']) ? ($editHotel['price'] * 3) : 0; ?>
    }
};

function applyRoomTypeTemplate(templateKey) {
    if (!templateKey || templateKey === 'none' || !roomTypeTemplates[templateKey]) {
        return;
    }
    
    const template = roomTypeTemplates[templateKey];
    const nameField = document.getElementById('roomTypeName');
    const descField = document.getElementById('roomTypeDescription');
    const bedField = document.getElementById('roomTypeBedType');
    const bedOtherField = document.getElementById('roomTypeBedTypeOther');
    const occupancyField = document.getElementById('roomTypeMaxOccupancy');
    const sizeField = document.getElementById('roomTypeSize');
    const amenitiesField = document.getElementById('roomTypeAmenities');
    const priceField = document.getElementById('roomTypePrice');
    
    if (nameField) nameField.value = template.type_name || '';
    if (descField) descField.value = template.description || '';
    // Auto-select bed type from template - check if it exists in dropdown, otherwise use "Other"
    if (bedField && template.bed_type) {
        const bedOptions = Array.from(bedField.options).map(opt => opt.value);
        if (bedOptions.includes(template.bed_type)) {
            bedField.value = template.bed_type;
            if (bedOtherField) {
                bedOtherField.value = '';
                bedOtherField.classList.add('hidden');
            }
        } else {
            bedField.value = '__other__';
            if (bedOtherField) {
                bedOtherField.value = template.bed_type;
                bedOtherField.classList.remove('hidden');
            }
        }
    }
    if (occupancyField) occupancyField.value = template.max_occupancy || 2;
    if (sizeField) sizeField.value = template.size || '';
    if (amenitiesField) amenitiesField.value = template.amenities || '';
    if (priceField) priceField.value = template.price_per_night || '';
    
    // Visual feedback
    if (nameField) nameField.classList.add('bg-yellow-50');
    setTimeout(() => {
        if (nameField) nameField.classList.remove('bg-yellow-50');
    }, 1000);
}

function openRoomTypeModal() {
    // Reset template selector
    const templateSelect = document.getElementById('roomTypeTemplate');
    if (templateSelect) {
        templateSelect.value = 'none';
    }
    // Clear form fields
    const form = document.getElementById('roomTypeForm');
    if (form) {
        form.reset();
    }
    // Hide bed type other field
    const bedOtherField = document.getElementById('roomTypeBedTypeOther');
    if (bedOtherField) {
        bedOtherField.classList.add('hidden');
    }
    // Show modal
    document.getElementById('roomTypeModal').classList.remove('hidden');
}

// Handle bed type dropdown change - show/hide "Other" input
document.addEventListener('DOMContentLoaded', function() {
    const addModal = document.getElementById('addModal');
    if (addModal && !addModal.classList.contains('hidden')) {
        document.body.classList.add('overflow-hidden');
    }

    const bedTypeSelect = document.getElementById('roomTypeBedType');
    const bedOtherField = document.getElementById('roomTypeBedTypeOther');
    
    if (bedTypeSelect && bedOtherField) {
        bedTypeSelect.addEventListener('change', function() {
            if (this.value === '__other__') {
                bedOtherField.classList.remove('hidden');
                bedOtherField.focus();
            } else {
                bedOtherField.classList.add('hidden');
                bedOtherField.value = '';
            }
        });
        
        // Check initial state
        if (bedTypeSelect.value === '__other__') {
            bedOtherField.classList.remove('hidden');
        }
    }
});

function deleteRoomType(roomTypeId, hotelId) {
    adminConfirm('Delete this room type?').then(function(ok) {
        if (!ok) return;
        document.getElementById('delete_room_type_id').value = roomTypeId;
        document.getElementById('delete_hotel_id').value = hotelId;
        document.getElementById('deleteRoomTypeForm').submit();
    });
}
</script>

<!-- Room Type Modal -->
<div id="roomTypeModal" class="<?php echo $editRoomType ? '' : 'hidden'; ?> fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white max-h-[90vh] overflow-y-auto">
        <h3 class="text-lg font-medium mb-4"><?php echo $editRoomType ? 'Edit Room Type' : 'Add Room Type'; ?></h3>
        <form method="POST" id="roomTypeForm" autocomplete="off">
            <input type="hidden" name="action" value="<?php echo $editRoomType ? 'update_room_type' : 'create_room_type'; ?>">
            <input type="hidden" name="hotel_id" value="<?php echo $editHotel['hotel_id'] ?? ''; ?>">
            <?php if ($editRoomType): ?><input type="hidden" name="room_type_id" value="<?php echo $editRoomType['room_type_id']; ?>"><?php endif; ?>
            
            <?php if (!$editRoomType): ?>
            <!-- Template Selector (only show when creating new room type) -->
            <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <span class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path>
                        </svg>
                        Use Template (Optional)
                    </span>
                </label>
                <select id="roomTypeTemplate" onchange="applyRoomTypeTemplate(this.value)" 
                        class="w-full px-3 py-2 border border-blue-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="none">-- Select a template to pre-fill form --</option>
                    <option value="standard">Standard Room</option>
                    <option value="deluxe">Deluxe Room</option>
                    <option value="suite">Suite</option>
                    <option value="family">Family Room</option>
                    <option value="executive">Executive Room</option>
                    <option value="presidential">Presidential Suite</option>
                </select>
                <p class="text-xs text-blue-600 mt-2">💡 Select a template to quickly fill the form. You can still customize all fields after selecting.</p>
            </div>
            <?php endif; ?>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Room Type Name <span class="text-red-500">*</span></label>
                <input type="text" name="type_name" id="roomTypeName" required value="<?php echo htmlspecialchars($editRoomType['type_name'] ?? ''); ?>"
                       placeholder="e.g., Standard Room, Deluxe Room, Suite"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                <textarea name="description" id="roomTypeDescription" rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                          placeholder="Room description"><?php echo htmlspecialchars($editRoomType['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Bed Type</label>
                    <select name="bed_type" id="roomTypeBedType" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Bed Type --</option>
                        <option value="1 Single Bed" <?php echo ($editRoomType['bed_type'] ?? '') === '1 Single Bed' ? 'selected' : ''; ?>>1 Single Bed</option>
                        <option value="2 Single Beds" <?php echo ($editRoomType['bed_type'] ?? '') === '2 Single Beds' ? 'selected' : ''; ?>>2 Single Beds</option>
                        <option value="1 Double Bed" <?php echo ($editRoomType['bed_type'] ?? '') === '1 Double Bed' ? 'selected' : ''; ?>>1 Double Bed</option>
                        <option value="2 Double Beds" <?php echo ($editRoomType['bed_type'] ?? '') === '2 Double Beds' ? 'selected' : ''; ?>>2 Double Beds</option>
                        <option value="1 King Bed" <?php echo ($editRoomType['bed_type'] ?? '') === '1 King Bed' ? 'selected' : ''; ?>>1 King Bed</option>
                        <option value="2 King Beds" <?php echo ($editRoomType['bed_type'] ?? '') === '2 King Beds' ? 'selected' : ''; ?>>2 King Beds</option>
                        <option value="1 Double Bed or 2 Single Beds" <?php echo ($editRoomType['bed_type'] ?? '') === '1 Double Bed or 2 Single Beds' ? 'selected' : ''; ?>>1 Double Bed or 2 Single Beds</option>
                        <option value="1 King Bed or 2 Double Beds" <?php echo ($editRoomType['bed_type'] ?? '') === '1 King Bed or 2 Double Beds' ? 'selected' : ''; ?>>1 King Bed or 2 Double Beds</option>
                        <option value="1 King Bed + Sofa Bed" <?php echo ($editRoomType['bed_type'] ?? '') === '1 King Bed + Sofa Bed' ? 'selected' : ''; ?>>1 King Bed + Sofa Bed</option>
                        <option value="2 Double Beds or 1 King Bed + Sofa Bed" <?php echo ($editRoomType['bed_type'] ?? '') === '2 Double Beds or 1 King Bed + Sofa Bed' ? 'selected' : ''; ?>>2 Double Beds or 1 King Bed + Sofa Bed</option>
                        <option value="1 Queen Bed" <?php echo ($editRoomType['bed_type'] ?? '') === '1 Queen Bed' ? 'selected' : ''; ?>>1 Queen Bed</option>
                        <option value="2 Queen Beds" <?php echo ($editRoomType['bed_type'] ?? '') === '2 Queen Beds' ? 'selected' : ''; ?>>2 Queen Beds</option>
                        <option value="1 Twin Bed" <?php echo ($editRoomType['bed_type'] ?? '') === '1 Twin Bed' ? 'selected' : ''; ?>>1 Twin Bed</option>
                        <option value="2 Twin Beds" <?php echo ($editRoomType['bed_type'] ?? '') === '2 Twin Beds' ? 'selected' : ''; ?>>2 Twin Beds</option>
                        <option value="Bunk Beds" <?php echo ($editRoomType['bed_type'] ?? '') === 'Bunk Beds' ? 'selected' : ''; ?>>Bunk Beds</option>
                        <?php
                            $bedType = $editRoomType['bed_type'] ?? '';
                            $standardBedTypes = [
                                '1 Single Bed', '2 Single Beds', '1 Double Bed', '2 Double Beds', 
                                '1 King Bed', '2 King Beds', '1 Double Bed or 2 Single Beds',
                                '1 King Bed or 2 Double Beds', '1 King Bed + Sofa Bed',
                                '2 Double Beds or 1 King Bed + Sofa Bed', '1 Queen Bed', '2 Queen Beds',
                                '1 Twin Bed', '2 Twin Beds', 'Bunk Beds'
                            ];
                            $isOtherBedType = !empty($bedType) && !in_array($bedType, $standardBedTypes);
                        ?>
                        <option value="__other__" <?php echo $isOtherBedType ? 'selected' : ''; ?>>Other (specify below)</option>
                    </select>
                    <input type="text" name="bed_type_other" id="roomTypeBedTypeOther" 
                           value="<?php echo $isOtherBedType ? htmlspecialchars($bedType) : ''; ?>"
                           placeholder="Enter custom bed type"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 mt-2 <?php echo !$isOtherBedType ? 'hidden' : ''; ?>">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Size</label>
                    <input type="text" name="size" id="roomTypeSize" value="<?php echo htmlspecialchars($editRoomType['size'] ?? ''); ?>"
                           placeholder="e.g., 25 sqm"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Max Occupancy <span class="text-red-500">*</span></label>
                    <input type="number" name="max_occupancy" id="roomTypeMaxOccupancy" min="1" required value="<?php echo $editRoomType['max_occupancy'] ?? 2; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Price per Night <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="price_per_night" id="roomTypePrice" required value="<?php echo $editRoomType['price_per_night'] ?? ''; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Amenities (comma-separated)</label>
                <input type="text" name="amenities" id="roomTypeAmenities"
                       value="<?php echo !empty($editRoomType['amenities']) && is_array($editRoomType['amenities']) ? htmlspecialchars(implode(', ', $editRoomType['amenities'])) : ''; ?>"
                       placeholder="e.g., Free WiFi, Air Conditioning, TV, Private Bathroom"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-xs text-gray-500 mt-1">Separate multiple amenities with commas</p>
            </div>
            
            
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="document.getElementById('roomTypeModal').classList.add('hidden'); window.location.href='?edit=<?php echo $editHotel['hotel_id'] ?? ''; ?>';" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editRoomType ? 'Update' : 'Create'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Google Maps Preview -->
<?php if (!empty($googleMapsApiKey)): ?>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo htmlspecialchars($googleMapsApiKey); ?>"></script>
<?php else: ?>
<script src="https://maps.googleapis.com/maps/api/js"></script>
<?php endif; ?>
<script>
(function() {
    const googleMapsLinkInput = document.getElementById('google_maps_link');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    
    // Extract coordinates from Google Maps URL
    function extractCoordinates(url) {
        if (!url) return null;
        
        // Pattern 1: ?q=lat,lng
        let match = url.match(/[?&]q=([+-]?\d+\.?\d*),([+-]?\d+\.?\d*)/);
        if (match) {
            return { lat: parseFloat(match[1]), lng: parseFloat(match[2]) };
        }
        
        // Pattern 2: /@lat,lng
        match = url.match(/@([+-]?\d+\.?\d*),([+-]?\d+\.?\d*)/);
        if (match) {
            return { lat: parseFloat(match[1]), lng: parseFloat(match[2]) };
        }
        
        // Pattern 3: /place/.../@lat,lng
        match = url.match(/place\/[^@]+@([+-]?\d+\.?\d*),([+-]?\d+\.?\d*)/);
        if (match) {
            return { lat: parseFloat(match[1]), lng: parseFloat(match[2]) };
        }
        
        return null;
    }
    
    // Validate Google Maps URL
    function isValidGoogleMapsUrl(url) {
        if (!url) return false;
        const patterns = [
            /^https?:\/\/(www\.)?(maps\.)?google\.(com|com\.ph)/,
            /^https?:\/\/goo\.gl\/maps/,
            /^https?:\/\/maps\.app\.goo\.gl/
        ];
        return patterns.some(pattern => pattern.test(url));
    }
    
    // Convert Google Maps URL to embeddable iframe URL
    function convertToEmbedUrl(url) {
        if (!url) return '';
        
        const coords = extractCoordinates(url);
        if (coords) {
            const apiKey = '<?php echo htmlspecialchars($googleMapsApiKey); ?>';
            if (apiKey && apiKey !== '') {
                return 'https://www.google.com/maps/embed/v1/place?key=' + apiKey + '&q=' + coords.lat + ',' + coords.lng + '&zoom=15';
            } else {
                return 'https://www.google.com/maps?q=' + coords.lat + ',' + coords.lng + '&hl=en&z=15&output=embed';
            }
        }
        
        // For place URLs, try to extract place name
        if (url.includes('/place/')) {
            const placeMatch = url.match(/\/place\/([^\/@]+)/);
            if (placeMatch) {
                const placeName = decodeURIComponent(placeMatch[1].replace(/\+/g, ' '));
                const apiKey = '<?php echo htmlspecialchars($googleMapsApiKey); ?>';
                if (apiKey && apiKey !== '') {
                    return 'https://www.google.com/maps/embed/v1/place?key=' + apiKey + '&q=' + encodeURIComponent(placeName) + '&zoom=15';
                } else {
                    return 'https://www.google.com/maps?q=' + encodeURIComponent(placeName) + '&hl=en&z=15&output=embed';
                }
            }
        }
        
        return '';
    }
    
    function updateMapPreview() {
        const url = googleMapsLinkInput.value.trim();
        
        if (!url) {
            if (latitudeInput) latitudeInput.value = '';
            if (longitudeInput) longitudeInput.value = '';
            return;
        }
        
        // Validate URL
        if (!isValidGoogleMapsUrl(url)) {
            if (latitudeInput) latitudeInput.value = '';
            if (longitudeInput) longitudeInput.value = '';
            return;
        }
        
        // Extract coordinates (optional, for hidden fields)
        const coords = extractCoordinates(url);
        if (coords) {
            if (latitudeInput) latitudeInput.value = coords.lat;
            if (longitudeInput) longitudeInput.value = coords.lng;
        } else {
            if (latitudeInput) latitudeInput.value = '';
            if (longitudeInput) longitudeInput.value = '';
        }
    }
    
    // Update map when link changes
    if (googleMapsLinkInput) {
        googleMapsLinkInput.addEventListener('input', updateMapPreview);
        googleMapsLinkInput.addEventListener('blur', updateMapPreview);
        
        // Initialize on page load if editing
        <?php if ($editHotel && !empty($editHotel['google_maps_link'])): ?>
        setTimeout(updateMapPreview, 300);
        <?php endif; ?>
    }
    
    // Form validation
    const form = document.getElementById('hotelForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const price = parseFloat(document.getElementById('price').value);
            
            if (isNaN(price) || price <= 0) {
                e.preventDefault();
                alert('Price must be greater than 0.');
                document.getElementById('price').focus();
                return false;
            }
        });
    }
})();
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
