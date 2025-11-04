<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../includes/auth.php';

studentLogout();
redirect('../index.php?success=Logged out successfully');
