<?php
$filePath = __DIR__ . '/storage/certificates';
echo "Checking directory: " . $filePath . "<br>";

if (is_dir($filePath)) {
    echo "✅ Storage link is working! Directory exists.<br>";
    $files = scandir($filePath);
    echo "Files found:<br>";
    echo "<ul>";
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $url = "/storage/certificates/" . $file;
            echo "<li><a href='$url' target='_blank'>$file</a></li>";
        }
    }
    echo "</ul>";
} else {
    echo "❌ Storage link is BROKEN! Directory does not exist in public folder.<br>";
    echo "Please run: <b>php artisan storage:link</b> in your terminal.";
}
