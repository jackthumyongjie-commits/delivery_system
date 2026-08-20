<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$errors = [];
$search = sanitize($_GET['search'] ?? '');
$action = $_GET['action'] ?? '';
$parcelId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$editParcel = null;

/*
|--------------------------------------------------------------------------
| CREATE / UPDATE PARCEL
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_parcel'])) {

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = t('admin_parcels.invalid_csrf');
    }

    $trackingNumber = sanitize($_POST['tracking_number'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $assignedRiderId = filter_input(
        INPUT_POST,
        'assigned_rider_id',
        FILTER_VALIDATE_INT
    );
    $status = $_POST['status'] ?? 'pending';

    /*
    |--------------------------------------------------------------------------
    | Generate tracking number automatically if empty
    |--------------------------------------------------------------------------
    */
    if ($trackingNumber === '') {
        do {
            $trackingNumber = 'PARC' . strtoupper(bin2hex(random_bytes(4)));

            $checkStmt = db()->prepare(
                'SELECT COUNT(*) FROM parcels WHERE tracking_number = :tracking_number'
            );

            $checkStmt->execute([
                'tracking_number' => $trackingNumber
            ]);

            $trackingExists = (int) $checkStmt->fetchColumn() > 0;

        } while ($trackingExists);
    }

    if ($address === '') {
        $errors[] = t('admin_parcels.destination_required');
    }

    if (
        !in_array(
            $status,
            [
                'pending',
                'out_for_delivery',
                'delivered',
                'failed_delivery'
            ],
            true
        )
    ) {
        $status = 'pending';
    }

    /*
    |--------------------------------------------------------------------------
    | Check duplicate tracking number
    |--------------------------------------------------------------------------
    */
    if (empty($errors)) {

        $currentId = filter_input(
            INPUT_POST,
            'id',
            FILTER_VALIDATE_INT
        );

        $duplicateSql = '
            SELECT COUNT(*)
            FROM parcels
            WHERE tracking_number = :tracking_number
        ';

        $duplicateParams = [
            'tracking_number' => $trackingNumber
        ];

        if ($currentId) {
            $duplicateSql .= ' AND id != :id';
            $duplicateParams['id'] = $currentId;
        }

        $duplicateStmt = db()->prepare($duplicateSql);
        $duplicateStmt->execute($duplicateParams);

        if ((int) $duplicateStmt->fetchColumn() > 0) {
            $errors[] = 'Tracking number already exists. Please use another tracking number.';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Save parcel
    |--------------------------------------------------------------------------
    */
    if (empty($errors)) {

        $currentId = filter_input(
            INPUT_POST,
            'id',
            FILTER_VALIDATE_INT
        );

        if ($currentId) {

            $stmt = db()->prepare(
                'UPDATE parcels
                 SET tracking_number = :tracking_number,
                     address = :address,
                     status = :status,
                     assigned_rider_id = :assigned_rider_id,
                     updated_at = NOW()
                 WHERE id = :id'
            );

            $stmt->execute([
                'tracking_number' => $trackingNumber,
                'address' => $address,
                'status' => $status,
                'assigned_rider_id' => $assignedRiderId ?: null,
                'id' => $currentId
            ]);

            record_activity(
                (int) $_SESSION['user_id'],
                'Updated parcel ' . $trackingNumber
            );

        } else {

            $stmt = db()->prepare(
                'INSERT INTO parcels
                (
                    tracking_number,
                    address,
                    status,
                    assigned_rider_id,
                    created_at,
                    updated_at
                )
                VALUES
                (
                    :tracking_number,
                    :address,
                    :status,
                    :assigned_rider_id,
                    NOW(),
                    NOW()
                )'
            );

            $stmt->execute([
                'tracking_number' => $trackingNumber,
                'address' => $address,
                'status' => $status,
                'assigned_rider_id' => $assignedRiderId ?: null
            ]);

            record_activity(
                (int) $_SESSION['user_id'],
                'Created parcel ' . $trackingNumber
            );
        }

        redirect('parcels.php');
    }
}

/*
|--------------------------------------------------------------------------
| DELETE PARCEL
|--------------------------------------------------------------------------
*/
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['delete_parcel'])
) {

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {

        $errors[] = t('admin_parcels.invalid_csrf');

    } else {

        $deleteParcelId = filter_input(
            INPUT_POST,
            'delete_parcel',
            FILTER_VALIDATE_INT
        );

        if ($deleteParcelId) {

            $stmt = db()->prepare(
                'DELETE FROM parcels WHERE id = :id'
            );

            $stmt->execute([
                'id' => $deleteParcelId
            ]);

            record_activity(
                (int) $_SESSION['user_id'],
                'Deleted parcel ID ' . $deleteParcelId
            );

            redirect('parcels.php');
        }
    }
}

/*
|--------------------------------------------------------------------------
| OLD GET DELETE SUPPORT
|--------------------------------------------------------------------------
*/
if ($action === 'delete' && $parcelId) {
    redirect('parcels.php');
}

/*
|--------------------------------------------------------------------------
| EDIT PARCEL
|--------------------------------------------------------------------------
*/
if ($action === 'edit' && $parcelId) {

    $stmt = db()->prepare(
        'SELECT *
         FROM parcels
         WHERE id = :id
         LIMIT 1'
    );

    $stmt->execute([
        'id' => $parcelId
    ]);

    $editParcel = $stmt->fetch() ?: null;
}

/*
|--------------------------------------------------------------------------
| SEARCH PARCELS
|--------------------------------------------------------------------------
*/
$where = '';
$params = [];

if ($search !== '') {

    $where = '
        WHERE tracking_number LIKE :search
        OR address LIKE :search
    ';

    $params['search'] = '%' . $search . '%';
}

$parcelsStmt = db()->prepare(
    'SELECT
        p.*,
        u.name AS rider_name
     FROM parcels p
     LEFT JOIN users u
        ON u.id = p.assigned_rider_id
     ' . $where . '
     ORDER BY p.created_at DESC'
);

$parcelsStmt->execute($params);

$parcels = $parcelsStmt->fetchAll();

/*
|--------------------------------------------------------------------------
| GET RIDERS
|--------------------------------------------------------------------------
*/
$riders = db()->query(
    'SELECT
        u.id,
        u.name
     FROM users u
     WHERE u.role = "rider"
     ORDER BY u.name'
)->fetchAll();

/*
|--------------------------------------------------------------------------
| IMPORTANT:
| Load the layout ONLY AFTER all redirects and processing are finished.
|--------------------------------------------------------------------------
*/
require_once __DIR__ . '/../includes/admin_layout.php';
?>

<section>

    <h1><?= t('admin_parcels.title') ?></h1>

    <p class="muted">
        <?= t('admin_parcels.subtitle') ?>
    </p>

    <?php if (!empty($errors)): ?>

        <div class="alert error">
            <?= implode(
                '<br>',
                array_map(
                    static fn($error) => htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    ),
                    $errors
                )
            ) ?>
        </div>

    <?php endif; ?>

    <!-- CREATE / EDIT PARCEL -->

    <div class="card section-gap">

        <h2>
            <?= $editParcel
                ? t('admin_parcels.edit_parcel')
                : t('admin_parcels.create_parcel')
            ?>
        </h2>

        <form method="post">

            <input
                type="hidden"
                name="save_parcel"
                value="1"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $csrf,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= htmlspecialchars(
                    (string) ($editParcel['id'] ?? ''),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <!-- Tracking Number -->

            <label for="tracking_number">
                <?= t('admin_parcels.tracking_number') ?>
            </label>

            <input
                type="text"
                id="tracking_number"
                name="tracking_number"
                value="<?= htmlspecialchars(
                    $editParcel['tracking_number'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                placeholder="<?= t('admin_parcels.tracking_number_placeholder') ?>"
            >

            <p class="muted">
                Leave empty to automatically generate a unique tracking number.
            </p>

            <!-- Address -->

            <label for="address-autocomplete">
                <?= t('admin_parcels.destination_address') ?>
            </label>

            <input
                type="text"
                id="address-autocomplete"
                name="address"
                value="<?= htmlspecialchars(
                    $editParcel['address'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                autocomplete="off"
                required
            >

            <div
                id="address-suggestions"
                style="
                    display:none;
                    position:relative;
                    max-width:520px;
                    margin-top:8px;
                    border:1px solid #e5e7eb;
                    border-radius:10px;
                    background:#fff;
                    box-shadow:0 12px 24px rgba(15,23,42,0.08);
                    overflow:hidden;
                    max-height:240px;
                    overflow-y:auto;
                "
            ></div>

            <!-- Rider -->

            <label for="assigned_rider_id">
                <?= t('admin_parcels.assigned_rider') ?>
            </label>

            <select
                id="assigned_rider_id"
                name="assigned_rider_id"
            >

                <option value="">
                    <?= t('admin_parcels.unassigned') ?>
                </option>

                <?php foreach ($riders as $rider): ?>

                    <option
                        value="<?= (int) $rider['id'] ?>"
                        <?= isset($editParcel['assigned_rider_id'])
                            && $editParcel['assigned_rider_id'] == $rider['id']
                            ? 'selected'
                            : ''
                        ?>
                    >
                        <?= htmlspecialchars(
                            $rider['name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <p class="muted">
                <?= t('admin_parcels.rider_claim_note') ?>
            </p>

            <!-- Status -->

            <label for="status">
                <?= t('admin_parcels.status') ?>
            </label>

            <select
                id="status"
                name="status"
            >

                <option
                    value="pending"
                    <?= ($editParcel['status'] ?? '') === 'pending'
                        ? 'selected'
                        : ''
                    ?>
                >
                    <?= t('admin_parcels.status_pending') ?>
                </option>

                <option
                    value="out_for_delivery"
                    <?= ($editParcel['status'] ?? '') === 'out_for_delivery'
                        ? 'selected'
                        : ''
                    ?>
                >
                    <?= t('admin_parcels.status_out_for_delivery') ?>
                </option>

                <option
                    value="delivered"
                    <?= ($editParcel['status'] ?? '') === 'delivered'
                        ? 'selected'
                        : ''
                    ?>
                >
                    <?= t('admin_parcels.status_delivered') ?>
                </option>

                <option
                    value="failed_delivery"
                    <?= ($editParcel['status'] ?? '') === 'failed_delivery'
                        ? 'selected'
                        : ''
                    ?>
                >
                    <?= t('admin_parcels.status_failed_delivery') ?>
                </option>

            </select>

            <button type="submit">
                <?= $editParcel
                    ? t('admin_parcels.update_parcel')
                    : t('admin_parcels.create_parcel')
                ?>
            </button>

        </form>

    </div>

    <!-- PARCEL LIST -->

    <div class="card section-gap-large">

        <div class="layout-row">

            <div>
                <h2>
                    <?= t('admin_parcels.parcel_list') ?>
                </h2>
            </div>

            <form
                method="get"
                class="layout-inline-form"
            >

                <input
                    class="input-search"
                    type="text"
                    name="search"
                    placeholder="<?= t('admin_parcels.search_parcels') ?>"
                    value="<?= htmlspecialchars(
                        $search,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <button type="submit">
                    <?= t('common.search') ?>
                </button>

            </form>

        </div>

        <div class="table-responsive section-gap">

            <table class="table-list">

                <thead>

                    <tr>

                        <th>
                            <?= t('admin_parcels.tracking') ?>
                        </th>

                        <th>
                            <?= t('admin_parcels.destination') ?>
                        </th>

                        <th>
                            <?= t('admin_parcels.rider') ?>
                        </th>

                        <th>
                            <?= t('admin_parcels.status') ?>
                        </th>

                        <th>
                            <?= t('common.actions') ?>
                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($parcels)): ?>

                        <tr>

                            <td colspan="5">
                                <?= t('admin_parcels.no_records') ?>
                            </td>

                        </tr>

                    <?php endif; ?>

                    <?php foreach ($parcels as $parcel): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $parcel['tracking_number'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $parcel['address'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $parcel['rider_name']
                                    ?? t('admin_parcels.open_claim'),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>

                                <span
                                    class="status-pill status-<?= htmlspecialchars(
                                        $parcel['status'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                >
                                    <?= ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $parcel['status']
                                        )
                                    ) ?>
                                </span>

                            </td>

                            <td class="button-row">

                                <a
                                    href="parcels.php?action=edit&id=<?= (int) $parcel['id'] ?>"
                                    class="input-button btn-dark"
                                >
                                    <?= t('common.edit') ?>
                                </a>

                                <a
                                    href="parcel_view.php?id=<?= (int) $parcel['id'] ?>"
                                    class="input-button btn-secondary"
                                >
                                    <?= t('common.view') ?>
                                </a>

                                <form
                                    method="post"
                                    class="inline-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars(
                                            $csrf,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_parcel"
                                        value="<?= (int) $parcel['id'] ?>"
                                        class="input-button btn-danger"
                                    >
                                        <?= t('common.delete') ?>
                                    </button>

                                </form>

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
document.addEventListener('DOMContentLoaded', () => {

    const addressInput =
        document.getElementById('address-autocomplete');

    const suggestionsBox =
        document.getElementById('address-suggestions');

    if (!addressInput || !suggestionsBox) {
        return;
    }

    let timer = null;

    const apiUrl =
        new URL('../api/search.php', window.location.href);

    const hideSuggestions = () => {

        suggestionsBox.style.display = 'none';
        suggestionsBox.innerHTML = '';

    };

    const showSuggestions = (items) => {

        if (!Array.isArray(items) || !items.length) {

            hideSuggestions();
            return;

        }

        suggestionsBox.innerHTML = items.map((item) => {

            const label =
                item.display_name || 'Address';

            const safeLabel =
                label
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');

            const safeType =
                item.type
                    ? String(item.type)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;')
                    : 'Address';

            return `
                <button
                    type="button"
                    class="address-suggestion-item"
                    data-address="${safeLabel}"
                    style="
                        display:block;
                        width:100%;
                        text-align:left;
                        border:0;
                        border-bottom:1px solid #f3f4f6;
                        background:#fff;
                        padding:10px 12px;
                        cursor:pointer;
                        font-size:14px;
                        color:#111827;
                    "
                >
                    <strong
                        style="
                            display:block;
                            margin-bottom:3px;
                        "
                    >
                        ${safeLabel}
                    </strong>

                    <span
                        style="
                            color:#6b7280;
                            font-size:12px;
                        "
                    >
                        ${safeType}
                    </span>

                </button>
            `;

        }).join('');

        suggestionsBox.style.display = 'block';

        suggestionsBox
            .querySelectorAll('.address-suggestion-item')
            .forEach((button) => {

                button.addEventListener('click', () => {

                    addressInput.value =
                        button.dataset.address || '';

                    hideSuggestions();

                });

            });

    };

    const fetchSuggestions = async () => {

        const query =
            addressInput.value.trim();

        if (query.length < 2) {

            hideSuggestions();
            return;

        }

        const url =
            new URL(apiUrl.href);

        url.searchParams.set('q', query);

        try {

            const response =
                await fetch(url, {
                    headers: {
                        Accept: 'application/json'
                    }
                });

            if (!response.ok) {
                throw new Error('Lookup failed');
            }

            const data =
                await response.json();

            if (Array.isArray(data)) {

                showSuggestions(data);

            } else {

                hideSuggestions();

            }

        } catch (error) {

            hideSuggestions();

        }

    };

    addressInput.addEventListener('input', () => {

        clearTimeout(timer);

        timer = setTimeout(
            fetchSuggestions,
            250
        );

    });

    document.addEventListener('click', (event) => {

        if (
            !suggestionsBox.contains(event.target)
            && event.target !== addressInput
        ) {

            hideSuggestions();

        }

    });

});
</script>

</body>
</html>