((Drupal) => {
  Drupal.behaviors.customBaseThemeConfigAdminSettings = {
    attach: function attach(context) {
      Drupal.customBaseThemeConfigAdminSettings.init(context);
    },
  };

  Drupal.customBaseThemeConfigAdminSettings = {
    init(context) {
      context.querySelectorAll('[data-custom-base-theme-config-color-palette="true"] input').forEach((el) =>
        el.addEventListener("change", (e) => {
          const colorFieldName = e.currentTarget.dataset.customBaseThemeConfigColorFieldName;
          let colorHex = e.currentTarget.dataset.customBaseThemeConfigColorHex;
          colorHex = colorHex !== undefined && colorHex !== null ? colorHex : "#000000";
          document.querySelector(`input[name="${colorFieldName}"]`).value = colorHex;
          document.querySelector(`input[name="${colorFieldName}_picker"]`).value = colorHex;
        }),
      );
      context.querySelectorAll('[data-custom-base-theme-config-color-picker="true"]').forEach((el) =>
        el.addEventListener("change", (e) => {
          const colorFieldName = e.currentTarget.dataset.customBaseThemeConfigColorFieldName;
          document.querySelector(`input[name="${colorFieldName}"]`).value = e.currentTarget.value;
        }),
      );
    },
  };
})(Drupal, drupalSettings);
