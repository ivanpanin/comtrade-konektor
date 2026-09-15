<?php
session_start();
require_once 'config/db.php';
if (isset($_SESSION['logged'])) {
	header("Location: dashboard.php");
	exit;
}
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$login = trim(isset($_POST['username']) ? $_POST['username'] : '');
	$password = isset($_POST['password']) ? $_POST['password'] : '';
	$user = ($login !== '') ? adminFindUserByLogin($login) : null;
	if ($user && password_verify($password, $user['password_hash'])) {
		$_SESSION['logged'] = true;
		$_SESSION['user_id'] = (int)$user['id'];
		$_SESSION['username'] = $user['username'];
		$_SESSION['email'] = $user['email'];
		$_SESSION['role'] = $user['role'];
		$_SESSION['pages'] = adminParsePages($user['pages']);
		header("Location: dashboard.php");
		exit;
	}
	$error = "Pogresno korisnicko ime ili lozinka.";
}
?>
<!doctype html><html><head>
<meta charset="utf-8"><title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="container mt-5">
<div class="row justify-content-center"><div class="col-md-4">
<h3>Admin Login</h3>
<?php if($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
<form method="post">
<input class="form-control mb-2" name="username" placeholder="Username ili email" autofocus>
<input class="form-control mb-2" type="password" name="password" placeholder="Password">
<button class="btn btn-primary w-100">Login</button>
</form></div></div></body></html>
