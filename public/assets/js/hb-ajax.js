/* Smooth forms: every POST form is submitted with fetch() and answered with a SweetAlert2 message.
   Opt out with data-noajax. Ask for confirmation with data-confirm="Are you sure?". */
(function () {
  if (typeof Swal === 'undefined') return;

  var Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2600, timerProgressBar: true });
  var Modal = Swal.mixin({ confirmButtonColor: '#21aa5b', cancelButtonColor: '#6b7280' });

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }

  function setCsrf(c) {
    if (!c) return;
    document.querySelectorAll('input[name="' + c.name + '"]').forEach(function (i) { i.value = c.hash; });
  }

  function go(url) {
    if (!url) return location.reload();
    var a = document.createElement('a'); a.href = url;
    if (a.pathname + a.search === location.pathname + location.search) return location.reload();
    location.href = url;
  }

  function busy(btn, on) {
    if (!btn) return;
    if (on) { btn.disabled = true; btn.dataset.html = btn.innerHTML; btn.innerHTML = '<span class="hb-spin"></span> Please wait'; }
    else { btn.disabled = false; if (btn.dataset.html) btn.innerHTML = btn.dataset.html; }
  }

  function submit(form, submitter) {
    var btn = submitter || form.querySelector('[type=submit]');
    var fd = new FormData(form);
    if (submitter && submitter.name) fd.append(submitter.name, submitter.value);
    busy(btn, true);

    fetch(form.action, {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (res) {
      var ct = res.headers.get('content-type') || '';
      if (ct.indexOf('json') === -1) throw new Error('http-' + res.status);
      return res.json();
    }).then(function (j) {
      setCsrf(j.csrf);
      if (j.ok) {
        Toast.fire({ icon: 'success', title: j.message || 'Saved' });
        setTimeout(function () { go(j.redirect); }, 900);
        return;
      }
      busy(btn, false);
      var list = (j.errors || []).map(function (m) { return '<li>' + esc(m) + '</li>'; }).join('');
      Modal.fire({
        icon: 'error', title: 'Please check',
        html: '<ul style="text-align:left;margin:0;padding-left:18px">' + (list || '<li>Something went wrong.</li>') + '</ul>'
      }).then(function () {
        if (j.redirect && j.redirect.indexOf('/login') !== -1) location.href = j.redirect;
        else if (j.reload) location.reload();
      });
    }).catch(function () {
      busy(btn, false);
      Modal.fire({
        icon: 'error',
        title: navigator.onLine ? 'Could not save' : 'You are offline',
        text: navigator.onLine ? 'Your session may have expired. Reload the page and try again.' : 'Reconnect to the internet and try again.',
        confirmButtonText: navigator.onLine ? 'Reload page' : 'OK'
      }).then(function () { if (navigator.onLine) location.reload(); });
    });
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || (form.method || '').toLowerCase() !== 'post' || form.hasAttribute('data-noajax')) return;
    e.preventDefault();

    if (!form.checkValidity()) { form.classList.add('hb-touched'); form.reportValidity(); return; }

    var submitter = e.submitter;
    var text = form.getAttribute('data-confirm') || (submitter && submitter.getAttribute('data-confirm'));
    if (text) {
      Modal.fire({ icon: 'question', title: text, showCancelButton: true, confirmButtonText: 'Yes, continue' })
        .then(function (r) { if (r.isConfirmed) submit(form, submitter); });
    } else {
      submit(form, submitter);
    }
  });

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-logout]');
    if (!a) return;
    e.preventDefault();
    Modal.fire({ icon: 'question', title: 'Sign out?', showCancelButton: true, confirmButtonText: 'Yes, sign out' })
      .then(function (r) {
        if (!r.isConfirmed) return;
        if (window.HBF && HBF.logoutGuard) HBF.logoutGuard().then(function (go) { if (go) location.href = a.href; });
        else location.href = a.href;
      });
  });

  window.HB = { toast: function (icon, title) { Toast.fire({ icon: icon, title: title }); } };
})();
