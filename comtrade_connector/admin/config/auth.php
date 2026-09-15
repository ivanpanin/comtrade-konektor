<?php
session_start();
if (!isset($_SESSION['logged'])) {
	$login = (strpos(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '', '/pages/') !== false)
		? '../index.php'
		: 'index.php';
	header('Location: ' . $login);
	exit;
}

if (!isset($_SESSION['role'])) {
	$_SESSION['role'] = 'admin';
	$_SESSION['pages'] = array();
}

function adminIsAdmin() {
	return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function adminAllowedPages() {
	$pages = array('dashboard');
	if (adminIsAdmin()) {
		return array('dashboard', 'templates', 'admin', 'logovi', 'izvestaj', 'slanje');
	}
	$sessionPages = isset($_SESSION['pages']) && is_array($_SESSION['pages']) ? $_SESSION['pages'] : array();
	return array_values(array_unique(array_merge($pages, $sessionPages)));
}

function adminCanAccess($page) {
	return in_array($page, adminAllowedPages(), true);
}

function adminRequirePage($page) {
	if (adminCanAccess($page)) {
		return;
	}
	$home = (strpos(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '', '/pages/') !== false)
		? '../dashboard.php'
		: 'dashboard.php';
	header('Location: ' . $home);
	exit;
}
