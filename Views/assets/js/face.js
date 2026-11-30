// AgriTech — Face ID (reconnaissance faciale dans le navigateur, avec face-api.js).
//   AgriFace.capture() ouvre la caméra dans un cadre, demande de cligner des yeux (anti-photo),
//   puis donne 128 nombres qui décrivent le visage. L'image n'est jamais envoyée ni enregistrée.
//
// Boutons gérés automatiquement :
//   <button data-face-capture data-target="#champ" data-status="#texte" [data-submit]>  (inscription / profil)
//   #face-login-btn  (connexion : envoie le visage à login_face.php)

(function () {
  var scriptSrc = document.currentScript ? document.currentScript.src : '';
  var assets = scriptSrc.replace(/js\/face\.js.*$/, '');      // .../assets/
  var VENDOR = assets + 'vendor/face-api/';

  var TIMEOUT_MS = 45000; // compté à partir du moment où la caméra et les modèles sont prêts
  var BLINK_RATIO = 0.85; // clignement = l'oeil se ferme à moins de 85 % de son ouverture normale (adapté à chaque personne)
  var TURN_RANGE = 0.28;  // mouvement de tête = le nez se déplace d'au moins 28 % de la distance entre les yeux
  var MIN_OPEN_FRAMES = 4;
  var SAMPLES = 3;        // nombre de mesures moyennées

  var libPromise = null;

  // Messages pour le client : le texte technique du navigateur n'est jamais affiché (il reste dans la console).
  function erreurClient(texte) { var e = new Error(texte); e.friendly = true; return e; }
  function messageClient(err) {
    if (err && err.friendly) { return err.message; }
    if (window.console) { console.error('[Face ID]', err); }
    return "Le Face ID n'est pas disponible pour le moment. Réessayez dans un instant.";
  }

  function chargerBibliotheque() {
    if (libPromise) { return libPromise; }
    libPromise = new Promise(function (resolve, reject) {
      var s = document.createElement('script');
      s.src = VENDOR + 'face-api.js';
      s.onload = function () {
        var f = window.faceapi;
        Promise.all([
          f.nets.tinyFaceDetector.loadFromUri(VENDOR + 'models'),
          f.nets.faceLandmark68Net.loadFromUri(VENDOR + 'models'),
          f.nets.faceRecognitionNet.loadFromUri(VENDOR + 'models')
        ]).then(function () { resolve(f); }, function () { reject(erreurClient('Impossible de charger la reconnaissance faciale. Réessayez.')); });
      };
      s.onerror = function () { reject(erreurClient('Impossible de charger la reconnaissance faciale. Réessayez.')); };
      document.head.appendChild(s);
    });
    libPromise.catch(function () { libPromise = null; }); // permet de réessayer
    return libPromise;
  }

  function dist(a, b) { return Math.hypot(a.x - b.x, a.y - b.y); }

  // Eye Aspect Ratio : proche de 0 quand l'oeil est fermé
  function ear(eye) {
    return (dist(eye[1], eye[5]) + dist(eye[2], eye[4])) / (2 * dist(eye[0], eye[3]));
  }

  function moyenne(liste) {
    var out = new Array(128).fill(0);
    liste.forEach(function (d) { for (var i = 0; i < 128; i++) { out[i] += d[i] / liste.length; } });
    return out;
  }

  function pause(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

  // ---------- Cadre caméra ----------
  function construireCadre(titre) {
    var overlay = document.createElement('div');
    overlay.className = 'face-overlay open';
    overlay.innerHTML =
      '<div class="face-box" role="dialog" aria-modal="true" aria-labelledby="face-titre">' +
        '<h3 id="face-titre"></h3>' +
        '<div class="face-video"><video autoplay muted playsinline></video><span class="face-oval" aria-hidden="true"></span></div>' +
        '<p class="face-msg" role="status" aria-live="polite">Chargement…</p>' +
        '<button type="button" class="button outline" data-face-cancel>Annuler</button>' +
      '</div>';
    overlay.querySelector('#face-titre').textContent = titre;
    document.body.appendChild(overlay);
    return overlay;
  }

  function capture(options) {
    options = options || {};
    var overlay = construireCadre(options.title || 'Face ID');
    var video = overlay.querySelector('video');
    var msg = overlay.querySelector('.face-msg');
    var stream = null;
    var annule = false;

    function dire(texte) { msg.textContent = texte; }
    function fermer() {
      annule = true;
      if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); }
      if (overlay.parentNode) { overlay.parentNode.removeChild(overlay); }
      document.removeEventListener('keydown', surTouche);
    }
    function surTouche(e) { if (e.key === 'Escape') { fermer(); } }
    document.addEventListener('keydown', surTouche);
    overlay.querySelector('[data-face-cancel]').addEventListener('click', fermer);

    return new Promise(function (resolve, reject) {
      function fin(erreur, resultat) {
        var etaitAnnule = annule;
        fermer();
        if (erreur) { reject(erreur); } else if (etaitAnnule && !resultat) { reject(new Error('annule')); } else { resolve(resultat); }
      }
      overlay.querySelector('[data-face-cancel]').addEventListener('click', function () { reject(new Error('annule')); });

      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        return fin(erreurClient("La caméra n'est pas accessible depuis cette page. Essayez avec un autre navigateur."));
      }

      Promise.all([
        chargerBibliotheque(),
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 }, audio: false })
      ]).then(function (res) {
        var faceapi = res[0];
        stream = res[1];
        if (annule) { stream.getTracks().forEach(function (t) { t.stop(); }); return; }
        video.srcObject = stream;
        return video.play().then(function () { return boucle(faceapi); });
      }).catch(function (err) {
        if (annule) { return; }
        var nom = err && err.name;
        var texte = nom === 'NotAllowedError' ? "Accès à la caméra refusé. Autorisez-le puis réessayez."
                  : nom === 'NotFoundError' ? "Aucune caméra détectée."
                  : nom === 'NotReadableError' ? "La caméra est utilisée par une autre application. Fermez-la puis réessayez."
                  : messageClient(err);
        fin(erreurClient(texte));
      });

      // Étapes : visage -> preuve de vie (clignement des yeux OU mouvement de la tête) -> 3 mesures -> terminé
      function boucle(faceapi) {
        var detecteur = new faceapi.TinyFaceDetectorOptions({ inputSize: 256, scoreThreshold: 0.4 });
        var vivant = false, stabilise = false, mesures = [], base = 0, imagesVisage = 0;
        var nezMin = Infinity, nezMax = -Infinity;
        var debut = Date.now();
        dire('Placez votre visage dans l’ovale.');

        function tour() {
          if (annule) { return; }
          if (Date.now() - debut > TIMEOUT_MS) {
            return fin(erreurClient("Délai dépassé. Mettez-vous face à la caméra, avec de la lumière, et clignez des yeux ou bougez doucement la tête."));
          }

          var etape = vivant ? faceapi.detectSingleFace(video, detecteur).withFaceLandmarks().withFaceDescriptor()
                             : faceapi.detectSingleFace(video, detecteur).withFaceLandmarks();
          etape.then(function (det) {
            if (annule) { return; }
            if (!det) { dire('Aucun visage détecté. Placez votre visage dans l’ovale, face à la caméra.'); return pause(120).then(tour); }
            if (det.detection.box.width < video.videoWidth * 0.2) { dire('Rapprochez-vous de la caméra.'); return pause(120).then(tour); }

            var e = (ear(det.landmarks.getLeftEye()) + ear(det.landmarks.getRightEye())) / 2;

            if (!vivant) {
              imagesVisage++;
              // clignement : l'oeil se ferme nettement par rapport à son ouverture normale
              base = Math.max(base * 0.995, e);
              var clignement = imagesVisage >= 3 && base > 0.15 && e < base * BLINK_RATIO;

              // mouvement de tête : position du nez entre les deux yeux (0 = de face)
              var oeilG = det.landmarks.getLeftEye(), oeilD = det.landmarks.getRightEye();
              var cg = { x: (oeilG[0].x + oeilG[3].x) / 2, y: (oeilG[0].y + oeilG[3].y) / 2 };
              var cd = { x: (oeilD[0].x + oeilD[3].x) / 2, y: (oeilD[0].y + oeilD[3].y) / 2 };
              var nez = det.landmarks.getNose()[3];
              var rotation = (nez.x - (cg.x + cd.x) / 2) / dist(cg, cd);
              nezMin = Math.min(nezMin, rotation); nezMax = Math.max(nezMax, rotation);
              var tete = imagesVisage >= 3 && (nezMax - nezMin) > TURN_RANGE;

              if (clignement || tete) { vivant = true; dire('Ne bougez pas, regardez la caméra…'); }
              else if (imagesVisage < 3) { dire('Regardez la caméra…'); }
              else { dire('Clignez des yeux, ou tournez doucement la tête à gauche puis à droite.'); }
              return pause(0).then(tour);   // quasi sans pause : un clignement dure à peine 150 ms
            }

            // preuve de vie faite : courte pause pour que la tête se stabilise, puis 3 mesures yeux ouverts
            if (!stabilise) { stabilise = true; return pause(700).then(tour); }
            if (e > base * 0.9 && det.descriptor) {
              mesures.push(Array.prototype.slice.call(det.descriptor));
              dire('Analyse… ' + mesures.length + '/' + SAMPLES);
            } else if (mesures.length === 0) {
              dire('Regardez bien la caméra, yeux ouverts.');
            }
            if (mesures.length >= SAMPLES) { return fin(null, moyenne(mesures)); }
            return pause(120).then(tour);
          }).catch(function (err) { fin(err); });
        }
        tour();
      }
    });
  }

  window.AgriFace = { capture: capture };

  // ---------- Boutons : inscription / profil ----------
  document.addEventListener('click', function (event) {
    var bouton = event.target.closest ? event.target.closest('[data-face-capture]') : null;
    if (!bouton) { return; }
    event.preventDefault();
    var champ = document.querySelector(bouton.getAttribute('data-target'));
    var statut = document.querySelector(bouton.getAttribute('data-status'));
    window.AgriFace.capture({ title: bouton.getAttribute('data-title') || 'Enregistrer mon visage' }).then(function (desc) {
      champ.value = JSON.stringify(desc);
      if (statut) { statut.textContent = '✔ Visage enregistré.'; statut.className = 'face-status ok'; }
      var erreur = champ.parentNode.querySelector('.field-error');
      if (erreur) { erreur.remove(); }
      if (bouton.hasAttribute('data-submit') && champ.form) { champ.form.submit(); }
    }).catch(function (err) {
      if (err.message !== 'annule' && statut) { statut.textContent = messageClient(err); statut.className = 'face-status error'; }
    });
  });

  // ---------- Bouton : connexion Face ID ----------
  document.addEventListener('DOMContentLoaded', function () {
    var bouton = document.getElementById('face-login-btn');
    if (!bouton) { return; }
    var statut = document.getElementById('face-login-status');
    function afficher(texte, ok) { statut.textContent = texte; statut.className = 'face-status ' + (ok ? 'ok' : 'error'); }

    bouton.addEventListener('click', function () {
      statut.textContent = '';
      window.AgriFace.capture({ title: 'Connexion avec Face ID' }).then(function (desc) {
        afficher('Vérification…', true);
        var data = new URLSearchParams();
        data.set('csrf', bouton.getAttribute('data-csrf'));
        data.set('face_descriptor', JSON.stringify(desc));
        return fetch(bouton.getAttribute('data-url'), { method: 'POST', body: data, credentials: 'same-origin' })
          .catch(function () { throw erreurClient('Impossible de contacter le serveur. Vérifiez votre connexion.'); })
          .then(function (r) { return r.json(); })
          .then(function (rep) {
            afficher(rep.message, rep.ok);
            if (rep.ok && rep.redirect) { window.location.href = rep.redirect; }
          });
      }).catch(function (err) {
        if (err.message !== 'annule') { afficher(messageClient(err), false); }
      });
    });
  });
})();
