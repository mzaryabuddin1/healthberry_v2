<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#21aa5b">
  <link rel="icon" type="image/png" href="<?= base_url('assets/icons/favicon.png') ?>">
  <title>Sign-in photo | Healthberry Track</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/brand.css') ?>">
  <link rel="stylesheet" href="<?= asset_v('assets/css/app.css') ?>">
</head>
<body>
<div class="hb-auth">
  <div class="hb-auth-card" style="text-align:center">
    <h1 style="font-size:20px;font-weight:700;margin:0 0 4px">Take your sign-in photo</h1>
    <p class="hb-sub" style="margin:0 0 14px">Hello <?= esc($name) ?>. A photo is required every time you sign in.</p>

    <div class="hb-flash hb-flash-error" id="camError" style="display:none;text-align:left"></div>
    <video id="cam" playsinline muted autoplay style="width:100%;aspect-ratio:3/4;object-fit:cover;border-radius:14px;background:#222;transform:scaleX(-1)"></video>

    <input type="hidden" id="csrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    <button class="hb-btn hb-btn-primary hb-btn-block" id="shot" type="button" style="margin-top:14px" disabled>Capture &amp; sign in</button>
    <a class="hb-btn hb-btn-outline hb-btn-block" href="<?= site_url('logout') ?>" style="margin-top:8px">Cancel</a>
  </div>
</div>
<script>
(function () {
  var video = document.getElementById('cam'), btn = document.getElementById('shot'), box = document.getElementById('camError'), csrf = document.getElementById('csrf');
  var stream = null;
  function fail(msg) { box.textContent = msg; box.style.display = 'block'; }
  function start() {
    if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) {
      return fail('This browser cannot open the camera. Open the app over HTTPS in an up to date browser.');
    }
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 960 } }, audio: false })
      .then(function (s) { stream = s; video.srcObject = s; return video.play(); })
      .then(function () { box.style.display = 'none'; btn.disabled = false; })
      .catch(function () { fail('The camera could not be opened. Allow camera access for this site, then reload the page. You cannot sign in without a photo.'); });
  }
  btn.addEventListener('click', function () {
    if (!video.videoWidth) return;
    btn.disabled = true;
    var s = Math.min(1, 960 / video.videoWidth), c = document.createElement('canvas');
    c.width = Math.round(video.videoWidth * s); c.height = Math.round(video.videoHeight * s);
    c.getContext('2d').drawImage(video, 0, 0, c.width, c.height);
    c.toBlob(function (blob) {
      var fd = new FormData();
      fd.append(csrf.name, csrf.value);
      fd.append('photo', blob, 'signin.jpg');
      fetch('<?= site_url('sign-in-photo') ?>', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf.value } })
        .then(function (r) { return r.text().then(function (t) { return { status: r.status, text: t }; }); })
        .then(function (res) {
          var j = null;
          try { j = JSON.parse(res.text); } catch (e) {}
          if (!j) {
            fail(res.status === 403 ? 'Sign-in check failed. Reload the page and try again.' : 'The photo could not be sent. Reload the page and try again.');
            btn.disabled = false;
            return;
          }
          if (j.redirect) { if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); location.href = j.redirect; return; }
          if (j.csrf) csrf.value = j.csrf;
          fail(j.message || 'The photo could not be saved. Please try again.'); btn.disabled = false;
        })
        .catch(function () { fail('Could not send the photo. Check your connection and try again.'); btn.disabled = false; });
    }, 'image/jpeg', 0.8);
  });
  start();
})();
</script>
</body>
</html>
