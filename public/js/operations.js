const navigation = document.querySelector('.ops-navigation');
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
if (navigation) {
    const compact = matchMedia('(max-width:820px)');
    const menu = navigation.querySelector('nav');
    const scrollBox = () => compact.matches ? menu : navigation;
    const scrollKey = () => 'bep-som.admin-menu-scroll.' + (compact.matches ? 'compact' : 'desktop');
    const rememberScroll = () => {
        const box = scrollBox();
        if (!navigation.open || box.scrollHeight <= box.clientHeight) return;
        try {
            sessionStorage.setItem(scrollKey(), String(box.scrollTop));
        } catch {
            // Navigation still works when the browser blocks session storage.
        }
    };
    const restoreScroll = () => {
        if (!navigation.open) return;
        try {
            const position = sessionStorage.getItem(scrollKey());
            if (position !== null) scrollBox().scrollTop = Number(position);
        } catch {
            // Leave the browser's default scroll position.
        }
    };

    navigation.open = !compact.matches;
    navigation.addEventListener('scroll', () => {
        if (!compact.matches) rememberScroll();
    }, { passive: true });
    menu.addEventListener('scroll', () => {
        if (compact.matches) rememberScroll();
    }, { passive: true });
    menu.addEventListener('click', event => {
        if (event.target.closest('a')) rememberScroll();
    });
    navigation.addEventListener('toggle', restoreScroll);
    window.addEventListener('pageshow', restoreScroll);
    window.addEventListener('pagehide', rememberScroll);
    compact.addEventListener('change', () => {
        navigation.open = !compact.matches;
        restoreScroll();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && navigation.open && compact.matches) {
            navigation.open = false;
            navigation.querySelector('summary').focus();
        }
    });
    restoreScroll();
}
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
const bulkForm=document.querySelector('#product-bulk');
if(bulkForm)document.querySelectorAll('[data-bulk-name]').forEach(input=>input.addEventListener('change',()=>{
    const selected=[...document.querySelectorAll('[data-bulk-name]:checked')].map(el=>el.dataset.bulkName);
    document.querySelector('[data-bulk-count]').textContent=`Đã chọn ${selected.length} món trên trang này`;
    bulkForm.dataset.confirm=`Áp dụng thay đổi cho ${selected.length} món: ${selected.join(', ')}? Đơn cũ được giữ nguyên.`;
}));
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
