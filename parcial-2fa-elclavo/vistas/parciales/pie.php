  </main>
  <footer class="firma">Javier Vallarino (8-1040-1488) · Ambar Greco (0-000-0000)</footer>
  <div id="avisos" class="avisos" role="status" aria-live="polite"></div>
<?php foreach ($scripts_pagina as $ruta_script): ?>
  <script type="module" src="../public/js/<?= h($ruta_script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
