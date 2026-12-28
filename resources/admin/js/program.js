/* Formulario de programas: muestra los campos de cada tipo y repite las reglas. */
jQuery(function ($) {
  const $form = $("#wpaff-program-form");
  const $rules = $("#wpaff-rules");
  const template = document.getElementById("wpaff-rule-template");

  if (!$form.length) {
    return;
  }

  let nextIndex = $rules.children().length;

  function refreshSections() {
    const current = [$("#rate_type").val(), $("#discount_type").val()];

    $form.find("[data-wpaff-show]").each(function () {
      const wanted = this.dataset.wpaffShow.split(" ");
      $(this).prop("hidden", !wanted.some((type) => current.includes(type)));
    });
  }

  function refreshRule($rule) {
    const scope = $rule.find(".wpaff-rule__scope").val().split("_")[0];
    const affiliates = $rule.find(".wpaff-rule__affiliates").val();

    $rule.find("[data-scope]").each(function () {
      $(this).prop("hidden", ![scope, affiliates].includes(this.dataset.scope));
    });
  }

  function addRule() {
    const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
    const $rule = $($.parseHTML(html.trim())).filter(".wpaff-rule");

    $rules.append($rule);
    refreshRule($rule);
    $(document.body).trigger("wc-enhanced-select-init");

    return $rule;
  }

  $("#rate_type, #discount_type").on("change", refreshSections);

  $("#wpaff-add-rule").on("click", function () {
    addRule().find("input[type=text]").first().trigger("focus");
  });

  $rules.on("change", ".wpaff-rule__scope, .wpaff-rule__affiliates", function () {
    refreshRule($(this).closest(".wpaff-rule"));
  });

  $rules.on("click", ".wpaff-rule__remove", function () {
    $(this).closest(".wpaff-rule").remove();
    $("#wpaff-add-rule").trigger("focus");
  });

  $rules.children().each(function () {
    refreshRule($(this));
  });

  refreshSections();
});
