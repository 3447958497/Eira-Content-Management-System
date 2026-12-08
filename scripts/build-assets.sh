#!/usr/bin/env sh
# 构建后台静态资源（CSS）。
# 依赖 Tailwind 独立命令行工具，下载地址：
#   https://github.com/tailwindlabs/tailwindcss/releases （选择 linux-x64）
# 工具不在 PATH 中时，可用环境变量指定路径，例如：
#   TAILWINDCSS=/root/.local/bin/tailwindcss sh scripts/build-assets.sh
set -eu
cd "$(dirname "$0")/.."
TAILWINDCSS="${TAILWINDCSS:-tailwindcss}"
"$TAILWINDCSS" --input resources/css/admin.css --output public/assets/admin.css --minify
echo "已生成 public/assets/admin.css"
