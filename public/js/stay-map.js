const mapDetails = document.querySelector('[data-stay-map-details]');

if (mapDetails && window.L) {
    const container = mapDetails.querySelector('[data-markers]');
    const status = mapDetails.querySelector('[data-map-status]');
    let map;

    mapDetails.addEventListener('toggle', () => {
        if (!mapDetails.open) return;
        if (map) {
            map.invalidateSize();
            return;
        }

        const pins = JSON.parse(container.dataset.markers);
        const region = L.latLngBounds([15.75, 107.90], [16.35, 108.78]);
        map = L.map(container, { zoomSnap: 0.5, maxZoom: 18, minZoom: 9, maxBounds: region.pad(0.35) });
        L.control.scale({ imperial: false }).addTo(map);
        map.attributionControl.setPrefix(false);
        map.fitBounds(L.latLngBounds(pins.map(({ lat, lng }) => [lat, lng])), { maxZoom: 13, padding: [24, 24] });

        // Bản đồ nền: ô bản đồ đường phố (mặc định OpenStreetMap). Cần Internet; nếu không tải được thì báo rõ,
        // các ghim vẫn đặt đúng tọa độ và địa chỉ vẫn có trong danh sách.
        let daTai = 0;
        let loi = 0;
        const tiles = L.tileLayer(container.dataset.tileUrl, {
            maxZoom: 19,
            attribution: container.dataset.tileAttribution,
            referrerPolicy: 'origin', // trang gửi Referrer-Policy: no-referrer, nhưng máy chủ ô bản đồ yêu cầu Referer hợp lệ
        }).addTo(map);
        tiles.on('tileload', () => {
            daTai += 1;
            if (status) status.hidden = true;
        });
        tiles.on('tileerror', () => {
            loi += 1;
            if (status && daTai === 0 && loi >= 3) status.hidden = false;
        });

        for (const pin of pins) {
            const noiDung = document.createElement('div');
            const ten = document.createElement('strong');
            ten.textContent = pin.name;
            noiDung.append(ten);
            if (pin.address) {
                const diaChi = document.createElement('div');
                diaChi.textContent = pin.address;
                noiDung.append(diaChi);
            }
            L.marker([pin.lat, pin.lng], {
                title: pin.name,
                icon: L.divIcon({ className: 'stay-map-marker', iconSize: [18, 18], iconAnchor: [9, 9] }),
            }).addTo(map).bindPopup(noiDung, { offset: [0, -7] });
        }
    });
}
