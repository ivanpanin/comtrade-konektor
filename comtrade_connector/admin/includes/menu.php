<?php
$adminBase = (strpos($_SERVER['SCRIPT_NAME'], '/pages/') !== false) ? '../' : '';
$menuItems = array(
	array('key' => 'templates', 'label' => 'Templates', 'href' => $adminBase . 'pages/templates.php'),
	array('key' => 'admin', 'label' => 'Admin', 'href' => $adminBase . 'pages/admin.php'),
	array('key' => 'logovi', 'label' => 'Logovi', 'href' => $adminBase . 'pages/logovi.php'),
	array('key' => 'izvestaj', 'label' => 'Izveštaj', 'href' => $adminBase . 'pages/izvestaj.php'),
	array('key' => 'slanje', 'label' => 'Slanje', 'href' => $adminBase . 'pages/slanje.php'),
);
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
<div class="container-fluid">
<a class="navbar-brand" href="<?= $adminBase ?>dashboard.php">Admin</a>
<div class="navbar-nav">
<?php foreach ($menuItems as $item): ?>
<?php if (!function_exists('adminCanAccess') || adminCanAccess($item['key'])): ?>
<a class="nav-link" href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endif; ?>
<?php endforeach; ?>
<a class="nav-link" href="<?= $adminBase ?>logout.php">Logout</a>
</div></div></nav>
