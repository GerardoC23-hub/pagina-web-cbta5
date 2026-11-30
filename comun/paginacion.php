<?php
// Paginación para las listas del panel (se corta la lista ya leída en trozos de $perPage filas).

// Devuelve [filas de la página actual, página actual, total de páginas]
function paginateRows(array $rows, int $perPage = 6): array
{
  $totalPages = max(1, (int) ceil(count($rows) / $perPage));
  $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

  return [array_slice($rows, ($page - 1) * $perPage, $perPage), $page, $totalPages];
}

// Enlace a otra página conservando los filtros que ya están en la dirección (buscar, estado, pestaña...)
function pageLink(int $number, string $param = 'page'): string
{
  $params         = $_GET;
  $params[$param] = $number;

  return '?' . http_build_query($params);
}

// Dibuja los botones Anterior / 1 2 3 / Siguiente, con el mismo diseño en todo el sitio y el panel
// (no dibuja nada si solo hay una página). $param es el nombre de la página en la dirección
function showPager(int $page, int $totalPages, string $param = 'page'): void
{
  if ($totalPages <= 1) {
    return;
  }
  ?>
      <nav class="mt-4" aria-label="Páginas">
        <ul class="pagination justify-content-center">
          <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
            <a class="page-link text-success" href="<?= htmlspecialchars(pageLink($page - 1, $param), ENT_QUOTES, 'UTF-8') ?>">Anterior</a>
          </li>
<?php for ($number = 1; $number <= $totalPages; $number++): ?>
          <li class="page-item<?= $number === $page ? ' active' : '' ?>">
            <a class="page-link<?= $number === $page ? ' bg-success border-success text-white' : ' text-success' ?>" href="<?= htmlspecialchars(pageLink($number, $param), ENT_QUOTES, 'UTF-8') ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a>
          </li>
<?php endfor; ?>
          <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
            <a class="page-link text-success" href="<?= htmlspecialchars(pageLink($page + 1, $param), ENT_QUOTES, 'UTF-8') ?>">Siguiente</a>
          </li>
        </ul>
      </nav>
<?php
}
