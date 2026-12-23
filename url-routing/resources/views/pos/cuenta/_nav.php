<?php /* Expects $activa (0 = inicio, 1-5 = action code). */ ?>
<?= secciones('Secciones de la cuenta', ['Mi cuenta', 'Perfil', 'Órdenes', 'Deseos', 'Direcciones', 'Preferencias'], $activa, secciones_de_cuenta(...)) ?>
