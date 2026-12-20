// Pure logic for the size/colour buttons. Loaded in the browser (window.MemphisVariationCore) and in Node tests.
(function (root) {
  function matches(variation, selections, skipAttr) {
    return Object.keys(selections).every(function (attr) {
      if (attr === skipAttr || !selections[attr]) return true;
      var value = variation.attributes[attr];
      return value === '' || value === undefined || value === selections[attr];
    });
  }

  // For each value of `attr`, is there an in-stock variation with that value that fits the other selections?
  function optionStates(variations, attr, values, selections) {
    return values.map(function (value) {
      var available = variations.some(function (variation) {
        var own = variation.attributes[attr];
        return variation.is_in_stock && (own === '' || own === value) && matches(variation, selections, attr);
      });
      return { value: value, available: available };
    });
  }

  // The message shown when Add to cart is pressed with options still unpicked.
  // missing: attribute names like "attribute_pa_size"; labels: attribute name -> its label on the page.
  function pickMessage(missing, en, labels) {
    if (!missing.length) return '';
    var size = /size|noumero|megethos/i, colour = /colou?r|xroma|chroma/i;
    var words = missing.map(function (attr) {
      if (size.test(attr)) return { k: 2, el: 'νούμερο', en: 'a size' };
      if (colour.test(attr)) return { k: 1, el: 'χρώμα', en: 'a colour' };
      var l = String((labels && labels[attr]) || attr.replace(/^attribute_(pa_)?/, '').replace(/[-_]/g, ' ')).trim().toLowerCase();
      return { k: 3, el: l, en: (/^[aeiou]/.test(l) ? 'an ' : 'a ') + l };
    }).sort(function (a, b) { return a.k - b.k; });
    var list = function (key, and) {
      var w = words.map(function (x) { return x[key]; });
      return w.length > 1 ? w.slice(0, -1).join(', ') + ' ' + and + ' ' + w[w.length - 1] : w[0];
    };
    return en ? 'Please pick ' + list('en', 'and') : 'Παρακαλώ επιλέξτε ' + list('el', 'και');
  }

  var api = { optionStates: optionStates, pickMessage: pickMessage };
  if (typeof module === 'object' && module.exports) module.exports = api;
  else root.MemphisVariationCore = api;
})(this);
