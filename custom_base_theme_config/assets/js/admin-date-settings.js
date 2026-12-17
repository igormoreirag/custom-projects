((Drupal) => {
  Drupal.behaviors.customBaseThemeConfigDateSettings = {
    attach: function attach(context) {
      Drupal.customBaseThemeConfigDateSettings.init(context);
    },
  };

  Drupal.customBaseThemeConfigDateSettings = {
    init(context) {
      const checkBox = context.querySelector(".field--name-field-display-time input");
      const startTime = context.querySelectorAll("div.time-start input")[1];

      if (!!startTime && !!checkBox) {
        startTime.style.display = "none";
        checkBox.addEventListener("change", (e) => {
          if (e.currentTarget.checked) {
            startTime.style.display = "block";
          } else {
            startTime.style.display = "none";
          }
        });
      }
    },
  };
})(Drupal, drupalSettings);
