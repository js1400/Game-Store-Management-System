<?php
require_once __DIR__ . '/includes/functions.php';
logout_user();
session_start();
flash('info', 'You have been signed out.');
redirect('index.php');
