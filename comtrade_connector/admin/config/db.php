<?php
$mysqli = new mysqli("localhost", "comtrade", "xxx123", "comtrade");
if ($mysqli->connect_error) {
	die("DB greska: " . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');
adminDbInit($mysqli);

function adminDb() {
	global $mysqli;
	return $mysqli;
}

function adminDbInit(mysqli $db) {
	$db->query(
		"CREATE TABLE IF NOT EXISTS users (
			id INT UNSIGNED NOT NULL AUTO_INCREMENT,
			email VARCHAR(191) NOT NULL,
			username VARCHAR(64) NOT NULL,
			password_hash VARCHAR(255) NOT NULL,
			role VARCHAR(32) NOT NULL DEFAULT 'user',
			pages VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uq_users_email (email),
			UNIQUE KEY uq_users_username (username)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
	);

	$db->query(
		"CREATE TABLE IF NOT EXISTS templates (
			id INT NOT NULL,
			name VARCHAR(255) NOT NULL DEFAULT '',
			viber_template_id VARCHAR(255) NOT NULL DEFAULT '',
			status VARCHAR(64) NOT NULL DEFAULT '',
			body TEXT,
			created_at VARCHAR(64) NOT NULL DEFAULT '',
			synced_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
	);

	adminEnsureUser('admin@localhost', 'admin', '12345', 'admin', '');
	adminEnsureUser('vdjordjevic@3bank.rs', '12345', '12345', 'user', 'logovi,izvestaj');
}

function adminEnsureUser($email, $username, $password, $role, $pages) {
	$db = adminDb();
	$stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
	$stmt->bind_param('ss', $username, $email);
	$stmt->execute();
	$res = $stmt->get_result();
	$existing = $res ? $res->fetch_assoc() : null;
	$stmt->close();

	if ($existing) {
		$upd = $db->prepare('UPDATE users SET email = ?, username = ?, role = ?, pages = ? WHERE id = ?');
		$id = (int)$existing['id'];
		$upd->bind_param('ssssi', $email, $username, $role, $pages, $id);
		$upd->execute();
		$upd->close();
		return;
	}

	$hash = password_hash($password, PASSWORD_DEFAULT);
	$ins = $db->prepare('INSERT INTO users (email, username, password_hash, role, pages) VALUES (?, ?, ?, ?, ?)');
	$ins->bind_param('sssss', $email, $username, $hash, $role, $pages);
	$ins->execute();
	$ins->close();
}

function adminFindUserByLogin($login) {
	$db = adminDb();
	$stmt = $db->prepare('SELECT id, email, username, password_hash, role, pages FROM users WHERE username = ? OR email = ? LIMIT 1');
	$stmt->bind_param('ss', $login, $login);
	$stmt->execute();
	$res = $stmt->get_result();
	$row = $res ? $res->fetch_assoc() : null;
	$stmt->close();
	return $row;
}

function adminParsePages($pages) {
	$pages = trim((string)$pages);
	if ($pages === '') {
		return array();
	}
	return array_values(array_filter(array_map('trim', explode(',', $pages))));
}

function adminTemplateBodiesByViberId() {
	static $map = null;
	if (is_array($map)) {
		return $map;
	}
	$map = array();
	$db = adminDb();
	$res = $db->query('SELECT viber_template_id, body FROM templates');
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$id = trim((string)$row['viber_template_id']);
			if ($id !== '') {
				$map[$id] = (string)$row['body'];
			}
		}
	}
	return $map;
}

function adminSyncTemplates(array $templates) {
	$db = adminDb();
	$db->begin_transaction();
	try {
		if (!$db->query('DELETE FROM templates')) {
			throw new RuntimeException($db->error);
		}
		$stmt = $db->prepare(
			'INSERT INTO templates (id, name, viber_template_id, status, body, created_at) VALUES (?, ?, ?, ?, ?, ?)'
		);
		if (!$stmt) {
			throw new RuntimeException($db->error);
		}
		foreach ($templates as $t) {
			if (!is_array($t)) {
				continue;
			}
			$id = (int)($t['Id'] ?? 0);
			$name = (string)($t['Name'] ?? '');
			$viberId = (string)($t['ViberTemplateId'] ?? '');
			$status = (string)($t['Status'] ?? '');
			$body = (string)($t['Body'] ?? '');
			$created = (string)($t['CreatedAt'] ?? '');
			$stmt->bind_param('isssss', $id, $name, $viberId, $status, $body, $created);
			if (!$stmt->execute()) {
				throw new RuntimeException($stmt->error);
			}
		}
		$stmt->close();
		$db->commit();
		return null;
	} catch (Throwable $e) {
		$db->rollback();
		return $e->getMessage();
	}
}
