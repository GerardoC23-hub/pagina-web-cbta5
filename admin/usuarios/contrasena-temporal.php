<?php
// Contraseña temporal del panel: 10 caracteres con mayúscula, minúscula, número y símbolo (regla del panel).

function panelTempPassword(): string
{
  $groups = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '!@#$%*?'];
  $all    = implode('', $groups);
  $chars  = [];

  foreach ($groups as $group) {
    $chars[] = $group[random_int(0, strlen($group) - 1)];
  }
  while (count($chars) < 10) {
    $chars[] = $all[random_int(0, strlen($all) - 1)];
  }
  shuffle($chars);

  return implode('', $chars);
}
