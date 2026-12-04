#!/bin/bash
# Deploy tanpa fitur Git cPanel (dipakai di lsp.sertifikapedia.id, paket Nimbus One).
# Pasang di luar folder web (mis. ~/bnspmap-config/deploy.sh) dan jalankan lewat cron tiap 5 menit:
#   */5 * * * * /bin/bash /home/<user>/bnspmap-config/deploy.sh
# Deploy dipicu dengan membuat file deploy.request (isi = nama branch; kosong = branch default).
CFG=/home/sertif21/bnspmap-config
DOC=/home/sertif21/lsp.sertifikapedia.id
REPO=DrOsmond-STU/bnspmap
REQ=$CFG/deploy.request
[ -f "$REQ" ] || exit 0
BRANCH=$(tr -d '[:space:]' < "$REQ")
[ -n "$BRANCH" ] || BRANCH=claude/quirky-cannon-6nd9w2
rm -f "$REQ"
LOG=$CFG/deploy.log
TMP=$(mktemp -d "$CFG/deploy.XXXXXX")
{
  echo "=== $(date '+%Y-%m-%d %H:%M:%S') deploy branch $BRANCH"
  curl -fsSL -m 180 -o "$TMP/src.tgz" "https://codeload.github.com/$REPO/tar.gz/refs/heads/$BRANCH" \
    && mkdir "$TMP/src" && tar -xzf "$TMP/src.tgz" -C "$TMP/src" --strip-components=1 \
    && test -f "$TMP/src/index.php" \
    && (cd "$TMP/src" && find . -type f | sed 's|^\./||' | sort > "$TMP/new.txt") \
    && cp -a "$TMP/src/." "$DOC/" \
    && { if [ -f "$DOC/.deploy-manifest" ]; then comm -23 "$DOC/.deploy-manifest" "$TMP/new.txt" | while IFS= read -r f; do [ -n "$f" ] && rm -f "$DOC/$f" && echo "hapus $f"; done; fi; true; } \
    && cp "$TMP/new.txt" "$DOC/.deploy-manifest" \
    && echo "OK: $(wc -l < "$TMP/new.txt") file, commit $(gzip -dc "$TMP/src.tgz" | git get-tar-commit-id 2>/dev/null || echo '?')" \
    || echo "GAGAL: deploy tidak selesai (lihat pesan di atas)"
} >> "$LOG" 2>&1
rm -rf "$TMP"
