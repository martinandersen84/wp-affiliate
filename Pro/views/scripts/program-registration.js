jQuery(document).ready(function ($) {
  const wpaff_store_data = window.wpaff_relay_store;

  function clearPBAFFields() {
    $(".wpaff-pbar-affiliate-field").val("");
  }

  function showValidationErrorForPBAF(jqXhr) {
    let errors = jqXhr.responseJSON.data;

    for (error in errors) {
      if (error == "recaptcha") {
        alert(errors[error][0] ?? "Google Recaptcha Failed");
      }
      let errorElement = $(`#aff_${error}`).next(".wpaff-text-danger");

      if (errorElement) {
        errorElement.html(errors[error][0]);
      }
    }
  }

  function clearErrorsForPBAF() {
    $(".wpaff-text-danger").html("");
  }

  $("#wpaff-pbaf-reg-btn").on("click", function (e) {
    $("#wpaff-pbar-form").submit();
  });

  $("#wpaff-pbar-form").on("submit", function (e) {
    let wpaff_store_data = window.wpaff_relay_store;
    e.preventDefault();
    clearErrorsForPBAF();

    let details = new FormData(this);

    if (wpaff_store_data.enable_spam_verification) {
      grecaptcha.ready(function () {
        // do request for recaptcha token
        // response is promise with passed token
        try {
          grecaptcha
            .execute(wpaff_store_data.recaptcha_site_key, {
              action: "validate_captcha",
            })
            .then(function (token) {
              // add token value to form
              document.getElementById("g-recaptcha-response").value = token;

              wpRelayDisableRegisterButtonForPBAF();

              let data = {};

              details.append(
                "method",
                "new_affiliate_registration_for_specific_program",
              );
              details.append(
                "g-recaptcha-response",
                $("#g-recaptcha-response").val(),
              );

              details.forEach(function (value, key) {
                data[key] = value;
              });

              $.ajax(wpaff_store_data.ajax_url, {
                type: "POST", // http method
                data: data,
                contentType: "application/x-www-form-urlencoded",
                success: function (data, status, xhr) {
                  clearPBAFFields();
                  let confirmation_html = data.data.confirmation_html;
                  $(".wpaff-pbar-fields-container").addClass("hide");
                  $("#wpaff-pbar-block").append(confirmation_html);
                },
                error: function (jqXhr, textStatus, errorMessage) {
                  if (jqXhr.status == 422) {
                    showValidationErrorForPBAF(jqXhr);
                    alert("Validation Failed");
                  } else {
                    alert(
                      (jqXhr.responseJSON && jqXhr.responseJSON.data && jqXhr.responseJSON.data.message) || "Server Error Occurred, Unable to Capture Your Request",
                    );
                  }
                },
                complete: function () {
                  wpRelayEnableRegisterButtonForPBAF();
                },
              });
            });
        } catch (err) {
          console.log(err.message);
          alert(
            "Invalid Site Key Provided for Recaptcha. For further assistance, kindly contact the site owner directly.",
          );
        }
      });
    } else {
      wpRelayDisableRegisterButtonForPBAF();

      let data = {};

      details.append(
        "method",
        "new_affiliate_registration_for_specific_program",
      );

      details.forEach(function (value, key) {
        data[key] = value;
      });

      $.ajax(wpaff_store_data.ajax_url, {
        type: "POST", // http method
        data: data,
        contentType: "application/x-www-form-urlencoded",
        success: function (data, status, xhr) {
          clearPBAFFields();
          let confirmation_html = data.data.confirmation_html;
          $(".wpaff-pbar-fields-container").addClass("hide");
          $("#wpaff-pbar-block").append(confirmation_html);
        },
        error: function (jqXhr, textStatus, errorMessage) {
          if (jqXhr.status == 422) {
            showValidationErrorForPBAF(jqXhr);
            alert("Validation Failed");
          } else {
            alert((jqXhr.responseJSON && jqXhr.responseJSON.data && jqXhr.responseJSON.data.message) || "Server Error Occurred, Unable to Capture Your Request");
          }
        },
        complete: function () {
          wpRelayEnableRegisterButtonForPBAF();
        },
      });
    }
  });

  function wpRelayDisableRegisterButtonForPBAF() {
    $("#wpaff-pbaf-reg-btn").append('<span class="wpaff-loader"></span>');
    $("#wpaff-pbaf-reg-btn").attr("disabled", true);
    $("#wpaff-pbaf-reg-btn").css("opacity", 0.5);
  }

  function wpRelayEnableRegisterButtonForPBAF() {
    $("#wpaff-pbaf-reg-btn").attr("disabled", false);
    $("#wpaff-pbaf-reg-btn").css("opacity", 1);
    $("#wpaff-pbaf-reg-btn .wpaff-loader").remove();
  }
});
