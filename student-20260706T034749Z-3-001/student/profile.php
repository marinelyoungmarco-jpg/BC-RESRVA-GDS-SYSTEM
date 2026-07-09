<?php
/**
 * Student Profile Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * View-only profile. Students cannot edit any information here.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'My Profile';

require_once __DIR__ . '/../models/User.php';

$userModel = new User();
$currentUser = $userModel->readOne($student_id);

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">My Profile</h1>
    <p class="text-gray-600">View your profile information (read-only)</p>
</div>

<div class="bg-white rounded-lg shadow-md p-6 max-w-2xl">
    <h2 class="text-xl font-bold text-gray-800 mb-6">Profile Information</h2>
    
    <dl class="space-y-5">
        <div>
            <dt class="text-sm font-medium text-gray-500">Name</dt>
            <dd class="mt-1 text-gray-800"><?php echo htmlspecialchars($currentUser['name'] ?? '—'); ?></dd>
        </div>
        <div>
            <dt class="text-sm font-medium text-gray-500">School ID</dt>
            <dd class="mt-1 text-gray-800"><?php echo htmlspecialchars($currentUser['school_id'] ?? '—'); ?></dd>
        </div>
        <div>
            <dt class="text-sm font-medium text-gray-500">Email</dt>
            <dd class="mt-1 text-gray-800"><?php echo htmlspecialchars($currentUser['email'] ?? '—'); ?></dd>
        </div>
        <div>
            <dt class="text-sm font-medium text-gray-500">Mobile number</dt>
            <dd class="mt-1 text-gray-800"><?php echo htmlspecialchars($currentUser['mobile_number'] ?? '—'); ?></dd>
        </div>
        <div>
            <dt class="text-sm font-medium text-gray-500">Role</dt>
            <dd class="mt-1 text-gray-800"><?php echo ucfirst($currentUser['role'] ?? 'student'); ?></dd>
        </div>
    </dl>

    <div class="pt-6 mt-6 border-t border-gray-200">
        <a href="dashboard.php" class="text-indigo-600 hover:text-indigo-800 font-medium">
            ← Back to Dashboard
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>
