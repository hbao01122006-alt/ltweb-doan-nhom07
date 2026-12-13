// Ràng buộc ô chọn ngày phía trình duyệt: nhận ≥ hôm nay, trả > nhận, tối đa 30 đêm.
// Chỉ là lớp tiện lợi - máy chủ (App\Support\StayRules) luôn kiểm tra lại.
(function () {
  var MAX_NIGHTS = 30;
  var nhan = document.querySelector('input[name="ngay_nhan"]');
  var tra = document.querySelector('input[name="ngay_tra"]');
  if (!nhan || !tra || nhan.type !== 'date') return;

  function iso(d) {
    var m = String(d.getMonth() + 1).padStart(2, '0'), day = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + m + '-' + day;
  }
  function addDays(s, n) {
    var p = s.split('-');
    var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]) + n); // dùng giờ địa phương, tránh lệch múi giờ
    return iso(d);
  }

  function capNhat() {
    var homNay = iso(new Date());
    nhan.min = homNay;
    if (nhan.value && nhan.value < homNay) nhan.value = homNay;
    if (!nhan.value) return;
    tra.min = addDays(nhan.value, 1);
    tra.max = addDays(nhan.value, MAX_NIGHTS);
    if (!tra.value || tra.value < tra.min) tra.value = tra.min;
    if (tra.value > tra.max) tra.value = tra.max;
  }

  nhan.addEventListener('change', capNhat);
  tra.addEventListener('change', capNhat);
  capNhat();
})();
