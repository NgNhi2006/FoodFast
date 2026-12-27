(function orderDesk(){
    'use strict';
    const $ = (selector, root = document) => root.querySelector(selector);
    const desk = $('[data-order-queue]');
    const panel = $('[data-panel]');
    const narrow = matchMedia('(max-width: 1040px)');
    const back = $('[data-list-back]');
    const list = $('[data-order-list]');
    const dateVN = new Intl.DateTimeFormat('vi-VN', {timeZone: 'Asia/Ho_Chi_Minh', dateStyle: 'short', timeStyle: 'medium'});
    const clockVN = new Intl.DateTimeFormat('vi-VN', {timeZone: 'Asia/Ho_Chi_Minh', timeStyle: 'medium'});
    const amountVN = new Intl.NumberFormat('vi-VN');
    const restored = history.state?.desk;
    let active = null, loading = false, posting = false, polling = false, generation = 0;
    let toastTimeout, pointerDown = false, pointerY = null, forceRefresh = false;
    const orderId = path => path.match(/^\/quan-tri\/orders\/(\d+)\/view$/)?.[1];
    const rowById = id => $(`[data-order-id="${id}"]`);
    const openById = id => rowById(id)?.querySelector('[data-open-order]');
    const selection = () => panel?.querySelector('[data-sheet]');
    function writeState(data) {
        history.replaceState({...history.state, desk: data}, '');
    }
    // Keep the referring list in this history entry only. Never navigate to an arbitrary return URL.
    function safeList(raw) {
        try {
            const url = new URL(raw);
            if (url.origin !== location.origin || url.username || url.password) return;
            if (url.pathname === new URL(back.href).pathname) return url;
            if (back.dataset.reportsList && url.pathname === new URL(back.dataset.reportsList).pathname) return url;
            if (back.dataset.paymentsList && url.pathname === new URL(back.dataset.paymentsList).pathname) return url;
        } catch { /* No trusted referring list */ }
    }
    if (back) {
        const origin = safeList(restored?.source || document.referrer);
        if (origin) {
            writeState({source: origin.href});
            back.href = origin.href;
            if (origin.pathname.endsWith('/payments')) {
                back.textContent = '← Thanh toán / đối soát';
                back.setAttribute('aria-label', 'Trở về danh sách đối soát');
            } else if (origin.pathname.endsWith('/reports')) {
                back.textContent = '← Báo cáo';
                back.setAttribute('aria-label','Trở về báo cáo');
            }
        }
    }
    if (list) {
        // Do not persist customer names, search terms or form contents in storage.
        document.addEventListener('click', event => {
            const link = event.target.closest('a[href]');
            if (!link || link.hasAttribute('data-open-order') || link.origin !== location.origin) return;
            const id = orderId(link.pathname);
            if (!id) return;
            try {
                sessionStorage.setItem('bep-som-desk-position', JSON.stringify({id, y: scrollY, section: list.dataset.orderList}));
            } catch { /* blocked storage does not prevent opening the detail page */ }
        });
        try {
            const source = new URL(document.referrer || location.href);
            const memo = JSON.parse(sessionStorage.getItem('bep-som-desk-position') || 'null');
            if (source.origin === location.origin && orderId(source.pathname) === memo?.id && memo?.section === list.dataset.orderList) {
                sessionStorage.removeItem('bep-som-desk-position');
                requestAnimationFrame(() => window.scrollTo(0, memo.y));
            }
        } catch { /* Use native restoration */ }
    }
    window.addEventListener('beforeprint', () => {
        const stamp = $('[data-print-time]');
        if (stamp) stamp.textContent = dateVN.format(new Date());
    });
    function notify(message, error = false) {
        const box = $('[data-desk-toast]');
        if (!box) return;
        clearTimeout(toastTimeout);
        box.textContent = message;
        box.hidden = false;
        box.classList.toggle('is-error', error);
        toastTimeout = setTimeout(() => {box.hidden = true;}, error ? 7000 : 3600);
    }
    function syncStatus(message, error = false) {
        if (!desk) return;
        const indicator = $('[data-sync]',desk);
        indicator.classList.toggle('is-error', error);
        indicator.textContent = ' · ' + message;
    }
    function maskBackground() {
        if (!panel) return;
        const modal = !!active && narrow.matches;
        document.body.classList.toggle('desk-open-mobile',modal);
        document.querySelectorAll('.desk-body,.desk-top,.admin-topbar,.admin-sidebar,.admin-footer,.skip-link').forEach(el=>el.inert=modal);
        panel.setAttribute('role',modal?'dialog':'region');
        panel.setAttribute('aria-modal',String(modal));
    }
    function highlight() {
        desk.querySelectorAll('[data-order-id]').forEach(row=>row.classList.toggle('is-picked',row.dataset.orderId===active?.id));
        const pin = $('[data-pin]',panel);
        if (pin) pin.hidden = !!rowById(active?.id);
    }
    // Reflowing 5-column rows to a compact list must not move the selected order off screen.
    function changeWidth(show, id) {
        const row = rowById(id);
        const top = row?.getBoundingClientRect().top;
        desk.classList.toggle('has-panel',show);
        if (row && !narrow.matches && scrollY > 0) {
            window.scrollBy({top:row.getBoundingClientRect().top-top,behavior:'instant'});
        }
    }
    function adjustPanel() {
        if (active && !narrow.matches) {
            panel.classList.toggle('is-raised', panel.parentElement.getBoundingClientRect().top < 20);
        }
    }
    function close(detail = active) {
        if (posting || !active) return;
        generation++;
        active = null;
        loading = false;
        panel.hidden = true;
        panel.replaceChildren();
        changeWidth(false,detail.id);
        writeState(null);
        maskBackground();
        highlight();
        const target = openById(detail.id) || $('[data-open-order]',desk) || $('[name=q]',desk);
        target?.focus({preventScroll:true});
        if (target && target.getBoundingClientRect().bottom < 0) target.scrollIntoView({block:'nearest'});
    }
    const request = async (url, headers, options = {}) => {
        const response = await fetch(url, {
            headers: {'X-Requested-With':'XMLHttpRequest', ...headers},cache:'no-store',
            credentials:'same-origin',redirect:'error',signal:AbortSignal.timeout(15000),...options,
        });
        if ([401,403,419].includes(response.status)) throw Error('Không còn phiên hoặc quyền thao tác. Tải lại trang để kiểm tra.');
        return response;
    };
    async function read(url,selector,headers={}) {
        const res = await request(url,{Accept:'text/html',...headers});
        if (!res.ok) throw Error('Không thể tải dữ liệu. Vui lòng thử lại.');
        const doc = new DOMParser().parseFromString(await res.text(),'text/html');
        const node = $(selector,doc);
        if (!node) throw Error('Không đọc được dữ liệu. Kiểm tra phiên đăng nhập.');
        return node;
    }
    async function getSheet(detail) {
        return read(detail.url,`[data-sheet="${detail.id}"]`,{'X-Order-Panel':'1'});
    }
    function paintSheet(sheet,focus) {
        const previous = selection();
        if (!focus && previous && previous.dataset.sheet===sheet.dataset.sheet && previous.dataset.version===sheet.dataset.version) return;
        const savedY = !focus && previous ? $('.desk-sheet-content',previous).scrollTop : 0;
        const expanded = !focus && previous && $('.ops-od-history',previous)?.open;
        const hadFocus = panel.contains(document.activeElement);
        panel.replaceChildren(sheet);
        $('.desk-sheet-content',sheet).scrollTop=savedY;
        if (expanded) $('.ops-od-history',sheet).open=true;
        highlight();
        if (focus || hadFocus) $('[data-panel-close]',panel).focus({preventScroll:true});
    }
    function launch(detail) {
        if (posting) return;
        active = detail;
        writeState({id:detail.id});
        const token=++generation;
        loading=true;
        panel.hidden=false;
        changeWidth(true,detail.id);
        adjustPanel();
        panel.innerHTML='<div class="desk-loading" role="status">Đang tải chi tiết…</div>';
        maskBackground();
        highlight();
        getSheet(detail).then(sheet=>{
            if (generation===token) paintSheet(sheet,true);
        }).catch(()=>{
            if (generation!==token) return;
            panel.innerHTML='<div class="desk-loading" role="alert">Không tải được chi tiết. Kiểm tra kết nối.<a>Mở trang đầy đủ</a><button type="button" data-panel-close class="button button-outline">Đóng</button></div>';
            $('a',panel).href=detail.url;
        }).finally(()=>{if(token===generation) loading=false;});
    }
    function waitLabels() {
        desk.querySelectorAll('[data-wait]').forEach(label=>{
            const elapsed = Math.floor((Date.now()/1000 - Number(label.dataset.wait))/60);
            label.textContent = `Đã chờ ${Math.max(elapsed,0)} phút`;
        });
    }
    function held() {
        return loading || posting || pointerDown || !!$('dialog[open]') || document.hidden;
    }
    function renderRows(next) {
        const results=$('[data-results]',desk);
        const rows=[...results.querySelectorAll('[data-order-id]')];
        const previousFocus=document.activeElement;
        const focusRow=previousFocus?.closest('[data-order-id]');
        const anchor = (pointerY!==null&&rows.find(row=>{
            const box=row.getBoundingClientRect();
            return box.top<=pointerY&&box.bottom>=pointerY;
        })) || focusRow || rows.find(row=>row.getBoundingClientRect().top>=0);
        const newResults=$('[data-results]',next);
        const stable=[anchor,...rows].find(row=>row && row.getBoundingClientRect().bottom>0 && $(`[data-order-id="${row.dataset.orderId}"]`,newResults));
        const oldTop=stable?.getBoundingClientRect().top;
        const oldY=scrollY;
        const previousIndex=rows.indexOf(focusRow);
        // Rows, subtotals and pagination come from one response. Keep focus and the row under the pointer stable.
        results.replaceWith(newResults);
        if(stable && oldY>0) window.scrollBy({top:rowById(stable.dataset.orderId).getBoundingClientRect().top-oldTop,behavior:'instant'});
        if(focusRow) {
            const equivalent=rowById(focusRow.dataset.orderId);
            const currentRows=[...newResults.querySelectorAll('[data-order-id]')];
            const alternate=currentRows[Math.min(previousIndex,currentRows.length-1)];
            const target=equivalent?.querySelector(previousFocus.tagName==='BUTTON'?'button':'[data-open-order]') || alternate?.querySelector('[data-open-order]') || $('[name=q]',desk);
            target?.focus({preventScroll:true});
        }
        highlight();
    }
    async function refresh(force=false) {
        forceRefresh ||= force;
        if (polling || held()) return;
        polling=true;
        const token=generation;
        try {
            const queued = forceRefresh ? null : await request(desk.dataset.url, {Accept:'application/json','X-Order-Queue':'1'});
            if (queued && !queued.ok) throw Error('queue');
            const snapshot = queued && await queued.json();
            if (held() || token!==generation) return;
            let hint='Đã cập nhật '+clockVN.format(new Date());
            if (!snapshot || String(snapshot.revision)!==desk.dataset.revision || String(snapshot.latestId)!==desk.dataset.latestId || String(snapshot.pending)!==desk.dataset.pending) {
                const [next,sheet]=await Promise.all([
                    read(location.href,'[data-order-queue]'),
                    active ? getSheet(active) : null,
                ]);
                if(held()||token!==generation) return;
                const arrived=Number(next.dataset.latestId)>Number(desk.dataset.latestId);
                renderRows(next);
                if (sheet) paintSheet(sheet,false);
                Object.assign(desk.dataset,next.dataset);
                $('[data-pending-link]',desk).textContent=`${desk.dataset.pending} chờ xác nhận`;
                if(arrived) {
                    hint=rowById(desk.dataset.latestId)?'Đã thêm đơn mới':'Có đơn mới ngoài trang lọc';
                    notify(hint);
                }
                forceRefresh=false;
            }
            syncStatus(hint);
            waitLabels();
        } catch {
            syncStatus('Dữ liệu có thể đã cũ. Kiểm tra mạng hoặc đăng nhập lại.',true);
        } finally {polling=false;}
    }

    function submissionError(form, message, errors) {
        let alert = $('[data-submit-error]',form);
        if (!alert) {
            alert = document.createElement('div');
            alert.dataset.submitError='';
            alert.className='desk-stop';
            alert.setAttribute('role','alert');
            alert.tabIndex=-1;
            form.prepend(alert);
        }
        alert.textContent=message;
        const duplicate=errors?.duplicate_order_id?.[0];
        const receipt=errors?.duplicate_receipt_id?.[0];
        if (/^\d+$/.test(duplicate) && /^\d+$/.test(receipt)) {
            const link=document.createElement('a');
            link.href=`/quan-tri/orders/${duplicate}/view#phieu-${receipt}`;
            link.textContent=`Xem phiếu cũ #${receipt}`;
            alert.append(' ',link);
        }
        alert.focus();
        if(desk&&!form.closest('dialog'))notify(message,true);
    }
    async function submit(form,event) {
        event.preventDefault();
        if(posting||loading||event.submitter?.disabled) return;
        const body = new FormData(form);
        const receipt = form.dataset.receipt;
        const payment = body.get('action')==='payment';
        if (receipt) {
            const amount=amountVN.format(Number(body.get('amount')))+'đ';
            const verb=receipt==='refund'?'đã hoàn':'đã nhận';
            if(!window.confirm(`Xác nhận ${verb} ${amount} cho đơn ${form.dataset.code}? Chỉ ghi chứng từ khi tiền đã chuyển thực tế.`)) return;
        } else if (form.dataset.cashConfirm && !window.confirm(form.dataset.cashConfirm)) return;
        const source = form.closest('[data-order-id]')?.querySelector('[data-open-order]');
        const btn=event.submitter || $('button[type=submit]',form);
        const title=btn.textContent;
        const modal=form.closest('dialog');
        const url=form.getAttribute('action');
        let saved=false;
        generation++;
        posting=true;
        form.setAttribute('aria-busy','true');
        btn.disabled=true;
        btn.textContent='Đang lưu…';
        form.querySelector('[data-submit-error]')?.remove();
        try {
            const response=await request(url,{Accept:'application/json','X-Order-Desk':'1'},{method:'POST',body});
            const payload=await response.json().catch(()=>null);
            if (response.status===422) {
                const errors=payload?.errors;
                const message=Object.entries(errors || {}).filter(([name])=>!name.startsWith('duplicate_')).flatMap(([,items])=>items).join(' ');
                submissionError(form,message||payload?.message||'Kiểm tra thông tin và thử lại.',errors);
                forceRefresh=true;
                return;
            }
            if(!response.ok || !payload?.ok) throw Error('not-confirmed');
            saved=true;
            modal?.close();
            if(!desk) {
                location.reload();
                return;
            }
            const detail=source ? {id:orderId(source.pathname),url:source.href} : active;
            if (detail) {
                active=detail;
                writeState({id:detail.id});
                const [next,sheet]=await Promise.all([read(location.href,'[data-order-queue]'),getSheet(detail)]);
                panel.hidden=false;
                changeWidth(true,detail.id);
                adjustPanel();
                maskBackground();
                renderRows(next);
                paintSheet(sheet,true);
                Object.assign(desk.dataset,next.dataset);
                $('[data-pending-link]',desk).textContent=`${desk.dataset.pending} chờ xác nhận`;
                syncStatus('Đã cập nhật '+clockVN.format(new Date()));
                const label=$('.desk-sheet-head .ops-status',sheet)?.textContent;
                notify(`${$('h2',sheet).textContent} · ${payment?(body.get('direction')==='refund'?'Đã ghi hoàn tiền':'Đã ghi thu'):label}`);
            }
        } catch(error) {
            forceRefresh=true;
            const message=saved?'Đã lưu nhưng chưa tải được trạng thái mới. Hãy làm mới trước khi thao tác tiếp.':
                error.message.startsWith('Không còn phiên')?error.message:'Chưa xác minh được kết quả. Kiểm tra trạng thái và chứng từ trước khi thử lại.';
            submissionError(form,message);
            syncStatus(message,true);
        } finally {
            posting=false;
            if(!saved){
                form.removeAttribute('aria-busy');
                btn.disabled=false;
                btn.textContent=title;
            }
            if(forceRefresh&&desk&&!held())refresh(true);
        }
    }
    document.addEventListener('submit',event=>{
        const form = event.target.closest('form[data-desk-form]');
        if (form) submit(form,event);
    },true);
    document.addEventListener('input',event=>{
        const form=event.target.closest('form[data-receipt]');
        if (!form) return;
        const proof=$('[name=verified]',form);
        if (proof && ['amount','reference'].includes(event.target.name)) proof.checked=false;
        $('[data-submit-error]',form)?.remove();
    });
    if(!desk)return;
    desk.addEventListener('click',event=>{
        const link=event.target.closest('[data-open-order]');
        if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            const id=orderId(link.pathname);
            if (!id || link.origin!==location.origin)return;
            event.preventDefault();
            launch({id,url:link.href});
            return;
        }
        if(event.target.closest('[data-panel-close]')) close();
        if(event.target.closest('[data-refresh]')) {
            event.preventDefault();
            syncStatus('Đang tải…');
            refresh(true);
        }
        const opener=event.target.closest('[data-od-open]');
        if(opener&&!posting)document.getElementById(opener.dataset.odOpen)?.showModal();
        if(event.target.closest('[data-od-close]')&&!posting) event.target.closest('dialog')?.close();
    });
    document.addEventListener('keydown',event=>{
        if (event.key==='Escape' && active && !$('dialog[open]')) {
            event.preventDefault();
            close();
        }
    });
    document.addEventListener('pointerdown',()=>{pointerDown=true;});
    document.addEventListener('pointermove',event=>{pointerY=event.clientY;},{passive:true});
    ['pointerup','pointercancel','blur'].forEach(type=>window.addEventListener(type,()=>{pointerDown=false;}));
    narrow.addEventListener('change',maskBackground);
    window.addEventListener('scroll',adjustPanel,{passive:true});
    const currentTab=$('.desk-quick [aria-current=true]');
    if(currentTab && currentTab.getBoundingClientRect().right>currentTab.parentElement.getBoundingClientRect().right)
        currentTab.parentElement.scrollLeft=currentTab.offsetLeft-currentTab.parentElement.offsetLeft;
    if (/^\d+$/.test(restored?.id)) launch({id:restored.id,url:`${desk.dataset.url}/${restored.id}/view`});
    setInterval(()=>refresh(),6000);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});
    window.addEventListener('online',()=>refresh(true));
    window.addEventListener('offline',()=>syncStatus('Mất kết nối. Dữ liệu có thể đã cũ.',true));
    window.addEventListener('pageshow',event=>{if(event.persisted)refresh(true);});
})();
