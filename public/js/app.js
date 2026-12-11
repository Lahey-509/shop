/**
 * JavaScript commun de l'application (aucune bibliothèque, hors Bootstrap).
 * Tout est « amélioration progressive » : sans JavaScript, les pages restent utilisables
 * (les formulaires et les filtres fonctionnent avec les boutons).
 */
(function () {
  "use strict";

  /** Passe un formulaire en état « envoi en cours » : bouton désactivé + texte (anti double-clic). */
  function setLoading(form, on) {
    form.querySelectorAll('button[type="submit"]').forEach(function (btn) {
      if (on) {
        btn.dataset.label = btn.dataset.label || btn.textContent;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Envoi en cours…';
      } else {
        btn.disabled = false;
        if (btn.dataset.label) btn.textContent = btn.dataset.label;
      }
    });
  }
  window.ShopUI = { setLoading: setLoading };

  // 1) Indicateur de chargement pour les formulaires sans validation AJAX (connexion, suppression, etc.)
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form.hasAttribute("data-loading") || form.hasAttribute("data-validate")) return;
    // On laisse le navigateur démarrer l'envoi, puis on désactive le bouton
    setTimeout(function () { setLoading(form, true); }, 0);
  });

  // Retour arrière (cache du navigateur) : on réactive les boutons laissés en « envoi en cours »
  window.addEventListener("pageshow", function () {
    document.querySelectorAll("form[data-loading]").forEach(function (f) { setLoading(f, false); });
  });

  // 2) Filtres : un changement de liste déroulante / de date recharge la liste
  document.addEventListener("change", function (e) {
    if (e.target.matches("[data-autosubmit]")) e.target.form.submit();
  });

  // 3) Recherche avec DÉLAI : on n'interroge le serveur qu'après 400 ms sans frappe (pas à chaque touche)
  var DELAI = 400;
  var timers = new WeakMap();
  document.addEventListener("input", function (e) {
    var input = e.target;
    if (!input.matches("[data-debounce]")) return;
    clearTimeout(timers.get(input));
    timers.set(input, setTimeout(function () {
      try { sessionStorage.setItem("refocus", input.id); } catch (_) {}
      input.form.submit();
    }, DELAI));
  });
  // Après le rechargement, on remet le curseur à la fin du champ de recherche
  try {
    var id = sessionStorage.getItem("refocus");
    if (id) {
      sessionStorage.removeItem("refocus");
      var champ = document.getElementById(id);
      if (champ) { champ.focus(); var l = champ.value.length; champ.setSelectionRange(l, l); }
    }
  } catch (_) {}

  // 4) Lien « Page précédente » (la politique de sécurité interdit les liens javascript:)
  document.addEventListener("click", function (e) {
    var a = e.target.closest("[data-history-back]");
    if (a) { e.preventDefault(); history.back(); }
  });

  // 5) Formulaire de commande : ajout / retrait de lignes et total indicatif
  var orderForm = document.querySelector("[data-order-form]");
  if (orderForm) {
    var body = orderForm.querySelector("[data-lines]");
    var totalEl = orderForm.querySelector("[data-total]");

    var fmt = function (n) { return n.toLocaleString("fr-FR").replace(/ /g, " ") + " Ar"; };

    function recompute() {
      var total = 0;
      body.querySelectorAll("[data-line]").forEach(function (tr) {
        var opt = tr.querySelector("select").selectedOptions[0];
        var prix = opt ? parseInt(opt.dataset.prix || "0", 10) : 0;
        var q = parseInt(tr.querySelector('input[name="quantite[]"]').value || "0", 10);
        var sub = prix > 0 && q > 0 ? prix * q : 0;
        tr.querySelector("[data-subtotal]").textContent = sub ? fmt(sub) : "—";
        total += sub;
      });
      totalEl.textContent = fmt(total);
    }

    var addBtn = orderForm.querySelector("[data-add-line]");
    if (addBtn) {
      addBtn.addEventListener("click", function () {
        var modele = body.querySelector("[data-line]");
        var copie = modele.cloneNode(true);
        copie.querySelector("select").selectedIndex = 0;
        copie.querySelector('input[name="quantite[]"]').value = "1";
        body.appendChild(copie);
        recompute();
        copie.querySelector("select").focus();
      });
      orderForm.addEventListener("click", function (e) {
        var rm = e.target.closest("[data-remove-line]");
        if (!rm) return;
        var lignes = body.querySelectorAll("[data-line]");
        if (lignes.length > 1) { rm.closest("[data-line]").remove(); }
        else { // dernière ligne : on la vide plutôt que de la supprimer
          lignes[0].querySelector("select").selectedIndex = 0;
          lignes[0].querySelector('input[name="quantite[]"]').value = "1";
        }
        recompute();
      });
      orderForm.addEventListener("input", recompute);
      orderForm.addEventListener("change", recompute);
      recompute();
    }
  }
})();
