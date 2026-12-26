(() => {
    const $ = id => document.getElementById(id);
    const dialog = $('address-dialog'), form = dialog.querySelector('form'), fields = form.elements;
    const panel = $('map-panel'), status = $('map-state'), key = dialog.dataset.key;
    const storeUrl = form.action;
    let map, marker, loader, version = 0;
    const coordinates = () => fields.latitude.value === '' ? null :
        {lat: Number(fields.latitude.value), lng: Number(fields.longitude.value)};

    function resetPin() {
        version++;
        if (marker) key ? marker.setMap(null) : marker.remove();
        marker = null;
        fields.latitude.value = fields.longitude.value = '';
        $('pin-actions').hidden = true;
        status.textContent = '';
    }

    function pin(point) {
        fields.latitude.value = point.lat.toFixed(7);
        fields.longitude.value = point.lng.toFixed(7);
        $('pin-actions').hidden = false;
        $('pin-actions').querySelector('a').href = 'https://www.google.com/maps/search/?api=1&query=' + point.lat + ',' + point.lng;
        if (!map) return;
        if (key) {
            if (!marker) marker = new google.maps.Marker({map});
            marker.setPosition(point);
            map.setCenter(point);
            map.setZoom(17);
        } else {
            if (!marker) marker = L.marker(point).addTo(map);
            marker.setLatLng(point);
            map.setView(point, 17);
        }
    }

    function prepareMap() {
        panel.hidden = false;
        if (!loader) loader = (async () => {
            const center = {lat: 16.05, lng: 107.8};
            if (key) {
                await new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    window.initDeliveryMap = resolve;
                    window.gm_authFailure = () => { status.textContent = 'Không mở được Google Maps. Hãy nhập địa chỉ thủ công.'; reject(); };
                    script.onerror = reject;
                    script.src = 'https://maps.googleapis.com/maps/api/js?callback=initDeliveryMap&language=vi&region=VN&key=' + encodeURIComponent(key);
                    document.head.append(script);
                });
                map = new google.maps.Map($('address-map'), {center, zoom:5, streetViewControl:false, mapTypeControl:false});
                map.addListener('click', event => locate(event.latLng.toJSON()));
            } else {
                map = L.map('address-map').setView(center, 5);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom:19, attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                }).addTo(map);
                map.on('click', event => locate(event.latlng));
            }
        })();
        return loader.then(() => {
            if (!key) map.invalidateSize();
            if (coordinates()) pin(coordinates());
        });
    }

    async function lookup(point, query) {
        if (key) {
            const {results} = await new google.maps.Geocoder().geocode(point ? {location:point} : {address:query,region:'VN'});
            const first = results[0];
            const [detail,...area] = first.formatted_address.split(', ');
            return {detail, area:area.join(', '), point:point || first.geometry.location.toJSON()};
        }
        const path = point ? 'reverse?lat='+point.lat+'&lon='+point.lng : 'api/?limit=1&q='+encodeURIComponent(query+', Việt Nam');
        const response = await fetch('https://photon.komoot.io/'+path, {headers:{'Accept-Language':'vi'}, signal:AbortSignal.timeout(8500)});
        const feature = (await response.json()).features[0];
        const p = feature.properties, [lng,lat] = feature.geometry.coordinates;
        const street = [p.housenumber, p.street].filter(Boolean).join(' ');
        const detail = street || p.name || p.locality;
        const area = [...new Set([p.district,p.city,p.state].filter(x => x && x !== detail))].join(', ');
        return {detail, area, point:point || {lat,lng}};
    }

    async function locate(input, query) {
        const current = ++version;
        const point = input && {lat:input.lat, lng:input.lng};
        if (point) {
            if (point.lng > 180 || point.lng < -180) point.lng = ((point.lng + 540) % 360) - 180;
            pin(point);
        }
        status.textContent = 'Đang tìm địa chỉ…';
        try {
            await prepareMap();
            const result = await lookup(point,query);
            if (version !== current) return;
            pin(result.point);
            if (!result.detail) throw Error();
            fields.detail.value = result.detail;
            fields.area.value = result.area;
            status.textContent = 'Đã điền địa chỉ gần ghim. Kiểm tra lại số nhà trước khi lưu.';
        } catch {
            if (version === current) status.textContent = point ? 'Đã ghim vị trí. Hãy nhập địa chỉ cụ thể.' : 'Chưa tìm thấy địa chỉ. Thử từ khóa khác hoặc nhập tay.';
        }
    }

    $('map-clear').onclick = resetPin;
    $('map-show').onclick = () => {
        status.textContent = 'Tìm địa danh hoặc chạm vào bản đồ để điền địa chỉ.';
        prepareMap().catch(() => status.textContent = 'Không tải được bản đồ. Hãy nhập tay.');
    };
    $('map-center').onclick = () => { if (map) locate(key ? map.getCenter().toJSON() : map.getCenter()); };
    $('map-search').onclick = () => {
        const query = $('map-query').value.trim();
        if (query) locate(null,query);
        else $('map-query').focus();
    };
    $('map-query').onkeydown = e => {
        if (e.key === 'Enter') { e.preventDefault(); $('map-search').click(); }
    };
    $('map-gps').onclick = () => {
        const current = ++version;
        const denied = () => {
            if (current === version) status.textContent = 'Không lấy được vị trí. Hãy cấp quyền định vị, chọn trên bản đồ hoặc nhập tay.';
        };
        status.textContent = 'Đang lấy vị trí…';
        if (!navigator.geolocation) return denied();
        navigator.geolocation.getCurrentPosition(({coords}) => {
            if (current === version) locate({lat:coords.latitude,lng:coords.longitude});
        }, denied, {enableHighAccuracy:true,timeout:12000});
    };
    [fields.detail,fields.area].forEach(el => el.oninput = () => { version++; status.textContent = coordinates() ? 'Hãy kiểm tra ghim sau khi sửa địa chỉ.' : ''; });
    dialog.onclose = () => { version++; };
    form.addEventListener('submit', () => { version++; });
    dialog.querySelectorAll('[data-close]').forEach(button => button.onclick = () => dialog.close());

    function open(button, retry = false) {
        form.reset();
        if (map) {
            const center = {lat:16.05,lng:107.8};
            if (key) { map.setCenter(center); map.setZoom(5); }
            else map.setView(center, 5, {animate:false});
        }
        resetPin();
        panel.hidden = true;
        const id = button.dataset.address, editing = id !== 'new';
        const saved = JSON.parse(button.dataset.values);
        const values = retry ? JSON.parse(dialog.dataset.old) : saved;
        const error = dialog.querySelector('[role=alert]');
        if (error) error.hidden = !retry;
        $('address-title').textContent = editing ? 'Cập nhật địa chỉ' : 'Địa chỉ mới';
        form.action = button.dataset.url || storeUrl;
        fields._method.value = editing ? 'PUT' : 'POST';
        fields.address_form.value = id;
        for (const name of ['recipient','phone','detail','area','latitude','longitude','label']) {
            fields[name].value = values[name] ?? '';
        }
        fields.is_default.checked = Boolean(saved.is_default || values.is_default);
        fields.is_default.disabled = Boolean(saved.is_default);
        dialog.showModal();
        if (coordinates()) {
            pin(coordinates());
            $('map-show').click();
        }
    }
    document.querySelectorAll('[data-address]').forEach(button => {
        button.onclick = () => open(button);
        if (dialog.dataset.open === button.dataset.address) open(button, Object.keys(JSON.parse(dialog.dataset.old)).length > 0);
    });
})();
