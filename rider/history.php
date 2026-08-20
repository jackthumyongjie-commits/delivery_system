<?php
require_once __DIR__ . '/../includes/rider_layout.php';
$user = current_user();
$stmt = db()->prepare('SELECT p.*, h.created_at AS history_at FROM parcels p LEFT JOIN parcel_status_history h ON h.parcel_id = p.id WHERE p.assigned_rider_id = :rider_id ORDER BY p.updated_at DESC');
$stmt->execute(['rider_id' => $user['id']]);
$history = $stmt->fetchAll();
?>
    <section>
        <h1><?= t('rider_history.title') ?></h1>
        <p class="muted"><?= t('rider_history.subtitle') ?></p>
        <div class="card section-gap">
            <div class="table-responsive">
                <table class="table-list">
                    <thead><tr><th><?= t('rider_history.tracking') ?></th><th><?= t('rider_history.destination') ?></th><th><?= t('rider_history.status') ?></th><th><?= t('rider_history.delivered_date') ?></th></tr></thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr><td colspan="4"><?= t('rider_history.no_history') ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($history as $parcel): ?>
                            <tr>
                                <td><?= htmlspecialchars($parcel['tracking_number'], ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($parcel['address'], ENT_QUOTES) ?></td>
                                <td><span class="status-pill status-<?= $parcel['status'] ?>"><?= ucfirst(str_replace('_', ' ', $parcel['status'])) ?></span></td>
                                <td><?= htmlspecialchars($parcel['updated_at'], ENT_QUOTES) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
</body>
</html>
