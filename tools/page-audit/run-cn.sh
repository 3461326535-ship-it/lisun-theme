#!/usr/bin/env bash
# 2026-11-25 19:40 CST：中文站版式审计采集（demo.lisungroup.cn 对比生产站 www.lisungroup.cn）。
#
# 为什么不用 driver.js：
#   中文站前面是阿里云 ESA 边缘节点，自建 headless Chrome 一旦建立 CDP 会话就被注入挑战脚本，
#   Runtime.evaluate 60s 超时、Page.navigate 45s 超时，Emulation.setDeviceMetricsOverride /
#   setUserAgentOverride 会进一步加剧，整批必挂。实测只有 agent-browser 自带浏览器能正常取数。
#
# 为什么每个 URL 都要带 ?cb=：
#   ESA 对 HTML 缓存 7200s（响应头 Age / Ali-Swift-Global-Savetime / EagleId），
#   改了 CSS/PHP 后不带参数访问量到的仍是两小时前的页面，会得出"没生效"的错误结论。
#   追加纳秒时间戳可绕过边缘缓存直取源站；生产站 www 不在同一节点、无需处理。
#
# 用法（仓库根目录）：
#   bash tools/page-audit/run-cn.sh
#   PAGES=tools/page-audit/pages.tsv OUT=/tmp/r.tsv bash tools/page-audit/run-cn.sh
# 输出：site \t page \t viewport \t probe-json 的 TSV。
set -u

OUT=${OUT:-tools/page-audit/results-cn-raw.tsv}
PAGES=${PAGES:-tools/page-audit/pages-cn.tsv}
PROBE=${PROBE:-tools/page-audit/probe.js}
SITES=${SITES:-https://demo.lisungroup.cn,https://www.lisungroup.cn}
VIEWPORTS=${VIEWPORTS:-pc:1280x900,tablet:768x1024,mobile:390x844}
S=cnrun

: > "$OUT"

for vp in ${VIEWPORTS//,/ }; do
  vname=${vp%%:*}
  dim=${vp#*:}
  vw=${dim%%x*}; vh=${dim##*x}
  for site in ${SITES//,/ }; do
    while IFS=$'\t' read -r name path; do
      [ -z "${name:-}" ] && continue
      # 每页前重置视口：agent-browser 中途重启浏览器后仍能保证尺寸正确
      agent-browser --session "$S" set viewport "$vw" "$vh" >/dev/null 2>&1
      if [[ "$site" == *demo* ]]; then
        sep='?'; [[ "$path" == *\?* ]] && sep='&'
        url="$site$path${sep}cb=$(date +%s%N)"
      else
        url="$site$path"
      fi
      agent-browser --session "$S" open "$url" >/dev/null 2>&1
      json=$(agent-browser --session "$S" eval --stdin < "$PROBE" 2>/dev/null | tr -d '\r\n')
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
