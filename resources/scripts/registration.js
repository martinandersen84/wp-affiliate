jQuery(function ($) {
  const store = window.wpaff_relay_store;
  const text = window.wpaffRegistration;

  const $form = $("#wpaff-registration-form");
  const $button = $("#wpaff-reg-btn");
  const $linkInput = $("#aff_social_links");
  const $linkList = $("#wpaff-social-list");

  let links = [];

  /* Errores ------------------------------------------------------------ */

  function showError($field, message) {
    $field
      .attr("aria-invalid", "true")
      .closest(".wpaff-field-section")
      .find(".wpaff-text-danger")
      .text(message);
  }

  function clearError($field) {
    $field
      .removeAttr("aria-invalid")
      .closest(".wpaff-field-section")
      .find(".wpaff-text-danger")
      .text("");
  }

  $form.on("input change", ".affiliate-field", function () {
    clearError($(this));
  });

  function showFormMessage(message) {
    $("#wpaff-form-message").text(message);
  }

  function clearErrors() {
    $form.find(".wpaff-text-danger").text("");
    $form.find("[aria-invalid]").removeAttr("aria-invalid");
  }

  function showValidationErrors(errors) {
    if (errors.recaptcha) {
      showFormMessage(text.captcha);
      return;
    }

    Object.keys(errors).forEach(function (field) {
      const $field = $("#aff_" + field);

      if ($field.length) {
        showError($field, [].concat(errors[field])[0]);
      }
    });

    showFormMessage(text.checkFields);
    $form.find("[aria-invalid]").first().trigger("focus");
  }

  /* Redes sociales ------------------------------------------------------ */

  // Acepta "instagram.com/usuario" y direcciones completas. "" si no es valida.
  function normalizeLink(value) {
    if (/^@|\s/.test(value)) {
      return "";
    }

    try {
      const url = new URL(/^https?:\/\//i.test(value) ? value : "https://" + value);

      return /^[^.]+(\.[^.]+)+$/.test(url.hostname) ? url.href : "";
    } catch (e) {
      return "";
    }
  }

  function renderLinks() {
    $linkList.empty().prop("hidden", links.length === 0);

    links.forEach(function (link) {
      const label = link.replace(/^https?:\/\/(www\.)?/i, "").replace(/\/$/, "");

      $("<li>")
        .append($("<span>").text(label))
        .append(
          $('<button type="button" class="wpaff-social-remove">&times;</button>')
            .attr("aria-label", text.remove + " " + label)
            .on("click", function () {
              links = links.filter((item) => item !== link);
              renderLinks();
              $linkInput.trigger("focus");
            }),
        )
        .appendTo($linkList);
    });
  }

  // Pasa a la lista lo que haya escrito. false si no es un enlace valido.
  function addTypedLink() {
    const value = $linkInput.val().trim();

    clearError($linkInput);

    if (!value) {
      return true;
    }

    const link = normalizeLink(value);

    if (!link) {
      showError($linkInput, text.invalidLink);
      return false;
    }

    if (!links.includes(link)) {
      if (links.length >= Number(text.maxLinks)) {
        showError($linkInput, text.tooManyLinks);
        return false;
      }

      links.push(link);
      renderLinks();
    }

    $linkInput.val("");

    return true;
  }

  $("#wpaff-social-add").on("click", function () {
    addTypedLink();
    $linkInput.trigger("focus");
  });

  $linkInput.on("keydown", function (e) {
    if (e.key === "Enter" && $linkInput.val().trim()) {
      e.preventDefault();
      addTypedLink();
    }
  });

  /* Envio --------------------------------------------------------------- */

  function setBusy(busy) {
    $button.prop("disabled", busy).find(".wpaff-loader").remove();

    if (busy) {
      $button.append('<span class="wpaff-loader" aria-hidden="true"></span>');
    }
  }

  function send(token) {
    const data = { method: "new_affiliate_registration", social_links: links };

    new FormData($form[0]).forEach(function (value, key) {
      data[key] = value;
    });

    if (token) {
      data["g-recaptcha-response"] = token;
    }

    $.ajax(store.ajax_url, { type: "POST", data: data })
      .done(function () {
        $form.addClass("hide");
        $("#confirmation-block").removeClass("hide").trigger("focus");
      })
      .fail(function (xhr) {
        const body = (xhr.responseJSON && xhr.responseJSON.data) || {};

        if (xhr.status === 422) {
          showValidationErrors(body);
        } else {
          showFormMessage(body.message || text.serverError);
        }
      })
      .always(function () {
        setBusy(false);
      });
  }

  $form.on("submit", function (e) {
    e.preventDefault();

    if ($button.prop("disabled")) {
      return;
    }

    clearErrors();

    // Si ha escrito un enlace sin pulsar «Añadir», cuenta igual.
    if (!addTypedLink()) {
      $linkInput.trigger("focus");
      return;
    }

    setBusy(true);

    if (!store.enable_spam_verification) {
      send();
      return;
    }

    function captchaFailed() {
      setBusy(false);
      showFormMessage(text.captcha);
    }

    // Bloqueado (extension, red...): sin esto el boton no haria nada.
    if (typeof grecaptcha === "undefined") {
      captchaFailed();
      return;
    }

    grecaptcha.ready(function () {
      try {
        grecaptcha
          .execute(store.recaptcha_site_key, { action: "validate_captcha" })
          .then(send, captchaFailed);
      } catch (err) {
        captchaFailed();
      }
    });
  });
});
