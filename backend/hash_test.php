<?php
#script para crear cuentas manualmente para los tests.
$user = 'PLAYER';
$pass = 'TEST';
echo sha1($user . ':' . $pass);
?>