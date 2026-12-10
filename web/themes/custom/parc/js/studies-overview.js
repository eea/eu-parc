(function (Drupal, once) {

  Drupal.behaviors.studiesOverview = {
    attach(context) {
      once('studies-overview', '[data-studies-overview]', context).forEach((root) => {
        const map = root.querySelector('.studies-overview__map');
        const popup = map.querySelector('.studies-overview__popup');
        const paths = map.querySelectorAll('path[data-country]');
        let open = null;

        const closePopup = () => {
          popup.hidden = true;
          paths.forEach((path) => path.classList.remove('is-selected'));
        };

        const toggleGroup = (group) => {
          closePopup();
          if (open) {
            open.classList.remove('is-open');
            open.querySelector('.studies-overview__details').hidden = true;
            const button = open.querySelector('.studies-overview__toggle');
            button.textContent = button.dataset.explore;
            button.setAttribute('aria-expanded', 'false');
          }
          if (open === group) {
            open = null;
            map.hidden = true;
            root.classList.remove('is-exploring');
            return;
          }

          open = group;
          group.classList.add('is-open');
          group.querySelector('.studies-overview__details').hidden = false;
          const button = group.querySelector('.studies-overview__toggle');
          button.textContent = button.dataset.close;
          button.setAttribute('aria-expanded', 'true');

          const bars = group.querySelector('.studies-overview__bars');
          const levels = JSON.parse(bars.dataset.levels);
          paths.forEach((path) => {
            path.dataset.level = levels[path.dataset.country] || '';
          });
          bars.after(map);
          map.hidden = false;
          root.classList.add('is-exploring');
        };

        const showCountry = (code) => {
          closePopup();
          popup.querySelectorAll('.studies-overview__card').forEach((card) => {
            card.hidden = card.dataset.group !== open.dataset.group
              || card.dataset.country !== code;
          });
          map.querySelector(`path[data-country="${code}"]`).classList.add('is-selected');
          popup.hidden = false;
        };

        root.addEventListener('click', (event) => {
          const toggle = event.target.closest('.studies-overview__toggle');
          if (toggle) {
            toggleGroup(toggle.closest('.studies-overview__group'));
            return;
          }

          const pill = event.target.closest('.studies-overview__pill');
          if (pill) {
            const group = pill.closest('.studies-overview__group');
            if (open !== group) {
              toggleGroup(group);
            }
            showCountry(pill.dataset.country);
            return;
          }

          const path = event.target.closest('path[data-level]:not([data-level=""])');
          if (path) {
            showCountry(path.dataset.country);
            return;
          }

          if (!event.target.closest('.studies-overview__card')) {
            closePopup();
          }
        });

        root.addEventListener('keydown', (event) => {
          if (event.key === 'Escape') {
            closePopup();
          }
        });
      });
    },
  };

})(Drupal, once);
