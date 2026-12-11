/**
 * Validation AJAX générique (adaptée du squelette fourni).
 *
 * Tout formulaire portant data-validate="<nom>" est contrôlé par le SERVEUR via
 *   POST /api/valider/<nom>
 * Les règles restent écrites une seule fois, côté serveur (app/services/Validator.php).
 *  - à la sortie d'un champ : on affiche l'erreur de CE champ seulement ;
 *  - à l'envoi : on affiche toutes les erreurs ; si tout est valide, le formulaire est envoyé.
 * Si l'appel AJAX échoue (réseau), le formulaire est simplement envoyé : le serveur revalide de toute façon.
 */
document.addEventListener("DOMContentLoaded", function () {
  "use strict";

  var base = (document.querySelector('meta[name="app-base"]') || {}).content || "";

  document.querySelectorAll("form[data-validate]").forEach(function (form) {
    var nom = form.dataset.validate;
    var statut = form.querySelector('[id^="formStatus"]');
    var touched = {};   // champs que l'utilisateur a déjà quittés

    function setStatus(type, msg) {
      if (!statut) return;
      if (!msg) { statut.className = "alert d-none"; statut.textContent = ""; return; }
      statut.className = "alert alert-" + type;
      statut.textContent = msg;
    }

    function champ(name) { return form.querySelector('[name="' + name + '"]'); }
    function zoneErreur(name) { return form.querySelector('[data-error-for="' + name + '"]'); }

    /** Affiche les erreurs reçues ; si $tous est faux, uniquement pour les champs déjà touchés. */
    function afficher(data, tous) {
      form.querySelectorAll("[data-error-for]").forEach(function (zone) {
        var name = zone.dataset.errorFor;
        var input = champ(name);
        if (!input) return;
        var msg = (data.errors && data.errors[name]) || "";
        if (!tous && !touched[name]) return;
        input.classList.toggle("is-invalid", !!msg);
        input.classList.toggle("is-valid", !msg && input.value !== "");
        input.setAttribute("aria-invalid", msg ? "true" : "false");
        zone.textContent = msg;
      });
      // Le serveur renvoie le téléphone normalisé (espaces retirés)
      if (data.values && data.values.telephone !== undefined && champ("telephone")) {
        champ("telephone").value = data.values.telephone;
      }
      if (data.errors && data.errors._global) setStatus("warning", data.errors._global);
    }

    function appeler() {
      return fetch(base + "/api/valider/" + encodeURIComponent(nom), {
        method: "POST",
        body: new FormData(form),   // contient le jeton CSRF (_csrf) et l'identifiant _id éventuel
        headers: { "X-Requested-With": "XMLHttpRequest" },
        credentials: "same-origin"
      }).then(function (res) {
        if (!res.ok && res.status !== 422) throw new Error("Erreur serveur lors de la validation.");
        return res.json();
      });
    }

    // Validation en sortant d'un champ
    form.addEventListener("focusout", function (e) {
      var name = e.target && e.target.name;
      if (!name || !zoneErreur(name)) return;
      touched[name] = true;
      appeler().then(function (d) { afficher(d, false); }).catch(function () {});
    });

    // Validation à l'envoi
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      setStatus(null, "");
      window.ShopUI.setLoading(form, true);   // bouton désactivé : pas de double envoi
      appeler().then(function (d) {
        afficher(d, true);
        if (d.ok) {
          setStatus("success", "Validation réussie, enregistrement en cours…");
          form.submit();                        // envoi classique ; le serveur revalide
        } else {
          window.ShopUI.setLoading(form, false);
          setStatus("danger", "Veuillez corriger les erreurs signalées.");
          var premier = form.querySelector(".is-invalid");
          if (premier) premier.focus();
        }
      }).catch(function () {
        form.submit();                          // AJAX indisponible : le serveur validera
      });
    });
  });
});
