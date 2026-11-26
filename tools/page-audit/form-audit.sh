#!/usr/bin/env bash
# 2026-11-26 09:20 CST：表单组件一致性采集（英文站 demo1 与中文站 demo 各跑一遍）。
# 只取移动端 390 和 PC 1280 两档 —— 表单差异在这两端最明显。
# 用法：bash tools/page-audit/form-audit.sh
set -u
OUT=${OUT:-_tmp/audit/forms.tsv}
SITES=${SITES:-https://demo1.lisungroup.com}
VIEWPORTS=${VIEWPORTS:-mobile:390x844,pc:1280x900}
PAGES=${PAGES:-tools/page-audit/forms-pages.tsv}
S=formrun
: > "$OUT"

for vp in ${VIEWPORTS//,/ }; do
  vname=${vp%%:*}; dim=${vp#*:}; vw=${dim%%x*}; vh=${dim##*x}
  for site in ${SITES//,/ }; do
    while IFS=$'\t' read -r name path; do
      [ -z "${name:-}" ] && continue
      agent-browser --session "$S" set viewport "$vw" "$vh" >/dev/null 2>&1
      sep='?'; [[ "$path" == *\?* ]] && sep='&'
      url="$site$path${sep}cb=$(date +%s%N)"
      agent-browser --session "$S" open "$url" >/dev/null 2>&1
      json=$(agent-browser --session "$S" eval --stdin < tools/page-audit/form-probe.js 2>/dev/null | tr -d '\r\n')
      if [ -z "$json" ] || [ "$json" = '""' ]; then
        printf '%s\t%s\t%s\t%s\n' "$site" "$name" "$vname" '{}' >> "$OUT"
        echo "FAIL $vname $name" >&2
      else
        printf '%s\t%s\t%s\t%s\n' "$site" "$name" "$vname" "$json" >> "$OUT"
      fi
    done < "$PAGES"
  done
  echo "viewport $vname done"
done
echo "ALL DONE $(wc -l < "$OUT") rows"
