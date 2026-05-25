(function () {
  'use strict';

  var feed = document.getElementById('listing-feed');
  var sectorSelect = document.getElementById('filter-sector');
  var sortSelect = document.getElementById('filter-sort');
  var countEl = document.getElementById('listing-count');
  var countLabel = document.getElementById('listing-count-label');
  var emptyEl = document.getElementById('listing-empty');

  if (!feed || !sectorSelect || !sortSelect) {
    return;
  }

  var cards = Array.prototype.slice.call(feed.querySelectorAll('.listing-card'));

  function setCardVisible(card, visible) {
    card.hidden = !visible;
    card.classList.toggle('listing-card--filtered-out', !visible);
  }

  function applyFilters() {
    var sector = sectorSelect.value;
    var sort = sortSelect.value;
    var visible = [];

    cards.forEach(function (card) {
      var cardSector = card.getAttribute('data-sector') || '';
      var match = sector === '' || cardSector === sector;
      setCardVisible(card, match);
      if (match) {
        visible.push(card);
      }
    });

    visible.sort(function (a, b) {
      var priceA = parseFloat(a.getAttribute('data-price') || '0');
      var priceB = parseFloat(b.getAttribute('data-price') || '0');
      var sectorA = a.getAttribute('data-sector') || '';
      var sectorB = b.getAttribute('data-sector') || '';

      if (sort === 'price-desc') {
        return priceB - priceA;
      }
      if (sort === 'sector') {
        return sectorA.localeCompare(sectorB, 'es');
      }
      return priceA - priceB;
    });

    visible.forEach(function (card) {
      feed.appendChild(card);
    });

    var n = visible.length;
    if (countEl) {
      countEl.textContent = String(n);
    }
    if (countLabel) {
      countLabel.textContent = n === 1 ? ' listado' : ' listados';
    }
    if (emptyEl) {
      emptyEl.classList.toggle('hidden', n > 0);
    }
  }

  sectorSelect.addEventListener('change', applyFilters);
  sortSelect.addEventListener('change', applyFilters);

  applyFilters();
})();
