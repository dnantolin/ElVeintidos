<?php

$host = "localhost";
$user = "root";
$password = "";
$dbname = "elveintidos";

// Crear conexión
$conn = new mysqli($host, $user, $password, $dbname);

// Comprobar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Forzar UTF-8
$conn->set_charset("utf8mb4");