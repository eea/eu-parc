/**
 * Give animated SVGs unique IDs, so that each copy reacts to its own hover.
 */
(function (Drupal, once) {
  let count = 0;

  Drupal.behaviors.parcVectorAnimation = {
    attach: function (context) {
      once('parc-vector-animation', '.field-media', context).forEach(function (el) {
        el.querySelectorAll('svg').forEach(function (svg) {
          if (!svg.querySelector('animate')) {
            return;
          }

          const copy = svg.cloneNode(true);
          const suffix = `_${++count}`;
          const ids = new Set();
          const elements = [copy, ...copy.querySelectorAll('*')];
          elements.forEach((node) => node.id && ids.add(node.id));
          const unique = (id) => ids.has(id) ? id + suffix : id;

          elements.forEach(function (node) {
            Array.from(node.attributes).forEach(function (attr) {
              let value = attr.value;
              if (attr.name === 'id') {
                value = unique(value);
              }
              else if (attr.name === 'begin' || attr.name === 'end') {
                value = value.replace(/([^\s;.]+)(?=\.)/g, unique);
              }
              else if (attr.name.startsWith('aria-')) {
                value = value.replace(/\S+/g, unique);
              }
              else if (attr.localName === 'href' && value.startsWith('#')) {
                value = `#${unique(value.slice(1))}`;
              }
              else {
                value = value.replace(/url\((["']?)#([^"')]+)\1\)/g, (match, quote, id) => `url(#${unique(id)})`);
              }
              if (value !== attr.value) {
                attr.value = value;
              }
            });
          });

          // Animation triggers are bound when the SVG is inserted.
          svg.replaceWith(copy);
        });
      });
    },
  };
})(Drupal, once);
