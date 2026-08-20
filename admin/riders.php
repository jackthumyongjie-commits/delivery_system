<?php

require_once __DIR__ .
    '/../includes/admin_layout.php';

$search =
    sanitize(
        $_GET['search'] ?? ''
    );

$errors = [];

$message = '';


/*
 * =========================================================
 * CREATE RIDER
 * =========================================================
 */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['create_rider'])
) {

    if (
        !verify_csrf_token(
            $_POST['csrf_token'] ?? ''
        )
    ) {
        $errors[] =
            'Invalid CSRF token.';
    }

    $name =
        sanitize(
            $_POST['name'] ?? ''
        );

    $username =
        sanitize(
            $_POST['username'] ?? ''
        );

    $password =
        $_POST['password'] ?? '';

    $phone =
        sanitize(
            $_POST['phone'] ?? ''
        );

    $vehicle =
        sanitize(
            $_POST['vehicle_number'] ?? ''
        );


    if (
        $name === '' ||
        $username === '' ||
        $password === ''
    ) {

        $errors[] =
            'Name, username, and password are required.';
    }


    if (
        $username !== '' &&
        username_exists($username)
    ) {

        $errors[] =
            'Username already exists.';
    }


    if (empty($errors)) {

        $newUser =
            create_user(
                $name,
                $username,
                $password,
                'rider'
            );

        $stmt = db()->prepare(
            'INSERT INTO riders
            (
                user_id,
                phone,
                vehicle_number,
                status,
                updated_at
            )
            VALUES
            (
                :user_id,
                :phone,
                :vehicle_number,
                :status,
                NOW()
            )'
        );

        $stmt->execute([
            'user_id' =>
                $newUser['id'],

            'phone' =>
                $phone ?: null,

            'vehicle_number' =>
                $vehicle ?: null,

            'status' =>
                'offline'
        ]);

        $message =
            'Rider account created successfully.';
    }
}


/*
 * =========================================================
 * SEARCH RIDERS
 * =========================================================
 */

$where = '';

$params = [];

if ($search !== '') {

    $where =
        'WHERE u.name LIKE :search
         OR u.username LIKE :search';

    $params['search'] =
        '%' . $search . '%';
}


/*
 * =========================================================
 * LOAD RIDERS
 * =========================================================
 */

$stmt = db()->prepare(
    'SELECT
        u.id,
        u.name,
        u.username,
        r.status,
        r.phone,
        r.vehicle_number

     FROM users u

     JOIN riders r
        ON r.user_id = u.id

     ' . $where . '

     ORDER BY u.name'
);

$stmt->execute($params);

$riders =
    $stmt->fetchAll();

?>

<section>

    <h1>Rider Directory</h1>

    <p class="muted">
        Review rider availability and contact details.
    </p>


    <?php if ($message): ?>

        <div class="alert success">
            <?= $message ?>
        </div>

    <?php endif; ?>


    <?php if ($errors): ?>

        <div class="alert error">
            <?= implode(
                '<br>',
                $errors
            ) ?>
        </div>

    <?php endif; ?>


    <!-- =====================================================
         CREATE RIDER
         ===================================================== -->

    <div class="card section-gap panel-grid">

        <div>

            <h2>
                Create Rider Account
            </h2>

            <p class="muted">
                Add a new delivery rider and their mobile details.
            </p>

        </div>


        <form
            method="post"
            class="form-grid"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= $csrf ?>"
            >

            <input
                type="hidden"
                name="create_rider"
                value="1"
            >


            <label for="name">
                Name
            </label>

            <input
                type="text"
                id="name"
                name="name"
                required
            >


            <label for="username">
                Username
            </label>

            <input
                type="text"
                id="username"
                name="username"
                required
            >


            <label for="password">
                Password
            </label>

            <input
                type="password"
                id="password"
                name="password"
                required
            >


            <label for="phone">
                Phone
            </label>

            <input
                type="text"
                id="phone"
                name="phone"
            >


            <label for="vehicle_number">
                Vehicle Number
            </label>

            <input
                type="text"
                id="vehicle_number"
                name="vehicle_number"
            >


            <button type="submit">
                Create Rider
            </button>

        </form>

    </div>


    <!-- =====================================================
         RIDER LIST HEADER
         ===================================================== -->

    <div class="card section-gap layout-row">

        <div>

            <h2>
                Rider List
            </h2>

        </div>


        <form
            method="get"
            class="layout-inline-form"
        >

            <input
                type="text"
                name="search"
                placeholder="Search riders"
                value="<?= htmlspecialchars(
                    $search,
                    ENT_QUOTES
                ) ?>"
            >

            <button type="submit">
                Search
            </button>

        </form>

    </div>


    <!-- =====================================================
         RIDER TABLE
         ===================================================== -->

    <div class="card section-gap">

        <div class="table-responsive">

            <table class="table-list">

                <thead>

                    <tr>

                        <th>
                            Name
                        </th>

                        <th>
                            Username
                        </th>

                        <th>
                            Phone
                        </th>

                        <th>
                            Vehicle
                        </th>

                        <th>
                            Status
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (empty($riders)): ?>

                        <tr>

                            <td colspan="5">
                                No riders found.
                            </td>

                        </tr>

                    <?php endif; ?>


                    <?php foreach ($riders as $rider): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $rider['name'],
                                    ENT_QUOTES
                                ) ?>
                            </td>


                            <td>
                                <?= htmlspecialchars(
                                    $rider['username'] ?? '',
                                    ENT_QUOTES
                                ) ?>
                            </td>


                            <td>
                                <?= htmlspecialchars(
                                    $rider['phone'] ?? '-',
                                    ENT_QUOTES
                                ) ?>
                            </td>


                            <td>
                                <?= htmlspecialchars(
                                    $rider['vehicle_number'] ?? '-',
                                    ENT_QUOTES
                                ) ?>
                            </td>


                            <td>

                                <span
                                    class="badge rider-status-badge"
                                    data-rider-status="<?= (int) $rider['id'] ?>"
                                >
                                    <?= htmlspecialchars(
                                        $rider['status'],
                                        ENT_QUOTES
                                    ) ?>
                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</section>


<!-- =========================================================
     REAL-TIME RIDER STATUS
     ========================================================= -->

<script>

document.addEventListener(
    'DOMContentLoaded',
    () => {

        const statusElements =
            document.querySelectorAll(
                '[data-rider-status]'
            );


        function updateStatusBadge(
            element,
            status
        ) {

            const normalizedStatus =
                status === 'online'
                    ? 'online'
                    : 'offline';


            element.textContent =
                normalizedStatus;


            if (
                normalizedStatus === 'online'
            ) {

                element.style.background =
                    'linear-gradient(135deg, #bbf7d0 0%, #86efac 100%)';

                element.style.color =
                    '#065f46';

                element.style.borderColor =
                    'rgba(16, 185, 129, 0.25)';

            } else {

                element.style.background =
                    'linear-gradient(135deg, #f0f4f9 0%, #e8ecf0 100%)';

                element.style.color =
                    '#0d1117';

                element.style.borderColor =
                    'rgba(59, 130, 246, 0.15)';
            }
        }


        async function refreshRiderStatuses() {

            try {

                const response =
                    await fetch(
                        '../api/ajax.php?action=fetch_rider_statuses',
                        {
                            method: 'GET',

                            cache: 'no-store',

                            headers: {
                                'Accept':
                                    'application/json'
                            }
                        }
                    );


                if (!response.ok) {

                    throw new Error(
                        `Status request failed (${response.status})`
                    );
                }


                const data =
                    await response.json();


                if (
                    !data.success ||
                    !Array.isArray(data.riders)
                ) {
                    return;
                }


                data.riders.forEach(
                    (rider) => {

                        const element =
                            document.querySelector(
                                `[data-rider-status="${Number(rider.id)}"]`
                            );


                        if (element) {

                            updateStatusBadge(
                                element,
                                rider.status
                            );
                        }
                    }
                );


            } catch (error) {

                console.warn(
                    'Unable to refresh rider statuses:',
                    error
                );
            }
        }


        /*
         * Set the initial badge style.
         */

        statusElements.forEach(
            (element) => {

                updateStatusBadge(
                    element,
                    element.textContent.trim()
                );
            }
        );


        /*
         * Refresh immediately.
         */

        refreshRiderStatuses();


        /*
         * Refresh every 3 seconds.
         */

        setInterval(
            refreshRiderStatuses,
            3000
        );

    }
);

</script>


</main>
</body>
</html>