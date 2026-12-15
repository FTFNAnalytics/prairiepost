/* Progressive-enhancement interactive controls for .pp-tl historical timelines.
   Zero dependencies; only activates when a .pp-tl container exists on the page. */
(function () {
  var timelines = document.querySelectorAll('.pp-tl');
  if (!timelines.length) return;

  timelines.forEach(function (tl) {
    var eras = Array.prototype.slice.call(tl.querySelectorAll('.pp-tl-era'));
    var items = Array.prototype.slice.call(tl.querySelectorAll('details.pp-tl-item'));
    if (!items.length) return;

    var bar = document.createElement('div');
    bar.className = 'pp-tl-controls';

    // Top row: search input + expand/collapse + live count
    var topRow = document.createElement('div');
    topRow.className = 'pp-tl-toolbar';

    var search = document.createElement('input');
    search.type = 'search';
    search.className = 'pp-tl-search';
    search.placeholder = 'Filter by year, person, place, or event…';
    search.setAttribute('aria-label', 'Filter timeline');

    var toggleAll = document.createElement('button');
    toggleAll.type = 'button';
    toggleAll.className = 'pp-tl-action';
    toggleAll.textContent = 'Expand all';

    var count = document.createElement('span');
    count.className = 'pp-tl-count';

    topRow.appendChild(search);
    topRow.appendChild(toggleAll);
    topRow.appendChild(count);
    bar.appendChild(topRow);

    // Era filter pills
    var activeEra = 'all';
    if (eras.length > 1) {
      var pills = document.createElement('div');
      pills.className = 'pp-tl-pills';

      var mkPill = function (label, key) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pp-tl-pill' + (key === 'all' ? ' is-active' : '');
        btn.textContent = label;
        btn.addEventListener('click', function () {
          activeEra = key;
          pills.querySelectorAll('.pp-tl-pill').forEach(function (b) {
            b.classList.toggle('is-active', b === btn);
          });
          applyFilter();
        });
        pills.appendChild(btn);
      };

      mkPill('All Eras', 'all');
      eras.forEach(function (era, idx) {
        var h = era.querySelector('.pp-tl-era-title, h2, h3');
        var label = h ? h.textContent.trim() : ('Era ' + (idx + 1));
        era.setAttribute('data-era-idx', String(idx));
        mkPill(label, String(idx));
      });
      bar.appendChild(pills);
    }

    var emptyMsg = document.createElement('p');
    emptyMsg.className = 'pp-tl-empty';
    emptyMsg.textContent = 'No milestones match that filter.';
    emptyMsg.hidden = true;

    tl.insertBefore(bar, tl.firstChild);
    tl.appendChild(emptyMsg);

    var allOpen = false;
    toggleAll.addEventListener('click', function () {
      allOpen = !allOpen;
      items.forEach(function (d) {
        if (!d.hidden) d.open = allOpen;
      });
      toggleAll.textContent = allOpen ? 'Collapse all' : 'Expand all';
    });

    function applyFilter() {
      var q = search.value.trim().toLowerCase();
      var shown = 0;

      eras.forEach(function (era) {
        var eraKey = era.getAttribute('data-era-idx');
        var eraMatch = (activeEra === 'all' || activeEra === eraKey);
        var eraShown = 0;
        era.querySelectorAll('details.pp-tl-item').forEach(function (item) {
          var textMatch = !q || item.textContent.toLowerCase().indexOf(q) !== -1;
          var vis = eraMatch && textMatch;
          item.hidden = !vis;
          if (vis) {
            eraShown++;
            shown++;
            if (q) item.open = true;
          }
        });
        era.hidden = (eraShown === 0);
      });

      if (!eras.length) {
        items.forEach(function (item) {
          var vis = !q || item.textContent.toLowerCase().indexOf(q) !== -1;
          item.hidden = !vis;
          if (vis) shown++;
        });
      }

      count.textContent = shown + ' of ' + items.length + ' milestones';
      emptyMsg.hidden = (shown > 0);
    }

    search.addEventListener('input', applyFilter);
    applyFilter();
  });
})();
