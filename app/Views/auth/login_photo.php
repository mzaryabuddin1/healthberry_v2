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

    <?php $photoError = session()->getFlashdata('error'); ?>
    <?php if ($photoError): ?>
      <div class="hb-flash hb-flash-error" style="text-align:left"><?= esc($photoError) ?></div>
    <?php endif; ?>
    <div class="hb-flash hb-flash-error" id="camError" style="display:none;text-align:left"></div>
    <video id="cam" playsinline muted autoplay style="width:100%;aspect-ratio:3/4;object-fit:cover;border-radius:14px;background:#222;transform:scaleX(-1)"></video>

    <form method="post" action="<?= site_url('sign-in-photo') ?>" id="photoForm" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="file" name="photo" id="photoFile" accept="image/jpeg" hidden>
      <input type="hidden" name="photo_data" id="photoData">
      <button class="hb-btn hb-btn-primary hb-btn-block" id="shot" type="button" style="margin-top:14px" disabled>Capture &amp; sign in</button>
    </form>
    <a class="hb-btn hb-btn-outline hb-btn-block" href="<?= site_url('logout') ?>" style="margin-top:8px">Cancel</a>
  </div>
</div>
<script>
(function () {
  var video = document.getElementById('cam'), btn = document.getElementById('shot'), box = document.getElementById('camError');
  var form = document.getElementById('photoForm'), photoData = document.getElementById('photoData'), photoFile = document.getElementById('photoFile');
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
      if (!blob) { fail('The photo could not be captured. Please try again.'); btn.disabled = false; return; }
      var attached = false;
      try {
        var transfer = new DataTransfer();
        transfer.items.add(new File([blob], 'signin.jpg', { type: 'image/jpeg' }));
        photoFile.files = transfer.files;
        attached = photoFile.files && photoFile.files.length === 1;
      } catch (e) { attached = false; }
      if (attached) {
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        form.submit();
        return;
      }
      var reader = new FileReader();
      reader.onload = function () {
        photoData.value = reader.result;
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        form.submit();
      };
      reader.onerror = function () { fail('The photo could not be captured. Please try again.'); btn.disabled = false; };
      reader.readAsDataURL(blob);
    }, 'image/jpeg', 0.8);
  });
  start();
})();
</script>
</body>
</html>
