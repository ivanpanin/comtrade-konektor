<?php
require_once '../config/auth.php';
adminRequirePage('templates');
require_once '../config/comtrade.php';
require_once '../config/db.php';

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $response = comtradeDeleteTemplate($id);
            if (!empty($response['Success'])) {
                $flash = ['type' => 'success', 'message' => 'Template ID ' . $id . ' je obrisan.'];
            } else {
                $flash = ['type' => 'danger', 'message' => $response['ErrorMessage'] ?? 'Brisanje nije uspelo.'];
            }
        } else {
            $flash = ['type' => 'danger', 'message' => 'Neispravan ID template-a.'];
        }
    }

    if ($action === 'create') {
        $payloadJson = trim($_POST['payload'] ?? '');
        if ($payloadJson === '') {
            $flash = ['type' => 'danger', 'message' => 'JSON payload je prazan.'];
        } else {
            $payload = json_decode($payloadJson, true);
            if (!is_array($payload)) {
                $flash = ['type' => 'danger', 'message' => 'JSON payload nije validan.'];
            } else {
                $response = comtradeCreateTemplate($payload);
                if (!empty($response['Success'])) {
                    $flash = ['type' => 'success', 'message' => 'Template je uspesno kreiran.'];
                } else {
                    $flash = ['type' => 'danger', 'message' => $response['ErrorMessage'] ?? 'Kreiranje nije uspelo.'];
                }
            }
        }
    }
}

$templatesResult = comtradeGetTemplates();
$templates = $templatesResult['templates'];
$templatesError = $templatesResult['error'];
$templatesSyncError = null;
if ($templatesError === null) {
	$templatesSyncError = adminSyncTemplates($templates);
}

$createPayloadExample = json_encode([
    'Body' => "Poštovani,\n\nTekst template-a sa {{hv1}} placeholder-ima.\n\nS poštovanjem",
    'Category' => 'Transactional',
    'Display' => 'Opportunity banka',
    'Language' => 'sr',
    'Name' => 'Naziv template-a',
    'Tag' => '',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Templates</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.col-id { width: 4rem; white-space: nowrap; }
.col-name { width: 12rem; word-break: break-word; }
.col-viber-id { width: 19rem; white-space: nowrap; font-size: 0.8rem; }
.col-status { width: 6.5rem; white-space: nowrap; }
.col-created { width: 9rem; white-space: nowrap; }
.col-actions { width: 5.5rem; white-space: nowrap; }
.col-body pre { margin: 0; white-space: pre-wrap; word-break: break-word; font-size: 0.8125rem; }
</style>
</head>
<body>
<?php include '../includes/menu.php'; ?>
<div class="container mt-3">
<h2>Viber template-i</h2>
<p class="text-muted small mb-3">Pregled, kreiranje i brisanje template-a preko Comtrade API. Lista se upisuje u MySQL tabelu <code>templates</code> pri svakom ulasku.</p>

<?php if ($flash): ?>
<div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
<?= htmlspecialchars($flash['message']) ?>
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>
<?php if ($templatesSyncError): ?>
<div class="alert alert-warning">Lista je učitana sa API-ja, ali upis u MySQL nije uspeo: <?= htmlspecialchars($templatesSyncError) ?></div>
<?php elseif ($templatesError === null): ?>
<p class="small text-muted">MySQL <code>templates</code> ažuriran: <?= count($templates) ?> redova.</p>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
<h3 class="h4 mb-0">Lista</h3>
<button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createTemplateModal">CREATE</button>
</div>

<?php if ($templatesError): ?>
<div class="alert alert-danger"><?= htmlspecialchars($templatesError) ?></div>
<?php elseif (count($templates) === 0): ?>
<div class="alert alert-info">Nema template-a za prikaz.</div>
<?php else: ?>
<div class="table-responsive">
<table class="table table-striped table-bordered align-middle">
<thead class="table-dark">
<tr>
<th class="col-id">ID</th>
<th class="col-name">Name</th>
<th class="col-viber-id">ViberTemplateId</th>
<th class="col-status">Status</th>
<th>Body</th>
<th class="col-created">Created</th>
<th class="col-actions"></th>
</tr>
</thead>
<tbody>
<?php foreach ($templates as $template): ?>
<tr>
<td class="col-id"><?= (int)($template['Id'] ?? 0) ?></td>
<td class="col-name"><?= htmlspecialchars($template['Name'] ?? '') ?></td>
<td class="col-viber-id"><code><?= htmlspecialchars($template['ViberTemplateId'] ?? '') ?></code></td>
<td class="col-status"><?= htmlspecialchars($template['Status'] ?? '') ?></td>
<td class="col-body"><pre><?= htmlspecialchars((string)($template['Body'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre></td>
<td class="col-created"><?= htmlspecialchars(comtradeFormatDate($template['CreatedAt'] ?? null)) ?></td>
<td class="col-actions">
<form method="post" class="d-inline" onsubmit="return confirm('Obrisati template ID <?= (int)($template['Id'] ?? 0) ?>?');">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="id" value="<?= (int)($template['Id'] ?? 0) ?>">
<button type="submit" class="btn btn-sm btn-danger">DELETE</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>

<div class="modal fade" id="createTemplateModal" tabindex="-1" aria-labelledby="createTemplateModalLabel" aria-hidden="true">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<form method="post">
<input type="hidden" name="action" value="create">
<div class="modal-header">
<h5 class="modal-title" id="createTemplateModalLabel">Kreiraj template</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
<p class="text-muted small">UserCredentials se automatski dodaju na serveru. U polje ispod unesite ostatak JSON payload-a za <code>CreateTemplate</code> endpoint.</p>
<p class="text-muted small">Novi red u <code>Body</code> se pravi sa <code>\n</code> u JSON stringu (npr. <code>"Poštovani,\n\nTekst"</code>). API vraća iste prelome kao prave LF karaktere, ne kao <code>~</code>.</p>
<p class="text-muted small">Novi red u <code>Body</code> se pravi sa <code>\n</code> u JSON stringu (npr. <code>"Poštovani,\n\nTekst"</code>). API vraća iste prelome kao prave LF karaktere, ne kao <code>~</code>.</p>
<textarea class="form-control font-monospace" name="payload" rows="14" spellcheck="false"><?= htmlspecialchars($createPayloadExample) ?></textarea>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
<button type="submit" class="btn btn-success">CREATE</button>
</div>
</form>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
