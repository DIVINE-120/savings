<?php
session_start();
session_unset();
session_destroy();
header("Location: /Online_contribution_savings/login.php");
exit();
