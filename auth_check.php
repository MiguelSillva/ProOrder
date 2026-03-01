<?php
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}
?>