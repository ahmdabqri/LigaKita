/* Countdown to the match in #countdown (data-kickoff = Y-m-d\TH:i:s).
 * Used by the home page and the tournament Overview (scoreboard in portal.php [H]). */
(() => {
    const el = document.getElementById('countdown');
    if (!el) return;
    const kick = new Date(el.dataset.kickoff).getTime();
    const tick = () => {
        const s = Math.floor((kick - Date.now()) / 1000);
        if (s <= 0) { el.textContent = 'Kick-off'; return; }
        const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
        el.innerHTML = (d ? `<b>${d}</b>d ` : '') + `<b>${String(h).padStart(2, '0')}</b>h <b>${String(m).padStart(2, '0')}</b>m`;
    };
    tick();
    setInterval(tick, 30000);
})();
