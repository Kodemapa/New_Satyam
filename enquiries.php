<?php
// Admin page: view enquiries and download as Excel-ready CSV.
require __DIR__ . '/config.php';
session_start();

if (isset($_GET['logout'])) { session_destroy(); header('Location: enquiries.php'); exit; }
$err = '';
if (isset($_POST['password'])) {
    if (hash_equals(ADMIN_PASSWORD, $_POST['password'])) { session_regenerate_id(true); $_SESSION['satyam_admin'] = true; }
    else { $err = 'Wrong password'; sleep(1); }
}
$authed = !empty($_SESSION['satyam_admin']);

// Download
if ($authed && isset($_GET['download'])) {
    if (!is_file(CSV_FILE)) { http_response_code(404); exit('No enquiries yet.'); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="satyam-enquiries-' . date('Y-m-d') . '.csv"');
    readfile(CSV_FILE);
    exit;
}

$rows = [];
if ($authed && is_file(CSV_FILE) && ($fh = fopen(CSV_FILE, 'r'))) {
    while (($r = fgetcsv($fh)) !== false) $rows[] = $r;
    fclose($fh);
    if ($rows) $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
}
$head = $rows ? array_shift($rows) : [];
$rows = array_reverse($rows); // newest first
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Admission Enquiries · Satyam International School</title>
<style>
 body{font-family:system-ui,sans-serif;background:#fbf7ef;color:#1b2236;margin:0}
 .top{background:#0d1b3e;color:#fff;padding:1rem 1.5rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}
 .top a{color:#f4a623;text-decoration:none;font-weight:600}
 .wrap{padding:1.5rem;max-width:1200px;margin:auto}
 .bar{display:flex;gap:1rem;align-items:center;flex-wrap:wrap;margin-bottom:1rem}
 .btn{background:#f4a623;color:#0d1b3e;padding:.7rem 1.2rem;border-radius:999px;font-weight:700;text-decoration:none;border:0;cursor:pointer}
 input{padding:.7rem 1rem;border:1.5px solid #e7e2d6;border-radius:10px;font:inherit;min-width:240px}
 table{width:100%;border-collapse:collapse;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 10px 30px -15px rgba(13,27,62,.3)}
 th,td{padding:.75rem .9rem;text-align:left;border-bottom:1px solid #eee;font-size:.92rem;vertical-align:top}
 th{background:#142a5c;color:#fff;font-weight:600;position:sticky;top:0}
 tr:hover td{background:#fff8ea}
 .scroll{overflow-x:auto}
 .login{max-width:360px;margin:12vh auto;background:#fff;padding:2rem;border-radius:18px;box-shadow:0 20px 50px -20px rgba(13,27,62,.35)}
 .login input{width:100%;box-sizing:border-box;margin:1rem 0}
 .err{color:#ef5b3a;font-weight:600}
 .count{color:#5b6478}
</style></head><body>
<?php if (!$authed): ?>
 <form class="login" method="post">
  <h2 style="margin:0">Admission Enquiries</h2>
  <p class="count">Satyam International School</p>
  <?php if ($err): ?><p class="err"><?= $h($err) ?></p><?php endif; ?>
  <input type="password" name="password" placeholder="Password" autofocus required>
  <button class="btn" style="width:100%">Log in</button>
 </form>
<?php else: ?>
 <div class="top"><b>Admission Enquiries · Satyam International School</b><a href="?logout=1">Log out</a></div>
 <div class="wrap">
  <div class="bar">
   <a class="btn" href="?download=1">⬇ Download Excel (CSV)</a>
   <input id="q" placeholder="Search name, mobile, class…">
   <span class="count"><?= count($rows) ?> enquiries</span>
  </div>
  <?php if (!$rows): ?><p>No enquiries yet.</p><?php else: ?>
  <div class="scroll"><table id="t">
   <thead><tr><?php foreach ($head as $c): if ($c === 'IP') continue; ?><th><?= $h($c) ?></th><?php endforeach; ?></tr></thead>
   <tbody>
   <?php foreach ($rows as $r): ?><tr>
    <?php foreach ($r as $i => $c): if (($head[$i] ?? '') === 'IP') continue; ?>
     <td><?php if (($head[$i] ?? '') === 'Mobile'): ?><a href="tel:+91<?= $h($c) ?>"><?= $h($c) ?></a><?php else: ?><?= $h(ltrim($c, "'")) ?><?php endif; ?></td>
    <?php endforeach; ?>
   </tr><?php endforeach; ?>
   </tbody></table></div>
  <?php endif; ?>
 </div>
 <script>
  document.getElementById('q')?.addEventListener('input', e => {
    const q = e.target.value.toLowerCase();
    document.querySelectorAll('#t tbody tr').forEach(tr => tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none');
  });
 </script>
<?php endif; ?>
</body></html>
