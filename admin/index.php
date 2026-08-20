<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$summary = fetch_counts();
$search = sanitize($_GET['search'] ?? '');
$activeRiders = db()->prepare('SELECT u.id, u.name, r.status, l.latitude, l.longitude, l.updated_at, p.address AS destination_address FROM users u JOIN riders r ON r.user_id = u.id LEFT JOIN rider_locations l ON l.rider_id = r.id LEFT JOIN parcels p ON p.assigned_rider_id = u.id AND p.status != "delivered" ORDER BY l.updated_at DESC, p.created_at DESC LIMIT 20');
$activeRiders->execute();
$activeRiders = $activeRiders->fetchAll();
$recentParcels = db()->prepare('SELECT p.id, p.tracking_number, p.status, p.address, u.name AS rider_name FROM parcels p LEFT JOIN users u ON u.id = p.assigned_rider_id ORDER BY p.created_at DESC LIMIT 8');
$recentParcels->execute();
$recentParcels = $recentParcels->fetchAll();
?>
    <section class="dashboard-shell">
        <div class="app-hero">
            <div>
                <h1><?= t('admin_dashboard.title') ?></h1>
                <p><?= t('admin_dashboard.subtitle') ?></p>
            </div>
            <div class="hero-actions">
                <button type="button" class="hero-badge hero-toggle" data-live-toggle="status"><?= t('admin_dashboard.live') ?></button>
                <button type="button" class="hero-badge hero-toggle" data-live-toggle="refresh"><?= t('admin_dashboard.updated_now') ?></button>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="label"><span><?= t('admin_dashboard.total_riders') ?></span><span class="status-dot"></span></div>
                <div class="value"><?= $summary['total_riders'] ?></div>
                <div class="meta"><?= t('admin_dashboard.fleet_overview') ?></div>
            </div>
            <div class="stat-card">
                <div class="label"><span><?= t('admin_dashboard.online') ?></span><span class="status-dot" style="background:#22c55e"></span></div>
                <div class="value" data-stat-count="online_riders"><?= $summary['online_riders'] ?></div>
                <div class="meta"><?= t('admin_dashboard.ready_to_deliver') ?></div>
            </div>
            <div class="stat-card">
                <div class="label"><span><?= t('admin_dashboard.delivered') ?></span><span class="status-dot" style="background:#3b82f6"></span></div>
                <div class="value"><?= $summary['delivered_parcels'] ?></div>
                <div class="meta"><?= t('admin_dashboard.completed_trips') ?></div>
            </div>
            <div class="stat-card">
                <div class="label"><span><?= t('admin_dashboard.pending') ?></span><span class="status-dot" style="background:#f59e0b"></span></div>
                <div class="value"><?= $summary['pending_parcels'] ?></div>
                <div class="meta"><?= t('admin_dashboard.in_progress') ?></div>
            </div>
        </div>

        <div class="card section-gap-large app-card route-panel map-panel">
            <div class="app-section-head">
                <div>
                    <h2><?= t('admin_dashboard.live_rider_map') ?></h2>
                    <p class="muted"><?= t('admin_dashboard.live_rider_map') ?></p>
                </div>
                <div class="map-legend">
                    <button type="button" class="map-legend-button" data-map-toggle="live"><?= t('admin_dashboard.live') ?></button>
                    <button type="button" class="map-legend-button" data-map-toggle="online"><?= t('admin_dashboard.online') ?></button>
                </div>
            </div>
            <div class="map-card" id="admin-map"></div>
        </div>

        <div class="grid-3 section-gap-large">
            <div class="card card-span-2 app-card route-panel">
                <div class="app-section-head">
                    <h2><?= t('admin_dashboard.recent_parcel_activity') ?></h2>
                    <span class="route-badge"><?= t('rider_dashboard.today') ?></span>
                </div>
                <?php foreach ($recentParcels as $parcel): ?>
                    <div class="parcel-row">
                        <div class="meta">
                            <span class="tracking"><?= htmlspecialchars($parcel['tracking_number'], ENT_QUOTES) ?></span>
                            <span class="address"><?= htmlspecialchars($parcel['address'], ENT_QUOTES) ?></span>
                            <span class="muted"><?= htmlspecialchars($parcel['rider_name'] ?: t('admin_parcels.unassigned'), ENT_QUOTES) ?></span>
                        </div>
                        <div>
                            <span class="status-pill status-<?= $parcel['status'] ?>"><?= ucfirst(str_replace('_', ' ', $parcel['status'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="card app-card route-panel">
                <div class="app-section-head">
                    <h2><?= t('admin_dashboard.recent_parcel_activity') ?></h2>
                    <span class="route-badge"><?= t('common.info') ?></span>
                </div>
                <div class="table-responsive scroll-box">
                    <table class="table-list">
                        <thead><tr><th><?= t('admin_riders.name') ?></th><th><?= t('admin_riders.status') ?></th><th><?= t('admin_parcels.destination') ?></th><th>Last Seen</th></tr></thead>
                        <tbody>
                            <?php foreach ($activeRiders as $rider): ?>
                                <tr>
                                    <td><?= htmlspecialchars($rider['name'], ENT_QUOTES) ?></td>
                                    <td><span class="badge rider-status-badge" data-rider-status="<?= (int) $rider['id'] ?>"><?= htmlspecialchars($rider['status'], ENT_QUOTES) ?></span></td>
                                    <td><?= htmlspecialchars($rider['destination_address'] ?? t('rider_parcels.no_assigned'), ENT_QUOTES) ?></td>
                                    <td><?= htmlspecialchars($rider['updated_at'] ?? t('common.loading'), ENT_QUOTES) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</main>
<script>
    window.ADMIN_MAP_CONFIG = {
        apiBase: '../api',
        mapElement: 'admin-map'
    };
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    function updateStatusBadge(element, status) {
        const normalizedStatus = status === 'online' ? 'online' : 'offline';
        element.textContent = normalizedStatus;
        if (normalizedStatus === 'online') {
            element.style.background = 'linear-gradient(135deg, #bbf7d0 0%, #86efac 100%)';
            element.style.color = '#065f46';
            element.style.borderColor = 'rgba(16, 185, 129, 0.25)';
        } else {
            element.style.background = 'linear-gradient(135deg, #f0f4f9 0%, #e8ecf0 100%)';
            element.style.color = '#0d1117';
            element.style.borderColor = 'rgba(59, 130, 246, 0.15)';
        }
    }

    async function refreshRiderStatuses() {
        try {
            const response = await fetch('../api/ajax.php?action=fetch_rider_statuses', {
                method: 'GET',
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();
            if (!data.success || !Array.isArray(data.riders)) return;

            let onlineCount = 0;
            data.riders.forEach((rider) => {
                if (rider.status === 'online') onlineCount++;
                const element = document.querySelector(`[data-rider-status="${Number(rider.id)}"]`);
                if (element) {
                    updateStatusBadge(element, rider.status);
                }
            });

            const onlineCountEl = document.querySelector('[data-stat-count="online_riders"]');
            if (onlineCountEl) {
                onlineCountEl.textContent = String(onlineCount);
            }
        } catch (error) {
            console.warn('Unable to refresh rider statuses:', error);
        }
    }

    const statusElements = document.querySelectorAll('[data-rider-status]');
    statusElements.forEach((element) => {
        updateStatusBadge(element, element.textContent.trim());
    });

    refreshRiderStatuses();
    setInterval(refreshRiderStatuses, 3000);
});
</script>
</body>
</html>

<P >Demo:</P>
