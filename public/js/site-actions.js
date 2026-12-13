document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

const saveRoom = document.querySelector('[data-save-room]');
if (saveRoom) {
    saveRoom.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = saveRoom.querySelector('button');
        const status = saveRoom.querySelector('[role="status"]');
        button.disabled = true;
        try {
            const response = await fetch(saveRoom.action, {
                method: 'POST',
                body: new FormData(saveRoom),
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error();
            const result = await response.json();
            saveRoom.elements.luu.value = result.luu ? '0' : '1';
            button.textContent = result.luu ? 'Bỏ lưu phòng' : 'Lưu phòng';
            status.textContent = result.message;
        } catch {
            status.textContent = 'Chưa cập nhật được. Hãy tải lại trang và thử lại.';
        } finally {
            button.disabled = false;
        }
    });
}

const quote = document.querySelector('[data-quote-url]');
if (quote) {
    const booking = document.querySelector('#booking-form');
    const button = quote.querySelector('button');
    const status = document.querySelector('#quote-status');
    const money = (value) => new Intl.NumberFormat('vi-VN').format(value) + ' ₫';
    const displayDay = (value) => value.split('-').reverse().join('/');
    const orderButton = booking?.querySelector('button[type="submit"]');
    const availability = document.querySelector('[data-room-availability]');
    let canBook = availability.classList.contains('stay-available');

    function syncBookingState() {
        if (!booking) return;
        const sameDates = ['ngay_nhan', 'ngay_tra'].every(
            (name) => quote.elements[name].value === booking.elements[name].value
        );
        orderButton.disabled = button.disabled || !canBook || !sameDates;
        return sameDates;
    }
    function onDateChange() {
        if (syncBookingState() === false && !button.disabled) {
            status.textContent = 'Bấm “Xem lại giá” để đặt theo ngày mới.';
        }
    }
    quote.addEventListener('input', onDateChange);
    quote.addEventListener('change', onDateChange);

    quote.addEventListener('submit', async (event) => {
        if (event.defaultPrevented) return;
        event.preventDefault();

        const dates = new URLSearchParams(new FormData(quote));
        const url = new URL(quote.dataset.quoteUrl);
        url.search = dates.toString();
        button.disabled = true;
        syncBookingState();
        status.textContent = 'Đang cập nhật giá…';

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok) {
                status.textContent = result.message || 'Chưa lấy được giá cho khoảng ngày này.';
                return;
            }
            const price = result.bao_gia;
            const rows = price.gia_tung_dem.map((night) => {
                const row = document.createElement('tr');
                for (const value of [displayDay(night.ngay), night.loai, money(night.don_gia)]) {
                    row.insertCell().textContent = value;
                }
                row.lastElementChild.className = 'text-end';
                return row;
            });
            document.querySelector('#quote-nights').replaceChildren(...rows);
            const label = displayDay(dates.get('ngay_nhan')) + ' – ' + displayDay(dates.get('ngay_tra'));
            document.querySelector('#quote-range').textContent = label;
            document.querySelector('[data-booking-dates]').textContent = label;
            canBook = result.con_trong;
            availability.textContent = canBook ? 'Còn trống' : 'Phòng không khả dụng';
            availability.classList.toggle('stay-available', canBook);
            availability.classList.toggle('stay-unavailable', !canBook);
            document.querySelector('#quote-night-count').textContent = 'Tổng ' + price.so_dem + ' đêm';
            document.querySelector('#quote-total').textContent = money(price.tam_tinh);
            document.querySelector('#quote-deposit').textContent = money(Math.round(price.tam_tinh * result.ty_le_coc));
            if (booking) {
                booking.elements.ngay_nhan.value = dates.get('ngay_nhan');
                booking.elements.ngay_tra.value = dates.get('ngay_tra');
            }
            const page = new URL(window.location.href);
            for (const [name, value] of dates) page.searchParams.set(name, value);
            window.history.replaceState(null, '', page);
            status.textContent = canBook ? 'Đã cập nhật giá theo ngày đã chọn.' : 'Phòng đã được đặt hoặc đang đóng trong khoảng ngày này.';
        } catch {
            status.textContent = 'Chưa cập nhật được giá. Hãy tải lại trang và thử lại.';
        } finally {
            button.disabled = false;
            syncBookingState();
        }
    });
}
