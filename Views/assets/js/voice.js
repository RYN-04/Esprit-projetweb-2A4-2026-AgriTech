// AgriTech — commandes vocales en français et en anglais (Web Speech API : Chrome, Edge, Safari).
// navbar.php fournit : le bouton micro (data-commands = liste JSON, data-name = prénom), le bouton « ? » (aide)
// et le bouton FR/EN (langue d'écoute). On dit un mot (ex : « énergie » / « energy »), la page s'ouvre.
// Au premier clic de la session, l'assistant dit « Bonjour <prénom> » puis « Hello <prénom> ».

(function () {
  'use strict';

  var micButton = document.getElementById('voice-btn');
  var helpButton = document.getElementById('voice-help-btn');
  var langButton = document.getElementById('voice-lang-btn');
  if (!micButton) { return; }

  var Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!Recognition) { micButton.parentNode.hidden = true; return; } // navigateur non compatible (ex : Firefox)

  var commands = [];
  try { commands = JSON.parse(micButton.dataset.commands || '[]'); } catch (e) { commands = []; }
  var userName = micButton.dataset.name || '';

  // ---------- langue (mémorisée dans le navigateur) ----------

  var lang = 'fr';
  try { if (localStorage.getItem('voiceLang') === 'en') { lang = 'en'; } } catch (e) { /* ignoré */ }

  var TEXT = {
    fr: {
      listening: 'Je vous écoute… Dites par exemple « énergie » ou « aide ».',
      opening: 'Ouverture : ',
      unknown: 'commande inconnue. Dites « aide » pour la liste.',
      helpTitle: 'Dites :',
      denied: 'Autorisez le micro dans votre navigateur pour utiliser la voix.',
      silence: "Je n'ai rien entendu. Réessayez.",
      network: 'Reconnaissance vocale indisponible (vérifiez la connexion).',
      error: 'Erreur de reconnaissance vocale.',
      again: 'Cliquez à nouveau sur le micro pour parler.',
      langSet: 'Langue : français',
      hello: 'Bonjour'
    },
    en: {
      listening: "I'm listening… Say for example “energy” or “help”.",
      opening: 'Opening: ',
      unknown: 'unknown command. Say “help” for the list.',
      helpTitle: 'Say:',
      denied: 'Please allow the microphone in your browser to use voice.',
      silence: "I didn't hear anything. Try again.",
      network: 'Voice recognition unavailable (check your connection).',
      error: 'Voice recognition error.',
      again: 'Click the microphone again to speak.',
      langSet: 'Language: English',
      hello: 'Hello'
    }
  };
  function t(key) { return TEXT[lang][key]; }

  // ---------- commandes ----------

  // Minuscules, sans accents, sans ponctuation : « Énergie ! » -> « energie »
  function normalize(text) {
    return ' ' + text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, ' ').trim() + ' ';
  }

  // Commandes qui ne changent pas de page (mots français + anglais, la langue d'écoute n'a pas d'importance ici)
  var actions = [
    { label: { fr: 'Aide', en: 'Help' }, words: { fr: ['aide', 'commandes'], en: ['help', 'commands'] }, run: function () { toggleHelp(); } },
    { label: { fr: 'Retour', en: 'Back' }, words: { fr: ['retour', 'precedent'], en: ['back', 'go back'] }, run: function () { history.back(); } },
    { label: { fr: 'Actualiser', en: 'Refresh' }, words: { fr: ['actualiser', 'recharger'], en: ['refresh', 'reload'] }, run: function () { location.reload(); } },
    { label: { fr: 'Bonjour', en: 'Hello' }, words: { fr: ['bonjour', 'salut', 'bonsoir'], en: ['hello', 'hi', 'good morning'] }, run: function (spokenLang) { greet(spokenLang); } }
  ];

  // Liste (mot, commande), les mots les plus longs d'abord : « sources d energie » passe avant « energie »
  var pageWords = [];
  commands.forEach(function (cmd) {
    ['fr', 'en'].forEach(function (l) {
      cmd.words[l].forEach(function (w) { pageWords.push({ word: ' ' + w + ' ', cmd: cmd }); });
    });
  });
  pageWords.sort(function (a, b) { return b.word.length - a.word.length; });

  function findCommand(text) {
    var spoken = normalize(text);
    for (var i = 0; i < actions.length; i++) {
      var action = actions[i];
      for (var j = 0; j < 2; j++) {
        var l = j === 0 ? 'fr' : 'en';
        for (var k = 0; k < action.words[l].length; k++) {
          if (spoken.indexOf(' ' + action.words[l][k] + ' ') !== -1) { return { action: action, lang: l }; }
        }
      }
    }
    for (var m = 0; m < pageWords.length; m++) {
      if (spoken.indexOf(pageWords[m].word) !== -1) { return { page: pageWords[m].cmd }; }
    }
    return null;
  }

  // ---------- affichage : message en bas de l'écran + panneau d'aide ----------

  var toast = document.createElement('div');
  toast.className = 'voice-toast';
  toast.setAttribute('role', 'status');
  toast.setAttribute('aria-live', 'polite');
  toast.hidden = true;
  document.body.appendChild(toast);
  var toastTimer = null;

  function say(message, keep) {
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(toastTimer);
    if (!keep) { toastTimer = setTimeout(function () { toast.hidden = true; }, 3500); }
  }

  var help = document.createElement('div');
  help.className = 'voice-help';
  help.hidden = true;
  document.body.appendChild(help);

  function esc(text) { var d = document.createElement('div'); d.textContent = text; return d.innerHTML; }

  function renderHelp() {
    var html = '<strong>' + esc(t('helpTitle')) + '</strong><ul>';
    commands.concat(actions).forEach(function (c) {
      html += '<li><span>' + esc(c.label[lang]) + '</span> « ' + esc(c.words[lang][0]) + ' »</li>';
    });
    help.innerHTML = html + '</ul>';
  }

  function toggleHelp() {
    renderHelp();
    help.hidden = !help.hidden;
    if (helpButton) { helpButton.setAttribute('aria-expanded', help.hidden ? 'false' : 'true'); }
  }

  function closeHelp() {
    help.hidden = true;
    if (helpButton) { helpButton.setAttribute('aria-expanded', 'false'); }
  }

  if (helpButton) { helpButton.addEventListener('click', function (event) { event.stopPropagation(); toggleHelp(); }); }
  document.addEventListener('click', function (event) {
    if (!help.hidden && !help.contains(event.target)) { closeHelp(); }
  });
  document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { closeHelp(); } });

  function updateLangButton() {
    if (langButton) { langButton.textContent = lang.toUpperCase(); }
    if (!help.hidden) { renderHelp(); }
  }
  if (langButton) {
    langButton.addEventListener('click', function () {
      lang = lang === 'fr' ? 'en' : 'fr';
      try { localStorage.setItem('voiceLang', lang); } catch (e) { /* ignoré */ }
      updateLangButton();
      say(t('langSet'));
    });
  }
  updateLangButton();

  // ---------- voix de l'assistant (salutation) ----------

  function hasSpeech() { return 'speechSynthesis' in window && typeof SpeechSynthesisUtterance !== 'undefined'; }

  // Voix de l'assistant : on préfère une voix masculine posée (britannique en anglais), sinon la voix par défaut.
  // On ne peut pas copier la voix d'un personnage : le navigateur n'offre que les voix installées sur l'appareil.
  var PREFERRED = {
    en: [/Google UK English Male/i, /Daniel/i, /George/i, /Ryan/i, /Arthur/i, /Oliver/i],
    fr: [/Thomas/i, /Paul/i, /Henri/i, /Google fran/i]
  };
  function pickVoice(l) {
    if (!hasSpeech()) { return null; }
    var voices = window.speechSynthesis.getVoices();
    var prefix = l === 'en' ? 'en' : 'fr';
    var sameLang = voices.filter(function (v) { return v.lang.toLowerCase().indexOf(prefix) === 0; });
    for (var i = 0; i < PREFERRED[l].length; i++) {
      for (var j = 0; j < sameLang.length; j++) {
        if (PREFERRED[l][i].test(sameLang[j].name)) { return sameLang[j]; }
      }
    }
    if (l === 'en') {
      for (var k = 0; k < sameLang.length; k++) {
        if (sameLang[k].lang.replace('_', '-').toLowerCase() === 'en-gb') { return sameLang[k]; }
      }
    }
    return sameLang[0] || null;
  }
  // Chrome charge la liste des voix après coup : on la demande dès maintenant
  if (hasSpeech()) { window.speechSynthesis.getVoices(); }

  // Dit les phrases l'une après l'autre ; done() est appelé à la fin (ou tout de suite si la synthèse n'existe pas)
  function speakAll(phrases, done) {
    if (!hasSpeech()) { if (done) { done(); } return; }
    window.speechSynthesis.cancel();
    var finished = false;
    function finish() { if (!finished) { finished = true; if (done) { done(); } } }
    phrases.forEach(function (phrase, index) {
      var utterance = new SpeechSynthesisUtterance(phrase.text);
      utterance.lang = phrase.lang === 'en' ? 'en-GB' : 'fr-FR';
      var voice = pickVoice(phrase.lang);
      if (voice) { utterance.voice = voice; utterance.lang = voice.lang; }
      utterance.pitch = 0.85; // un peu plus grave
      utterance.rate = 0.95;  // calme et posé
      if (index === phrases.length - 1) { utterance.onend = finish; utterance.onerror = finish; }
      window.speechSynthesis.speak(utterance);
    });
    setTimeout(finish, 6000); // sécurité si l'événement de fin n'arrive jamais
  }

  function helloText(l) { return TEXT[l].hello + (userName ? ' ' + userName : '') + '.'; }

  // Commande « bonjour » / « hello » : répond dans la langue dite
  function greet(spokenLang) {
    var l = spokenLang || lang;
    say(helloText(l));
    speakAll([{ text: helloText(l), lang: l }]);
  }

  // ---------- reconnaissance ----------

  var recognition = new Recognition();
  recognition.interimResults = false;
  recognition.maxAlternatives = 3;
  var listening = false;

  recognition.onresult = function (event) {
    var result = event.results[0];
    for (var i = 0; i < result.length; i++) {            // on essaie aussi les autres hypothèses
      var found = findCommand(result[i].transcript);
      if (!found) { continue; }
      if (found.action) {
        found.action.run(found.lang);
      } else {
        say(t('opening') + found.page.label[lang]);
        setTimeout(function () { window.location.href = found.page.url; }, 500);
      }
      return;
    }
    say('« ' + result[0].transcript + ' » : ' + t('unknown'));
  };

  recognition.onerror = function (event) {
    if (event.error === 'not-allowed' || event.error === 'service-not-allowed') { say(t('denied')); }
    else if (event.error === 'no-speech') { say(t('silence')); }
    else if (event.error === 'network') { say(t('network')); }
    else if (event.error !== 'aborted') { say(t('error')); }
  };

  recognition.onend = function () {
    listening = false;
    micButton.classList.remove('is-listening');
  };

  function startListening() {
    try {
      recognition.lang = lang === 'en' ? 'en-US' : 'fr-FR';
      recognition.start();
      listening = true;
      micButton.classList.add('is-listening');
      say(t('listening'), true);
    } catch (e) {
      say(t('again')); // déjà en cours d'écoute, ou le navigateur demande un nouveau clic
    }
  }

  micButton.addEventListener('click', function () {
    if (listening) { recognition.stop(); return; }

    // 1er clic de la session : « Bonjour <prénom> » puis « Hello <prénom> », puis on écoute
    var alreadyGreeted = false;
    try { alreadyGreeted = sessionStorage.getItem('voiceGreeted') === '1'; } catch (e) { /* ignoré */ }

    if (alreadyGreeted || !hasSpeech()) { startListening(); return; }
    try { sessionStorage.setItem('voiceGreeted', '1'); } catch (e) { /* ignoré */ }
    say(helloText('fr') + ' ' + helloText('en'), true);
    speakAll([{ text: helloText('fr'), lang: 'fr' }, { text: helloText('en'), lang: 'en' }], startListening);
  });
})();
