// Muestra el aviso de sesión iniciada y lo cierra solo a los 5 segundos.
document.querySelectorAll('.toast').forEach(function (toast) {
  new bootstrap.Toast(toast, { delay: 5000 }).show();
});
