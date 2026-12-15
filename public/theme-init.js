(function () {
    try {
        var stored = window.localStorage.getItem('theme');
        var theme = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

        document.documentElement.classList.toggle('dark', theme === 'dark');
        document.documentElement.dataset.theme = theme;

        if (!stored) {
            window.localStorage.setItem('theme', theme);
        }

        document.cookie = 'theme=' + theme + '; path=/; max-age=31536000; samesite=lax';
    } catch (error) {
        var isDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;

        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
    }
})();
