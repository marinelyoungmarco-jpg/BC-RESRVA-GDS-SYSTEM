<?php
/**
 * Admin Users Management
 * BC-RESERVA – GDS Booking Simulator
 * 
 * CRUD interface for managing user accounts (students, faculty, admins).
 */

require_once __DIR__ . '/auth_middleware.php';

$admin = requireAdminAccess();
$pageTitle = 'Manage Users';

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Settings.php';

$userModel = new User();
$message = '';
$messageType = '';

// Student session duration (from Status & Schedule) for activate messages
$studentSessionDurationMinutes = 30;
try {
    $settingsModel = new Settings();
    $studentSessionDurationMinutes = max(1, min(120, (int)$settingsModel->get('student_session_duration_minutes', 30)));
} catch (Exception $e) { }

// Check for status update success message
if (isset($_GET['status_updated']) && $_GET['status_updated'] == '1') {
    if (isset($_GET['bulk']) && isset($_GET['count'])) {
        $n = (int)$_GET['count'];
        $message = $n > 0
            ? $n . ' student(s) ' . ($_GET['bulk'] === 'activated' ? 'activated' : 'deactivated') . ' successfully.'
            : 'No students updated.';
        $messageType = $n > 0 ? 'success' : 'error';
    } elseif (isset($_GET['activated'])) {
        $message = 'Student activated successfully. They can log in once; account will lock after the ' . $studentSessionDurationMinutes . '-minute session (per Status & Schedule setting).';
        $messageType = 'success';
    } else {
        $message = 'Faculty status updated successfully.';
        $messageType = 'success';
    }
}
// Check for user update success (redirect after edit)
if (isset($_GET['updated']) && $_GET['updated'] == '1') {
    $message = 'User updated successfully.';
    $messageType = 'success';
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $last_name = trim($_POST['last_name'] ?? '');
        $first_name = trim($_POST['first_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $userModel->name = trim($last_name . ', ' . $first_name . ($middle_name !== '' ? ' ' . $middle_name : ''));
        $userModel->school_id = trim($_POST['school_id'] ?? '');
        $userModel->email = trim($_POST['email'] ?? '');
        $contactInput = trim($_POST['contact'] ?? '');
        $userModel->role = $_POST['role'] ?? 'student';
        $userModel->status = $_POST['status'] ?? 'active';
        $userModel->login_provider = 'local';

        // Validate contact/phone field: if provided and starts with +63, must be exactly +63 + 10 digits
        if (!empty($contactInput)) {
            if (strpos($contactInput, '+63') === 0) {
                $digitsAfter = preg_replace('/\D/', '', substr($contactInput, 3));
                if (strlen($digitsAfter) !== 10) {
                    $message = 'Contact number must be +63 followed by exactly 10 digits (no letters allowed).';
                    $messageType = 'error';
                } else {
                    $userModel->mobile_number = '+63' . $digitsAfter;
                }
            } else {
                // If contact doesn't start with +63, store as-is (for backward compatibility)
                $userModel->mobile_number = $contactInput;
            }
        } else {
            $userModel->mobile_number = null;
        }

        // Validate required fields
        if (empty($last_name) || empty($first_name)) {
            $message = 'Last name and first name are required.';
            $messageType = 'error';
        } elseif (empty($userModel->email)) {
            $message = 'Email is required.';
            $messageType = 'error';
        } elseif (!filter_var($userModel->email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $messageType = 'error';
        }
        
        if ($action === 'create' && empty($message)) {
            // Check role restrictions based on admin type
            $currentAdminRole = $admin['role'] ?? '';
            if ($currentAdminRole === 'super_admin' && $userModel->role !== 'admin') {
                // Super admin can only add admin users
                $message = 'Super admin can only add admin users.';
                $messageType = 'error';
            } elseif ($currentAdminRole === 'admin' && $userModel->role !== 'faculty') {
                // Regular admin can only add faculty users
                $message = 'Admin can only add faculty users.';
                $messageType = 'error';
            } elseif (empty($userModel->school_id)) {
                $message = 'School ID is required.';
                $messageType = 'error';
            } elseif (!preg_match('/^[0-9]+$/', $userModel->school_id)) {
                $message = 'School ID must contain only numbers (no letters or special characters).';
                $messageType = 'error';
            } else {
                // Check if school_id already exists
                $existingUser = $userModel->readBySchoolId($userModel->school_id);
                if ($existingUser) {
                    $message = 'This school ID is already registered.';
                    $messageType = 'error';
                } else {
                    $emailTaken = $userModel->readByEmail($userModel->email);
                    if ($emailTaken) {
                        $message = 'This email is already registered to another account.';
                        $messageType = 'error';
                    } else {
                    $userModel->password = $_POST['password'] ?? '';
                    if (empty($userModel->password)) {
                        $message = 'Password is required.';
                        $messageType = 'error';
                    } elseif (strlen($userModel->password) < 8) {
                        $message = 'Password must be at least 8 characters long.';
                        $messageType = 'error';
                    } elseif (!preg_match('/[A-Z]/', $userModel->password)) {
                        $message = 'Password must contain at least one uppercase letter.';
                        $messageType = 'error';
                    } elseif (!preg_match('/[a-z]/', $userModel->password)) {
                        $message = 'Password must contain at least one lowercase letter.';
                        $messageType = 'error';
                    } elseif (!preg_match('/[0-9]/', $userModel->password)) {
                        $message = 'Password must contain at least one number.';
                        $messageType = 'error';
                    } elseif (!preg_match('/[^A-Za-z0-9]/', $userModel->password)) {
                        $message = 'Password must contain at least one special character (e.g., !@#$%^&*).';
                        $messageType = 'error';
                    } elseif (($_POST['password_confirm'] ?? '') !== $userModel->password) {
                        $message = 'Password and Retype Password do not match.';
                        $messageType = 'error';
                    } else {
                        if ($userModel->create()) {
                            // If faculty was created as active, deactivate all other faculty and set activation time
                            if ($userModel->role === 'faculty' && $userModel->status === 'active') {
                                $userModel->deactivateAllOtherFaculty($userModel->user_id);
                                // Store activation timestamp for fresh data view
                                require_once __DIR__ . '/../models/Settings.php';
                                $settingsModel = new Settings();
                                $activationTime = date('Y-m-d H:i:s');
                                $settingsModel->set('faculty_activated_at_' . $userModel->user_id, $activationTime, 'Faculty activation timestamp for data filtering', $admin['user_id']);
                            }
                            $message = 'User created successfully.';
                            $messageType = 'success';
                        } else {
                            $message = 'Failed to create user.';
                            $messageType = 'error';
                        }
                    }
                    }
                }
            }
            } elseif ($action === 'update' && empty($message)) {
            // Update action
            $userModel->user_id = (int)($_POST['user_id'] ?? 0);
            $preEditForAcl = $userModel->readOne($userModel->user_id);
            if ($preEditForAcl
                && ($admin['role'] ?? '') === 'admin'
                && in_array($preEditForAcl['role'] ?? '', ['admin', 'super_admin'], true)
            ) {
                $message = 'Only a super admin can edit admin accounts.';
                $messageType = 'error';
            } else {
            $updatePassword = trim($_POST['password'] ?? '');
            $updatePasswordConfirm = $_POST['password_confirm'] ?? '';
            if (!empty($updatePassword)) {
                if ($updatePasswordConfirm !== $updatePassword) {
                    $message = 'Password and Retype Password do not match.';
                    $messageType = 'error';
                } elseif (strlen($updatePassword) < 8) {
                    $message = 'Password must be at least 8 characters long.';
                    $messageType = 'error';
                } elseif (!preg_match('/[A-Z]/', $updatePassword)) {
                    $message = 'Password must contain at least one uppercase letter.';
                    $messageType = 'error';
                } elseif (!preg_match('/[a-z]/', $updatePassword)) {
                    $message = 'Password must contain at least one lowercase letter.';
                    $messageType = 'error';
                } elseif (!preg_match('/[0-9]/', $updatePassword)) {
                    $message = 'Password must contain at least one number.';
                    $messageType = 'error';
                } elseif (!preg_match('/[^A-Za-z0-9]/', $updatePassword)) {
                    $message = 'Password must contain at least one special character (e.g., !@#$%^&*).';
                    $messageType = 'error';
                } else {
                    $userModel->password = $updatePassword;
                }
            } else {
                $userModel->password = '';
            }
            
            // Get the user being updated to check their role and preserve status
            $editUser = $userModel->readOne($userModel->user_id);
            if (!$editUser) {
                $message = 'User not found.';
                $messageType = 'error';
            } elseif (($editUser['role'] ?? '') === 'super_admin' && ($admin['role'] ?? '') !== 'super_admin') {
                $message = 'You cannot edit super admin accounts.';
                $messageType = 'error';
            } else {
                // Re-apply form values (readOne overwrites model; we need the edited data for update)
                $userModel->name = trim($last_name . ', ' . $first_name . ($middle_name !== '' ? ' ' . $middle_name : ''));
                $userModel->email = trim($_POST['email'] ?? '');
                $contactInput = trim($_POST['contact'] ?? '');
                // Validate contact/phone field: if provided and starts with +63, must be exactly +63 + 10 digits
                if (!empty($contactInput)) {
                    if (strpos($contactInput, '+63') === 0) {
                        $digitsAfter = preg_replace('/\D/', '', substr($contactInput, 3));
                        if (strlen($digitsAfter) !== 10) {
                            $message = 'Contact number must be +63 followed by exactly 10 digits (no letters allowed).';
                            $messageType = 'error';
                            $contactInput = null; // Prevent update with invalid contact
                        } else {
                            $userModel->mobile_number = '+63' . $digitsAfter;
                        }
                    } else {
                        // If contact doesn't start with +63, store as-is (for backward compatibility)
                        $userModel->mobile_number = $contactInput;
                    }
                } else {
                    $userModel->mobile_number = $editUser['mobile_number'] ?? null;
                }
                $userModel->school_id = trim($_POST['school_id'] ?? '') !== '' ? trim($_POST['school_id']) : ($editUser['school_id'] ?? null);
                // Preserve existing role (role is not editable in edit form)
                $userModel->role = $editUser['role'];
                // Preserve existing status (status changes are handled via toggle buttons, not edit form)
                $userModel->status = $_POST['status'] ?? $editUser['status'] ?? 'inactive';
                $userModel->email_verified = isset($editUser['email_verified']) ? (bool)$editUser['email_verified'] : false;
                $userModel->login_provider = $editUser['login_provider'] ?? 'local';
                
                // Only proceed with update if no validation errors
                if (empty($message)) {
                    $emailOther = $userModel->readByEmail($userModel->email);
                    if ($emailOther && (int)$emailOther['user_id'] !== (int)$userModel->user_id) {
                        $message = 'This email is already registered to another user.';
                        $messageType = 'error';
                    }
                }
                if (empty($message)) {
                    // Check school_id uniqueness if it's being changed
                    if (!empty($userModel->school_id)) {
                        $existingUser = $userModel->readBySchoolId($userModel->school_id);
                        if ($existingUser && $existingUser['user_id'] != $userModel->user_id) {
                            $message = 'This school ID is already registered to another user.';
                            $messageType = 'error';
                        } else {
                            if ($userModel->update()) {
                                header('Location: users.php?updated=1');
                                exit();
                            } else {
                                $message = 'Failed to update user.';
                                $messageType = 'error';
                            }
                        }
                    } else {
                        // Allow updating without school_id (keep existing)
                        $userModel->school_id = $editUser['school_id'] ?? null;
                        if ($userModel->update()) {
                            header('Location: users.php?updated=1');
                            exit();
                        } else {
                            $message = 'Failed to update user.';
                            $messageType = 'error';
                        }
                    }
                }
            }
            }
        }
    } elseif ($action === 'toggle_faculty_status') {
        // Toggle faculty status (active/inactive)
        $user_id = $_POST['user_id'] ?? 0;
        $new_status = $_POST['status'] ?? 'inactive';
        
        $editUser = $userModel->readOne($user_id);
        if (!$editUser) {
            $message = 'User not found.';
            $messageType = 'error';
        } elseif ($editUser['role'] !== 'faculty') {
            $message = 'This action is only available for faculty members.';
            $messageType = 'error';
        } else {
            // Check if trying to deactivate - ensure at least one faculty remains active
            if ($new_status === 'inactive') {
                $activeFaculty = $userModel->readAll('faculty', 'active');
                $activeCount = count($activeFaculty);
                
                // Check if this is the only active faculty member
                $isOnlyActive = false;
                foreach ($activeFaculty as $faculty) {
                    if ($faculty['user_id'] == $user_id) {
                        $isOnlyActive = true;
                        break;
                    }
                }
                
                if ($isOnlyActive && $activeCount === 1) {
                    $message = 'Cannot deactivate. At least one faculty member must remain active.';
                    $messageType = 'error';
                } else {
                    // Proceed with deactivation
                    $userModel->user_id = $user_id;
                    $userModel->role = $editUser['role'];
                    $userModel->name = $editUser['name'];
                    $userModel->email = $editUser['email'];
                    $userModel->school_id = $editUser['school_id'] ?? null;
                    $userModel->mobile_number = $editUser['mobile_number'] ?? null;
                    $userModel->email_verified = $editUser['email_verified'] ?? false;
                    $userModel->status = $new_status;
                    $userModel->login_provider = $editUser['login_provider'] ?? 'local';
                    
                    if ($userModel->update()) {
                        // Store deactivation timestamp (when faculty was deactivated)
                        require_once __DIR__ . '/../models/Settings.php';
                        $settingsModel = new Settings();
                        $deactivationTime = date('Y-m-d H:i:s');
                        $settingsModel->set('faculty_deactivated_at_' . $user_id, $deactivationTime, 'Faculty deactivation timestamp for data filtering', $admin['user_id']);
                        
                        // Redirect to prevent edit modal from opening and to show success message
                        header('Location: users.php?status_updated=1');
                        exit();
                    } else {
                        $message = 'Failed to update faculty status.';
                        $messageType = 'error';
                    }
                }
            } else {
                // If activating a faculty, deactivate all others first
                $userModel->deactivateAllOtherFaculty($user_id);
                
                // Update the faculty status
                $userModel->user_id = $user_id;
                $userModel->role = $editUser['role'];
                $userModel->name = $editUser['name'];
                $userModel->email = $editUser['email'];
                $userModel->school_id = $editUser['school_id'] ?? null;
                $userModel->mobile_number = $editUser['mobile_number'] ?? null;
                $userModel->email_verified = $editUser['email_verified'] ?? false;
                $userModel->status = $new_status;
                $userModel->login_provider = $editUser['login_provider'] ?? 'local';
                
                if ($userModel->update()) {
                    // Store activation timestamp for fresh data view
                    require_once __DIR__ . '/../models/Settings.php';
                    $settingsModel = new Settings();
                    $activationTime = date('Y-m-d H:i:s');
                    $settingsModel->set('faculty_activated_at_' . $user_id, $activationTime, 'Faculty activation timestamp for data filtering', $admin['user_id']);
                    
                    // Clear deactivation timestamp if reactivating
                    $settingsModel->set('faculty_deactivated_at_' . $user_id, null, null, $admin['user_id']);
                    
                    // Redirect to prevent edit modal from opening and to show success message
                    header('Location: users.php?status_updated=1');
                    exit();
                } else {
                    $message = 'Failed to update faculty status.';
                    $messageType = 'error';
                }
            }
        }
    } elseif ($action === 'activate_student') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $editUser = $userModel->readOne($user_id);
        if (!$editUser) {
            $message = 'User not found.';
            $messageType = 'error';
        } elseif ($editUser['role'] !== 'student') {
            $message = 'This action is only for student accounts.';
            $messageType = 'error';
        } else {
            if ($userModel->setStatus($user_id, 'active')) {
                $message = 'Student activated. They can log in once; account will lock again after the 30-minute session.';
                $messageType = 'success';
                $r = 'users.php?status_updated=1&activated=1';
                if (!empty($_POST['role']) && $_POST['role'] === 'student') { $r .= '&role=student'; if (!empty($_POST['date_from'])) $r .= '&date_from=' . urlencode(preg_replace('/[^0-9\-]/', '', $_POST['date_from'])); if (!empty($_POST['date_to'])) $r .= '&date_to=' . urlencode(preg_replace('/[^0-9\-]/', '', $_POST['date_to'])); }
                header('Location: ' . $r);
                exit();
            } else {
                $message = 'Failed to activate student.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'deactivate_student') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $editUser = $userModel->readOne($user_id);
        if (!$editUser) {
            $message = 'User not found.';
            $messageType = 'error';
        } elseif ($editUser['role'] !== 'student') {
            $message = 'This action is only for student accounts.';
            $messageType = 'error';
        } else {
            if ($userModel->setStatus($user_id, 'inactive')) {
                $redirect = 'users.php?status_updated=1&role=student';
                if (!empty($_POST['date_from'])) $redirect .= '&date_from=' . urlencode(preg_replace('/[^0-9\-]/', '', $_POST['date_from']));
                if (!empty($_POST['date_to'])) $redirect .= '&date_to=' . urlencode(preg_replace('/[^0-9\-]/', '', $_POST['date_to']));
                header('Location: ' . $redirect);
                exit();
            } else {
                $message = 'Failed to deactivate student.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'activate_all_students' || $action === 'deactivate_all_students') {
        $bulkStatus = $action === 'activate_all_students' ? 'active' : 'inactive';
        $bulkRole = isset($_POST['role']) && $_POST['role'] === 'student' ? 'student' : null;
        $bulkDateFrom = isset($_POST['date_from']) ? preg_replace('/[^0-9\-]/', '', $_POST['date_from']) : null;
        $bulkDateTo   = isset($_POST['date_to'])   ? preg_replace('/[^0-9\-]/', '', $_POST['date_to'])   : null;
        if ($bulkDateFrom === '') $bulkDateFrom = null;
        if ($bulkDateTo === '')   $bulkDateTo   = null;
        $students = $userModel->readAll($bulkRole, null, null, $bulkDateFrom, $bulkDateTo);
        $updated = 0;
        foreach ($students as $u) {
            if (($u['role'] ?? '') === 'student') {
                if ($userModel->setStatus((int)$u['user_id'], $bulkStatus)) {
                    $updated++;
                }
            }
        }
        $redirect = 'users.php?role=student';
        if ($bulkDateFrom) $redirect .= '&date_from=' . urlencode($bulkDateFrom);
        if ($bulkDateTo)   $redirect .= '&date_to=' . urlencode($bulkDateTo);
        $redirect .= $updated > 0 ? '&status_updated=1&bulk=' . ($bulkStatus === 'active' ? 'activated' : 'deactivated') . '&count=' . $updated : '';
        header('Location: ' . $redirect);
        exit();
    } elseif ($action === 'delete') {
        $user_id = $_POST['user_id'] ?? 0;
        if ($user_id == $admin['user_id']) {
            $message = 'You cannot delete your own account.';
            $messageType = 'error';
        } else {
            $userToDelete = $userModel->readOne((int)$user_id);
            if ($userToDelete && ($userToDelete['role'] ?? '') === 'super_admin') {
                $message = 'Super admin accounts cannot be deleted.';
                $messageType = 'error';
            } elseif (
                $userToDelete
                && ($admin['role'] ?? '') === 'admin'
                && ($userToDelete['role'] ?? '') === 'admin'
                && (int)$userToDelete['user_id'] !== (int)($admin['user_id'] ?? 0)
            ) {
                $message = 'Only a super admin can delete other admin accounts.';
                $messageType = 'error';
            } elseif ($userModel->delete($user_id)) {
                $message = 'User deleted successfully.';
                $messageType = 'success';
            } else {
                $message = 'Failed to delete user.';
                $messageType = 'error';
            }
        }
    }
}

// Role and date filter (from admin top bar or URL)
$filterRole = isset($_GET['role']) && in_array($_GET['role'], ['student', 'faculty', 'admin'], true) ? $_GET['role'] : null;
$filterDateFrom = isset($_GET['date_from']) ? preg_replace('/[^0-9\-]/', '', $_GET['date_from']) : null;
$filterDateTo   = isset($_GET['date_to'])   ? preg_replace('/[^0-9\-]/', '', $_GET['date_to'])   : null;
if ($filterDateFrom === '') $filterDateFrom = null;
if ($filterDateTo === '')   $filterDateTo   = null;

$users = $userModel->readAll($filterRole, null, null, $filterDateFrom, $filterDateTo);
$editUser = null;
if (isset($_GET['edit'])) {
    $candidate = $userModel->readOne((int)$_GET['edit']);
    if ($candidate
        && in_array($candidate['role'] ?? '', ['admin', 'super_admin'], true)
        && ($admin['role'] ?? '') !== 'super_admin'
    ) {
        $message = 'Only a super admin can edit admin accounts.';
        $messageType = 'error';
    } else {
        $editUser = $candidate;
    }
}

// Parse full name "LastName, FirstName MiddleName" into parts for edit form
function parseNameForEdit($name) {
    $last_name = ''; $first_name = ''; $middle_name = '';
    if (!empty($name) && strpos($name, ', ') !== false) {
        list($last_name, $rest) = array_pad(explode(', ', $name, 2), 2, '');
        $t = preg_split('/\s+/', trim($rest), 2, PREG_SPLIT_NO_EMPTY);
        $first_name = $t[0] ?? '';
        $middle_name = isset($t[1]) ? $t[1] : '';
    } elseif (!empty($name)) {
        $first_name = trim($name);
    }
    return ['last_name' => $last_name, 'first_name' => $first_name, 'middle_name' => $middle_name];
}

function maskEmailForDisplay($email) {
    $email = trim((string)$email);
    if ($email === '' || strpos($email, '@') === false) {
        return 'N/A';
    }

    list($localPart, $domainPart) = explode('@', $email, 2);
    if ($localPart === '' || $domainPart === '') {
        return 'N/A';
    }

    $localLength = strlen($localPart);
    if ($localLength <= 2) {
        $maskedLocal = substr($localPart, 0, 1) . '*';
    } else {
        $maskedLocal = substr($localPart, 0, 2) . str_repeat('*', max(2, $localLength - 2));
    }

    return $maskedLocal . '@' . $domainPart;
}
$editName = $editUser ? parseNameForEdit($editUser['name'] ?? '') : ['last_name' => '', 'first_name' => '', 'middle_name' => ''];

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="mb-8 flex justify-between items-center flex-wrap gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Manage Users<?php
            if ($filterRole === 'student') {
                echo ' – Students';
            } elseif ($filterRole === 'faculty') {
                echo ' – Faculty';
            } elseif ($filterRole === 'admin') {
                echo ' – Admins';
            }
        ?></h1>
        <p class="text-gray-600">
            <?php 
            if ($filterRole === 'student') {
                echo count($users) . ' student(s)';
                if ($filterDateFrom || $filterDateTo) {
                    echo ' from ' . ($filterDateFrom ?: '…') . ' to ' . ($filterDateTo ?: '…');
                }
                echo '.';
            } elseif ($filterRole === 'faculty') {
                echo count($users) . ' faculty member(s).';
            } elseif ($filterRole === 'admin') {
                echo count($users) . ' admin user(s). ';
                echo ($admin['role'] ?? '') === 'super_admin'
                    ? 'You can add new admin accounts from this view.'
                    : 'Viewing admin accounts. Only a super admin can add or change admin user records.';
            } else {
                $currentAdminRole = $admin['role'] ?? '';
                echo $currentAdminRole === 'super_admin' 
                    ? 'Manage user accounts. To add a new admin, use Admin users in the sidebar — the add button is only on that view.' 
                    : 'Manage user accounts. Add new faculty from the Faculty list. Admin user accounts can only be edited by a super admin.';
            }
            ?>
        </p>
    </div>
    <?php
    $isSuperAdmin = ($admin['role'] ?? '') === 'super_admin';
    $isRegularAdmin = ($admin['role'] ?? '') === 'admin';
    // Super admin: add admin only on Admin users. Regular admin: add faculty only on Faculty list (not All users).
    $showAddUserButton = $isSuperAdmin
        ? ($filterRole === 'admin')
        : ($isRegularAdmin && $filterRole === 'faculty');
    $addUserButtonLabel = $isSuperAdmin ? '+ Add New Admin User' : '+ Add New Faculty User';
    ?>
    <?php if ($showAddUserButton): ?>
    <button onclick="document.getElementById('addModal').classList.remove('hidden')" 
            class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg transition">
        <?php echo htmlspecialchars($addUserButtonLabel); ?>
    </button>
    <?php endif; ?>
</div>

<?php if ($filterRole === 'student'): ?>
<div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
    <form method="GET" action="users.php" class="flex flex-wrap items-center gap-3" autocomplete="off">
        <input type="hidden" name="role" value="student">
        <span class="text-sm font-medium text-gray-700">Filter by date (registration):</span>
        <label class="text-sm text-gray-600">From</label>
        <input type="date" name="date_from" value="<?php echo $filterDateFrom ? htmlspecialchars($filterDateFrom) : ''; ?>"
               class="px-3 py-2 border border-gray-300 rounded-md text-sm">
        <label class="text-sm text-gray-600">To</label>
        <input type="date" name="date_to" value="<?php echo $filterDateTo ? htmlspecialchars($filterDateTo) : ''; ?>"
               class="px-3 py-2 border border-gray-300 rounded-md text-sm">
        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md text-sm font-medium">Filter</button>
        <?php if ($filterDateFrom || $filterDateTo): ?>
        <a href="users.php?role=student" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Clear</a>
        <?php endif; ?>
    </form>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <form method="POST" action="users.php" class="inline" onsubmit="return adminConfirmSubmit(event, 'Activate all <?php echo count($users); ?> student(s) in this list?');">
            <input type="hidden" name="action" value="activate_all_students">
            <input type="hidden" name="role" value="student">
            <input type="hidden" name="date_from" value="<?php echo $filterDateFrom ? htmlspecialchars($filterDateFrom) : ''; ?>">
            <input type="hidden" name="date_to" value="<?php echo $filterDateTo ? htmlspecialchars($filterDateTo) : ''; ?>">
            <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-md text-sm font-medium">Activate all</button>
        </form>
        <form method="POST" action="users.php" class="inline" onsubmit="return adminConfirmSubmit(event, 'Deactivate all <?php echo count($users); ?> student(s) in this list?');">
            <input type="hidden" name="action" value="deactivate_all_students">
            <input type="hidden" name="role" value="student">
            <input type="hidden" name="date_from" value="<?php echo $filterDateFrom ? htmlspecialchars($filterDateFrom) : ''; ?>">
            <input type="hidden" name="date_to" value="<?php echo $filterDateTo ? htmlspecialchars($filterDateTo) : ''; ?>">
            <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-md text-sm font-medium">Deactivate all</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($message): ?>
    <div class="mb-4 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="admin-table-wrap bg-white rounded-lg shadow-md overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">School ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contact</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php if (empty($users)): ?>
                <tr><td colspan="9" class="px-6 py-4 text-center text-gray-500">No users found.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <?php
                    $isViewerRegularAdmin = ($admin['role'] ?? '') === 'admin';
                    $isAdminOrSuperRow = in_array($user['role'] ?? '', ['admin', 'super_admin'], true);
                    // Only super admin may edit admin or super admin accounts (including their own)
                    $canEditThisUserRow = !($isAdminOrSuperRow && ($admin['role'] ?? '') !== 'super_admin');
                    $canDeleteThisUserRow = $user['user_id'] != $admin['user_id']
                        && ($user['role'] ?? '') !== 'super_admin'
                        && !($isViewerRegularAdmin && ($user['role'] ?? '') === 'admin');
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">#<?php echo $user['user_id']; ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><?php echo htmlspecialchars($user['school_id'] ?? 'N/A'); ?></td>
                        <td class="px-6 py-4 text-sm max-w-[12rem] break-words"><?php echo htmlspecialchars($user['name']); ?></td>
                        <td class="px-6 py-4 text-sm max-w-[14rem] break-words"><?php echo htmlspecialchars(maskEmailForDisplay($user['email'] ?? '')); ?></td>
                        <td class="px-6 py-4 text-sm max-w-[8rem] break-words"><?php echo htmlspecialchars($user['mobile_number'] ?? 'N/A'); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs rounded-full <?php 
                                echo $user['role'] === 'super_admin' ? 'bg-purple-100 text-purple-800' : 
                                    ($user['role'] === 'admin' ? 'bg-red-100 text-red-800' : 
                                    ($user['role'] === 'faculty' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800')); 
                            ?>">
                                <?php echo $user['role'] === 'super_admin' ? 'Super Admin' : ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs rounded-full <?php 
                                echo ($user['status'] ?? 'inactive') === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; 
                            ?>">
                                <?php echo ucfirst($user['status'] ?? 'inactive'); ?>
                            </span>
                            <?php if ($user['role'] === 'faculty' && ($user['status'] ?? 'inactive') === 'active'): ?>
                                <span class="ml-2 text-xs text-blue-600 font-semibold">(Active Faculty)</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-sm font-medium">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <?php if ($user['role'] === 'faculty'): ?>
                                    <!-- Faculty Status Toggle Buttons -->
                                    <?php 
                                    $activeFaculty = $userModel->readAll('faculty', 'active');
                                    $activeCount = count($activeFaculty);
                                    $isOnlyActive = false;
                                    if (($user['status'] ?? 'inactive') === 'active') {
                                        foreach ($activeFaculty as $faculty) {
                                            if ($faculty['user_id'] == $user['user_id']) {
                                                $isOnlyActive = ($activeCount === 1);
                                                break;
                                            }
                                        }
                                    }
                                    ?>
                                    <?php if (($user['status'] ?? 'inactive') === 'active'): ?>
                                        <?php if ($isOnlyActive): ?>
                                            <span class="px-3 py-1 text-xs bg-gray-400 text-white rounded cursor-not-allowed" title="Cannot deactivate. At least one faculty must remain active.">
                                                Deactivate
                                            </span>
                                        <?php else: ?>
                                            <form method="POST" action="users.php" class="inline" onsubmit="return adminConfirmSubmit(event, 'Deactivate this faculty member? This will make them unable to access the system.');">
                                                <input type="hidden" name="action" value="toggle_faculty_status">
                                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                <input type="hidden" name="status" value="inactive">
                                                <button type="submit" class="px-3 py-1 text-xs bg-red-600 hover:bg-red-700 text-white rounded transition">
                                                    Deactivate
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <form method="POST" action="users.php" class="inline" onsubmit="return adminConfirmSubmit(event, 'Activate this faculty member? This will automatically deactivate all other active faculty members.');">
                                            <input type="hidden" name="action" value="toggle_faculty_status">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="px-3 py-1 text-xs bg-green-600 hover:bg-green-700 text-white rounded transition">
                                                Activate
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($user['role'] === 'student'): ?>
                                    <?php if (($user['status'] ?? 'inactive') === 'inactive'): ?>
                                        <form method="POST" action="users.php" class="inline" onsubmit="return adminConfirmSubmit(event, 'Activate this student? They will be able to log in once; their account will lock again after the <?php echo (int)$studentSessionDurationMinutes; ?>-minute session (Student Session Duration from Status & Schedule).');">
                                            <input type="hidden" name="action" value="activate_student">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <?php if ($filterRole === 'student'): ?><input type="hidden" name="role" value="student"><input type="hidden" name="date_from" value="<?php echo $filterDateFrom ? htmlspecialchars($filterDateFrom) : ''; ?>"><input type="hidden" name="date_to" value="<?php echo $filterDateTo ? htmlspecialchars($filterDateTo) : ''; ?>"><?php endif; ?>
                                            <button type="submit" class="px-3 py-1 text-xs bg-green-600 hover:bg-green-700 text-white rounded transition" title="Session: <?php echo (int)$studentSessionDurationMinutes; ?> min (Status & Schedule)">
                                                Activate
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="users.php" class="inline" onsubmit="return adminConfirmSubmit(event, 'Deactivate this student? They will no longer be able to log in.');">
                                            <input type="hidden" name="action" value="deactivate_student">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <?php if ($filterRole === 'student'): ?><input type="hidden" name="role" value="student"><input type="hidden" name="date_from" value="<?php echo $filterDateFrom ? htmlspecialchars($filterDateFrom) : ''; ?>"><input type="hidden" name="date_to" value="<?php echo $filterDateTo ? htmlspecialchars($filterDateTo) : ''; ?>"><?php endif; ?>
                                            <button type="submit" class="px-3 py-1 text-xs bg-red-600 hover:bg-red-700 text-white rounded transition">
                                                Deactivate
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <?php if ($canEditThisUserRow): ?>
                                <a href="?edit=<?php echo $user['user_id']; ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                <?php else: ?>
                                <span class="text-gray-400 text-sm cursor-not-allowed" title="Only a super admin can edit admin or super admin accounts.">Edit</span>
                                <?php endif; ?>
                                
                                <?php if ($canDeleteThisUserRow): ?>
                                    <form method="POST" class="inline" onsubmit="return adminConfirmSubmit(event, 'Delete this user?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal -->
<div id="addModal" class="<?php echo $editUser ? '' : 'hidden'; ?> fixed inset-0 bg-gray-600 bg-opacity-50 h-screen w-screen z-50 flex items-start justify-center px-4 py-2 overflow-hidden">
    <div class="relative mx-auto p-6 w-full max-w-5xl shadow-xl rounded-xl bg-white h-[88vh] max-h-[88vh] overflow-hidden flex flex-col">
        <h3 class="text-lg font-medium mb-4">
            <?php 
            if ($editUser) {
                echo 'Edit User';
            } else {
                $currentAdminRole = $admin['role'] ?? '';
                echo $currentAdminRole === 'super_admin' ? 'Add New Admin User' : 'Add New Faculty User';
            }
            ?>
        </h3>
        <form method="POST" id="userForm" autocomplete="off" class="flex-1 min-h-0 overflow-y-auto pr-1">
            <input type="hidden" name="action" value="<?php echo $editUser ? 'update' : 'create'; ?>">
            <?php if ($editUser): ?><input type="hidden" name="user_id" value="<?php echo $editUser['user_id']; ?>"><?php endif; ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Last Name <span class="text-red-500">*</span></label>
                <input type="text" name="last_name" required maxlength="100" value="<?php echo htmlspecialchars($editName['last_name']); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="Last name">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">First Name <span class="text-red-500">*</span></label>
                <input type="text" name="first_name" required maxlength="100" value="<?php echo htmlspecialchars($editName['first_name']); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="First name">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Middle Name</label>
                <input type="text" name="middle_name" maxlength="100" value="<?php echo htmlspecialchars($editName['middle_name']); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="Middle name (optional)">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Contact</label>
                <input type="text" name="contact" id="contact_input" maxlength="13" value="<?php echo htmlspecialchars($editUser['mobile_number'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="e.g. +639123456789">
                <p class="text-xs text-gray-500 mt-1">Auto-prefix: +63 (10 digits only, no letters)</p>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    School ID <span class="text-red-500">*</span>
                    <?php if ($editUser): ?><span class="text-xs text-gray-500">(leave blank to keep current)</span><?php endif; ?>
                </label>
                <input type="text" name="school_id" id="school_id_input"
                       <?php echo $editUser ? '' : 'required'; ?>
                       value="<?php echo htmlspecialchars($editUser['school_id'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="Numbers only">
                <p class="text-xs text-gray-500 mt-1">Only numbers allowed (any length)</p>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" required value="<?php echo htmlspecialchars($editUser['email'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="Email address">
            </div>
            <?php if ($editUser): ?>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                <input type="text" readonly value="<?php echo $editUser['role'] === 'super_admin' ? 'Super Admin' : ucfirst($editUser['role'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 focus:outline-none cursor-default">
            </div>
            <?php endif; ?>
            <?php if (!$editUser): ?>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                <input type="text" readonly value="<?php echo ($admin['role'] ?? '') === 'super_admin' ? 'Admin' : 'Faculty'; ?>" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 focus:outline-none cursor-default">
                <?php
                $currentAdminRole = $admin['role'] ?? '';
                if ($currentAdminRole === 'super_admin') {
                    ?><input type="hidden" name="role" value="admin">
                    <p class="text-xs text-gray-500 mt-1">Super admin can only add admin users.</p><?php
                } else {
                    ?><input type="hidden" name="role" value="faculty">
                    <p class="text-xs text-gray-500 mt-1">Admin can only add faculty users.</p><?php
                }
                ?>
            </div>
            <?php endif; ?>
            <?php if (!$editUser): ?>
                <input type="hidden" name="status" value="active">
            <?php elseif ($editUser && $editUser['role'] === 'faculty'): ?>
                <!-- Status is managed via toggle buttons in the table, not through edit form -->
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($editUser['status'] ?? 'inactive'); ?>">
            <?php endif; ?>
            <div class="mb-4 md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Password <?php echo $editUser ? '(leave blank to keep current)' : '(required)'; ?>
                </label>
                <div class="relative">
                    <input type="password" name="password" id="user_form_password" <?php echo $editUser ? '' : 'required minlength="8"'; ?>
                           placeholder="<?php echo $editUser ? '' : 'Min. 8 chars, uppercase, lowercase, number & symbol'; ?>"
                           class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-500 hover:text-gray-700 focus:outline-none" onclick="var i=document.getElementById('user_form_password');i.type=i.type==='password'?'text':'password';this.querySelector('.pw-show').classList.toggle('hidden');this.querySelector('.pw-hide').classList.toggle('hidden');" aria-label="Show password">
                        <svg class="pw-show w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <svg class="pw-hide hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                    </button>
                </div>
                <?php if (!$editUser): ?>
                <p class="text-xs text-gray-500 mt-1">At least 8 characters; include uppercase, lowercase, a number, and a special character (!@#$%^&*).</p>
                <div id="userPasswordStrength" class="mt-1 h-1.5 rounded bg-gray-200 overflow-hidden hidden">
                    <div id="userPasswordStrengthBar" class="h-full transition-all duration-300 rounded bg-gray-300" style="width: 0%;"></div>
                </div>
                <?php else: ?>
                <div class="mb-4 mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Retype Password</label>
                    <div class="relative">
                        <input type="password" name="password_confirm" id="user_form_password_confirm_edit" placeholder="Re-enter new password (required if changing password)"
                               class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-500 hover:text-gray-700 focus:outline-none" onclick="var i=document.getElementById('user_form_password_confirm_edit');i.type=i.type==='password'?'text':'password';this.querySelector('.pw-show').classList.toggle('hidden');this.querySelector('.pw-hide').classList.toggle('hidden');" aria-label="Show password">
                            <svg class="pw-show w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <svg class="pw-hide hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                <?php if (!$editUser): ?>
                <div class="mb-4 mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Retype Password <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="password" name="password_confirm" id="user_form_password_confirm" required minlength="8"
                               placeholder="Re-enter password"
                               class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-500 hover:text-gray-700 focus:outline-none" onclick="var i=document.getElementById('user_form_password_confirm');i.type=i.type==='password'?'text':'password';this.querySelector('.pw-show').classList.toggle('hidden');this.querySelector('.pw-hide').classList.toggle('hidden');" aria-label="Show password">
                            <svg class="pw-show w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <svg class="pw-hide hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            </div>
            <div class="flex justify-end space-x-3 mt-6 pt-4 border-t border-gray-200">
                <button type="button" onclick="<?php echo isset($_GET['edit']) ? "window.location.href='users.php';" : "document.getElementById('addModal').classList.add('hidden');"; ?>" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                    <?php echo $editUser ? 'Update' : 'Create'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    var form = document.getElementById('userForm');
    var pwInput = document.getElementById('user_form_password');
    var strengthBar = document.getElementById('userPasswordStrengthBar');
    var strengthWrap = document.getElementById('userPasswordStrength');
    var contactInput = document.getElementById('contact_input');
    var schoolIdInput = document.getElementById('school_id_input');
    var isAddMode = function() { return !form.querySelector('input[name="user_id"]'); };

    // School ID field: Only allow numbers
    if (schoolIdInput) {
        schoolIdInput.addEventListener('input', function() {
            // Remove any non-digit characters
            this.value = this.value.replace(/\D/g, '');
        });
        
        // Prevent non-numeric characters on paste
        schoolIdInput.addEventListener('paste', function(e) {
            e.preventDefault();
            var paste = (e.clipboardData || window.clipboardData).getData('text');
            var numbersOnly = paste.replace(/\D/g, '');
            this.value = numbersOnly;
        });
    }

    // Contact/Phone field: Auto-add +63 prefix and validate
    if (contactInput) {
        // Prevent deletion of +63 prefix
        contactInput.addEventListener('keydown', function(e) {
            var val = this.value;
            var cursorPos = this.selectionStart;
            // Prevent backspace/delete if cursor is within +63 prefix
            if ((e.key === 'Backspace' || e.key === 'Delete') && cursorPos <= 3 && val.startsWith('+63')) {
                e.preventDefault();
                return false;
            }
        });

        // Prevent selection and deletion of +63 prefix
        contactInput.addEventListener('select', function() {
            var start = this.selectionStart;
            var end = this.selectionEnd;
            if (start < 3 && this.value.startsWith('+63')) {
                this.setSelectionRange(3, end < 3 ? 3 : end);
            }
        });

        // Auto-add +63 prefix on focus if empty or doesn't start with +
        contactInput.addEventListener('focus', function() {
            var val = this.value.trim();
            if (val === '' || (!val.startsWith('+') && !val.startsWith('63'))) {
                this.value = '+63';
            } else if (val.startsWith('63') && !val.startsWith('+63')) {
                this.value = '+' + val;
            }
            // Ensure cursor is after +63 prefix
            if (this.value.startsWith('+63') && this.selectionStart < 3) {
                this.setSelectionRange(3, 3);
            }
        });

        // Validate input: if starts with +63, only allow 10 digits after (no letters)
        contactInput.addEventListener('input', function() {
            var val = this.value;
            
            // If starts with +63, only allow digits after +63 (max 10 digits)
            if (val.startsWith('+63')) {
                var afterPrefix = val.substring(3); // Everything after "+63"
                // Remove any non-digit characters
                var digitsOnly = afterPrefix.replace(/\D/g, '');
                // Limit to 10 digits
                if (digitsOnly.length > 10) {
                    digitsOnly = digitsOnly.substring(0, 10);
                }
                this.value = '+63' + digitsOnly;
            } else if (val.startsWith('+')) {
                // If starts with + but not +63, allow typing but validate
                var afterPlus = val.substring(1);
                var digitsOnly = afterPlus.replace(/\D/g, '');
                if (digitsOnly.startsWith('63')) {
                    // If user types +63..., format correctly
                    var after63 = digitsOnly.substring(2);
                    if (after63.length > 10) after63 = after63.substring(0, 10);
                    this.value = '+63' + after63;
                } else {
                    // Other country code, just remove non-digits
                    this.value = '+' + digitsOnly;
                }
            } else if (val.startsWith('63')) {
                // If starts with 63 (without +), add the +
                var after63 = val.substring(2).replace(/\D/g, '');
                if (after63.length > 10) after63 = after63.substring(0, 10);
                this.value = '+63' + after63;
            } else if (val.length > 0 && !val.startsWith('+')) {
                // If user types digits without +, auto-add +63 prefix
                var digitsOnly = val.replace(/\D/g, '');
                if (digitsOnly.length > 10) digitsOnly = digitsOnly.substring(0, 10);
                this.value = '+63' + digitsOnly;
            }
        });

        // Validate on blur: ensure format is correct
        contactInput.addEventListener('blur', function() {
            var val = this.value.trim();
            if (val && val.startsWith('+63')) {
                var afterPrefix = val.substring(3).replace(/\D/g, '');
                if (afterPrefix.length === 0) {
                    // If only +63, keep +63 (don't clear)
                    this.value = '+63';
                } else if (afterPrefix.length < 10) {
                    // Less than 10 digits, keep as is but show warning
                    this.value = '+63' + afterPrefix;
                } else {
                    // Exactly 10 digits, format correctly
                    this.value = '+63' + afterPrefix.substring(0, 10);
                }
            } else if (val === '') {
                // If empty, restore +63
                this.value = '+63';
            }
        });
    }

    function checkStrength(pw) {
        var score = 0;
        if (pw.length >= 8) score += 1;
        if (pw.length >= 12) score += 1;
        if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) score += 1;
        if (/[0-9]/.test(pw)) score += 1;
        if (/[^A-Za-z0-9]/.test(pw)) score += 1;
        return score;
    }
    if (pwInput && strengthBar && strengthWrap) {
        pwInput.addEventListener('input', function() {
            var s = checkStrength(this.value);
            strengthWrap.classList.remove('hidden');
            strengthBar.style.width = (s * 20) + '%';
            strengthBar.className = 'h-full transition-all duration-300 rounded ' +
                (s <= 2 ? 'bg-red-500' : s <= 4 ? 'bg-yellow-500' : 'bg-green-500');
        });
    }
    if (form) {
        form.addEventListener('submit', function(e) {
            // Validate contact field
            if (contactInput) {
                var contactVal = contactInput.value.trim();
                if (contactVal && contactVal.startsWith('+63')) {
                    var digitsAfter = contactVal.substring(3).replace(/\D/g, '');
                    if (digitsAfter.length !== 10) {
                        e.preventDefault();
                        alert('Contact number must be +63 followed by exactly 10 digits (no letters allowed).');
                        contactInput.focus();
                        return false;
                    }
                }
            }

            var pw = (pwInput && pwInput.value) || '';
            var pwConfirm = document.getElementById('user_form_password_confirm') || document.getElementById('user_form_password_confirm_edit');
            if (isAddMode()) {
                if (pw.length < 8) { e.preventDefault(); alert('Password must be at least 8 characters long.'); return false; }
                if (!/[A-Z]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one uppercase letter.'); return false; }
                if (!/[a-z]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one lowercase letter.'); return false; }
                if (!/[0-9]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one number.'); return false; }
                if (!/[^A-Za-z0-9]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one special character (e.g., !@#$%^&*).'); return false; }
                if (pwConfirm && pwConfirm.value !== pw) { e.preventDefault(); alert('Password and Retype Password do not match.'); pwConfirm.focus(); return false; }
            } else {
                // Edit mode: if password is filled, validate and require match
                if (pw.length > 0) {
                    if (pw.length < 8) { e.preventDefault(); alert('Password must be at least 8 characters long.'); return false; }
                    if (!/[A-Z]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one uppercase letter.'); return false; }
                    if (!/[a-z]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one lowercase letter.'); return false; }
                    if (!/[0-9]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one number.'); return false; }
                    if (!/[^A-Za-z0-9]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one special character (e.g., !@#$%^&*).'); return false; }
                    if (!pwConfirm || pwConfirm.value !== pw) { e.preventDefault(); alert('Password and Retype Password do not match.'); if (pwConfirm) pwConfirm.focus(); return false; }
                }
            }
        });
    }
})();
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>

