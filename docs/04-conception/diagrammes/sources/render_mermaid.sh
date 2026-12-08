#!/bin/bash
# Rend chaque fichier .mmd passé en argument en PNG (../png) et SVG (../svg).
# Nécessite : npm i @mermaid-js/mermaid-cli  (ou npx -y @mermaid-js/mermaid-cli)
cd "$(dirname "$0")"
for f in "$@"; do b=$(basename "$f" .mmd)
  npx mmdc ${MMDC_PUPPETEER:+-p $MMDC_PUPPETEER} -i "$b.mmd" -o "../png/$b.png" -s 2 -b white -w 1400 >/dev/null 2>/tmp/err_$b.txt || { echo "ÉCHEC $b"; head -5 /tmp/err_$b.txt; }
  npx mmdc ${MMDC_PUPPETEER:+-p $MMDC_PUPPETEER} -i "$b.mmd" -o "../svg/$b.svg" -b white -w 1400 >/dev/null 2>&1
done
