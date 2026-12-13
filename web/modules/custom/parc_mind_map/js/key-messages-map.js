((Drupal, once) => {
  Drupal.behaviors.keyMessagesMap = {
    attach(context) {
      once('key-messages-map', 'iframe.key-messages-map', context).forEach((iframe) => {
        // The map fills what the header leaves of the screen.
        const fit = () => {
          const top = iframe.getBoundingClientRect().top + window.scrollY;
          iframe.style.setProperty('--kmm-top', `${top}px`);
        };
        fit();
        window.addEventListener('load', fit);
        window.addEventListener('resize', fit);

        // The map keeps its view in its own address: mirror it in the page's.
        iframe.addEventListener('load', () => {
          const { history, location } = iframe.contentWindow;
          const mirror = () => window.history.replaceState(
            window.history.state, '',
            window.location.pathname + location.search + window.location.hash,
          );
          ['pushState', 'replaceState'].forEach((method) => {
            const original = history[method].bind(history);
            history[method] = (...args) => {
              original(...args);
              mirror();
            };
          });
          iframe.contentWindow.addEventListener('popstate', mirror);
          mirror();
        });
        iframe.src = iframe.dataset.src + window.location.search;
      });
    },
  };
})(Drupal, once);
