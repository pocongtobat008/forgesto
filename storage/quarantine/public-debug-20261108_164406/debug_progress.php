<?php
// Debug endpoint untuk cek struktur DOM Progress
header("Content-Type: text/html; charset=UTF-8");
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Debug Progress Filter</title></head>
<body>
<h2>Debug Progress Filter</h2>
<pre><?php
echo "=== CEK FILE VIEW ===\n";
$viewFile = "/www/wwwroot/sto.izal.my.id/app/Views/progress/index.php";
echo "File exists: " . (file_exists($viewFile) ? "YES" : "NO") . "\n";
echo "Last modified: " . date("Y-m-d H:i:s", filemtime($viewFile)) . "\n\n";

echo "=== CEK JAVASCRIPT CODE ===\n";
$content = file_get_contents($viewFile);

// Cari applyFilter function
if (preg_match("/function applyFilter\(\)/", $content)) {
    echo "✓ Function applyFilter() found\n";
} else {
    echo "✗ Function applyFilter() NOT FOUND\n";
}

// Cari event listener
if (preg_match("/addEventListener.*click/", $content)) {
    echo "✓ addEventListener found\n";
} else {
    echo "✗ addEventListener NOT FOUND\n";
}

// Cari chips.forEach
if (preg_match("/chips\.forEach/", $content)) {
    echo "✓ chips.forEach found\n";
} else {
    echo "✗ chips.forEach NOT FOUND\n";
}

// Cari state = chip.getAttribute
if (preg_match("/state\s*=\s*chip\.getAttribute/", $content)) {
    echo "✓ state assignment found\n";
} else {
    echo "✗ state assignment NOT FOUND\n";
}

echo "\n=== EXTRACT JAVASCRIPT (last 100 lines) ===\n";
$lines = explode("\n", $content);
$jsStart = false;
$jsLines = [];
foreach ($lines as $i => $line) {
    if (strpos($line, "<script>") !== false || strpos($line, "applyFilter") !== false) {
        $jsStart = $i;
        break;
    }
}

if ($jsStart !== false) {
    $extract = array_slice($lines, max(0, $jsStart - 5), 100);
    echo implode("\n", $extract);
} else {
    echo "JavaScript section not found!\n";
}

?>
</pre>
</body>
</html>
