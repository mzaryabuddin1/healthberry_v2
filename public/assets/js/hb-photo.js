/* Profile photo inputs (input[data-photo]): shrink the picture on the device before upload, so large phone photos
   stay within the server's limits. With data-autosubmit the form is sent as soon as a photo is picked. */
(function () {
  'use strict';

  function shrink(file) {
    return new Promise(function (res) {
      var img = new Image(), url = URL.createObjectURL(file);
      function giveUp() { URL.revokeObjectURL(url); res(file); } // the server still validates the original
      img.onload = function () {
        var s = Math.min(1, 1000 / Math.max(img.width, img.height));
        var c = document.createElement('canvas'); c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
        var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
        c.toBlob(function (b) { if (!b) return giveUp(); URL.revokeObjectURL(url); res(new File([b], 'photo.jpg', { type: 'image/jpeg' })); }, 'image/jpeg', 0.85);
      };
      img.onerror = giveUp;
      img.src = url;
    });
  }

  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input.matches || !input.matches('input[type=file][data-photo]') || !input.files.length) return;
    shrink(input.files[0]).then(function (f) {
      try { var dt = new DataTransfer(); dt.items.add(f); input.files = dt.files; } catch (err) {}
      if (input.hasAttribute('data-autosubmit')) input.form.requestSubmit();
    });
  });
})();
