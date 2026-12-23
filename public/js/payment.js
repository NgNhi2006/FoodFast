(() => {
    const root = document.querySelector('[data-payment-page]');
    if (!root) return;

    const statusUrl = root.dataset.statusUrl;
    const timerBox = root.querySelector('[data-payment-timer]');
    const timerDisplay = root.querySelector('[data-timer-display]');
    const subtitle = root.querySelector('[data-payment-subtitle]');
    const paidBox = root.querySelector('[data-state-paid]');
    const paidAmount = root.querySelector('[data-paid-amount]');
    const expiredBox = root.querySelector('[data-state-expired]');
    const pendingGrid = root.querySelector('[data-state-pending]');
    const heading = root.querySelector('h1');

    let remaining = Math.max(0, Number(root.dataset.remaining || 0));
    let isPaid = root.dataset.paid === '1';
    let isCancelled = root.dataset.cancelled === '1';
    let pollTimer = null;
    let countdownTimer = null;

    const formatVnd = (n) => `${Math.round(Number(n) || 0).toLocaleString('vi-VN')}đ`;
    const formatClock = (sec) => {
        const s = Math.max(0, Math.floor(sec));
        return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
    };

    const stopTimers = () => {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        if (countdownTimer) { clearInterval(countdownTimer); countdownTimer = null; }
    };

    const renderTimer = () => {
        if (!timerBox || !timerDisplay || isPaid || isCancelled) return;
        timerDisplay.textContent = formatClock(remaining);
        timerBox.classList.toggle('is-warning', remaining > 0 && remaining <= 120);
        timerBox.classList.toggle('is-expired', remaining <= 0);
        const label = timerBox.querySelector('span');
        if (label) label.textContent = remaining <= 0 ? 'Đã hết hạn' : 'Còn lại';
        if (remaining <= 0 && expiredBox) expiredBox.hidden = false;
    };

    const showPaid = (amount) => {
        isPaid = true;
        stopTimers();
        if (heading) heading.textContent = 'Đã xác nhận thanh toán';
        if (subtitle) subtitle.textContent = 'Bếp Sớm đã ghi nhận thanh toán và đang xử lý đơn hàng của bạn.';
        if (timerBox) timerBox.hidden = true;
        if (expiredBox) expiredBox.hidden = true;
        if (pendingGrid) pendingGrid.hidden = true;
        if (paidAmount && Number.isFinite(amount) && amount > 0) paidAmount.textContent = formatVnd(amount);
        if (paidBox) paidBox.hidden = false;
        const cancelForm = root.querySelector('form[action*="/huy"]');
        if (cancelForm) cancelForm.hidden = true;
    };

    const showCancelled = () => {
        isCancelled = true;
        stopTimers();
        if (heading) heading.textContent = 'Đơn hàng đã hủy';
        if (subtitle) subtitle.textContent = 'Đơn hàng này đã bị hủy hoặc từ chối.';
        if (timerBox) timerBox.hidden = true;
        if (pendingGrid) pendingGrid.hidden = true;
    };

    root.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const value = btn.dataset.copy || '';
            try {
                await navigator.clipboard.writeText(value);
            } catch {
                const ta = document.createElement('textarea');
                ta.value = value;
                document.body.append(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            const orig = btn.textContent;
            btn.textContent = 'Đã chép';
            setTimeout(() => { btn.textContent = orig; }, 1600);
        });
    });

    const pollStatus = async () => {
        if (!statusUrl || isPaid || isCancelled || document.hidden) return;
        try {
            const resp = await fetch(statusUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
                credentials: 'same-origin',
            });
            if (!resp.ok) return;
            const data = await resp.json();
            if (typeof data.remaining_seconds === 'number') {
                remaining = Math.max(0, data.remaining_seconds);
                renderTimer();
            }
            if (data.is_paid) {
                showPaid(Number(data.paid_amount));
            } else if (data.is_cancelled) {
                showCancelled();
            }
        } catch {
            // Silently retry on next tick.
        }
    };

    if (!isPaid && !isCancelled) {
        renderTimer();
        countdownTimer = setInterval(() => {
            if (remaining > 0) {
                remaining -= 1;
                renderTimer();
            }
        }, 1000);
        pollTimer = setInterval(pollStatus, 4000);
    }
})();
