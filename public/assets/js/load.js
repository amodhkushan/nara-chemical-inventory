document.addEventListener("DOMContentLoaded", function() {
    const loader = document.getElementById("loader-wrapper");
    if (!loader) return;

    const minDisplayTime = 1500;
    const navEntry = performance.getEntriesByType("navigation")[0];
    const startTime = navEntry ? navEntry.startTime : 0;
    const elapsed = performance.now() - startTime;
    const delay = Math.max(0, minDisplayTime - elapsed);

    setTimeout(() => {
        loader.classList.add("hidden");
        setTimeout(() => { loader.style.display = 'none'; }, 3000);
    }, delay);
});