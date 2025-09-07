<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli("localhost", "root", "thenula7622#", "auction_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$data = json_decode(file_get_contents("php://input"), true);

$name = $conn->real_escape_string($data['name']);
$type = $conn->real_escape_string($data['type']);
$model = $conn->real_escape_string($data['model']);
$fuelType = $conn->real_escape_string($data['fuelType']);
$mileage = $conn->real_escape_string($data['mileage']);
$doors = intval($data['doors']);
$engineCapacity = $conn->real_escape_string($data['engineCapacity']);
$manufacturingYear = $conn->real_escape_string($data['manufacturingYear']);

$sql = "INSERT INTO vehicles (name, type, model, fuelType, mileage, doors, engineCapacity, manufacturingYear)
        VALUES ('$name', '$type', '$model', '$fuelType', '$mileage', $doors, '$engineCapacity', '$manufacturingYear')";

if ($conn->query($sql)) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => $conn->error]);
}
$conn->close();
?>