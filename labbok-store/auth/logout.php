<?php
require __DIR__ . '/../app.php';
logout_user();
flash('You have been signed out.');
redirect('/auth/login.php');
