jQuery(document).ready(function ($) {
  console.log("Admin.js działa ✅");

  // grupy
  $("#invette-survey-groups").sortable({
    handle: "h2", // przeciągasz całym nagłówkiem
    placeholder: "sortable-placeholder",
    update: function (event, ui) {
      console.log("Nowa kolejność grup:", $(this).sortable("toArray"));
    },
  });

  // pytania wewnątrz grup
  $(".invette-questions").sortable({
    items: ".invette-question",
    handle: ".drag-handle",
    placeholder: "sortable-placeholder",
    revert: true,
  });

  // opcje w pytaniach
  $(".invette-options").sortable({
    placeholder: "sortable-placeholder",
    revert: true,
  });
});

jQuery(document).ready(function ($) {
  // initial rendering
  // we expect existing groups already present in DOM (rendered server-side)
  // reindex to ensure names exist
  reindexAll();

  // add group
  $("#add-group").on("click", function (e) {
    e.preventDefault();
    var template = $("#tmpl-invette-group").html();
    $("#invette-survey-groups").append(template);
    reindexAll();
  });

  // remove group (delegated)
  $(document).on("click", ".remove-group", function (e) {
    e.preventDefault();
    $(this).closest(".invette-group").remove();
    reindexAll();
  });

  // add question inside group (delegated)
  $(document).on("click", ".add-question", function (e) {
    e.preventDefault();
    var tpl = $("#tmpl-invette-question").html();
    $(this).closest(".invette-group").find(".invette-questions").append(tpl);
    reindexAll();
  });

  // remove question
  $(document).on("click", ".remove-question", function (e) {
    e.preventDefault();
    $(this).closest(".invette-question").remove();
    reindexAll();
  });

  // add option inside question
  $(document).on("click", ".add-option", function (e) {
    e.preventDefault();

    var question = $(this).closest(".invette-question");
    var optionHtml =
      '<div class="invette-option"><input type="text" class="option-input" placeholder="Nowa opcja"><button type="button" class="button remove-option">Usuń</button></div>';
    question.find(".invette-options").append(optionHtml);
    reindexAll();
  });

  // remove option
  $(document).on("click", ".remove-option", function (e) {
    e.preventDefault();
    $(this).closest(".invette-option").remove();
    reindexAll();
  });

  // On form submit: serialize DOM into hidden input 'groups_json' (safe JSON)
  $("#invette-survey-form").on("submit", function (e) {
    // Before submit, ensure reindex and collect structure
    reindexAll();
    var groups = collectStructure();
    // create/update hidden input
    if ($("#groups_json").length === 0) {
      $("<input>")
        .attr({ type: "hidden", id: "groups_json", name: "groups_json" })
        .appendTo("#invette-survey-form");
    }
    $("#groups_json").val(JSON.stringify(groups));
    // let the form submit normally (to admin-post.php or same page)
  });

  // Collect the structure from DOM (returns JS array object)
  function collectStructure() {
    var out = [];
    $("#invette-survey-groups .invette-group").each(function (gi, g) {
      var $g = $(g);
      var groupObj = {};
      groupObj.title = $g.find(".group-title").val() || "";
      groupObj.questions = [];
      $g.find(".invette-question").each(function (qi, q) {
        var $q = $(q);
        var qObj = {};
        qObj.label = $q.find(".question-label").val() || "";
        qObj.type = $q.find(".question-type").val() || "radio";
        qObj.options = [];
        $q.find(".invette-option .option-input").each(function (oi, opt) {
          var v = $(opt).val();
          if (v !== undefined && v !== null && v.toString().trim() !== "") {
            qObj.options.push(v.toString().trim());
          }
        });
        groupObj.questions.push(qObj);
      });
      out.push(groupObj);
    });
    return out;
  }

  // reindexAll: update name attributes to have numeric indices groups[gi][questions][qi]...
  function reindexAll() {
    $("#invette-survey-groups .invette-group").each(function (gi, g) {
      var $g = $(g);
      $g.attr("data-gi", gi);
      // group title
      $g.find(".group-title").attr("name", "groups[" + gi + "][title]");

      // questions
      $g.find(".invette-question").each(function (qi, q) {
        var $q = $(q);
        $q.attr("data-qi", qi);
        $q.find(".question-label").attr(
          "name",
          "groups[" + gi + "][questions][" + qi + "][label]"
        );
        $q.find(".question-type").attr(
          "name",
          "groups[" + gi + "][questions][" + qi + "][type]"
        );

        // options inside this question
        $q.find(".invette-option").each(function (oi, opt) {
          $(opt)
            .find(".option-input")
            .attr(
              "name",
              "groups[" + gi + "][questions][" + qi + "][options][" + oi + "]"
            );
        });
      });
    });
  }
});

jQuery(document).ready(function ($) {
  $(document).on(
    "change",
    ".invette-option-radio, .invette-option-checkbox",
    function () {
      let hasText = $(this).data("has-text");
      let target = $(this).data("target");

      if (hasText && target) {
        if ($(this).is(":checked")) {
          $("#" + target).show();
        } else {
          $("#" + target).hide();
        }
      }
    }
  );
});
