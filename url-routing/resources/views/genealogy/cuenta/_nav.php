<?php /* Expects $activa (0 = inicio, 1 = colecciones, 2 = aportes, 3 = retiros, 4 = solicitudes, 5 = textos por revisar). */ ?>
<?= secciones('Secciones de la cuenta', ['Mi cuenta', 'Mis colecciones', 'Mis aportes', 'Pedidos de retiro', 'Solicitudes de datos', 'Textos por revisar'], $activa, secciones_de_cuenta(...)) ?>
