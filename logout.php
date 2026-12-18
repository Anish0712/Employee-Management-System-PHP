<?php

session_start();
include "db_php";
session_destroy();
header("location:login.php");
?>