(() => {
    const board = document.querySelector('[data-kitchen]');
    const status = document.querySelector('[data-kitchen-update]');
    const sound = document.querySelector('[data-kitchen-sound]');
    const toast = document.querySelector('[data-kds-toast]');
    const tabs = [...document.querySelectorAll('[data-kds-filter]')];
    const cards = node => [...node.querySelectorAll('[data-kds-card]')];
    let group = sessionStorage.getItem('kds-filter') || 'all';
    if (!tabs.some(t => t.dataset.kdsFilter === group)) group = 'all';
    let audio, timer, pending, generation = 0, writing = false;

    function notify(message, error = false) {
        clearTimeout(timer);
        toast.classList.toggle('is-error', error);
        toast.textContent = message;
        toast.hidden = false;
        timer = setTimeout(() => toast.hidden = true, error ? 7000 : 3000);
    }
    sound.onclick = async () => {
        try {
            if (audio) {
                await audio.close();
                audio = null;
            } else {
                audio = new AudioContext();
                await audio.resume();
            }
            sound.textContent = audio ? 'Âm báo bật' : 'Âm báo tắt';
            sound.setAttribute('aria-pressed', String(!!audio));
        } catch { notify('Trình duyệt không cho bật âm báo.', true); }
    };
    function ring() {
        if (!audio) return;
        const oscillator = audio.createOscillator(), gain = audio.createGain();
        gain.gain.setValueAtTime(.12, audio.currentTime);
        gain.gain.exponentialRampToValueAtTime(.001, audio.currentTime + .3);
        oscillator.connect(gain).connect(audio.destination);
        oscillator.start();
        oscillator.stop(audio.currentTime + .3);
    }
    function filter() {
        tabs.forEach(t => {
            const active = t.dataset.kdsFilter === group;
            t.classList.toggle('is-active', active);
            t.setAttribute('aria-pressed', String(active));
        });
        const list = cards(board);
        list.forEach(c => c.hidden = group !== 'all' && c.dataset.kdsGroup !== group);
        board.querySelector('[data-kds-empty]').hidden = list.some(c => !c.hidden);
    }
    tabs.forEach(t => t.onclick = () => {
        group = t.dataset.kdsFilter;
        sessionStorage.setItem('kds-filter', group);
        filter();
    });
    board.addEventListener('change', e => {
        const key = e.target.dataset.kdsCheck;
        if (key) e.target.checked ? localStorage.setItem(key, '1') : localStorage.removeItem(key);
    });
    function checks() {
        board.querySelectorAll('[data-kds-check]').forEach(c => c.checked = localStorage.getItem(c.dataset.kdsCheck) === '1');
    }
    checks();
    filter();

    function reconcile(doc) {
        const other = doc.querySelector('[data-kitchen]');
        if (!other) throw Error();
        const incoming = cards(other);
        const previous = new Map(cards(board).map(c => [c.dataset.kdsId, c]));
        const ids = new Set(incoming.map(c => c.dataset.kdsId));
        if (ids.size !== incoming.length) throw Error();
        const totals = {};
        doc.querySelectorAll('[data-kds-count]').forEach(n => {
            const tag = n.dataset.kdsCount;
            totals[tag] = incoming.filter(c => tag === 'all' || c.dataset.kdsGroup === tag).length;
            if (totals[tag] !== Number(n.textContent)) throw Error();
        });
        let added = 0;
        const focus = document.activeElement;
        const anchor = cards(board).find(c => !c.hidden && c.getBoundingClientRect().bottom > 0 && ids.has(c.dataset.kdsId));
        const y = anchor?.getBoundingClientRect().top;
        const empty = board.querySelector('[data-kds-empty]');
        for (const card of incoming) {
            const id = card.dataset.kdsId, old = previous.get(id);
            if (!old) {
                empty.before(card);
                if (card.dataset.kdsGroup === 'confirmed') added++;
            } else if (card.dataset.version !== old.dataset.version ||
                    card.dataset.kdsGroup !== old.dataset.kdsGroup ||
                    !!card.querySelector('form') !== !!old.querySelector('form')) {
                old.replaceWith(card);
                if (old.contains(focus)) card.focus({preventScroll:true});
            } else {
                old.querySelector('[data-kds-time-pill]').textContent = card.querySelector('[data-kds-time-pill]').textContent;
            }
        }
        previous.forEach((card,id) => {
            if (!ids.has(id)) {
                card.querySelectorAll('[data-kds-check]').forEach(c => localStorage.removeItem(c.dataset.kdsCheck));
                card.remove();
            }
        });
        const shown = new Map(cards(board).map(c => [c.dataset.kdsId,c.dataset.version]));
        if (shown.size !== ids.size || incoming.some(c => shown.get(c.dataset.kdsId) !== c.dataset.version)) throw Error();
        checks();
        filter();
        if (anchor?.isConnected && window.scrollY) window.scrollBy(0, anchor.getBoundingClientRect().top - y);
        document.querySelectorAll('[data-kds-count]').forEach(n => n.textContent = totals[n.dataset.kdsCount]);
        document.querySelector('[data-kds-header-count]').textContent = (totals.confirmed + totals.preparing) + ' cần làm';
        board.dataset.signature = other.dataset.signature;
        status.classList.remove('is-stale');
        status.textContent = doc.querySelector('[data-kitchen-update]').textContent;
        if (added) { notify(added + ' đơn mới ở mục Chờ làm'); ring(); }
    }
    async function refresh() {
        if (pending || writing) return;
        const ticket = ++generation;
        const controller = pending = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const result = await fetch(location.href, {cache:'no-store', signal:controller.signal});
            if (!result.ok || result.redirected) throw Error();
            const html = await result.text();
            if (ticket === generation) reconcile(new DOMParser().parseFromString(html, 'text/html'));
        } catch {
            if (ticket === generation) {
                status.classList.add('is-stale');
                status.textContent = 'Dữ liệu có thể đã cũ. Đang thử lại, nếu cần hãy chọn Làm mới.';
            }
        } finally {
            clearTimeout(timeout);
            if (pending === controller) pending = null;
        }
    }
    board.addEventListener('submit', async e => {
        const form = e.target.closest('[data-kds-transition]');
        if (!form) return;
        e.preventDefault();
        if (writing) { notify("Đang lưu đơn trước. Vui lòng bấm lại sau giây lát.", true); return; }
        writing = true;
        generation++;
        pending?.abort();
        pending = null;
        const button = form.querySelector('button');
        button.disabled = true;
        form.setAttribute('aria-busy', 'true');
        try {
            const result = await fetch(form.getAttribute("action"), {method:'POST', body:new FormData(form),
                headers:{'X-KDS-Ajax':'1', Accept:'application/json'}, signal:AbortSignal.timeout(15000)});
            const data = await result.json();
            if (!result.ok || !data.ok) notify(data.errors?.order?.[0] || 'Không thể cập nhật. Kiểm tra lại trạng thái đơn.', true);
            else notify(data.message);
        } catch {
            notify('Chưa kiểm chứng được kết quả. Kiểm tra lại thẻ đơn trước khi thử tiếp.',true);
        } finally {
            writing = false;
            await refresh();
            button.disabled = false;
            form.removeAttribute('aria-busy');
        }
    });
    window.addEventListener('online', refresh);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    setInterval(() => { if (!document.hidden) refresh(); }, 5000);
})();
