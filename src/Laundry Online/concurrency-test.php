<?php

$baseUrl = $argv[1] ?? 'http://127.0.0.1:8000/api/orders';
$token   = $argv[2] ?? '';
$total   = (int) ($argv[3] ?? 30);
$key     = $argv[4] ?? ('LOADTEST-' . $total . '-' . time());

if (! $token) {
    fwrite(STDERR, "Usage: php concurrency-test.php <url> <token> <jumlah_request> <idempotency_key>\n");
    exit(1);
}

$payload = json_encode([
    'customer_name' => 'Uji Konkurensi ' . $total,
    'whatsapp'      => '081200000099',
    'address'       => 'Jl. Uji Beban',
    'notes'         => 'Simulasi ' . $total . ' request bersamaan',
]);

$mh = curl_multi_init();
$handles = [];
$start = microtime(true);

for ($i = 0; $i < $total; $i++) {
    $ch = curl_init($baseUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'Idempotency-Key: ' . $key,
        ],
    ]);
    curl_multi_add_handle($mh, $ch);
    $handles[] = $ch;
}

$running = null;
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh);
} while ($running > 0);

$elapsed = round((microtime(true) - $start) * 1000, 2);
$statusCounts = [];

foreach ($handles as $ch) {
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $statusCounts[$code] = ($statusCounts[$code] ?? 0) + 1;
    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
}

curl_multi_close($mh);
ksort($statusCounts);

echo "=== Hasil Uji Konkurensi ===\n";
echo "Total Request   : {$total}\n";
echo "Idempotency-Key : {$key}\n";
echo "Waktu Total     : {$elapsed} ms\n";
echo "HTTP Status     : " . json_encode($statusCounts) . "\n";