#!/usr/bin/env bash
# Kiểm thử "hai khách đặt cùng một phòng cùng lúc" trên bản đang chạy (cục bộ hoặc bản triển khai).
# Kỳ vọng: đúng MỘT yêu cầu trả 201, yêu cầu còn lại trả 409.
# Dùng: ./scripts/test-dat-dong-thoi.sh https://ten-mien-cua-nhom.example.com [PHONG_ID]
set -euo pipefail
BASE="${1:?Thiếu URL gốc, ví dụ http://127.0.0.1:8000}"
PHONG="${2:-20}"
NHAN=$(date -d '+40 days' +%F)
TRA=$(date -d '+42 days' +%F)

token() {
  curl -fsS -X POST "$BASE/api/v1/dang-nhap" -H 'Accept: application/json' -H 'Content-Type: application/json' \
    -d "{\"email\":\"$1\",\"password\":\"MatKhau@123\"}" | sed -E 's/.*"token":"([^"]+)".*/\1/'
}
T1=$(token khach1@homestay.test)
T2=$(token khach2@homestay.test)

body="{\"phong_id\":$PHONG,\"ngay_nhan\":\"$NHAN\",\"ngay_tra\":\"$TRA\",\"so_khach\":2,\"ten_khach\":\"Khach thu\",\"sdt_khach\":\"0905123456\",\"phuong_thuc_coc\":\"tai_quay\"}"
post() {
  curl -s -o /dev/null -w "%{http_code}\n" -X POST "$BASE/api/v1/dat-phong" \
    -H 'Accept: application/json' -H 'Content-Type: application/json' -H "Authorization: Bearer $1" -d "$body" > "$2"
}
results=$(mktemp -d)
trap 'rm -r -- "$results"' EXIT
post "$T1" "$results/khach1" &
post "$T2" "$results/khach2" &
wait
echo "Khách 1: $(cat "$results/khach1") | Khách 2: $(cat "$results/khach2")"
sort "$results/khach1" "$results/khach2" | tr '\n' ' ' | grep -q '^201 409 $' && echo "ĐẠT: một đơn được tạo, một đơn bị từ chối (409)" || { echo "KHÔNG ĐẠT"; exit 1; }
