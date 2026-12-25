// AgriTech — lecture d'un QR code sur la page verifier.php (bibliothèque jsQR, dans assets/vendor/jsqr).
// Caméra ou image : le QR code est lu dans le navigateur, puis son texte est envoyé par le formulaire.
// Aucune image n'est envoyée ni enregistrée. Mêmes règles de saisie que QrMaterielController::validateContenu().

(function () {
  'use strict';

  var CONTENU_MAX = 3000;
  var IMAGE_MAX = 15 * 1024 * 1024;

  var zone = document.querySelector('[data-qr-scan]');
  if (!zone) { return; }
  var form = zone.querySelector('[data-qr-form]');
  var champ = form.querySelector('input[name="contenu"]');
  var statut = zone.querySelector('[data-qr-status]');
  var boutonCamera = zone.querySelector('[data-qr-camera]');
  var fichier = zone.querySelector('[data-qr-file]');
  var cadre = zone.querySelector('[data-qr-video]');
  var video = cadre.querySelector('video');
  var canvas = document.createElement('canvas');
  var ctx = canvas.getContext('2d', { willReadFrequently: true });
  var flux = null;

  function dire(texte, erreur) {
    statut.textContent = texte;
    statut.classList.toggle('is-error', !!erreur);
  }

  // ---------- formulaire ----------

  function erreurContenu(texte) {
    if (texte === '') { return 'Scannez un QR code, choisissez une image ou saisissez un code.'; }
    if (texte.length > CONTENU_MAX) { return 'Ce contenu est trop long pour être un QR code AgriTech.'; }
    return '';
  }

  form.addEventListener('submit', function (event) {
    var message = erreurContenu(champ.value.trim());
    var ancien = form.querySelector('.field-error');
    if (ancien) { ancien.remove(); }
    champ.classList.toggle('invalid', message !== '');
    if (message !== '') {
      event.preventDefault();
      var span = document.createElement('span');
      span.className = 'field-error';
      span.textContent = message;
      champ.insertAdjacentElement('afterend', span);
      champ.focus();
    }
  });

  // Un <input type="text"> supprime les retours à la ligne : le texte scanné passe par un champ caché
  function envoyer(texte) {
    arreter();
    dire('QR code lu. Vérification en cours…');
    var cache = document.createElement('textarea');
    cache.name = 'contenu';
    cache.hidden = true;
    cache.value = texte;
    champ.disabled = true;
    form.appendChild(cache);
    form.submit();
  }

  // ---------- lecture ----------

  // Dessine la source (vidéo ou image) avec un côté de `max` pixels au plus et cherche un QR code
  function lire(source, largeur, hauteur, max, essais) {
    var echelle = Math.min(1, max / Math.max(largeur, hauteur));
    canvas.width = Math.max(1, Math.round(largeur * echelle));
    canvas.height = Math.max(1, Math.round(hauteur * echelle));
    ctx.fillStyle = '#fff'; // fond des images transparentes
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
    var image = ctx.getImageData(0, 0, canvas.width, canvas.height);
    var qr = window.jsQR(image.data, image.width, image.height, { inversionAttempts: essais });
    return qr && qr.data ? qr.data : null;
  }

  // ---------- image ----------

  fichier.addEventListener('change', function () {
    var f = fichier.files[0];
    fichier.value = ''; // permet de choisir deux fois la même image
    if (!f) { return; }
    arreter();
    if (f.type === 'application/pdf') { dire("Choisissez une image (photo ou capture d'écran du QR code), pas un PDF.", true); return; }
    if (f.type.indexOf('image/') !== 0) { dire("Ce fichier n'est pas une image.", true); return; }
    if (f.size > IMAGE_MAX) { dire('Cette image est trop lourde (15 Mo maximum).', true); return; }
    dire("Lecture de l'image…");
    var url = URL.createObjectURL(f);
    var img = new Image();
    img.onload = function () {
      var texte = null;
      // Plusieurs tailles : un petit code dans une grande photo et un code flou ne se lisent pas à la même échelle
      [1200, 2400, 700, 400].some(function (max) {
        texte = lire(img, img.naturalWidth, img.naturalHeight, max, 'attemptBoth');
        return texte !== null;
      });
      URL.revokeObjectURL(url);
      if (texte === null) {
        dire('Aucun QR code trouvé. Essayez une photo plus nette, plus proche et bien éclairée, ou saisissez le code.', true);
      } else {
        envoyer(texte);
      }
    };
    img.onerror = function () { URL.revokeObjectURL(url); dire("Impossible d'ouvrir cette image.", true); };
    img.src = url;
  });

  // ---------- caméra ----------

  function arreter() {
    if (flux) { flux.getTracks().forEach(function (piste) { piste.stop(); }); }
    flux = null;
    video.srcObject = null;
    cadre.hidden = true;
    boutonCamera.disabled = false;
  }

  function boucle() {
    if (!flux) { return; }
    if (video.readyState >= 2) {
      var texte = lire(video, video.videoWidth, video.videoHeight, 900, 'dontInvert');
      if (texte) { envoyer(texte); return; }
    }
    setTimeout(boucle, 120);
  }

  boutonCamera.addEventListener('click', function () {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      dire("La caméra n'est pas disponible ici (il faut localhost ou HTTPS). Choisissez une image ou saisissez le code.", true);
      return;
    }
    boutonCamera.disabled = true;
    dire('Ouverture de la caméra…');
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1280 } }, audio: false })
      .then(function (f) {
        flux = f;
        video.srcObject = f;
        cadre.hidden = false;
        dire('Placez le QR code devant la caméra.');
        return video.play();
      })
      .then(boucle)
      .catch(function (err) {
        arreter();
        if (window.console) { console.error('[QR]', err); }
        dire(err && err.name === 'NotAllowedError'
          ? "L'accès à la caméra a été refusé. Autorisez-la dans le navigateur, ou choisissez une image."
          : "Impossible d'ouvrir la caméra. Choisissez une image ou saisissez le code.", true);
      });
  });

  zone.querySelector('[data-qr-stop]').addEventListener('click', function () { arreter(); dire(''); });
  window.addEventListener('pagehide', arreter);
  // Retour avec le bouton « Précédent » : remet le formulaire dans son état normal
  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) { return; }
    var cache = form.querySelector('textarea[name="contenu"]');
    if (cache) { cache.remove(); }
    champ.disabled = false;
    dire('');
  });

  var resultat = document.querySelector('[data-qr-result]');
  if (resultat) { resultat.scrollIntoView({ block: 'nearest' }); }
})();
