// Turns each variation <select> into a row of buttons; the select stays as the source of truth.
jQuery(function ($) {
  var core = window.MemphisVariationCore;

  $('form.variations_form').each(function () {
    var $form = $(this);
    var variations = $form.data('product_variations');
    if (!Array.isArray(variations)) return; // AJAX mode: keep the dropdowns.

    var $selects = $form.find('.variations select');

    function selections() {
      var s = {};
      $selects.each(function () { s[this.name] = this.value; });
      return s;
    }

    // With only some options picked (e.g. a colour but no size yet), show that colour's photos.
    function previewPartial() {
      var cur = selections(), vals = Object.keys(cur).map(function (k) { return cur[k]; });
      if (vals.every(Boolean) || !vals.some(Boolean)) return;
      var v = variations.filter(function (v) {
        return Object.keys(cur).every(function (k) { return !cur[k] || !v.attributes[k] || v.attributes[k] === cur[k]; });
      })[0];
      if (v) $form.trigger('show_variation.wvg', [v]);   // gallery plugin only; Add to cart stays disabled
    }

    function refresh() {
      var current = selections();
      $selects.each(function () {
        var select = this;
        var values = $(select).find('option').map(function () { return this.value; }).get().filter(Boolean);
        var states = core.optionStates(variations, select.name, values, current);
        var $group = $(select).siblings('.memphis-options');
        states.forEach(function (state) {
          var $btn = $group.find('button[data-value="' + state.value + '"]');
          $btn.prop('disabled', !state.available)
            .toggleClass('is-sold-out', !state.available)
            .attr('aria-pressed', String(select.value === state.value));
        });
      });
    }

    $selects.each(function () {
      var select = this;
      var $group = $('<div class="memphis-options" role="group"></div>')
        .attr('data-attribute', select.name)
        .attr('aria-label', $form.find('label[for="' + select.id + '"]').text());
      $(select).find('option').each(function () {
        if (!this.value) return;
        $('<button type="button" class="memphis-option"></button>')
          .attr('data-value', this.value)
          .text(this.text)
          .appendTo($group);
      });
      $group.on('click', 'button', function () {
        var value = $(this).attr('data-value');
        $(select).val(select.value === value ? '' : value).trigger('change');
        setTimeout(previewPartial, 50);
      });
      $(select).addClass('memphis-hidden-select').after($group);
    });

    // Add to cart with options still unpicked: say exactly which (size, colour or both)
    // next to the button, instead of WooCommerce's general pop-up.
    var en = /^en/i.test(document.documentElement.lang || '');
    var $msg = $('<p class="memphis-pick-msg" role="alert" hidden></p>');
    var $button = $form.find('.single_add_to_cart_button');
    $button.closest('.woocommerce-variation-add-to-cart, .variations_button').before($msg);
    function clearMissing() {
      $msg.prop('hidden', true).text('');
      $form.find('.memphis-options.is-missing').removeClass('is-missing');
    }
    $button.on('click', function (e) {
      var missing = [], labels = {};
      $selects.each(function () {
        labels[this.name] = $form.find('label[for="' + this.id + '"]').text();
        if (!this.value) missing.push(this.name);
      });
      if (!missing.length) return;                        // all picked: let WooCommerce continue
      e.preventDefault();
      e.stopImmediatePropagation();                       // no general pop-up
      clearMissing();
      $msg.text(core.pickMessage(missing, en, labels)).prop('hidden', false);
      var $first = null;
      missing.forEach(function (name) {
        var $g = $form.find('.memphis-options[data-attribute="' + name + '"]').addClass('is-missing');
        $first = $first || $g;
      });
      if ($first && $first.length && $first[0].getBoundingClientRect().top < 80) {
        $first[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
    $selects.on('change', function () {
      if (this.value) $(this).siblings('.memphis-options').removeClass('is-missing');
      if (!$form.find('.memphis-options.is-missing').length) clearMissing();
    });

    $form.on('woocommerce_variation_has_changed reset_data', refresh);
    refresh();
    setTimeout(previewPartial, 150);   // a colour picked when the page opens: show its photos
  });
});
