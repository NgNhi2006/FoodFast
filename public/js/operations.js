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
            } else message.textContent=`${next.querySelectorAll('article').length} đơn trong bếp · kiểm tra ${new Date().toLocaleTimeString('vi-VN')}.`;
        } catch {message.textContent='Chưa tải được cập nhật. Kiểm tra kết nối rồi bấm Làm mới; dữ liệu đang xem có thể đã cũ.';}
    };
    setInterval(poll,20000);
}
