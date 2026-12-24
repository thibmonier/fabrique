// Theme choice (DES-02): kept from one visit to the next in localStorage. Only the theme name is
// stored there; no token or personal data ever goes to localStorage (rule 11).
(function () {
    var root = document.documentElement;
    var stored = null;
    try { stored = window.localStorage.getItem('theme'); } catch (e) { stored = null; }
    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    var theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');

    function apply(value) {
        root.setAttribute('data-theme', value);
        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.setAttribute('aria-pressed', value === 'dark' ? 'true' : 'false');
            button.textContent = value === 'dark' ? 'Thème clair' : 'Thème sombre';
        });
    }

    apply(theme);
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            theme = theme === 'dark' ? 'light' : 'dark';
            try { window.localStorage.setItem('theme', theme); } catch (e) { /* private mode: keep it for this page only */ }
            apply(theme);
        });
    });
})();
