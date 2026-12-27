(() => {
    let busy = false;
    const live = document.querySelector('[data-shift-status]');
    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        const prev = document.querySelector('[data-shift]');
        try {
            const response = await fetch(location.href, {cache:'no-store', headers:{'X-Dashboard-Queue':'1'}, signal:AbortSignal.timeout(9000)});
            if (!response.ok || response.redirected) throw Error();
            const next = new DOMParser().parseFromString(await response.text(),'text/html').querySelector('[data-shift]');
            if (!next) throw Error();
            const count = node => node.querySelector('[data-pill="pending"]').textContent;
            if (count(next) !== count(prev)) live.textContent = count(next) + ' đơn chờ xác nhận';
            const y = prev.querySelector('.shift-stream')?.scrollTop;
            const focused = document.activeElement;
            const target = prev.contains(focused) && focused.getAttribute('href');
            const streamFocus = focused.matches('.shift-stream');
            prev.replaceWith(next);
            const stream = next.querySelector('.shift-stream');
            if (stream && y) stream.scrollTop = y;
            if (streamFocus) stream?.focus({preventScroll:true});
            if (target) [...next.querySelectorAll('a')].find(a => a.getAttribute('href') === target)?.focus({preventScroll:true});
        } catch {
            const el = prev.querySelector('[data-fresh]');
            el.classList.add('is-stale');
            el.textContent = 'Dữ liệu cũ · Đang kết nối lại';
            live.textContent = el.textContent;
        } finally { busy = false; }
    }
    window.addEventListener('online', refresh);
    document.addEventListener('visibilitychange', refresh);
    document.addEventListener('shift-refresh', refresh);
    setInterval(refresh, 5000);
})();
