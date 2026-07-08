<?php
session_start();

//importa funzioni
require_once 'functions.php';

logout();
header("Location: index.php");
exit();
?>