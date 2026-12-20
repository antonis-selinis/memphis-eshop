#!/usr/bin/env bash
# Memphis e-shop backup: database + images + project -> dated .tgz
set -euo pipefail
export NODE_OPTIONS="--dns-result-order=ipv4first --network-family-autoselection-attempt-timeout=2000"
PROJ="$HOME/memphis-eshop"
T=wp-content/themes/memphis
KEEP_DAYS=30
WINHOME=$(wslpath "$(cd /mnt/c && cmd.exe /c 'echo %USERPROFILE%' 2>/dev/null | tr -d '\r')")
# Google Drive for desktop (G:) if it's there, otherwise a folder in your Windows user folder
DRIVE=$(ls -d /mnt/g/*/"Memphis Backups" 2>/dev/null | head -1 || true)
OUT="${DRIVE:-$WINHOME/MemphisBackups}"
name="memphis-eshop_$(date +%Y-%m-%d_%H%M).tgz"
mount | grep -q " /mnt/g " || sudo mount -t drvfs G: /mnt/g -o uid=1000,gid=1000 || { echo "G: drive not found - is Google Drive for desktop running?"; exit 1; }
[ -d "$OUT" ] || { echo "Folder not found: $OUT"; exit 1; }
mkdir -p "$OUT"; cd "$PROJ"

echo "1/3 Exporting database and images..."
npx wp-env run cli bash -c "wp db export /var/www/html/$T/_db.sql && tar czf /var/www/html/$T/_uploads.tgz -C /var/www/html/wp-content uploads" >/dev/null
mv "$T/_db.sql" "$T/_uploads.tgz" .

echo "2/3 Packing $name ..."
tar czf "/tmp/$name" -C "$HOME" --exclude=node_modules --exclude=.git memphis-eshop
rm -f _db.sql _uploads.tgz

echo "3/3 Saving to $OUT ..."
cp "/tmp/$name" "$OUT/" && rm -f "/tmp/$name"
find "$OUT" -name 'memphis-eshop_*.tgz' -mtime +$KEEP_DAYS -delete
echo "Done: $OUT/$name"
