<?php
    $con = new mysqli("localhost", "root", "", "nhom2");
    if ($con->connect_error) {
        die("Không kết nối được database: " . $con->connect_error);
    }
    $con->set_charset("utf8mb4");
?>