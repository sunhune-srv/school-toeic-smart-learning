<?php
  $top_path = __DIR__ . '/../ex_topmenu/_top_menu.php';
  $top_html = '';
  if (is_file($top_path)) {
    ob_start();
    include $top_path;
    $top_html = ob_get_clean();
  }
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($title ?? 'Top Menu Example', ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial;}
    .top-menu{display:flex;justify-content:space-between;align-items:center;padding:12px 20px;background:#0f172a;color:#fff;}
    .top-menu .links a{color:#fff;margin-left:14px;text-decoration:none;}
    .wrap{padding:24px;}
    .card{max-width:900px;margin:0 auto;padding:20px;border:1px solid #e2e8f0;border-radius:10px;}
  </style>
</head>
<body>
  <?= $top_html ?>
  <div class="wrap">
    <div class="card">
      <?= $content ?? '' ?>
    </div>
  </div>
</body>
</html>
