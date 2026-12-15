                (function() {
                    try { localStorage.removeItem('siakad_saved_creds'); } catch (e) {}
                    var dl = document.getElementById('usernameHistory');
                    function escOpt(v) {
                        return typeof escapeHtml === 'function' ? escapeHtml(v) : String(v || '').replace(/[&<>"']/g, function(c) {
                            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];
                        });
                    }
                    function render() {
                        if (!dl) return;
                        var h = JSON.parse(localStorage.getItem('siakad_login_history') || '[]');
                        dl.innerHTML = h.map(function(u) { return '<option value="' + escOpt(u) + '"></option>'; }).join('');
                    }
                    render();
                    try {
                        var h2 = JSON.parse(localStorage.getItem('siakad_login_history') || '[]');
                        var inp = document.getElementById('username');
                        if (h2.length > 0 && inp && !inp.value) inp.value = h2[0];
                    } catch (e) {}
                    window.addEventListener('storage', render);
                    window._saveLoginHistory = function(u) {
                        if (!u) return;
                        var h = JSON.parse(localStorage.getItem('siakad_login_history') || '[]');
                        h = h.filter(function(x) { return x.toLowerCase() !== u.toLowerCase(); });
                        h.unshift(u);
                        h = h.slice(0, 10);
                        localStorage.setItem('siakad_login_history', JSON.stringify(h));
                        render();
                    };
                })();
