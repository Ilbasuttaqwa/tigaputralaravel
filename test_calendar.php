<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Http\Controllers\CalendarAttendanceController;
use Illuminate\Http\Request;

echo "=== Testing Calendar Controller ===\n";

$controller = new CalendarAttendanceController();
$request = new Request();

try {
    $result = $controller->index($request);
    $data = $result->getData();
    
    echo "View data keys: " . implode(', ', array_keys($data)) . "\n";
    
    if (isset($data['allEmployees'])) {
        echo "AllEmployees count: " . count($data['allEmployees']) . "\n";
        foreach ($data['allEmployees'] as $emp) {
            echo "- " . $emp['nama'] . " (" . $emp['role'] . ")\n";
        }
    } else {
        echo "allEmployees not found in view data!\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
