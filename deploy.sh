#!/usr/bin/env bash
# Deploy aplikasi ke Hostinger (staner.my.id/bumdes).
# Menyalin kode dan dokumen saja; basis data, unggahan, dan dependensi tidak disentuh.
# JANGAN menambahkan --delete: folder unggahan dan database dikelola di server.
set -euo pipefail

ROOT=$(cd "$(dirname "$0")" && pwd)
TUJUAN=${TUJUAN:-hostinger:domains/staner.my.id/public_html/bumdes/}
URL=${URL:-https://staner.my.id/bumdes/}

cd "$ROOT"

rsync -az \
    --exclude '.git' \
    --exclude 'node_modules' \
    --exclude 'vendor' \
    --exclude '*.sqlite' \
    --exclude '*.sqlite-wal' \
    --exclude '*.sqlite-shm' \
    --exclude '*.log' \
    --exclude 'sistem/database/*' \
    --exclude 'publik/unggahan/*' \
    -e "ssh -o BatchMode=yes" \
    ./ "$TUJUAN"

kode=$(curl -s -o /dev/null -w '%{http_code}' "${URL}index.php?halaman=login")
if [ "$kode" != "200" ]; then
    echo "Deploy terkirim, tetapi halaman login menjawab $kode." >&2
    exit 1
fi
echo "Deploy selesai dan halaman login menjawab 200."
