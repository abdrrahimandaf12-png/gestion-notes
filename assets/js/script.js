// assets/js/script.js
// 1) Confirmation avant suppression  2) Validation des formulaires côté client  3) Menu mobile
// (la validation côté serveur reste obligatoire : le JS peut être contourné)

// 0) Bascule du thème clair / sombre (mémorisé dans le navigateur)
document.addEventListener('DOMContentLoaded', function () {
  var bouton = document.getElementById('theme-toggle');
  if (!bouton) return;
  bouton.addEventListener('click', function () {
    var sombre = document.documentElement.getAttribute('data-theme') === 'dark';
    document.documentElement.setAttribute('data-theme', sombre ? 'light' : 'dark');
    try { localStorage.setItem('gestion_notes_theme', sombre ? 'clair' : 'sombre'); } catch (e) {}
  });
});

document.addEventListener('DOMContentLoaded', function () {

  // 1) Tout formulaire avec data-confirm="..." demande une confirmation
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!confirm(form.dataset.confirm)) e.preventDefault();
    });
  });

  // 2) Formulaires avec l'attribut data-validate
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var ok = true;
      form.querySelectorAll('input[type=number]').forEach(function (champ) {
        champ.classList.remove('invalide');
        if (champ.value === '') return;                  // vide autorisé (= pas de note)
        var v = parseFloat(champ.value);
        if (isNaN(v) || v < 0 || v > 20) {               // règle : note entre 0 et 20
          champ.classList.add('invalide');
          ok = false;
        }
      });
      form.querySelectorAll('input[type=text][required]').forEach(function (champ) {
        champ.classList.remove('invalide');
        if (champ.value.trim() === '') { champ.classList.add('invalide'); ok = false; }
      });
      if (!ok) {
        e.preventDefault();
        alert('Veuillez corriger les champs en rouge (une note doit être comprise entre 0 et 20).');
      }
    });
  });

  // 3) Bouton du menu sur mobile
  var barre = document.getElementById('barre');
  var burger = document.querySelector('.burger');
  if (barre && burger) {
    burger.addEventListener('click', function () { barre.classList.toggle('ouverte'); });
  }

  if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('.stat strong').forEach(function (el) {
      var texte = el.textContent.trim().replace(/\s/g, '');
      if (!/^\d+([.,]\d+)?$/.test(texte)) return;
      var cible = parseFloat(texte.replace(',', '.'));
      var decimales = texte.search(/[.,]/) !== -1 ? 2 : 0;
      var debut = performance.now();
      var duree = 900;
      function pas(now) {
        var t = Math.min((now - debut) / duree, 1);
        var valeur = cible * (1 - Math.pow(1 - t, 3));
        el.textContent = decimales ? valeur.toFixed(decimales) : Math.round(valeur).toString();
        if (t < 1) requestAnimationFrame(pas);
        else el.textContent = cible.toFixed(decimales);
      }
      requestAnimationFrame(pas);
    });

    document.querySelectorAll('.stat').forEach(function (carte) {
      carte.addEventListener('mousemove', function (e) {
        var r = carte.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - .5;
        var y = (e.clientY - r.top) / r.height - .5;
        carte.style.setProperty('--rx', (-y * 10).toFixed(2) + 'deg');
        carte.style.setProperty('--ry', (x * 12).toFixed(2) + 'deg');
      });
      carte.addEventListener('mouseleave', function () {
        carte.style.setProperty('--rx', '0deg');
        carte.style.setProperty('--ry', '0deg');
      });
    });
  }
});

// ---------------------------------------------------------------------------
// 4) Thème dynamique : palette extraite de l'image du hero (canvas, sans dépendance)
//    L'image doit être same-origin (ou servir des en-têtes CORS) pour lire ses pixels.
// ---------------------------------------------------------------------------
(function () {
  var CLE = 'gestion_notes_palette';
  var FALLBACK = ['#1e40af', '#2563eb', '#0ea5e9', '#f1f5f9'];
  var BLANC = { r: 255, g: 255, b: 255 };
  var NOIR  = { r: 15, g: 23, b: 42 };

  function hexRgb(hex) {
    var h = hex.replace('#', '');
    return { r: parseInt(h.slice(0, 2), 16), g: parseInt(h.slice(2, 4), 16), b: parseInt(h.slice(4, 6), 16) };
  }
  function rgbHex(c) {
    return '#' + [c.r, c.g, c.b].map(function (v) {
      return ('0' + Math.max(0, Math.min(255, Math.round(v))).toString(16)).slice(-2);
    }).join('');
  }
  function rgbHsl(c) {
    var r = c.r / 255, g = c.g / 255, b = c.b / 255;
    var max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min;
    var h = 0, s = 0, l = (max + min) / 2;
    if (d) {
      s = d / (1 - Math.abs(2 * l - 1));
      if (max === r) h = ((g - b) / d) % 6;
      else if (max === g) h = (b - r) / d + 2;
      else h = (r - g) / d + 4;
      h *= 60;
      if (h < 0) h += 360;
    }
    return { h: h, s: s, l: l };
  }
  function hslRgb(h, s, l) {
    var c = (1 - Math.abs(2 * l - 1)) * s;
    var x = c * (1 - Math.abs((h / 60) % 2 - 1));
    var m = l - c / 2, r = 0, g = 0, b = 0;
    if (h < 60) { r = c; g = x; } else if (h < 120) { r = x; g = c; } else if (h < 180) { g = c; b = x; }
    else if (h < 240) { g = x; b = c; } else if (h < 300) { r = x; b = c; } else { r = c; b = x; }
    return { r: (r + m) * 255, g: (g + m) * 255, b: (b + m) * 255 };
  }
  function luminance(c) {
    var a = [c.r, c.g, c.b].map(function (v) {
      v /= 255;
      return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4);
    });
    return .2126 * a[0] + .7152 * a[1] + .0722 * a[2];
  }
  function contraste(a, b) {
    var l1 = luminance(a), l2 = luminance(b);
    return (Math.max(l1, l2) + .05) / (Math.min(l1, l2) + .05);
  }
  // WCAG : on fait varier la luminosité jusqu'au ratio demandé
  function ajuster(c, ref, ratioMini, assombrir) {
    var hsl = rgbHsl(c), garde = 0;
    while (contraste(c, ref) < ratioMini && garde++ < 60) {
      hsl.l += assombrir ? -.02 : .02;
      hsl.l = Math.max(0, Math.min(1, hsl.l));
      c = hslRgb(hsl.h, hsl.s, hsl.l);
      if (hsl.l === 0 || hsl.l === 1) break;
    }
    return c;
  }
  function melanger(a, b, t) {
    return { r: a.r + (b.r - a.r) * t, g: a.g + (b.g - a.g) * t, b: a.b + (b.b - a.b) * t };
  }

  // Réduction en 48x48 + quantization en seaux : 1 dominante et 3 accents
  function extraire(img) {
    var canvas = document.createElement('canvas');
    canvas.width = 48; canvas.height = 48;
    var ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(img, 0, 0, 48, 48);
    var px = ctx.getImageData(0, 0, 48, 48).data; // erreur si image "tainted" (CORS)
    var seaux = {};
    for (var i = 0; i < px.length; i += 4) {
      if (px[i + 3] < 200) continue;
      var r = px[i], g = px[i + 1], b = px[i + 2];
      var clef = (r >> 5) + '-' + (g >> 5) + '-' + (b >> 5);
      var s = seaux[clef] || (seaux[clef] = { r: 0, g: 0, b: 0, n: 0 });
      s.r += r; s.g += g; s.b += b; s.n++;
    }
    var couleurs = Object.keys(seaux).map(function (k) {
      var s = seaux[k];
      var c = { r: s.r / s.n, g: s.g / s.n, b: s.b / s.n };
      var hsl = rgbHsl(c);
      return { c: c, h: hsl.h, l: hsl.l, s: hsl.s, score: s.n * (.35 + hsl.s * .65) };
    }).sort(function (a, b) { return b.score - a.score; });

    if (!couleurs.length) throw new Error('Palette vide');

    var retenues = [couleurs[0].c];
    for (var j = 1; j < couleurs.length && retenues.length < 4; j++) {
      var hslC = rgbHsl(couleurs[j].c);
      if (hslC.l < .12 || hslC.l > .88 || hslC.s < .12) continue;
      var loin = retenues.every(function (r) {
        var d = Math.abs(hslC.h - rgbHsl(r).h);
        return Math.min(d, 360 - d) > 25;
      });
      if (loin) retenues.push(couleurs[j].c);
    }
    while (retenues.length < 4) retenues.push(hexRgb(FALLBACK[retenues.length]));
    return retenues.slice(0, 4).map(rgbHex);
  }

  // Écriture des variables sur <html> : tout le site suit le thème
  function appliquer(palette) {
    var primaire = hexRgb(palette[0]);
    var accent = ajuster(hexRgb(palette[1]), BLANC, 3, true);
    var texte = luminance(primaire) > .35 ? NOIR : BLANC;
    primaire = ajuster(primaire, texte, 4.5, texte === BLANC);
    var racine = document.documentElement;
    racine.style.setProperty('--primary', rgbHex(primaire));
    racine.style.setProperty('--accent', rgbHex(accent));
    racine.style.setProperty('--background-tint', rgbHex(melanger(primaire, BLANC, .92)));
    racine.style.setProperty('--text-on-primary', rgbHex(texte));
  }

  function paletteMemoire() {
    try { return JSON.parse(localStorage.getItem(CLE)) || FALLBACK; } catch (e) { return FALLBACK; }
  }

  // Palette mémorisée appliquée immédiatement sur toutes les pages
  appliquer(paletteMemoire());

  var img = document.getElementById('hero-image');
  if (!img) return;
  function calculer() {
    try {
      var palette = extraire(img);
      appliquer(palette);
      try { localStorage.setItem(CLE, JSON.stringify(palette)); } catch (e) {}
    } catch (e) {
      appliquer(FALLBACK); // CORS / pixels illisibles / image absente
    }
  }
  if (img.complete && img.naturalWidth) calculer();
  else img.addEventListener('load', calculer, { once: true });
  img.addEventListener('error', function () { appliquer(FALLBACK); }, { once: true });
})();
