<?php
require_once "config.php";

// isvalo sesijos duomenis
session_unset();
session_destroy();

// grazina i pagrindini puslapi
header("Location: index.php");
exit;
?>