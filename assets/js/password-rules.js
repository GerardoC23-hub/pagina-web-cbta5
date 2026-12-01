// Marca las reglas de la contraseña mientras se escribe.
(function () {
  var input = document.getElementById('new-password');
  var rules = document.querySelectorAll('#password-rules [data-rule]');
  var tests = { length: /.{8,}/, upper: /[A-Z]/, number: /\d/, symbol: /[^A-Za-z0-9]/ };

  if (!input) {
    return;
  }

  input.addEventListener('input', function () {
    rules.forEach(function (rule) {
      rule.classList.toggle('is-met', tests[rule.dataset.rule].test(input.value));
    });
  });
})();
