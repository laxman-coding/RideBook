<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db.php';
require_once '../includes/helpers.php';

function find_route_distance($conn, $from, $to) {
    $routes = mysqli_query($conn, "SELECT from_city, to_city, distance_km FROM city_distances");
    $graph = [];

    while ($route = mysqli_fetch_assoc($routes)) {
        $start = $route['from_city'];
        $end = $route['to_city'];
        $distance = (float) $route['distance_km'];

        if (!isset($graph[$start])) {
            $graph[$start] = [];
        }
        if (!isset($graph[$end])) {
            $graph[$end] = [];
        }

        $graph[$start][$end] = $distance;
        $graph[$end][$start] = $distance;
    }

    if (!isset($graph[$from]) || !isset($graph[$to])) {
        return null;
    }

    $distances = [];
    $visited = [];
    foreach ($graph as $place => $_) {
        $distances[$place] = INF;
    }
    $distances[$from] = 0;

    while (true) {
        $current = null;
        $current_distance = INF;

        foreach ($distances as $place => $distance) {
            if (!isset($visited[$place]) && $distance < $current_distance) {
                $current = $place;
                $current_distance = $distance;
            }
        }

        if ($current === null || $current === $to) {
            break;
        }

        $visited[$current] = true;

        foreach ($graph[$current] as $neighbor => $edge_distance) {
            $new_distance = $current_distance + $edge_distance;
            if ($new_distance < $distances[$neighbor]) {
                $distances[$neighbor] = $new_distance;
            }
        }
    }

    return is_infinite($distances[$to]) ? null : round($distances[$to], 2);
}

$locations_sql = "
    SELECT city FROM (
        SELECT from_city AS city FROM city_distances
        UNION
        SELECT to_city AS city FROM city_distances
    ) AS all_locations
    ORDER BY city
";
$locations = mysqli_query($conn, $locations_sql);

$pre_pickup = isset($_GET['pickup']) ? $_GET['pickup'] : 'Amritsar';
$pre_drop   = isset($_GET['drop']) ? $_GET['drop'] : '';
$pre_type   = isset($_GET['type']) ? $_GET['type'] : 'car';
$selected_vehicle = isset($_POST['vehicle_type']) ? $_POST['vehicle_type'] : $pre_type;

$fare_result = null;
$distance_km = null;
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['calculate'])) {
    $from    = trim($_POST['from_city']);
    $to      = trim($_POST['to_city']);
    $vehicle = $_POST['vehicle_type'];

    if (empty($from) || empty($to)) {
        $error = "Please select both pickup and drop location.";
    } elseif ($from == $to) {
        $error = "Pickup and drop location cannot be the same.";
    } else {
        $distance_km = find_route_distance($conn, $from, $to);

        if ($distance_km === null) {
            $error = "Distance for this route is unavailable. Please choose another Amritsar route.";
        } else {
            $fare_stmt = mysqli_prepare(
                $conn,
                "SELECT base_fare, per_km_rate FROM fare_settings WHERE vehicle_type = ?"
            );
            mysqli_stmt_bind_param($fare_stmt, "s", $vehicle);
            mysqli_stmt_execute($fare_stmt);
            $fare_data = mysqli_fetch_assoc(mysqli_stmt_get_result($fare_stmt));
            mysqli_stmt_close($fare_stmt);

            if (!$fare_data) {
                $error = "Pricing for this vehicle is unavailable.";
            } else {
                $fare_result = $fare_data['base_fare'] + ($distance_km * $fare_data['per_km_rate']);
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_booking'])) {
    $fare     = $_POST['final_fare'];
    $from     = $_POST['from_city'];
    $to       = $_POST['to_city'];
    $vehicle  = $_POST['vehicle_type'];
    $distance = $_POST['final_distance'];

    header("Location: payment.php?fare=$fare&from=".urlencode($from)."&to=".urlencode($to)."&vehicle=$vehicle&distance=$distance");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Ride - RideBook</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #eef1f5;
            color: #222;
            min-height: 100vh;
        }
        .app-shell {
            width: min(1180px, calc(100% - 32px));
            margin: 0 auto;
            padding: 24px 0 40px;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            background: #fff;
            border: 1px solid #e7e9ee;
            border-radius: 8px;
            padding: 18px 22px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }
        .header-left { display: flex; align-items: center; gap: 14px; }
        .back-btn {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            background: #f6f7f9;
            text-decoration: none;
            color: #333;
            font-size: 24px;
            line-height: 1;
        }
        .header h2 { font-size: 22px; color: #222; }
        .header p { font-size: 13px; color: #6b7280; margin-top: 3px; }
        .booking-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(340px, 0.7fr);
            gap: 22px;
            align-items: start;
            margin-top: 22px;
        }
        .form-panel,
        .fare-card,
        .route-hint {
            background: #fff;
            border: 1px solid #e7e9ee;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }
        .form-panel { padding: 22px; }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
        .form-group { margin-bottom: 18px; }
        .form-group.full { grid-column: 1 / -1; }
        label {
            display: block;
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 7px;
            font-weight: 600;
        }
        select,
        input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dfe3ea;
            border-radius: 8px;
            font-size: 15px;
            background: #fbfcfd;
            outline: none;
        }
        select:focus,
        input:focus {
            border-color: #f5a623;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(245, 166, 35, 0.16);
        }
        .vehicle-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }
        .vehicle-card {
            border: 2px solid #e6e8ed;
            border-radius: 8px;
            padding: 16px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #fff;
            min-height: 112px;
        }
        .vehicle-card:hover { border-color: #f5a623; }
        .vehicle-card.selected { border-color: #f5a623; background: #fff8ee; }
        .vehicle-card .v-emoji { font-size: 30px; }
        .vehicle-card .v-name { font-size: 13px; color: #333; margin-top: 8px; font-weight: 700; }
        .vehicle-card .v-rate { font-size: 12px; color: #c77800; margin-top: 4px; }
        .calc-btn,
        .confirm-btn {
            width: 100%;
            padding: 14px;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
        }
        .calc-btn { background: #f5a623; }
        .calc-btn:hover { background: #e0951f; }
        .confirm-btn { background: #27ae60; margin-top: 16px; }
        .confirm-btn:hover { background: #219a52; }
        .fare-card {
            padding: 22px;
            position: sticky;
            top: 18px;
        }
        .fare-card h3,
        .route-hint h3 {
            color: #222;
            margin-bottom: 16px;
            font-size: 18px;
        }
        .fare-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 12px;
            font-size: 14px;
        }
        .fare-row span:first-child { color: #6b7280; }
        .fare-row span:last-child { color: #222; font-weight: 600; text-align: right; }
        .fare-total {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            border-top: 1px dashed #f5a623;
            padding-top: 14px;
            margin-top: 8px;
        }
        .fare-total span:first-child { font-size: 16px; font-weight: bold; color: #222; }
        .fare-total span:last-child { font-size: 28px; font-weight: bold; color: #f5a623; }
        .route-hint {
            padding: 22px;
            color: #5f6878;
            line-height: 1.55;
        }
        .route-hint ul { margin: 12px 0 0 18px; }
        .route-hint li { margin-bottom: 6px; }
        .error {
            background: #ffe5e5;
            color: #b42318;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        @media (max-width: 820px) {
            .app-shell { width: 100%; padding: 0 0 36px; }
            .header { border-radius: 0; border-left: none; border-right: none; box-shadow: none; }
            .booking-layout { grid-template-columns: 1fr; margin: 14px; }
            .form-grid { grid-template-columns: 1fr; }
            .fare-card { position: static; }
        }
        @media (max-width: 520px) {
            .header { align-items: flex-start; }
            .header h2 { font-size: 18px; }
            .form-panel,
            .fare-card,
            .route-hint { padding: 18px; }
            .vehicle-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<main class="app-shell">
    <div class="header">
        <div class="header-left">
            <a href="dashboard.php" class="back-btn" aria-label="Back to dashboard">&lsaquo;</a>
            <div>
                <h2>Book Your Ride</h2>
                <p>Select pickup, drop, and vehicle for Amritsar routes.</p>
            </div>
        </div>
    </div>

    <div class="booking-layout">
        <section class="form-panel">
            <?php if ($error): ?>
                <div class="error">&#9888; <?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST" id="bookingForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="from_city">Pickup Location</label>
                        <select name="from_city" id="from_city">
                            <option value="">-- Select pickup --</option>
                            <?php
                            mysqli_data_seek($locations, 0);
                            while ($location = mysqli_fetch_assoc($locations)):
                                $current_pickup = isset($_POST['from_city']) ? $_POST['from_city'] : $pre_pickup;
                                $selected = ($location['city'] == $current_pickup) ? 'selected' : '';
                            ?>
                                <option value="<?= h($location['city']) ?>" <?= $selected ?>>
                                    <?= h($location['city']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="to_city">Drop Location</label>
                        <select name="to_city" id="to_city">
                            <option value="">-- Select drop --</option>
                            <?php
                            mysqli_data_seek($locations, 0);
                            while ($location = mysqli_fetch_assoc($locations)):
                                $current_drop = isset($_POST['to_city']) ? $_POST['to_city'] : $pre_drop;
                                $selected = ($location['city'] == $current_drop) ? 'selected' : '';
                            ?>
                                <option value="<?= h($location['city']) ?>" <?= $selected ?>>
                                    <?= h($location['city']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group full">
                        <label>Vehicle Type</label>
                        <div class="vehicle-grid">
                            <div class="vehicle-card <?= $selected_vehicle == 'car' ? 'selected' : '' ?>"
                                 onclick="selectVehicle('car', event)">
                                <div class="v-emoji">&#128663;</div>
                                <div class="v-name">Cab Economy</div>
                                <div class="v-rate">Rs. 50 + Rs. 12/km</div>
                            </div>
                            <div class="vehicle-card <?= $selected_vehicle == 'bike' ? 'selected' : '' ?>"
                                 onclick="selectVehicle('bike', event)">
                                <div class="v-emoji">&#127949;</div>
                                <div class="v-name">Bike Lite</div>
                                <div class="v-rate">Rs. 20 + Rs. 7/km</div>
                            </div>
                            <div class="vehicle-card <?= $selected_vehicle == 'erickshaw' ? 'selected' : '' ?>"
                                 onclick="selectVehicle('erickshaw', event)">
                                <div class="v-emoji">&#128762;</div>
                                <div class="v-name">E Rickshaw</div>
                                <div class="v-rate">Rs. 15 + Rs. 5/km</div>
                            </div>
                        </div>
                        <input type="hidden" name="vehicle_type" id="vehicle_type"
                               value="<?= h($selected_vehicle) ?>">
                    </div>
                </div>

                <button type="submit" name="calculate" class="calc-btn">Calculate Fare</button>
            </form>
        </section>

        <?php if ($fare_result !== null): ?>
        <aside class="fare-card">
            <h3>Fare Details</h3>
            <div class="fare-row">
                <span>Route</span>
                <span><?= h($_POST['from_city']) ?> &rarr; <?= h($_POST['to_city']) ?></span>
            </div>
            <div class="fare-row">
                <span>Distance</span>
                <span><?= h($distance_km) ?> km</span>
            </div>
            <div class="fare-row">
                <span>Vehicle</span>
                <span><?= h(ucfirst($_POST['vehicle_type'])) ?></span>
            </div>
            <div class="fare-total">
                <span>Total Fare</span>
                <span>Rs. <?= number_format($fare_result, 0) ?></span>
            </div>

            <form method="POST">
                <input type="hidden" name="from_city" value="<?= h($_POST['from_city']) ?>">
                <input type="hidden" name="to_city" value="<?= h($_POST['to_city']) ?>">
                <input type="hidden" name="vehicle_type" value="<?= h($_POST['vehicle_type']) ?>">
                <input type="hidden" name="final_fare" value="<?= h($fare_result) ?>">
                <input type="hidden" name="final_distance" value="<?= h($distance_km) ?>">
                <button type="submit" name="confirm_booking" class="confirm-btn">Confirm Booking</button>
            </form>
        </aside>
        <?php else: ?>
        <aside class="route-hint">
            <h3>Available Amritsar Ride Areas</h3>
            <p>New pickup and drop options include Global Group of Institutes and nearby Amritsar areas.</p>
            <ul>
                <li>Global Group of Institutes</li>
                <li>Chheharta and India Gate Amritsar</li>
                <li>Guru Nanak Dev University</li>
                <li>Golden Temple, Railway Station, Bus Stand, Airport</li>
            </ul>
        </aside>
        <?php endif; ?>
    </div>
</main>

<script>
function selectVehicle(type, event) {
    document.querySelectorAll('.vehicle-card').forEach(c => c.classList.remove('selected'));
    event.currentTarget.classList.add('selected');
    document.getElementById('vehicle_type').value = type;
}
</script>
</body>
</html>
