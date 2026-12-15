(function() {
  try {
    var saved = localStorage.getItem('siakad_theme');
    if (saved === 'dark') {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }
  } catch (e) {}

  function activateAsyncStyles() {
    var links = document.querySelectorAll('link[data-async-style="1"]');
    for (var i = 0; i < links.length; i++) {
      (function(el) {
        if (el.media === 'all') return;
        if (el.sheet) {
          el.media = 'all';
        } else {
          el.addEventListener('load', function() { el.media = 'all'; });
        }
      })(links[i]);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', activateAsyncStyles);
  } else {
    activateAsyncStyles();
  }
})();
