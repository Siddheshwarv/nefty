<?php
require 'config.php';

$instrument = 'NSE_FO|50971';
$interval = 'day';  // Note: Upstox might expect 'day' rather than '1day' depending on API version
$toDate = date('Y-m-d');
$fromDate = date('Y-m-d', strtotime('-6 months'));


$url = "https://api.upstox.com/v2/historical-candle/{$instrument}/{$interval}/{$toDate}/{$fromDate}";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
  'Accept: application/json',
  'Authorization: Bearer ' . UPSTOX_ACCESS_TOKEN
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$data = json_decode($response, true);

if ($httpCode !== 200) {
  die("Error {$httpCode}: " . ($data['errors'][0]['message'] ?? 'Unknown'));
}

$candles = $data['data']['candles'] ?? [];
// …render table...

$error = ($httpCode !== 200) ? "API Error: $httpCode. Message: " . ($data['message'] ?? 'Unknown') : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upstox Trade History</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 20px; }
        h2 { text-align: center; margin-bottom: 20px; }
        .error { color: red; text-align: center; }
        table {
            width: 100%; border-collapse: collapse;
            background: #fff; box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        th, td {
            border: 1px solid #ccc; padding: 10px;
            text-align: center;
        }
        th { background: #333; color: #fff; }
    </style>
</head>
<body>

<h2>Upstox Historical Candle Data </h2>

<?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php elseif (empty($candles)): ?>
    <p class="error">No historical data available.</p>
<?php else: ?>
    <table>
    <tr>
        <th>Buy Time</th>
        <th>Buy Price</th>
        <th>Sold Time</th>
        <th>Sold Price</th>
        <th>Contract Price</th>
        <th>Result</th>
    </tr>
    <?php
    $winCount = 0;
    $lossCount = 0;
    $totalTrades = 0;

    for ($i = 0; $i < count($candles) - 1; $i++) {
        $buyCandle = $candles[$i];
        $sellCandle = $candles[$i + 1];

        $buyTime = $buyCandle[0];
        $buyPrice = $buyCandle[4]; // close
        $contractPrice = $buyPrice;

        $soldTime = $sellCandle[0];
        $soldPrice = $sellCandle[4]; // close

        $tp1 = $buyPrice * 1.20;
        $sl = $buyPrice - 30;

        if ($soldPrice >= $tp1) {
            $result = 'Win';
            $winCount++;
        } elseif ($soldPrice <= $sl) {
            $result = 'Loss';
            $lossCount++;
        } else {
            $result = 'Hold';
        }

        echo "<tr>
            <td>" . htmlspecialchars($buyTime) . "</td>
            <td>" . number_format($buyPrice, 2) . "</td>
            <td>" . htmlspecialchars($soldTime) . "</td>
            <td>" . number_format($soldPrice, 2) . "</td>
            <td>" . number_format($contractPrice, 2) . "</td>
            <td><strong>{$result}</strong></td>
        </tr>";

        $totalTrades++;
    }
    ?>
    <tr style="background-color:#eef7ff;">
        <td colspan="6">
            <strong>Total Trades: <?= $totalTrades ?> | Wins: <?= $winCount ?> | Losses: <?= $lossCount ?> | Win Rate: <?= round(($winCount / max(1, $totalTrades)) * 100, 2) ?>%</strong>
        </td>
    </tr>
</table>

<?php endif; ?>

</body>
</html>
