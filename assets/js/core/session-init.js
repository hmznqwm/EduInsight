(function() {
  var scriptEl = document.currentScript;
  var serverLoggedIn = !!(scriptEl && scriptEl.dataset && scriptEl.dataset.serverLoggedIn === '1');
  var roles = ['admin', 'guru', 'walikelas', 'kepsek', 'wakel', 'sekretaris', 'inventaris', 'pencatat', 'bendahara', 'siswa', 'alumni'];
  var valid = false;
  try {
    var s = localStorage.getItem('absensiAppSession');
    if (s) {
      var d = JSON.parse(s);
      if (d && d.success === true && roles.indexOf(d.role) > -1) valid = true;
    }
  } catch (e) {}
  if (serverLoggedIn && valid) {
    document.write('<style>#loginPage{display:none}#dashboardContainer{display:flex!important}</style>');
  } else {
    document.write('<style>#dashboardContainer{display:none}</style>');
  }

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
})();
