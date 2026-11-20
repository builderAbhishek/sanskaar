<?php
header('Content-Type: text/plain');
echo "PHP_SELF: " . ($_SERVER['PHP_SELF'] ?? '') . "\n";
echo "SCRIPT_NAME: " . ($_SERVER['SCRIPT_NAME'] ?? '') . "\n";
echo "basename(PHP_SELF): " . basename($_SERVER['PHP_SELF'] ?? '') . "\n";
echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? '') . "\n";
