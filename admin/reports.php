<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$period = sanitize($_GET['period'] ?? '30');
$valid = ['7','30','90'];
if (!in_array($period, $valid, true)) $period = '30';
// 改进查询：对于配送中的订单，查找最后位置更新的rider
$stmt = db()->prepare('
    SELECT 
        p.id,
        p.tracking_number, 
        p.address, 
        p.status, 
        u.name AS rider_name, 
        u.id AS rider_user_id, 
        p.updated_at,
        CASE 
            WHEN p.assigned_rider_id IS NOT NULL THEN p.assigned_rider_id
            WHEN p.status = "out_for_delivery" THEN (
                SELECT u2.id FROM users u2 
                JOIN riders r ON r.user_id = u2.id
                JOIN rider_locations l ON l.rider_id = r.id
                WHERE l.updated_at >= DATE_SUB(p.updated_at, INTERVAL 1 HOUR)
                ORDER BY l.updated_at DESC 
                LIMIT 1
            )
            ELSE NULL
        END AS active_rider_id
    FROM parcels p 
    LEFT JOIN users u ON u.id = p.assigned_rider_id 
    WHERE p.updated_at >= DATE_SUB(NOW(), INTERVAL :days DAY) 
    ORDER BY p.updated_at DESC
');
$stmt->execute(['days' => $period]);
$parcels = $stmt->fetchAll();
?>
    <section>
        <h1>Reports</h1>
        <p class="muted">Generate recent delivery and rider performance reports.</p>
        <div class="card section-gap layout-row">
            <div><h2>Delivery Summary</h2></div>
            <form method="get" class="layout-inline-form">
                <label for="period">Last</label>
                <select name="period" id="period">
                    <option value="7" <?= $period === '7' ? 'selected' : '' ?>>7 days</option>
                    <option value="30" <?= $period === '30' ? 'selected' : '' ?>>30 days</option>
                    <option value="90" <?= $period === '90' ? 'selected' : '' ?>>90 days</option>
                </select>
                <button type="submit">Show</button>
            </form>
        </div>
        <div class="card section-gap">
            <div class="table-responsive">
                <table class="table-list">
                    <thead><tr><th>Tracking</th><th>Address</th><th>Rider</th><th>Route</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($parcels)): ?>
                            <tr><td colspan="7">No record found for this period.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($parcels as $parcel): ?>
                            <tr>
                                <td><?= htmlspecialchars($parcel['tracking_number'], ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($parcel['address'], ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($parcel['rider_name'] ?? 'Unassigned', ENT_QUOTES) ?></td>
                                <td>
                                    <?php if (!empty($parcel['active_rider_id'])): ?>
                                        <a href="rider_view.php?id=<?= (int)$parcel['active_rider_id'] ?>" class="input-button btn-secondary">View route</a>
                                    <?php else: ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="status-pill status-<?= $parcel['status'] ?>"><?= ucfirst(str_replace('_', ' ', $parcel['status'])) ?></span></td>
                                <td><?= htmlspecialchars($parcel['updated_at'], ENT_QUOTES) ?></td>
                                <td>
                                    <button type="button" class="delete-btn" data-tracking="<?= htmlspecialchars($parcel['tracking_number'], ENT_QUOTES) ?>" style="background:#dc2626;color:white;border:none;padding:6px 12px;border-radius:4px;cursor:pointer;font-size:12px;">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
<script>
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            const tracking = this.dataset.tracking;
            if (!confirm(`确定要删除订单 ${tracking} 吗？`)) return;
            
            try {
                const response = await fetch('../api/ajax.php?action=delete_parcel', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `tracking_number=${encodeURIComponent(tracking)}`
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('订单已删除');
                    this.closest('tr').remove();
                } else {
                    alert('删除失败：' + (data.message || '未知错误'));
                }
            } catch (error) {
                alert('删除失败：' + error.message);
            }
        });
    });
</script>
</body>
</html>
