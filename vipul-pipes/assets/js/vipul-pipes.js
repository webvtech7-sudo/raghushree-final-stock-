/**
 * VIPUL Pipes — Interactive Section Enhancements
 * 1. Product Identification Guide sticky navigator + scroll-spy sync
 * 2. Product Range category filter + jump-to-filter links
 * 3. Interactive "Choose the Right Pipe" visual selector
 */
(function () {
  'use strict';

  function initVipulPage() {
    initIdentificationGuide();
    initProductFilters();
    initPipeSelector();
  }

  /* 1. Identification Guide — Sticky Left Navigator + Scroll Sync */
  function initIdentificationGuide() {
    var root = document.querySelector('[data-vipul-id-guide]');
    if (!root) {
      return;
    }

    var buttons = Array.prototype.slice.call(root.querySelectorAll('[data-vipul-scroll-target]'));
    var cards = Array.prototype.slice.call(root.querySelectorAll('[data-vipul-check-card]'));

    function setActive(targetId) {
      buttons.forEach(function (btn) {
        var active = btn.getAttribute('data-vipul-scroll-target') === targetId;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-current', active ? 'step' : 'false');
      });
    }

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var targetId = btn.getAttribute('data-vipul-scroll-target');
        var target = targetId ? document.getElementById(targetId) : null;
        if (target) {
          setActive(targetId);
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });

    if ('IntersectionObserver' in window && cards.length > 0) {
      var observer = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting && entry.target.id) {
              setActive(entry.target.id);
            }
          });
        },
        {
          rootMargin: '-25% 0px -55% 0px',
          threshold: 0.1,
        }
      );

      cards.forEach(function (card) {
        observer.observe(card);
      });
    }
  }

  /* 2. Product Range Category Filter + Jump Links */
  function initProductFilters() {
    var filterBar = document.querySelector('[data-vipul-filter-bar]');
    var grid = document.querySelector('[data-vipul-product-grid]');
    if (!filterBar || !grid) {
      return;
    }

    var pills = Array.prototype.slice.call(filterBar.querySelectorAll('[data-vipul-filter]'));
    var cards = Array.prototype.slice.call(grid.querySelectorAll('[data-vipul-product-card]'));

    function applyFilter(category) {
      pills.forEach(function (pill) {
        var isMatch = pill.getAttribute('data-vipul-filter') === category;
        pill.classList.toggle('is-active', isMatch);
        pill.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
      });

      cards.forEach(function (card) {
        var cardCat = card.getAttribute('data-category');
        if (category === 'all' || cardCat === category) {
          card.removeAttribute('hidden');
        } else {
          card.setAttribute('hidden', '');
        }
      });
    }

    pills.forEach(function (pill) {
      pill.addEventListener('click', function () {
        applyFilter(pill.getAttribute('data-vipul-filter') || 'all');
      });
    });

    var jumpLinks = document.querySelectorAll('[data-vipul-jump-filter]');
    Array.prototype.forEach.call(jumpLinks, function (link) {
      link.addEventListener('click', function () {
        var targetCat = link.getAttribute('data-vipul-jump-filter');
        if (targetCat) {
          applyFilter(targetCat);
        }
      });
    });
  }

  /* 3. Interactive "Choose the Right Pipe" Selector */
  function initPipeSelector() {
    var root = document.querySelector('[data-vipul-selector]');
    if (!root) {
      return;
    }

    var choices = Array.prototype.slice.call(root.querySelectorAll('[data-vipul-choice]'));
    var results = Array.prototype.slice.call(root.querySelectorAll('[data-vipul-result]'));

    function selectChoice(key) {
      choices.forEach(function (btn) {
        var active = btn.getAttribute('data-vipul-choice') === key;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-checked', active ? 'true' : 'false');
      });

      results.forEach(function (panel) {
        var active = panel.getAttribute('data-vipul-result') === key;
        panel.classList.toggle('is-active', active);
        if (active) {
          panel.removeAttribute('hidden');
        } else {
          panel.setAttribute('hidden', '');
        }
      });
    }

    choices.forEach(function (btn) {
      btn.addEventListener('click', function () {
        selectChoice(btn.getAttribute('data-vipul-choice'));
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initVipulPage);
  } else {
    initVipulPage();
  }
})();
