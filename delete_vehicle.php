<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli("localhost", "root", "thenula7622#", "auction_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$id = intval($_POST['id']);
$sql = "DELETE FROM vehicles WHERE id = $id";
if ($conn->query($sql)) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => $conn->error]);
}
$conn->close();
?>