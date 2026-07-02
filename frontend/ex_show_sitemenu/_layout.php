<?php
  $side_path = __DIR__ . '/../ex_sitemenu/_side_menu.php';
  $side_html = '';
  if (is_file($side_path)) {
    ob_start();
    include $side_path;
    $side_html = ob_get_clean();
  }
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($title ?? 'Side Menu Example', ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial;}
    .layout{display:grid;grid-template-columns:220px 1fr;min-height:100vh;}
    .side-menu{background:#111827;color:#fff;padding:16px;display:flex;flex-direction:column;gap:10px;}
    .side-menu a{color:#fff;text-decoration:none;opacity:0.9;}
    .content{padding:24px;}
    .card{max-width:900px;padding:20px;border:1px solid #e2e8f0;border-radius:10px;}
  </style>
</head>
<body>
  <div class="layout">
    <?= $side_html ?>
    <div class="content">
      <div class="card">
        <?= $content ?? '' ?>
      </div>
    </div>
  </div>
</body>
</html>
