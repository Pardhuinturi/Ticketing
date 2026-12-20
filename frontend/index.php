<?php
// TICKETING RIDE TO RIDE
// Nationwide city and district search demo

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$dataUrl = "https://raw.githubusercontent.com/KTBsomen/Indian-state-district-json/main/india-states-districts-latest.json";

$cacheFile = sys_get_temp_dir() . "/ticketing_india_districts.json";
$locations = [];

// Cache the district dataset for 24 hours.
if (
    is_file($cacheFile) &&
    (time() - filemtime($cacheFile)) < 86400
) {
    $json = @file_get_contents($cacheFile);
} else {
    $json = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($dataUrl);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 10
        ]);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status === 200 && $response !== false) {
            $json = $response;
        }
    }
}

if (!empty($json)) {
    $decoded = json_decode($json, true);

    if (is_array($decoded)) {
        $valid = true;

        foreach ($decoded as $item) {
            if (
                !isset($item['state'], $item['districts']) ||
                !is_string($item['state']) ||
                !is_array($item['districts'])
            ) {
                $valid = false;
                break;
            }
        }

        if ($valid && count($decoded) > 0) {
            $locations = $decoded;
            @file_put_contents($cacheFile, $json);
        }
    }
}

// Use old cache if the online service is unavailable.
if (empty($locations) && is_file($cacheFile)) {
    $oldData = json_decode(
        @file_get_contents($cacheFile),
        true
    );

    if (is_array($oldData)) {
        $locations = $oldData;
    }
}

$locationMap = [];

foreach ($locations as $item) {
    if (!isset($item['state'], $item['districts'])) {
        continue;
    }

    $districts = array_values(
        array_filter(
            $item['districts'],
            'is_string'
        )
    );

    sort($districts, SORT_NATURAL | SORT_FLAG_CASE);

    $locationMap[$item['state']] = $districts;
}

ksort($locationMap);

$searched = isset($_GET['search']);

$fields = [
    'from_state',
    'from_district',
    'from_city',
    'to_state',
    'to_district',
    'to_city'
];

$values = [];

foreach ($fields as $field) {
    $values[$field] = trim(
        (string)($_GET[$field] ?? '')
    );
}

$date = $_GET['date'] ?? date('Y-m-d');
$passengers = max(
    1,
    min(6, (int)($_GET['passengers'] ?? 1))
);

$error = '';

if ($searched) {

    foreach (['from', 'to'] as $side) {

        $state = $values[$side . '_state'];
        $district = $values[$side . '_district'];
        $city = $values[$side . '_city'];

        if (
            !isset($locationMap[$state]) ||
            !in_array(
                $district,
                $locationMap[$state],
                true
            ) ||
            $city === ''
        ) {
            $error = "Please enter valid pickup and destination details.";
            break;
        }
    }

    if (!$error && (
        $values['from_state'] === $values['to_state'] &&
        $values['from_district'] === $values['to_district'] &&
        strcasecmp(
            $values['from_city'],
            $values['to_city']
        ) === 0
    )) {
        $error = "Pickup and destination cannot be identical.";
    }

    $timestamp = strtotime($date);

    if (
        !$error &&
        (
            !$timestamp ||
            date('Y-m-d', $timestamp) !== $date ||
            $date < date('Y-m-d')
        )
    ) {
        $error = "Please select a valid future travel date.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Ticketing | Ride to Ride</title>

<style>

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6fc;
    color: #172033;
}

header {
    background: #102a43;
    padding: 22px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.logo {
    color: white;
    font-size: 25px;
    font-weight: bold;
}

.logo span {
    color: #ffcc00;
}

nav {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
}

nav a {
    color: white;
    text-decoration: none;
}

nav a:hover {
    color: #ffcc00;
}

.hero {
    background: linear-gradient(
        120deg,
        #102a43,
        #2563eb
    );
    color: white;
    text-align: center;
    padding: 80px 20px 120px;
}

.hero h1 {
    font-size: clamp(30px, 5vw, 48px);
    margin-bottom: 15px;
}

.hero p {
    font-size: 18px;
    color: #e2e8f0;
}

.container {
    max-width: 1100px;
    margin: -70px auto 55px;
    padding: 0 20px;
    position: relative;
}

.booking-box {
    background: white;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 12px 35px rgba(0,0,0,.12);
}

.booking-box h2 {
    color: #102a43;
    margin-top: 0;
}

.booking-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0,1fr));
    gap: 25px;
}

.location-card {
    padding: 23px;
    background: #f8fbff;
    border: 1px solid #dbeafe;
    border-radius: 12px;
}

.location-card h3 {
    margin-top: 0;
    color: #1d4ed8;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

select,
input {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
    background: white;
}

select:focus,
input:focus {
    outline: 2px solid #2563eb;
    border-color: #2563eb;
}

.travel-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-top: 25px;
}

button {
    background: #ffcc00;
    border: 0;
    border-radius: 8px;
    color: #102a43;
    padding: 16px;
    width: 100%;
