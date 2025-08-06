<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    session_destroy();
    header("Location: login.php");
    exit();
} else {
    // Optional: redirect if accessed directly via GET
    header("Location: dashboard.php");
    exit();
}
