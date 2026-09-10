jQuery(document).ready(function ($) {
  const wpaff_store = window.wpaff_relay_store;
  $("#wpaff-detail-form").submit(function (e) {
    e.preventDefault();
    affclearErrors();
    wpRelayDisableSaveButton();

    let data = {};
    let details = new FormData(this);

    details.append("action", "wpaff_affiliate");

    details.forEach(function (value, key) {
      data[key] = value;
    });

    $.ajax(wpaff_store.ajax_url, {
      type: "POST", // http method
      data: data,
      contentType: "application/x-www-form-urlencoded",
      success: function (data, status, xhr) {
        alert("Affiliate Details updated successfully!");
      },
      error: function (jqXhr, textStatus, errorMessage) {
        if (jqXhr.status == 422) {
          affShowValidationError(jqXhr);
          alert("Validation Failed");
          return;
        }
        alert("Server Error Occurred, Unable to Update Affiliate Details");
      },
      complete: function () {
        wpRelayEnableSaveButton();
      },
    });
  });

  $("#affiliate-multi-currency-dropdown").change(function (e) {
    var currentUrl = window.location.href;
    // Parse the URL
    var url = new URL(currentUrl);

    // Add or modify query parameters
    url.searchParams.set("wpaff-currency", e.target.value);

    // Assemble the modified components into a new URL
    var newUrl = url.toString();

    window.location.href = newUrl;
  });

  $("#wpaff-referral-link-copy").click(function (e) {
    let link = $("#wpaff-referral-link").text();
    if ("clipboard" in navigator) {
      // @ts-ignore
      navigator.clipboard.writeText(link);
    } else {
      // @ts-ignore
      document.execCommand("copy", true, link);
    }

    $("#wpaff-referral-link-copy").text("copied");

    setTimeout(() => {
      $("#wpaff-referral-link-copy").html('<i class="rwp rwp-copy"></i>');
    }, 400);
  });

  $("#aff_country").change(function (e) {
    let countryCode = e.target.value;

    // let details = new FormData()

    let data = {
      country_code: countryCode,
      action: "wpaff_affiliate",
      method: "get_wc_states",
      _wp_nonce_key: "wpaff_state_list_nonce",
      _wp_nonce: wpaff_store.nonces.wpaff_state_list_nonce,
      store_front: true,
    };
    // details.append('country_code', countryCode)
    // details.append('action', 'relay_wp')
    // details.append('method', 'get_wc_state_list')
    // details.append('_wp_nonce_key', 'wpaff_state_list_nonce')

    $.ajax(wpaff_store.ajax_url, {
      type: "POST", // http method
      data: data,
      success: function (data, status, xhr) {
        updateSelectOptionsFromArray("aff_state", data.data);
      },
      error: function (jqXhr, textStatus, errorMessage) {
        console.log("Unable to Fetch State List");
        updateSelectOptionsFromArray("aff_state", []);
      },
    });
  });

  $(".wpaff-copy-content").click(function (e) {
    let current = this;

    $(current).html("copied");
    setTimeout(function () {
      $(current).html('<i class="rwp rwp-copy"></i>');
    }, 200);

    let coupon = $(current).attr("data-content");

    if ("clipboard" in navigator) {
      // @ts-ignore
      navigator.clipboard.writeText(coupon);
    } else {
      // @ts-ignore
      document.execCommand("copy", true, coupon);
    }
  });

  function affShowValidationError(jqXhr) {
    let errors = jqXhr.responseJSON.data;

    console.log(errors);
    for (error in errors) {
      let errorElement = $(`#aff_${error}`).next();

      if (errorElement) {
        errorElement.html(errors[error][0]);
      }
    }
  }

  function affclearErrors() {
    $(".wpaff-text-danger").html("");
  }

  function updateSelectOptionsFromArray(
    selectElementId,
    options,
    selectedValue = null,
  ) {
    let selectElement = document.getElementById(selectElementId);
    selectElement.innerHTML = ""; // Clear existing options

    let optionElement = document.createElement("option");
    optionElement.value = "";
    optionElement.textContent = "Select Option";
    selectElement.appendChild(optionElement);

    options.map((item) => {
      let label = item.label;
      optionElement = document.createElement("option");
      optionElement.value = item.value;
      optionElement.textContent = label;
      if (selectedValue !== null && item.value === selectedValue) {
        optionElement.selected = true;
      }
      selectElement.appendChild(optionElement);
    });
  }

  function wpRelayDisableSaveButton() {
    $("#wpaff-save-changes-btn").append(
      '<span class="wpaff-loader"></span>',
    );
    $("#wpaff-save-changes-btn").attr("disabled", true);
    $("#wpaff-save-changes-btn").css("opacity", 0.5);
  }

  function wpRelayEnableSaveButton() {
    $("#wpaff-save-changes-btn").attr("disabled", false);
    $("#wpaff-save-changes-btn").css("opacity", 1);
    $("#wpaff-save-changes-btn .wpaff-loader").remove();
  }
});

function openSettings(evt, name) {
  let i, tabcontent, tablinks;
  tabcontent = document.getElementsByClassName("wpaff-settings-tabcontent");
  for (i = 0; i < tabcontent.length; i++) {
    tabcontent[i].style.display = "none";
  }
  tablinks = document.getElementsByClassName("wpaff-settings-tablinks");
  for (i = 0; i < tablinks.length; i++) {
    tablinks[i].className = tablinks[i].className.replace(" active", "");
  }
  document.getElementById(name).style.display = "block";
  evt.currentTarget.className += " active";
}
