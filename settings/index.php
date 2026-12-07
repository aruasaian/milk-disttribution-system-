<?php
$pageTitle = 'Settings';
$activePage = 'settings';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$user = current_user();
$isAdmin = ($user['role'] === 'admin');
$errors = [];
$success = '';

function save_setting(PDO $pdo, string $key, string $value): void {
    if (db_is_pgsql()) {
        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = CURRENT_TIMESTAMP");
        $stmt->execute([$key, $value]);
        return;
    }
    $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
    $stmt->execute([$key, $value]);
}

$settings = get_all_settings($pdo);
$values = [
    'cooperative_name' => $settings['cooperative_name'] ?? '',
    'system_name' => $settings['system_name'] ?? 'Milk Collection Management System',
    'contact_email' => $settings['contact_email'] ?? '',
    'contact_phone' => $settings['contact_phone'] ?? '',
    'contact_address' => $settings['contact_address'] ?? '',
    'default_milk_price' => $settings['default_milk_price'] ?? '55.00',
    'currency' => $settings['currency'] ?? 'KES',
    'payment_terms' => $settings['payment_terms'] ?? '',
    'google_sheets_webhook_url' => $settings['google_sheets_webhook_url'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_settings') {
        if (!$isAdmin) {
            $errors[] = 'You do not have permission to update system settings.';
        } else {
            foreach ($values as $k => $v) {
                if (isset($_POST[$k])) $values[$k] = trim((string)$_POST[$k]);
            }
            if ($values['cooperative_name'] === '') $errors[] = 'Cooperative name is required.';
            if ($values['system_name'] === '') $errors[] = 'System name is required.';
            if ($values['default_milk_price'] === '' || !is_numeric($values['default_milk_price']) || (float)$values['default_milk_price'] <= 0) $errors[] = 'Default milk price must be a positive number.';
            if ($values['currency'] === '') $errors[] = 'Currency is required.';
            if ($values['contact_email'] !== '' && !filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Contact email is invalid.';
            if ($values['google_sheets_webhook_url'] !== '' && !filter_var($values['google_sheets_webhook_url'], FILTER_VALIDATE_URL)) $errors[] = 'Google Sheets webhook URL is invalid.';

            // Logo upload (optional)
            $logoPath = $settings['cooperative_logo'] ?? '';
            if (!empty($_FILES['cooperative_logo']['name'])) {
                $file = $_FILES['cooperative_logo'];
                if ($file['error'] === UPLOAD_ERR_OK) {
                    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                    $mime = mime_content_type($file['tmp_name']);
                    if (!isset($allowed[$mime])) {
                        $errors[] = 'Logo must be a JPG, PNG, GIF, or WEBP image.';
                    } elseif ($file['size'] > 2 * 1024 * 1024) {
                        $errors[] = 'Logo file must be 2MB or smaller.';
                    } else {
                        $ext = $allowed[$mime];
                        $dir = __DIR__ . '/../assets/images/uploads';
                        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
                        $filename = 'logo_' . time() . '.' . $ext;
                        $dest = $dir . '/' . $filename;
                        $canWrite = is_dir($dir) && is_writable($dir) && !getenv('VERCEL');
                        if ($canWrite && move_uploaded_file($file['tmp_name'], $dest)) {
                            $logoPath = 'assets/images/uploads/' . $filename;
                        } elseif (getenv('VERCEL')) {
                            $errors[] = 'Logo upload is not supported on Vercel (serverless filesystem is read-only). Use a hosted image URL/storage or run on XAMPP/VPS/Docker.';
                        } else {
                            $errors[] = 'Failed to upload logo file. Check folder permissions for assets/images/uploads.';
                        }
                    }
                } elseif ($file['error'] !== UPLOAD_ERR_NO_FILE) {
                    $errors[] = 'Logo upload error. Please try again.';
                }
            }

            if (empty($errors)) {
                foreach ($values as $k => $v) {
                    if ($k === 'default_milk_price') $v = number_format((float)$v, 2, '.', '');
                    save_setting($pdo, $k, $v);
                }
                save_setting($pdo, 'cooperative_logo', $logoPath);
                log_activity($pdo, $user['id'], 'Updated system settings', 'Settings', 'System settings updated.');
                set_flash('success', 'System settings saved successfully.');
                redirect($base . '/settings/index.php');
            }
        }
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($current === '' || $new === '' || $confirm === '') {
            $errors[] = 'All password fields are required.';
        } elseif (strlen($new) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New password and confirmation do not match.';
        } else {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$user['id']]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($current, $row['password_hash'])) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([$hash, $user['id']]);
                log_activity($pdo, $user['id'], 'Changed password', 'Settings', 'User changed their own password.');
                set_flash('success', 'Password changed successfully.');
                redirect($base . '/settings/index.php');
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Settings</h1>
            <p class="page-subtitle">Manage cooperative settings and your account profile.</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><i class="fa-solid fa-building me-2 text-success"></i>Cooperative / System Settings</div>
                <div class="card-body">
                    <?php if (!$isAdmin): ?>
                        <div class="alert alert-info mb-0"><i class="fa-solid fa-circle-info me-2"></i>Only administrators can update cooperative settings. You can still change your password below.</div>
                        <div class="mt-3">
                            <div class="row g-3">
                                <div class="col-md-6"><div class="detail-block"><div class="detail-label">Cooperative Name</div><div class="detail-value"><?php echo e($values['cooperative_name']); ?></div></div></div>
                                <div class="col-md-6"><div class="detail-block"><div class="detail-label">System Name</div><div class="detail-value"><?php echo e($values['system_name']); ?></div></div></div>
                                <div class="col-md-6"><div class="detail-block"><div class="detail-label">Contact Email</div><div class="detail-value"><?php echo e($values['contact_email'] ?: '-'); ?></div></div></div>
                                <div class="col-md-6"><div class="detail-block"><div class="detail-label">Contact Phone</div><div class="detail-value"><?php echo e($values['contact_phone'] ?: '-'); ?></div></div></div>
                                <div class="col-md-6"><div class="detail-block"><div class="detail-label">Default Milk Price</div><div class="detail-value"><?php echo e($values['currency']); ?> <?php echo e(number_format((float)$values['default_milk_price'], 2)); ?></div></div></div>
                                <div class="col-md-6"><div class="detail-block"><div class="detail-label">Currency</div><div class="detail-value"><?php echo e($values['currency']); ?></div></div></div>
                            </div>
                        </div>
                    <?php else: ?>
                    <form method="post" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="save_settings">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Cooperative Name <span class="text-danger">*</span></label>
                                <input type="text" name="cooperative_name" class="form-control" value="<?php echo e($values['cooperative_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">System Name <span class="text-danger">*</span></label>
                                <input type="text" name="system_name" class="form-control" value="<?php echo e($values['system_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Email</label>
                                <input type="email" name="contact_email" class="form-control" value="<?php echo e($values['contact_email']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Phone</label>
                                <input type="text" name="contact_phone" class="form-control" value="<?php echo e($values['contact_phone']); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Contact Address</label>
                                <input type="text" name="contact_address" class="form-control" value="<?php echo e($values['contact_address']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Default Milk Price Per Litre <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="default_milk_price" class="form-control" value="<?php echo e($values['default_milk_price']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Currency <span class="text-danger">*</span></label>
                                <input type="text" name="currency" class="form-control" value="<?php echo e($values['currency']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Cooperative Logo</label>
                                <input type="file" name="cooperative_logo" class="form-control" accept="image/*">
                                <?php if (!empty($settings['cooperative_logo'])): ?>
                                    <div class="form-text">Current: <?php echo e(basename($settings['cooperative_logo'])); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Payment Terms / Notes</label>
                                <textarea name="payment_terms" class="form-control" rows="3"><?php echo e($values['payment_terms']); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Google Sheets Webhook URL (Optional)</label>
                                <input type="url" name="google_sheets_webhook_url" class="form-control" value="<?php echo e($values['google_sheets_webhook_url']); ?>" placeholder="https://script.google.com/macros/s/.../exec">
                                <div class="form-text">Optional. Used for Google Sheets export integration. CSV and Print/PDF work without this.</div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-2"></i>Save Settings</button>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header"><i class="fa-solid fa-user me-2 text-success"></i>My Profile</div>
                <div class="card-body">
                    <div class="detail-block"><div class="detail-label">Full Name</div><div class="detail-value"><?php echo e($user['full_name']); ?></div></div>
                    <div class="detail-block"><div class="detail-label">Username</div><div class="detail-value"><?php echo e($user['username']); ?></div></div>
                    <div class="detail-block"><div class="detail-label">Email</div><div class="detail-value"><?php echo e($user['email']); ?></div></div>
                    <div class="detail-block mb-0"><div class="detail-label">Role</div><div class="detail-value"><?php echo e(role_label($user['role'])); ?></div></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="fa-solid fa-lock me-2 text-success"></i>Change Password</div>
                <div class="card-body">
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" minlength="6" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                        </div>
                        <button type="submit" class="btn btn-success"><i class="fa-solid fa-key me-2"></i>Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


