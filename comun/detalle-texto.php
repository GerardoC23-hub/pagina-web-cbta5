<?php
// Muestra el texto largo de una actividad, club o servicio guardado en la base.
// Formato: bloques separados por una línea vacía; si la primera línea termina en ":" es el título del bloque,
// y las líneas que empiezan con "- " son una lista.

function showDetailText($text)
{
    $blocks = preg_split('/\R{2,}/', trim((string) $text));

    foreach ($blocks as $block) {
        $lines = preg_split('/\R/', trim($block));

        if (substr($lines[0], -1) === ':') {
            echo '<h2 class="h5 fw-bold mt-4 mb-2">' . h(rtrim(array_shift($lines), ':')) . '</h2>' . "\n";
        }

        $items = [];
        foreach ($lines as $line) {
            if (substr($line, 0, 2) === '- ') {
                $items[] = substr($line, 2);
            } elseif ($line !== '') {
                if ($items) {
                    echo '<ul>' . implode('', array_map(function ($i) { return '<li>' . h($i) . '</li>'; }, $items)) . '</ul>' . "\n";
                    $items = [];
                }
                echo '<p>' . h($line) . '</p>' . "\n";
            }
        }
        if ($items) {
            echo '<ul>' . implode('', array_map(function ($i) { return '<li>' . h($i) . '</li>'; }, $items)) . '</ul>' . "\n";
        }
    }
}
