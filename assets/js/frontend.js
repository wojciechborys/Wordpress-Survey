jQuery(document).on(
  "change",
  ".invette-option-radio, .invette-option-input",
  function () {
    var hasText = jQuery(this).data("has-text");
    var $option = jQuery(this).closest(".invette-option");
    var $freeText = $option.find(".free-text-input");

    if (jQuery(this).attr("type") === "radio") {
      var $question = jQuery(this).closest(".invette-question");
      $question.find(".free-text-input").hide();

      if (hasText && jQuery(this).is(":checked")) {
        $freeText.show();
      }
    } else {
      if (hasText) {
        if (jQuery(this).is(":checked")) {
          $freeText.show();
        } else {
          $freeText.hide();
        }
      }
    }
  }
);
