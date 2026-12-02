<?php
// Entrada do site: entrega o HTML inicial do app React com as meta tags (SEO, Open Graph e plágio) da rota pedida.
// Todo o resto da interface é React; o PHP do projeto é a API em MVC/Controller.
require __DIR__ . '/MVC/Controller/Base/bootstrap.php';

$enderecoDoSite = rtrim((string)Config::valor('app.url'), '/');
$pastaDoSite = rtrim((string)parse_url($enderecoDoSite, PHP_URL_PATH), '/') . '/';   // "/" ou "/tamagon/"
$caminhoPedido = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$rota = '/' . ltrim(substr($caminhoPedido, strlen($pastaDoSite) - 1), '/');
$rota = $rota === '/' ? '/' : rtrim($rota, '/');

$meta = MetaTags::daRota($rota);
$manifesto = json_decode((string)@file_get_contents(__DIR__ . '/app/.vite/manifest.json'), true);
$entrada = $manifesto['index.html'] ?? null;

$texto = fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');

http_response_code($meta['status']);
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src https://fonts.gstatic.com; img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'self'");
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $texto($meta['titulo']) ?></title>
  <meta name="description" content="<?= $texto($meta['descricao']) ?>">
  <meta name="robots" content="<?= $meta['indexar'] ? 'index, follow' : 'noindex, nofollow' ?>">
  <link rel="canonical" href="<?= $texto($enderecoDoSite . $rota) ?>">

  <!-- Autoria e originalidade -->
  <meta name="author" content="Tamagon">
  <meta name="copyright" content="© <?= date('Y') ?> Tamagon. Código, textos e ilustrações originais.">
  <meta name="plagiarism" content="Conteúdo original. Política de plágio em <?= $texto($enderecoDoSite) ?>/termos#plagio">
  <meta name="original-source" content="<?= $texto($enderecoDoSite) ?>/">

  <!-- Open Graph e redes sociais -->
  <meta property="og:site_name" content="Tamagon">
  <meta property="og:type" content="<?= $texto($meta['tipo']) ?>">
  <meta property="og:title" content="<?= $texto($meta['titulo']) ?>">
  <meta property="og:description" content="<?= $texto($meta['descricao']) ?>">
  <meta property="og:url" content="<?= $texto($enderecoDoSite . $rota) ?>">
  <meta property="og:image" content="<?= $texto($enderecoDoSite . '/' . $meta['imagem']) ?>">
  <meta property="og:locale" content="pt_BR">
  <meta name="twitter:card" content="summary_large_image">

  <meta name="pasta-do-site" content="<?= $texto($pastaDoSite) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= $texto($pastaDoSite) ?>assets/img/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;800&family=Pixelify+Sans:wght@500;600&display=swap" rel="stylesheet">
  <?php foreach ($entrada['css'] ?? [] as $arquivoCss): ?>
  <link rel="stylesheet" href="<?= $texto($pastaDoSite . 'app/' . $arquivoCss) ?>">
  <?php endforeach; ?>
</head>
<body>
  <div id="raiz"></div>
  <?php if ($entrada): ?>
  <script type="module" src="<?= $texto($pastaDoSite . 'app/' . $entrada['file']) ?>"></script>
  <?php else: ?>
  <p>O app ainda não foi compilado. Rode: cd frontend &amp;&amp; npm install &amp;&amp; npm run build</p>
  <?php endif; ?>
</body>
</html>
