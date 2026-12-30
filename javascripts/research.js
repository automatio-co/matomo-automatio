/* Starts the panel and puts the question of a report entry into it. */
(function () {
  "use strict";
  document.addEventListener("DOMContentLoaded", function () {
    var place = document.querySelector(".automatio-research");
    if (!place) return;
    window.AutomatioDesk.all();
    place.addEventListener("click", function (event) {
      var question = event.target.getAttribute && event.target.getAttribute("data-question");
      var text = place.querySelector("textarea");
      if (!question || !text) return;
      place.querySelector(".automatio-desk__kind").click();
      text.value = question;
      text.focus();
    });
  });
})();
