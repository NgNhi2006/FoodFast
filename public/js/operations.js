const navigation = document.querySelector('.ops-navigation');
const orderFilters=document.querySelector('[data-order-filters]');
if(orderFilters && matchMedia('(max-width:550px)').matches)orderFilters.open=false;
matchMedia('(max-width:550px)').addEventListener('change',event=>{if(orderFilters)orderFilters.open=!event.matches;});
const access=JSON.parse(document.body.dataset.opsAccess||'{}');
document.querySelectorAll('form[method=post]').forEach(form=>{
    const path=new URL(form.getAttribute('action')||location.href,location.href).pathname.split('/').filter(Boolean);
    if(path[0]!=='quan-tri')return;
    let section=path[1],ability='write';const action=form.querySelector('[name=action]')?.value;
    if(action==='payment'){section='payments';ability='collect';}
    else if(['staff','settings'].includes(section))ability='configure';
    else if(['them','new'].includes(path[2]) || action==='duplicate' || (section==='media' && path[2]==='save') || (section==='promotions' && path[2]==='save' && !form.querySelector('[name=editing]')) || (action==='post_save' && !form.querySelector('[name=post_id]')))ability='create';
    else if(path[3]==='xoa' || action==='delete')ability='delete';
    if(access[section]?.[ability]===false){
        const fields=document.createElement('fieldset');fields.disabled=true;fields.title='Tài khoản của bạn chưa được cấp quyền cho thao tác này.';
        while(form.firstChild)fields.append(form.firstChild);form.append(fields);
        form.setAttribute('aria-label','Chỉ xem · chưa được cấp quyền thao tác');
    }
});
if (navigation && matchMedia('(max-width:820px)').matches) navigation.open = false;
matchMedia('(max-width:820px)').addEventListener('change',event=>{if(navigation)navigation.open=!event.matches;});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && navigation?.open && matchMedia('(max-width:820px)').matches) {
        navigation.open = false;
        navigation.querySelector('summary').focus();
    }
});
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
const bulkForm=document.querySelector('#product-bulk');
if(bulkForm)document.querySelectorAll('[data-bulk-name]').forEach(input=>input.addEventListener('change',()=>{
    const selected=[...document.querySelectorAll('[data-bulk-name]:checked')].map(el=>el.dataset.bulkName);
    document.querySelector('[data-bulk-count]').textContent=`Đã chọn ${selected.length} món trên trang này`;
    bulkForm.dataset.confirm=`Áp dụng thay đổi cho ${selected.length} món: ${selected.join(', ')}? Đơn cũ được giữ nguyên.`;
}));
// Preserve the list URL, including filters and pagination, on a detail round trip.
if (document.querySelector('.ops-order-table') && !location.pathname.endsWith('/view')) sessionStorage.setItem('bep-som-order-list',location.href);
const back = document.querySelector('[data-list-back]'), list = sessionStorage.getItem('bep-som-order-list');
if (back && list) { const url = new URL(list); if(url.origin===location.origin && url.pathname==='/quan-tri/orders') back.href=url.href; }

const orderQueue = document.querySelector('[data-order-queue]');
if (orderQueue) {
    const message = orderQueue.querySelector('[data-order-queue-message]');
    const latestId = Number(orderQueue.dataset.latestId);
    const pending = Number(orderQueue.dataset.pending);
    let checking = false;
    let hasNewOrder = false;

    const checkQueue = async () => {
        if (document.hidden || checking) return;
        checking = true;
        try {
            const response = await fetch(orderQueue.dataset.url, {
                headers: { 'X-Order-Queue': '1', Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok || response.redirected) throw new Error('queue');
            const current = await response.json();
            hasNewOrder ||= current.latestId > latestId;
            const changed = hasNewOrder || current.pending !== pending;
            orderQueue.classList.toggle('ops-has-update', changed);
            const count = `Có ${current.pending} đơn chờ xác nhận trong cửa hàng.`;
            const text = hasNewOrder
                ? `Có đơn mới. ${count} Làm mới để xem theo bộ lọc hiện tại.`
                : changed ? `${count} Hàng chờ đã thay đổi. Làm mới danh sách để xem.` : count;
            if (message.textContent !== text) message.textContent = text;
        } catch {
            message.textContent = 'Chưa kiểm tra được đơn mới. Hãy kiểm tra kết nối và làm mới danh sách.';
        } finally {
            checking = false;
        }
    };
    setInterval(checkQueue, 8000);
    document.addEventListener('visibilitychange', checkQueue);
}

// Kitchen polling announces changes without replacing a form under someone's pointer.
const kitchen = document.querySelector('[data-kitchen]');
if (kitchen) {
    const soundButton=document.querySelector('[data-kitchen-sound]'), message=document.querySelector('[data-kitchen-update]');
    let enabled=false, audio=null, changed=false;
    soundButton?.addEventListener('click',async()=>{
        enabled=!enabled;
        if(enabled){ try {audio ||= new (window.AudioContext || window.webkitAudioContext)();await audio.resume();} catch {enabled=false;message.textContent='Trình duyệt chưa cho phép âm báo. Bạn vẫn nhận thông báo bằng chữ.';} }
        soundButton.setAttribute('aria-pressed',String(enabled));soundButton.textContent=enabled?'Âm báo: bật':'Âm báo: tắt';
    });
    const poll=async()=>{
        if(document.hidden || changed) return;
        try {
            const response=await fetch(location.href,{headers:{'X-Requested-With':'XMLHttpRequest'},cache:'no-store'});
            if(!response.ok || response.redirected) throw Error('load');
            const page=new DOMParser().parseFromString(await response.text(),'text/html'), next=page.querySelector('[data-kitchen]');
            if(!next) throw Error('session');
            if(next.dataset.signature!==kitchen.dataset.signature){
                changed=true;message.textContent='Có đơn mới, đơn sửa hoặc thay đổi trạng thái. Bấm Làm mới để xem trước khi thao tác.';message.classList.add('ops-has-update');
                if(enabled && audio){const oscillator=audio.createOscillator(),gain=audio.createGain();oscillator.connect(gain);gain.connect(audio.destination);oscillator.frequency.value=660;gain.gain.value=.08;oscillator.start();gain.gain.exponentialRampToValueAtTime(.001,audio.currentTime+.35);oscillator.stop(audio.currentTime+.35);}
            } else message.textContent=`${next.querySelectorAll('[data-kds-card][data-kds-group="preparing"]').length} đơn cần bếp xử lý · kiểm tra ${new Date().toLocaleTimeString('vi-VN')}.`;
        } catch {message.textContent='Chưa tải được cập nhật. Kiểm tra kết nối rồi bấm Làm mới; dữ liệu đang xem có thể đã cũ.';}
    };
    setInterval(poll,20000);

    // Quick status filter tabs (remembered across refresh).
    const tabs=[...document.querySelectorAll('[data-kds-filter]')];
    const emptyEl=kitchen.querySelector('[data-kds-empty]');
    const toast=document.querySelector('[data-kds-toast]');
    const headerCount=document.querySelector('[data-kds-header-count]');
    let currentFilter=sessionStorage.getItem('bep-som-kds-filter')||'all';
    let toastTimer=null;
    const showToast=(msg,isError=false)=>{
        if(!toast)return;
        toast.textContent=msg;
        toast.classList.toggle('is-error',isError);
        toast.hidden=false;
        clearTimeout(toastTimer);
        toastTimer=setTimeout(()=>{toast.hidden=true;},3600);
    };
    const applyFilter=filter=>{
        currentFilter=filter;
        let visible=0;
        tabs.forEach(tab=>{
            const active=tab.dataset.kdsFilter===filter;
            tab.classList.toggle('is-active',active);
            tab.setAttribute('aria-pressed',String(active));
        });
        kitchen.querySelectorAll('[data-kds-card]').forEach(card=>{
            const show=filter==='all'||card.dataset.kdsGroup===filter;
            card.hidden=!show;
            if(show)visible++;
        });
        if(emptyEl)emptyEl.hidden=visible>0;
        sessionStorage.setItem('bep-som-kds-filter',filter);
    };
    if(tabs.length){
        tabs.forEach(tab=>tab.addEventListener('click',()=>applyFilter(tab.dataset.kdsFilter)));
        if(!tabs.some(t=>t.dataset.kdsFilter===currentFilter))currentFilter='all';
        applyFilter(currentFilter);
    }

    // Smooth AJAX transitions for kitchen orders (no full reload).
    const updateCounts=counts=>{
        if(!counts)return;
        Object.entries(counts).forEach(([k,v])=>{
            const badge=document.querySelector(`[data-kds-count="${k}"]`);
            if(badge)badge.textContent=String(v);
        });
        if(headerCount && counts.preparing!==undefined)headerCount.textContent=`${counts.preparing} đơn`;
        if(message && counts.preparing!==undefined)message.textContent=`${counts.preparing} đơn cần bếp xử lý · cập nhật ${new Date().toLocaleTimeString('vi-VN')}.`;
    };
    kitchen.addEventListener('submit',async event=>{
        const form=event.target.closest('[data-kds-transition]');
        if(!form)return;
        event.preventDefault();
        if(form.getAttribute('aria-busy')==='true')return;
        const card=form.closest('[data-kds-card]');
        const btn=form.querySelector('button[type=submit]');
        const originalHtml=btn?btn.innerHTML:'';
        const actionUrl=form.getAttribute('action')||location.href;
        form.setAttribute('aria-busy','true');
        if(btn){btn.disabled=true;btn.textContent='Đang xử lý…';}
        try{
            const body=new FormData(form);
            const resp=await fetch(actionUrl,{
                method:'POST',
                body,
                headers:{'X-KDS-Ajax':'1','Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
                credentials:'same-origin',
            });
            const data=await resp.json().catch(()=>null);
            if(!resp.ok||resp.redirected||!data?.ok){
                throw new Error(data?.message||'Không thể cập nhật trạng thái đơn. Vui lòng thử lại.');
            }
            if(data.signature)kitchen.dataset.signature=data.signature;
            if(card){
                const ready = data.status === 'ready';
                card.classList.remove('is-confirmed', 'is-preparing');
                card.classList.add(`is-${data.status}`);
                card.dataset.kdsGroup = data.status;
                const badge = card.querySelector('[data-kds-badge]');
                badge.className = `kds-badge state-${data.status}`;
                badge.querySelector('[data-kds-badge-text]').textContent = ready ? 'Sẵn sàng giao' : 'Đang chuẩn bị';
                if (ready) {
                    const timePill = card.querySelector('[data-kds-time-pill]');
                    timePill.className = 'kds-meta-pill is-done';
                    timePill.textContent = 'Đã xong';
                    form.replaceWith(document.querySelector('[data-kds-ready-label]').content.cloneNode(true));
                } else {
                    form.querySelector('[name=version]').value = String(data.version);
                    form.querySelector('[name=status]').value = 'ready';
                    btn.textContent = 'Báo sẵn sàng giao';
                    btn.disabled = false;
                }
            }
            updateCounts(data.counts);
            applyFilter(currentFilter);
            showToast(data.message||`Đơn hàng ${data.order_code} đã cập nhật`);
        }catch(err){
            if(btn){btn.innerHTML=originalHtml;btn.disabled=false;}
            showToast(err?.message||'Không thể cập nhật trạng thái đơn. Vui lòng thử lại.',true);
        }finally{
            form.removeAttribute('aria-busy');
        }
    });

    // Client-side dish completion checkboxes (persisted in localStorage per shift).
    kitchen.querySelectorAll('[data-kds-check]').forEach(box=>{
        const key=`bep-som-${box.dataset.kdsCheck}`;
        try{if(localStorage.getItem(key)==='1')box.checked=true;}catch{}
        box.addEventListener('change',()=>{
            try{
                if(box.checked)localStorage.setItem(key,'1');
                else localStorage.removeItem(key);
            }catch{}
        });
    });
}

// Categories: ignore clicks on interactive controls inside clickable rows + Enter/Space support.
document.querySelectorAll('tr.cat-clickable-row').forEach(row=>{
    row.addEventListener('click',event=>{
        if(event.target.closest('a,button,form,input,select'))return;
        const dialog=document.getElementById(row.dataset.odOpen);
        if(dialog && typeof dialog.showModal==='function')dialog.showModal();
    });
    row.addEventListener('keydown',event=>{
        if(event.target===row && (event.key==='Enter'||event.key===' ')){
            event.preventDefault();
            const dialog=document.getElementById(row.dataset.odOpen);
            if(dialog && typeof dialog.showModal==='function')dialog.showModal();
        }
    });
});

// Inventory: single reusable adjust modal populated from clicked product card.
const invDialog=document.getElementById('inv-adjust-dialog');
if(invDialog){
    const invForm=invDialog.querySelector('[data-inv-form]');
    const invImg=invDialog.querySelector('[data-inv-img]');
    const invName=invDialog.querySelector('[data-inv-name]');
    const invCurrent=invDialog.querySelector('[data-inv-current]');
    const invVersion=invDialog.querySelector('[data-inv-version]');
    const invMode=invDialog.querySelector('[data-inv-mode]');
    const invDelta=invDialog.querySelector('[data-inv-delta]');
    const invLow=invDialog.querySelector('[data-inv-low]');
    const invReason=invDialog.querySelector('[data-inv-reason]');
    document.querySelectorAll('[data-inv-open]').forEach(card=>{
        card.addEventListener('click',()=>{
            invForm.setAttribute('action',card.dataset.action);
            invImg.src=card.dataset.img;
            invImg.alt=card.dataset.name;
            invName.textContent=card.dataset.name;
            const stock=card.dataset.stock;
            invVersion.value=stock;
            invCurrent.textContent=stock===''?'Hiện tại: Không giới hạn':`Hiện tại: Còn ${stock} ${card.dataset.unit}`;
            invMode.value=stock===''?'unlimited':'adjust';
            invDelta.value='0';
            invLow.value=card.dataset.low||'5';
            invReason.value='';
            if(typeof invDialog.showModal==='function')invDialog.showModal();
            invDelta.focus();
        });
    });
}

// Order Detail: modals, read-only/edit toggle, and compact dropdown dismissal.
document.querySelectorAll('button[data-od-open]').forEach(btn=>{
    btn.addEventListener('click',()=>{
        const dialog=document.getElementById(btn.dataset.odOpen);
        if(dialog && typeof dialog.showModal==='function') dialog.showModal();
    });
});
document.querySelectorAll('dialog.ops-od-dialog').forEach(dialog=>{
    dialog.querySelectorAll('[data-od-close]').forEach(btn=>btn.addEventListener('click',()=>dialog.close()));
    dialog.addEventListener('click',event=>{if(event.target===dialog)dialog.close();});
    if(dialog.hasAttribute('data-od-autoopen') && typeof dialog.showModal==='function') dialog.showModal();
});
const recipientCard=document.querySelector('[data-od-recipient]');
if(recipientCard){
    const editBtn=recipientCard.querySelector('[data-od-edit-toggle]');
    const cancelBtn=recipientCard.querySelector('[data-od-edit-cancel]');
    const viewEl=recipientCard.querySelector('[data-od-view]');
    const formEl=recipientCard.querySelector('[data-od-form]');
    const setEdit=editing=>{
        if(viewEl)viewEl.hidden=editing;
        if(formEl)formEl.hidden=!editing;
        if(editBtn)editBtn.hidden=editing;
    };
    editBtn?.addEventListener('click',()=>{setEdit(true);formEl?.querySelector('input[name=name]')?.focus();});
    cancelBtn?.addEventListener('click',()=>setEdit(false));
}
document.addEventListener('click',event=>{
    document.querySelectorAll('details[data-od-dropdown][open]').forEach(menu=>{
        if(!menu.contains(event.target))menu.open=false;
    });
});
document.addEventListener('keydown',event=>{
    if(event.key==='Escape'){
        document.querySelectorAll('details[data-od-dropdown][open]').forEach(menu=>{menu.open=false;});
    }
});
