<?php
require_once '../config/auth.php';
adminRequirePage('admin');
require_once '../config/db.php';
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include '../includes/menu.php'; ?>
<div class="container-fluid mt-3 px-4">
<h2>Admin</h2>
<p class="text-muted small">Ovde ide dugme za slanje u Comtrade.</p>
</div>
</body>
</html>
