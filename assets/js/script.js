jQuery(document).ready(function ($) {
  console.log("abc");


  $("#add-quiz-form").submit(function (e) {
    e.preventDefault();

    $(this).validate({
      rules: {
        class_option: {
          required: true
        },
        subject_option: {
          required: true
        },
        'question[]': {
          required: true
        },
        'option_a[]': {
          required: true
        },
        'option_b[]': {
          required: true
        },
        'option_c[]': {
          required: true
        },
        'option_d[]': {
          required: true
        },
        'correct_ans[]': {
          required: true
        }
      },
      messages: {
        class_option: "Please select class.",
        subject_option: "Please select subject.",
        'question[]': "Please add a question.",
        'option_a[]': "Please add option A.",
        'option_b[]': "Please add option B.",
        'option_c[]': "Please add option C.",
        'option_d[]': "Please add option D.",
        'correct_ans[]': "Please select the correct answer."
      },
      errorElement: "span",
      errorClass: "text-danger"
    });

    if (!$(this).valid()) {
      return;
    }

    var formData = new FormData(this);
    let quizId = $("#quiz_id").val();
  
    if (quizId) {
          console.log('id',quizId);

      formData.append("action", "updateQuiz");
      formData.append("id", quizId);

    } else {
      formData.append("action", "addQuiz");
    }
    $.ajax({
      url: my_ajax_object.ajax_url,
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      success: function (response) {
        if (response.success) {
          let msg = quizId ? "Quiz Updated Successfully" : "Quiz Added Successfully";
          // $("#add-quiz-form")[0].reset();
          Swal.fire({
            icon: "success",
            title: "Success",
            text: msg,
            timer: 3000,
            showConfirmButton: false,
          }).then((result) => {
            console.log("result", result);
          }, 3000);
          if (!quizId) {
            $("#add-quiz-form")[0].reset();
          }
        } else {
          Swal.fire({
            icon: "error",
            title: "Error",
            text: response.data.message || "Something went wrong",
            timer: 3000,
            showConfirmButton: false,
          });
        }
      },
    });
  });
    

  $("#clone_btn").click(function () {
      let $clone = $(".quiz").first().clone();
      $clone.find("input:text").val("");
      $clone.find("select.answer")
            .empty()
            .append('<option value="">--Please choose--</option>');
      $clone.find(".close-icon").show();

      $("#quiz-container").append($clone);
  });

  $(".quiz").first().find(".close-icon").hide();

  $(document).on("click", ".close-icon", function () {
      $(this).closest(".quiz").remove();
  });

  $(document).on("keyup", ".choice-input", function () {
    console.log("keyupp");
      let quizBlock = $(this).closest(".quiz");
      updateCorrectAnswer(quizBlock);
  });

  function updateCorrectAnswer(quizBlock) {
    console.log("update");
    console.log(quizBlock);
  
      let choices = quizBlock.find(".choice-input");
      let answer = quizBlock.find("select.answer");
      answer.empty().append('<option value="">--Please choose--</option>');
  
      $.each(choices, function (index, el) {
          if (el.value.trim() !== "") {
              answer.append(
                  '<option value="' + el.value + '">' + el.value + "</option>"
              );
          }
      });
  }
});


