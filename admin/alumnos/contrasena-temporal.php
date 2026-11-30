<?php
// Contraseña temporal de 10 caracteres: lleva mayúscula, minúscula y número (cumple la regla de 8 + mayúscula + número).

function tempPassword(): string
{
  $upper  = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
  $lower  = 'abcdefghijkmnpqrstuvwxyz';
  $digits = '23456789';
  $all    = $upper . $lower . $digits;

  $chars = [$upper[random_int(0, strlen($upper) - 1)], $lower[random_int(0, strlen($lower) - 1)], $digits[random_int(0, strlen($digits) - 1)]];

  while (count($chars) < 10) {
    $chars[] = $all[random_int(0, strlen($all) - 1)];
  }
  shuffle($chars);

  return implode('', $chars);
}
