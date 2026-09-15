<?php
require_once 'config/auth.php';

$pages = array(
	array(
		'key' => 'templates',
		'title' => 'Templates',
		'href' => 'pages/templates.php',
		'desc' => 'Pregled, kreiranje i brisanje Viber template-a preko Comtrade API (CreateTemplate / lista / DELETE).',
	),
	array(
		'key' => 'logovi',
		'title' => 'Logovi',
		'href' => 'pages/logovi.php',
		'desc' => 'Pretraga SQLite logova slanja po datumu, mobilnom broju, delu teksta, kanalu (Viber/SMS) i statusu.',
	),
	array(
		'key' => 'izvestaj',
		'title' => 'Izveštaj',
		'href' => 'pages/izvestaj.php',
		'desc' => 'Broj upita po PHP endpointu i matrica Viber/SMS × VPN/PUBLIC. Klik na send_*.php prikazuje MessageId i telefone.',
	),
	array(
		'key' => 'slanje',
		'title' => 'Slanje',
		'href' => 'pages/slanje.php',
		'desc' => 'Test slanje Viber ili SMS poruke (VPN ili PUBLIC). Forma gradi JSON i šalje na lokalni /api/send_*.php.',
	),
	array(
		'key' => 'admin',
		'title' => 'Admin',
		'href' => 'pages/admin.php',
		'desc' => 'Admin stranica — tu ide dugme za slanje u Comtrade.',
	),
);
$pages = array_values(array_filter($pages, function ($page) {
	return adminCanAccess($page['key']);
}));
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include 'includes/menu.php'; ?>
<div class="container mt-3">
<h2>Dashboard</h2>
<p class="text-muted mb-4">Pregled admin stranica Comtrade konektora. Izaberi stranicu ispod.</p>

<div class="row g-3">
<?php foreach ($pages as $page): ?>
<div class="col-md-6 col-lg-4">
<div class="card h-100">
<div class="card-body d-flex flex-column">
<h3 class="h5 card-title"><?= htmlspecialchars($page['title']) ?></h3>
<p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($page['desc']) ?></p>
<a href="<?= htmlspecialchars($page['href']) ?>" class="btn btn-primary btn-sm align-self-start">Otvori</a>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
</body>
</html>
