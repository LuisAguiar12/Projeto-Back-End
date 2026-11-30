<footer class="site-footer">
    <a class="site-footer-monograma" href="./home.php" aria-label="Lewis - início">
        <img src="./image/logo_footer.svg" alt="Lewis">
    </a>
    <p>Mais do que roupas: um estilo de vida.</p>
</footer>
<?php if (basename($_SERVER["SCRIPT_NAME"] ?? "") === "home.php"): ?>
<script src="./js/home.js" defer></script>
<?php endif; ?>
<script src="./js/motion.js" defer></script>
<?php if (basename($_SERVER["SCRIPT_NAME"] ?? "") === "home.php"): ?>
<script src="./js/carrossel-home.js" defer></script>
<?php endif; ?>
<script>
(() => {
    const key = "lewis-scroll-y";
    const saved = sessionStorage.getItem(key);
    if (saved !== null) {
        sessionStorage.removeItem(key);
        requestAnimationFrame(() => window.scrollTo(0, Number(saved)));
    }
    document.addEventListener("submit", (event) => {
        const form = event.target;
        if (form instanceof HTMLFormElement && form.method.toLowerCase() === "post") {
            sessionStorage.setItem(key, String(window.scrollY));
        }
    }, true);
})();
</script>
