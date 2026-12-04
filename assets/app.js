document.querySelectorAll('form[data-confirm]').forEach(function (form) {
  form.addEventListener('submit', function (ev) {
    if (!confirm(form.dataset.confirm)) ev.preventDefault();
  });
});

document.querySelectorAll('form[data-once]').forEach(function (form) {
  form.addEventListener('submit', function (ev) {
    if (ev.defaultPrevented) return;
    form.querySelectorAll('button[type=submit]').forEach(function (b) {
      b.disabled = true;
      b.textContent = 'Memproses…';
    });
  });
});

(function () {
  var form = document.getElementById('seat-form');
  if (!form) return;

  var max = parseInt(form.dataset.max, 10);
  var price = parseFloat(form.dataset.price);
  var boxes = form.querySelectorAll('input[name="kursi[]"]');
  var seatsOut = document.getElementById('sel-seats');
  var countOut = document.getElementById('sel-count');
  var totalOut = document.getElementById('sel-total');
  var hint = document.getElementById('sel-hint');
  var submit = document.getElementById('seat-submit');

  function rupiah(n) {
    return 'Rp' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function update() {
    var chosen = Array.prototype.filter.call(boxes, function (b) { return b.checked; })
      .map(function (b) { return b.value; });

    seatsOut.textContent = chosen.length ? chosen.join(', ') : '–';
    countOut.textContent = chosen.length;
    totalOut.textContent = rupiah(chosen.length * price);
    submit.disabled = chosen.length === 0;

    var full = chosen.length >= max;
    boxes.forEach(function (b) {
      if (b.dataset.taken === '1') return;
      b.disabled = full && !b.checked;
    });
    hint.textContent = full
      ? 'Maksimal ' + max + ' kursi per pemesanan.'
      : 'Klik kursi untuk memilih atau membatalkan.';
  }

  boxes.forEach(function (b) { b.addEventListener('change', update); });
  update();
})();
