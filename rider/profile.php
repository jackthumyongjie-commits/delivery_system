<?php
require_once __DIR__ . '/../includes/rider_layout.php';
$user = current_user();
$rider = get_rider_profile((int)$user['id']);
$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = t('admin_parcels.invalid_csrf');
    }
    $name = sanitize($_POST['name'] ?? '');
    $username = sanitize($_POST['username'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $vehicle = sanitize($_POST['vehicle_number'] ?? '');

    if ($name === '' || $username === '') {
        $errors[] = t('rider_profile.required_fields');
    } elseif (username_exists($username, $user['id'])) {
        $errors[] = t('rider_profile.username_taken');
    }
    if (empty($errors)) {
        $stmt = db()->prepare('UPDATE users SET name = :name, username = :username, email = :email WHERE id = :id');
        $stmt->execute([
            'name' => $name,
            'username' => $username,
            'email' => $username,
            'id' => $user['id'],
        ]);

        $stmt = db()->prepare('UPDATE riders SET phone = :phone, vehicle_number = :vehicle_number WHERE user_id = :user_id');
        $stmt->execute([
            'phone' => $phone,
            'vehicle_number' => $vehicle,
            'user_id' => $user['id'],
        ]);
        $message = t('rider_profile.updated');
    }
}
?>
    <section>
        <h1><?= t('rider_profile.title') ?></h1>
        <p class="muted"><?= t('rider_profile.subtitle') ?></p>
        <?php if ($message): ?>
            <div class="alert success"><?= htmlspecialchars($message, ENT_QUOTES) ?></div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
        <?php endif; ?>
        <div class="card section-gap">
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <label for="name"><?= t('rider_profile.name') ?></label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name'], ENT_QUOTES) ?>" required>
                <label for="username"><?= t('rider_profile.username') ?></label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES) ?>" required>
                <label for="phone"><?= t('rider_profile.phone') ?></label>
                <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($rider['phone'] ?? '', ENT_QUOTES) ?>">
                <label for="vehicle_number"><?= t('rider_profile.vehicle_number') ?></label>
                <input type="text" id="vehicle_number" name="vehicle_number" value="<?= htmlspecialchars($rider['vehicle_number'] ?? '', ENT_QUOTES) ?>">
                <button type="submit"><?= t('rider_profile.save_profile') ?></button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
