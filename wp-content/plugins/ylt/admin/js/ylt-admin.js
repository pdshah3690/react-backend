(function ($) {
  "use strict";

  /**
   * All of the code for your admin-facing JavaScript source
   * should reside in this file.
   *
   * Note: It has been assumed you will write jQuery code here, so the
   * $ function reference has been prepared for usage within the scope
   * of this function.
   *
   * This enables you to define handlers, for when the DOM is ready:
   *
   * $(function() {
   *
   * });
   *
   * When the window is loaded:
   *
   * $( window ).load(function() {
   *
   * });
   *
   * ...and/or other possibilities.
   *
   * Ideally, it is not considered best practise to attach more than a
   * single DOM-ready or window-load handler for a particular page.
   * Although scripts in the WordPress core, Plugins and Themes may be
   * practising this, we should strive to set a better example in our own work.
   */
  $(document).ready(function () {
    $("#add-salon-member").click(function (e) {
      let popup = $("#ylt-salon-add-member-popup");
      popup.css("display", "block"); // Make it visible before animation
      setTimeout(() => popup.addClass("show"), 10);
    });
    $("#create-member").click(function (e) {
      let form_obj = {
        action: "create_salon_member",
        salon_id: $(this).data("salon_id"),
      };
      var name_filter = /^[A-Za-z]+\s+[A-Za-z\s]+$/;
      var phone_filter = /^\d{10}$/;
      var email_filter = /^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,4}$/i;
      let errors = 0;
      $(".has-errros").html("");
      let popup = $("#ylt-salon-add-member-popup");

      $("#ylt-salon-add-member-popup .form-field input").each(function (
        k,
        _el
      ) {
        let el_id = $(_el).attr("id");
        let value = $(_el).val().trim();
        form_obj[el_id] = value;

        if ($(_el).val().trim() == "") {
          $("." + el_id, popup).html("This field is required!");
          errors++;
        }
        if (el_id === "full_name" && !name_filter.test(value)) {
          $("." + el_id, popup).html("Provide valid name!");
          errors++;
        }
        if (el_id === "contact_number" && !phone_filter.test(value)) {
          $("." + el_id, popup).html("Provide valid contact number!");
          errors++;
        }
        if (el_id === "email" && !email_filter.test(value)) {
          $("." + el_id, popup).html("Provide valid email address!");
          errors++;
        }
        if (el_id === "password" && value.length < 4) {
          $("." + el_id, popup).html("Password is too short!");
          errors++;
        }
        // Add date of birth validation
        if (el_id === "dob" && value) {
          const dobError = validateDateOfBirth(value);
          if (dobError) {
            $("." + el_id, popup).html(dobError);
            errors++;
          }
        }
      });
      $("#ylt-salon-add-member-popup .form-field select").each(function (
        k,
        _el
      ) {
        let el_id = $(_el).attr("id");
        let value = $(_el).val().trim();
        form_obj[el_id] = value;
      });
      if (!errors) {
        $.ajax({
          url: "admin-ajax.php",
          data: form_obj,
          method: "POST",
          dataType: "json",
          success: function (response) {
            if (response.success) {
              let html = '<div class="ylt-salon-member-row">';
              html =
                html +
                '<span class="data-cell">' +
                response.user_id +
                "</span>";
              html =
                html +
                '<span class="data-cell">' +
                $(".ylt-popup-content #email").val() +
                "</span>";
              html =
                html +
                '<span class="data-cell">' +
                $(".ylt-popup-content #full_name").val() +
                "</span>";
              html =
                html + '<span class="data-cell">' + response.role + "</span>";
              html =
                html +
                '<span class="data-cell"><span><a class="edit-member" data-user_id="' +
                response.user_id +
                '" href="javascript:void(0);">Edit</a></span>';
              html =
                html +
                '<span><a class="delete-member" data-user_id="' +
                response.user_id +
                '" href="javascript:void(0);">Delete</a></span></span></div>';
              $(".ylt-salon-members-table").append(html);
              $("#ylt-salon-add-member-popup").removeClass("show");
              let popup = $("#ylt-salon-add-member-popup");
              popup.css("display", "none"); // Make it visible before animation
            } else {
              Object.keys(response.errors).map((k) => {
                $("." + k, popup).html(response.errors[k]);
              });
            }
          },
        });
      }
    });
    $("#ylt-salon-add-member-popup").on("click", function (e) {
      if (e.target.id === "ylt-salon-add-member-popup") {
        $("#ylt-salon-add-member-popup").removeClass("show");
        let popup = $("#ylt-salon-add-member-popup");
        popup.css("display", "none"); // Make it visible before animation
      }
    });
    $("#ylt-salon-edit-member-popup").on("click", function (e) {
      if (e.target.id === "ylt-salon-edit-member-popup") {
        $("#ylt-salon-edit-member-popup").removeClass("show");
        let popup = $("#ylt-salon-edit-member-popup");
        popup.css("display", "none"); // Make it visible before animation
      }
    });
    $("body").on("click", ".edit-member", function (e) {
      let user_id = $(this).data("user_id");
      let isActivation = $(this).hasClass("activate-user");

      $.ajax({
        url: "admin-ajax.php",
        data: {
          action: "edit_salon_member",
          user_id: user_id,
        },
        method: "POST",
        success: function (response) {
          let popup = $("#ylt-salon-edit-member-popup");
          popup.css("display", "block");
          setTimeout(() => popup.addClass("show"), 10);

          if (isActivation) {
            // Show activation help messages
            $(".activation-help", popup).show();
            $("#update-member").text("Activate");
            popup.find("h1").text("Activate Member");
            // Clear password and role fields for activation
            $("#password", popup).val("");
            $("#role", popup).val("");
          } else {
            // Hide activation help messages
            $(".activation-help", popup).hide();
            $("#update-member").text("Update");
            popup.find("h1").text("Edit Member");
          }

          // Populate form fields (skip password and role for activation)
          Object.keys(response).map((k) => {
            if (!(isActivation && (k === "password" || k === "role"))) {
              $("#" + k, popup).val(response[k]);
            }
          });
          $("#update-member").data("user_id", response.id);
        },
      });
    });

    $("body").on("click", ".delete-member", function (e) {
      let user_id = $(this).data("user_id");
      if (confirm("Are you sure you want to deactivate this member?")) {
        $.ajax({
          url: "admin-ajax.php",
          data: {
            action: "deactivate_salon_member",
            user_id: user_id,
            salon_id: $("#post_ID").val(),
          },
          method: "POST",
          dataType: "json",
          success: function (response) {
            if (response.success) {
              $("#member-row-" + response.user_id + " .role-cell").html(
                "Deactivated"
              );
              $("#member-row-" + response.user_id + " .edit-member")
                .text("Activate")
                .addClass("activate-user");
              $("#member-row-" + response.user_id + " .delete-member").hide();
              alert("User deactivated successfully!");
            }
          },
        });
      }
    });

    $("#update-member").click(function (e) {
      let form_obj = {
        action: "update_salon_member",
        salon_id: $(this).data("salon_id"),
        user_id: $(this).data("user_id"),
      };
      var name_filter = /^[A-Za-z]+\s+[A-Za-z\s]+$/;
      var phone_filter = /^\d{10}$/;
      var email_filter = /^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,4}$/i;
      var pass_filter =
        /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;

      let errors = 0;
      $(".has-errros").html("");
      let popup = $("#ylt-salon-edit-member-popup");
      let isActivation = $("#update-member").text() === "Activate";

      $("#ylt-salon-edit-member-popup .form-field input").each(function (
        k,
        _el
      ) {
        let el_id = $(_el).attr("id");
        let value = $(_el).val().trim();
        form_obj[el_id] = value;

        if (isActivation && el_id === "password" && value === "") {
          $("." + el_id, popup).html(
            "Password is required to activate account!"
          );
          errors++;
          return;
        }

        if ($(_el).val().trim() == "" && el_id != "password") {
          $("." + el_id, popup).html("This field is required!");
          errors++;
        }
        if (el_id === "full_name" && !name_filter.test(value)) {
          $("." + el_id, popup).html("Provide valid name!");
          errors++;
        }
        if (el_id === "contact_number" && !phone_filter.test(value)) {
          $("." + el_id, popup).html("Provide valid contact number!");
          errors++;
        }
        if (el_id === "email" && !email_filter.test(value)) {
          $("." + el_id, popup).html("Provide valid email address!");
          errors++;
        }
        if (el_id === "dob" && value) {
          const dobError = validateDateOfBirth(value);
          if (dobError) {
            $("." + el_id, popup).html(dobError);
            errors++;
          }
        }
      });

      if ($("#password", popup).val().trim() != "") {
        if (!pass_filter.test($("#password", popup).val().trim())) {
          $(".password", popup).text(
            "Password must contain at least 8 characters, including uppercase, lowercase, number and special character"
          );
          errors++;
        }
      }

      $("#ylt-salon-edit-member-popup .form-field select").each(function (
        k,
        _el
      ) {
        let el_id = $(_el).attr("id");
        let value = $(_el).val().trim();
        form_obj[el_id] = value;

        // For activation, role is required
        if (isActivation && el_id === "role" && value === "") {
          $("." + el_id, popup).html("Role is required to activate account!");
          errors++;
        }
      });
      if (!errors) {
        $.ajax({
          url: "admin-ajax.php",
          data: form_obj,
          method: "POST",
          dataType: "json",
          success: function (response) {
            if (response.success) {
              // Update UI logic here...
              let html = "";
              html += '<span class="data-cell">' + response.user_id + "</span>";
              html +=
                '<span class="data-cell">' +
                $("#ylt-salon-edit-member-popup #email").val() +
                "</span>";
              html +=
                '<span class="data-cell">' +
                $("#ylt-salon-edit-member-popup #full_name").val() +
                "</span>";
              html +=
                '<span class="data-cell role-cell">' +
                response.role +
                "</span>";

              if (response.role != "Deactivated") {
                html +=
                  '<span class="data-cell"><span><a class="edit-member" data-user_id="' +
                  response.user_id +
                  '" href="javascript:void(0);">Edit</a></span>&nbsp;';
                html +=
                  '<span><a class="delete-member" data-user_id="' +
                  response.user_id +
                  '" href="javascript:void(0);">Delete</a></span></span>';
              } else {
                html +=
                  '<span class="data-cell"><span><a class="edit-member activate-user" data-user_id="' +
                  response.user_id +
                  '" href="javascript:void(0);">Activate</a></span>&nbsp;';
                html +=
                  '<span><a class="delete-member" style="display: none;" data-user_id="' +
                  response.user_id +
                  '" href="javascript:void(0);">Delete</a></span></span>';
              }

              $("#member-row-" + response.user_id).html(html);

              // Check for validation errors from backend
              let hasErrors = false;
              if (response.errors && Object.keys(response.errors).length > 0) {
                Object.keys(response.errors).forEach(function (key) {
                  if (response.errors[key]) {
                    $("." + key, popup).text(response.errors[key]);
                    hasErrors = true;
                  }
                });
              }

              // Only close popup if no errors
              if (!hasErrors) {
                $("#ylt-salon-edit-member-popup").removeClass("show");
                popup.css("display", "none");
                $(".ylt-popup-content input").val("");
                $(".ylt-popup-content select").val("");
              }
            } else {
              // Handle backend validation errors
              if (response.errors) {
                Object.keys(response.errors).forEach(function (key) {
                  $("." + key, popup).html(response.errors[key]);
                });
              }
            }
          },
        });
      }
    });

    $("#select_all").on("change", function () {
      $(".salon_loyalty").prop("checked", this.checked);
    });

    // Optional: Uncheck #select_all if any .salon_loyalty is unchecked
    $(".salon_loyalty").on("change", function () {
      $("#select_all").prop(
        "checked",
        $(".salon_loyalty:checked").length === $(".salon_loyalty").length
      );
    });

    $("#assign_loyalty_program").on("click", function () {
      if (
        confirm(
          "This action will enable current loyalty program to selected salon(s)"
        )
      ) {
        let form_data = {
          salon_id: [],
          action: "assign_loyalty_program",
          loyalty_program_id: $("#post_ID").val(),
        };
        $(".salon_loyalty:checked").each(function () {
          form_data.salon_id.push($(this).val());
        });
        $.ajax({
          url: "admin-ajax.php",
          data: form_data,
          method: "post",
          dataType: "json",
          success: function (response) {
            console.log(response);
          },
        });
      }
    });

    $("#assign_sales_person").on("click", function (e) {
      var sales_person_id = $("#sales-person-select").val();
      if (confirm("Are you sure? You want to proceed with the action!!!")) {
        $.ajax({
          url: "admin-ajax.php",
          data: {
            action: "assign_sales_person",
            salon_id: $("#post_ID").val(),
            sales_person_id: sales_person_id,
          },
          method: "post",
          success: function (response) {
            console.log(response);
            $(".loyalty-salon-table tbody").html(response);
          },
        });
      }
    });
    $("#assign_demo_person").on("click", function (e) {
      var demo_person_id = $("#demo-person-select").val();
      if (confirm("Are you sure? You want to proceed with the action!!!")) {
        $.ajax({
          url: "admin-ajax.php",
          data: {
            action: "assign_demo_person",
            salon_id: $("#post_ID").val(),
            demo_person_id: demo_person_id,
          },
          method: "post",
          success: function (response) {
            console.log(response);
            $(".loyalty-salon-table tbody").html(response);
          },
        });
      }
    });
    $("#filter-revenue").on("click", function (e) {
      $.ajax({
        url: "admin-ajax.php",
        data: {
          action: "revenue_stats_filter",
          start_date: $("#revenue_start_date").val(),
          end_date: $("#revenue_end_date").val(),
          salon_id: $("#post_ID").val(),
        },
        method: "post",
        dataType: "json",
        success: function (response) {
          Object.keys(response).forEach(function (key) {
            $("#" + key + "_span").html(response[key]);
          });
        },
      });
    });

    $("#close-add-popup").on("click", function (e) {
      $("#ylt-salon-add-member-popup").removeClass("show");
      let popup = $("#ylt-salon-add-member-popup");
      popup.css("display", "none");
    });

    $("#close-edit-popup").on("click", function (e) {
      $(".ylt-salon-add-member-popup").removeClass("show");
      let popup = $(".ylt-salon-add-member-popup");
      popup.css("display", "none");
    });

    $(".ylt_salon_action").on("click", function(e) {
      var salon_id = $(this).data("salon_id");
      var salon_title = $(this).data("salon_title");
      $("#salon-title").text(salon_title);
      let popup = $("#ylt-salon-edit-popup");
      popup.css("display", "block");
      setTimeout(() => popup.addClass("show"), 10);
      $("select", popup).val("");
      $.ajax({
        url: "admin-ajax.php",
        data: {
          salon_id: salon_id,
          action: "get_salon_sales_demo_data"
        },
        method: "post",
        type: "json",
        success: function(response) {
          $("#salon_status", popup).val(response.status);
          $("#sales_team", popup).val(response.ylt_current_sales_person);
          $("#demo_team", popup).val(response.ylt_current_demo_person);
          $("#edit_salon_id", popup).val(salon_id);
        }
      });
    });
    $("#ylt_salon_upd_action").on("click", function(e) {
      $(this).attr("disabled", "disabled");
      let popup = $("#ylt-salon-edit-popup");
      let data = {
        action: "update_salon_sales_demo_data",
        status: $("#salon_status", popup).val(),
        sales_person_id: $("#sales_team", popup).val(),
        demo_person_id: $("#demo_team", popup).val(),
        salon_id: $("#edit_salon_id", popup).val(),
        salon_note: $("#salon_note", popup).val(),
      };
      $.ajax({
        url: "admin-ajax.php",
        data: data,
        method: "post",
        type: "json",
        success: function(response) {
          $("select", popup).val("");
          popup.css("display", "none");
          popup.removeClass("show");
          $(this).removeAttr("disabled");
        }
      });
    });
  });

  // Add date validation function
  function validateDateOfBirth(dateString) {
    if (!dateString.trim()) {
      return "Date of birth is required";
    }

    // Check if it's a valid date format (YYYY-MM-DD for date input)
    const datePattern = /^(\d{4})-(\d{2})-(\d{2})$/;
    const match = dateString.match(datePattern);

    if (!match) {
      return "Enter valid date of birth";
    }

    const [, year, month, day] = match;
    const yearNum = parseInt(year, 10);
    const monthNum = parseInt(month, 10);
    const dayNum = parseInt(day, 10);

    if (monthNum < 1 || monthNum > 12) {
      return "Enter valid date of birth";
    }

    if (dayNum < 1 || dayNum > 31) {
      return "Enter valid date of birth";
    }

    const inputDate = new Date(yearNum, monthNum - 1, dayNum);
    if (
      inputDate.getFullYear() !== yearNum ||
      inputDate.getMonth() !== monthNum - 1 ||
      inputDate.getDate() !== dayNum
    ) {
      return "Enter valid date of birth";
    }

    const currentDate = new Date();
    currentDate.setHours(0, 0, 0, 0);

    if (inputDate > currentDate) {
      return "Enter valid date of birth";
    }

    const maxAgeDate = new Date();
    maxAgeDate.setFullYear(maxAgeDate.getFullYear() - 120);

    if (inputDate < maxAgeDate) {
      return "Enter valid date of birth";
    }

    return null;
  }
})(jQuery);
