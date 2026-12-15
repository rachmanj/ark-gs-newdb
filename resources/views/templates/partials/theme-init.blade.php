<script>
(function () {
    var key = 'ark-theme';
    try {
        if (localStorage.getItem(key) === 'dark') {
            document.documentElement.classList.add('dark-mode');
        }
    } catch (e) {}
})();
</script>