<?php
declare(strict_types=1);
require_once __DIR__ . '/nucleo/arranque.php';

ir_a(Sesiones::accesoActivo() !== null ? 'vistas/panel.php' : 'vistas/login.php');
