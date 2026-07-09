<?php
/**
 * Student Grades View
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Allows students to view all their grades with Tailwind CSS UI.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'My Grades';

require_once __DIR__ . '/../includes/grade_helpers.php';
require_once __DIR__ . '/../models/BookingItem.php';

$bookingModel = new BookingItem();

$studentGrades = $bookingModel->getStudentGrades($student_id);
$averageGrade = $bookingModel->getStudentAverageGrade($student_id);
$allBookings = $bookingModel->readAll($student_id, null, null);

function parseLinkedBookingId($remarks, $pattern) {
    if (!is_string($remarks) || $remarks === '') {
        return null;
    }
    if (preg_match($pattern, $remarks, $matches)) {
        return isset($matches[1]) ? (int)$matches[1] : null;
    }
    return null;
}

// Deduplicate roundtrip flight grades (hide linked return leg when outbound is present)
$gradeIds = [];
foreach ($studentGrades as $gradeRow) {
    $gradeIds[(int)$gradeRow['booking_item_id']] = true;
}

$dedupedGrades = [];
foreach ($studentGrades as $gradeRow) {
    $gradeRow['is_roundtrip'] = false;
    if (($gradeRow['booking_type'] ?? '') === 'flight') {
        $returnId = parseLinkedBookingId($gradeRow['remarks'] ?? '', '/Return booking ID:\s*(\d+)/i');
        $outboundId = parseLinkedBookingId($gradeRow['remarks'] ?? '', '/Outbound booking ID:\s*(\d+)/i');
        if ($returnId || $outboundId) {
            $gradeRow['is_roundtrip'] = true;
        }
        if ($outboundId && isset($gradeIds[$outboundId])) {
            continue;
        }
    }
    $dedupedGrades[] = $gradeRow;
}
$studentGrades = $dedupedGrades;

// Deduplicate bookings for pending-grade/total counters:
// roundtrip flights count as a single bookable/gradable record.
$bookingIds = [];
foreach ($allBookings as $bookingRow) {
    $bookingIds[(int)$bookingRow['booking_item_id']] = true;
}

$dedupedBookings = [];
foreach ($allBookings as $bookingRow) {
    if (($bookingRow['booking_type'] ?? '') === 'flight') {
        $outboundId = parseLinkedBookingId($bookingRow['remarks'] ?? '', '/Outbound booking ID:\s*(\d+)/i');
        if ($outboundId && isset($bookingIds[$outboundId])) {
            continue; // hide return leg duplicate from counters
        }
    }
    $dedupedBookings[] = $bookingRow;
}
$allBookings = $dedupedBookings;

$gradedCount = count($studentGrades);
$totalBookings = count($allBookings);

// Compute average rating per category for Evaluation cards
$categoryData = ['Flights' => [], 'Hotel' => [], 'Car' => [], 'Hotel+Flight' => [], 'Package' => []];
foreach ($studentGrades as $g) {
    $cat = 'Package';
    if ($g['booking_type'] === 'flight') $cat = 'Flights';
    elseif ($g['booking_type'] === 'hotel') $cat = 'Hotel';
    elseif ($g['booking_type'] === 'car') $cat = 'Car';
    elseif ($g['booking_type'] === 'package') {
        $cat = (!empty($g['flight_id']) && !empty($g['hotel_id']) && empty($g['car_id'])) ? 'Hotel+Flight' : 'Package';
    }
    $categoryData[$cat][] = (float)$g['grade'];
}
$categoryAvgs = [];
foreach ($categoryData as $cat => $grades) {
    $categoryAvgs[$cat] = count($grades) > 0 ? round(array_sum($grades) / count($grades), 2) : null;
}

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">My Grades</h1>
        <p class="text-gray-600">View your academic performance</p>
    </div>
    <a href="dashboard.php" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg transition">
        ← Back to Dashboard
    </a>
</div>

<!-- Grade Summary -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
        <p class="text-gray-600 text-sm font-medium mb-2">Average Grade</p>
        <p class="text-4xl font-bold text-gray-800">
            <?php echo $averageGrade !== null ? number_format($averageGrade, 1) . '%' : 'N/A'; ?>
        </p>
    </div>
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
        <p class="text-gray-600 text-sm font-medium mb-2">Graded Assignments</p>
        <p class="text-4xl font-bold text-gray-800"><?php echo $gradedCount; ?></p>
        <p class="text-sm text-gray-500 mt-2">out of <?php echo $totalBookings; ?> total bookings</p>
    </div>
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-orange-500">
        <p class="text-gray-600 text-sm font-medium mb-2">Pending Grading</p>
        <p class="text-4xl font-bold text-gray-800"><?php echo $totalBookings - $gradedCount; ?></p>
        <p class="text-sm text-gray-500 mt-2">awaiting evaluation</p>
    </div>
</div>

<!-- Grades Table -->
<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <div class="p-6 border-b border-gray-200">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h2 class="text-2xl font-bold text-gray-800">Graded Bookings</h2>
            <!-- Category Filter Buttons -->
            <div class="flex flex-wrap gap-2">
                <button type="button" data-category="Flights" 
                        class="grade-filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                    Flights
                </button>
                <button type="button" data-category="Hotel" 
                        class="grade-filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                    Hotel
                </button>
                <button type="button" data-category="Car" 
                        class="grade-filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                    Car
                </button>
                <button type="button" data-category="Hotel+Flight" 
                        class="grade-filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                    Hotel+Flight
                </button>
                <button type="button" data-category="Package" 
                        class="grade-filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                    Package
                </button>
                <button type="button" data-category="overall" 
                        class="grade-filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-indigo-600 text-white hover:bg-indigo-700 transition">
                    Overall
                </button>
            </div>
        </div>
        <!-- Evaluation cards (only shown when Overall is selected) -->
        <?php if (!empty($studentGrades)): ?>
        <div id="grade-filter-summary" class="mt-4 eval-overall-only">
            <p class="text-sm font-semibold text-gray-700 mb-4">
                Grades are percentage (0–100%). Completeness 40 pts, Timeliness 30 pts, Accuracy 30 pts.
            </p>
            <div class="flex flex-wrap gap-4">
                <?php 
                $evalCards = [
                    'Flights'      => ['avg' => $categoryAvgs['Flights'] ?? null, 'bg' => 'bg-blue-500'],
                    'Hotel'        => ['avg' => $categoryAvgs['Hotel'] ?? null, 'bg' => 'bg-green-500'],
                    'Car'          => ['avg' => $categoryAvgs['Car'] ?? null, 'bg' => 'bg-amber-500'],
                    'Hotel+Flight' => ['avg' => $categoryAvgs['Hotel+Flight'] ?? null, 'bg' => 'bg-indigo-500'],
                    'Package'      => ['avg' => $categoryAvgs['Package'] ?? null, 'bg' => 'bg-teal-500'],
                    'Overall'      => ['avg' => $averageGrade, 'bg' => 'bg-gray-700'],
                ];
                foreach ($evalCards as $label => $data):
                    $val = $data['avg'] !== null ? number_format($data['avg'], 1) . '%' : null;
                ?>
                <div class="eval-card flex flex-col items-center p-4 bg-white border border-gray-200 rounded-lg shadow-sm min-w-[100px]">
                    <p class="text-sm font-medium text-gray-700 mb-2"><?php echo htmlspecialchars($label); ?></p>
                    <span class="inline-flex items-center justify-center w-14 h-14 rounded-lg <?php echo $data['bg']; ?> text-white text-xl font-bold">
                        <?php echo $val !== null ? $val : '—'; ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <p class="mt-3 text-sm text-gray-600">
                <span id="filter-summary-text">Average: <span id="filter-avg-rating"><?php echo $averageGrade !== null ? number_format($averageGrade, 1) . '%' : 'N/A'; ?></span> · Total: <span id="filter-total"><?php echo $gradedCount; ?></span> graded</span>
            </p>
        </div>
        <?php endif; ?>
    </div>
    <?php if (empty($studentGrades)): ?>
        <div class="p-8 text-center text-gray-500">
            <p>No grades available yet.</p>
            <p class="text-sm mt-2">Your graded assignments will appear here.</p>
        </div>
    <?php else: ?>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rating</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Remarks</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Graded Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($studentGrades as $grade): ?>
                    <?php 
                    $category = 'Package';
                    if ($grade['booking_type'] === 'flight') $category = 'Flights';
                    elseif ($grade['booking_type'] === 'hotel') $category = 'Hotel';
                    elseif ($grade['booking_type'] === 'car') $category = 'Car';
                    elseif ($grade['booking_type'] === 'package') {
                        $category = (!empty($grade['flight_id']) && !empty($grade['hotel_id']) && empty($grade['car_id'])) ? 'Hotel+Flight' : 'Package';
                    }
                    ?>
                    <tr class="grade-row hover:bg-gray-50" data-category="<?php echo htmlspecialchars($category); ?>" data-grade="<?php echo htmlspecialchars($grade['grade']); ?>">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            #<?php echo $grade['booking_item_id']; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php 
                            $typeLink = '';
                            $typeClass = 'px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800';
                            if ($grade['booking_type'] === 'flight') {
                                $typeLink = 'ticket.php?booking_id=' . $grade['booking_item_id'];
                                $typeClass = 'px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800 hover:bg-blue-200 cursor-pointer';
                            } elseif ($grade['booking_type'] === 'hotel') {
                                $typeLink = 'hotel_voucher.php?booking_id=' . $grade['booking_item_id'];
                                $typeClass = 'px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 hover:bg-green-200 cursor-pointer';
                            } elseif ($grade['booking_type'] === 'car') {
                                $typeLink = 'car_rental_confirmation.php?booking_id=' . $grade['booking_item_id'];
                                $typeClass = 'px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-800 hover:bg-purple-200 cursor-pointer';
                            } elseif ($grade['booking_type'] === 'package') {
                                $typeLink = 'package_confirmation.php?booking_id=' . $grade['booking_item_id'];
                                $typeClass = 'px-2 py-1 text-xs rounded-full bg-indigo-100 text-indigo-800 hover:bg-indigo-200 cursor-pointer';
                            }
                            ?>
                            <?php if ($typeLink): ?>
                                <a href="<?php echo $typeLink; ?>" class="<?php echo $typeClass; ?> transition">
                                    <?php echo htmlspecialchars((($grade['booking_type'] ?? '') === 'flight' && !empty($grade['is_roundtrip'])) ? 'Flight Roundtrip' : $category); ?>
                                </a>
                            <?php else: ?>
                                <span class="<?php echo $typeClass; ?>">
                                    <?php echo htmlspecialchars((($grade['booking_type'] ?? '') === 'flight' && !empty($grade['is_roundtrip'])) ? 'Flight Roundtrip' : $category); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo date('M d, Y', strtotime($grade['booking_date'])); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-2xl font-bold text-indigo-600">
                                <?php echo formatGradeLabel($grade['grade']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900">
                            <?php echo $grade['remarks'] ? htmlspecialchars($grade['remarks']) : '—'; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo date('M d, Y H:i', strtotime($grade['graded_date'])); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <?php if ($grade['booking_type'] === 'flight'): ?>
                                <a href="ticket.php?booking_id=<?php echo $grade['booking_item_id']; ?>" 
                                   class="inline-flex items-center px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-md transition">
                                    View Ticket
                                </a>
                            <?php elseif ($grade['booking_type'] === 'hotel'): ?>
                                <a href="hotel_voucher.php?booking_id=<?php echo $grade['booking_item_id']; ?>" 
                                   class="inline-flex items-center px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-medium rounded-md transition">
                                    View Voucher
                                </a>
                            <?php elseif ($grade['booking_type'] === 'car'): ?>
                                <a href="car_rental_confirmation.php?booking_id=<?php echo $grade['booking_item_id']; ?>" 
                                   class="inline-flex items-center px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-medium rounded-md transition">
                                    View Confirmation
                                </a>
                            <?php elseif ($grade['booking_type'] === 'package'): ?>
                                <a href="package_confirmation.php?booking_id=<?php echo $grade['booking_item_id']; ?>" 
                                   class="inline-flex items-center px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-md transition">
                                    View Package
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterBtns = document.querySelectorAll('.grade-filter-btn');
    const rows = document.querySelectorAll('.grade-row');
    const avgEl = document.getElementById('filter-avg-rating');
    const totalEl = document.getElementById('filter-total');

    const evalSection = document.getElementById('grade-filter-summary');

    function updateFilter(category) {
        filterBtns.forEach(btn => {
            btn.classList.remove('bg-indigo-600', 'text-white');
            btn.classList.add('bg-gray-200', 'text-gray-700');
            if (btn.dataset.category === category) {
                btn.classList.add('bg-indigo-600', 'text-white');
                btn.classList.remove('bg-gray-200', 'text-gray-700');
            }
        });

        // Show evaluation cards only when Overall is selected
        if (evalSection) {
            evalSection.style.display = category === 'overall' ? '' : 'none';
        }

        let visible = [];
        rows.forEach(row => {
            const rowCat = row.dataset.category;
            const show = category === 'overall' || rowCat === category;
            row.style.display = show ? '' : 'none';
            if (show) visible.push(row);
        });

        // Update average rating and total
        if (totalEl && avgEl) {
            totalEl.textContent = visible.length;
            if (visible.length === 0) {
                avgEl.textContent = 'N/A';
            } else {
                const sum = visible.reduce((s, r) => s + parseFloat(r.dataset.grade || 0), 0);
                avgEl.textContent = (sum / visible.length).toFixed(1) + '%';
            }
        }
    }

    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            updateFilter(this.dataset.category);
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

