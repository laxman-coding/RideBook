<?php
/**
 * Routing and pricing.
 *
 * Every function here reads from the database. Distance and fare are NEVER
 * accepted from the client — booking.php only previews what this file
 * computes, and booking_confirm.php recomputes it before persisting.
 */

/**
 * All city names that exist in the route graph.
 *
 * Used as a whitelist: any city name arriving from the client is only trusted
 * if it appears in this list.
 *
 * @return string[]
 */
function all_locations($conn)
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $cache = [];
    $result = mysqli_query($conn, "
        SELECT city FROM (
            SELECT from_city AS city FROM city_distances
            UNION
            SELECT to_city AS city FROM city_distances
        ) AS all_locations
        ORDER BY city
    ");

    while ($row = mysqli_fetch_assoc($result)) {
        $cache[] = $row['city'];
    }

    return $cache;
}

/**
 * True only if $city is a real node in the route graph.
 */
function is_valid_location($conn, $city)
{
    return in_array($city, all_locations($conn), true);
}

/**
 * Vehicle types that have pricing configured.
 *
 * @return string[]
 */
function all_vehicle_types($conn)
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $cache = [];
    $result = mysqli_query($conn, "SELECT vehicle_type FROM fare_settings ORDER BY vehicle_type");

    while ($row = mysqli_fetch_assoc($result)) {
        $cache[] = $row['vehicle_type'];
    }

    return $cache;
}

/**
 * Shortest road distance between two cities, in km.
 *
 * The city_distances table is a weighted, undirected graph; this runs
 * Dijkstra's algorithm over it, so two cities with no direct edge still
 * resolve through intermediate stops.
 *
 * @return float|null  null when either city is unknown or unreachable
 */
function find_route_distance($conn, $from, $to)
{
    $routes = mysqli_query($conn, "SELECT from_city, to_city, distance_km FROM city_distances");
    $graph  = [];

    while ($route = mysqli_fetch_assoc($routes)) {
        $start    = $route['from_city'];
        $end      = $route['to_city'];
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
    $visited   = [];
    foreach ($graph as $place => $_) {
        $distances[$place] = INF;
    }
    $distances[$from] = 0;

    while (true) {
        $current          = null;
        $current_distance = INF;

        foreach ($distances as $place => $distance) {
            if (!isset($visited[$place]) && $distance < $current_distance) {
                $current          = $place;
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

/**
 * Fare for a given vehicle over a given distance, priced from fare_settings.
 *
 * @return float|null  null when the vehicle type has no pricing row
 */
function calculate_fare($conn, $vehicle_type, $distance_km)
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT base_fare, per_km_rate FROM fare_settings WHERE vehicle_type = ?"
    );
    mysqli_stmt_bind_param($stmt, "s", $vehicle_type);
    mysqli_stmt_execute($stmt);
    $fare_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$fare_data) {
        return null;
    }

    return round(
        (float) $fare_data['base_fare'] + ((float) $distance_km * (float) $fare_data['per_km_rate']),
        2
    );
}

/**
 * Resolve a trip end to end, from city names alone.
 *
 * This is the single source of truth for what a ride costs. It validates both
 * cities and the vehicle against the database, then returns the authoritative
 * distance and fare.
 *
 * @return array{ok:bool, error?:string, distance_km?:float, fare?:float}
 */
function quote_trip($conn, $from, $to, $vehicle_type)
{
    if (!is_valid_location($conn, $from) || !is_valid_location($conn, $to)) {
        return ['ok' => false, 'error' => 'Unknown pickup or drop location.'];
    }

    if ($from === $to) {
        return ['ok' => false, 'error' => 'Pickup and drop location cannot be the same.'];
    }

    if (!in_array($vehicle_type, all_vehicle_types($conn), true)) {
        return ['ok' => false, 'error' => 'Unknown vehicle type.'];
    }

    $distance_km = find_route_distance($conn, $from, $to);
    if ($distance_km === null) {
        return ['ok' => false, 'error' => 'Distance for this route is unavailable.'];
    }

    $fare = calculate_fare($conn, $vehicle_type, $distance_km);
    if ($fare === null) {
        return ['ok' => false, 'error' => 'Pricing for this vehicle is unavailable.'];
    }

    return ['ok' => true, 'distance_km' => $distance_km, 'fare' => $fare];
}
