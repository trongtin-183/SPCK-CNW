<?php

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "nhom2"
);

if ($conn->connect_error) {
    die("Kết nối database thất bại.");
}

$conn->set_charset("utf8mb4");
?>