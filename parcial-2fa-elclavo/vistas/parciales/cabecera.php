<?php
/**
 * Cabecera común. Variables esperadas antes de incluirla:
 *   $titulo_pagina (string), $scripts_pagina (array de rutas bajo public/js), $cuerpo_clase (string, opcional)
 */
$titulo_pagina  = $titulo_pagina ?? 'Acceso seguro';
$scripts_pagina = $scripts_pagina ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title><?= h($titulo_pagina) ?> · <?= h(Configuracion::valor('APP_EMISOR')) ?></title>
  <link rel="stylesheet" href="../public/css/estilo.css">
</head>
<body class="<?= h($cuerpo_clase ?? '') ?>">
  <div class="fondo-malla" aria-hidden="true"></div>
  <main class="escenario">
    <header class="marca">
      <span class="marca-sello" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
      </span>
      <span class="marca-texto"><?= h(Configuracion::valor('APP_EMISOR')) ?> <small>Acceso seguro</small></span>
    </header>
