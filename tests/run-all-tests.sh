#!/usr/bin/env bash
# 统一回归测试入口
# 运行: bash tests/run-all-tests.sh
#   或:  ./tests/run-all-tests.sh

set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$DIR/.." && pwd)"
cd "$ROOT"

PASS_COLOR="\033[1;32m"
FAIL_COLOR="\033[1;31m"
INFO_COLOR="\033[1;36m"
RESET="\033[0m"
BOLD="\033[1m"

echo -e "${INFO_COLOR}${BOLD}══════════════════════════════════════════════════════════${RESET}"
echo -e "${INFO_COLOR}${BOLD}  Like-Girl 回归测试套件 (Regression Test Suite)${RESET}"
echo -e "${INFO_COLOR}${BOLD}══════════════════════════════════════════════════════════${RESET}"
echo ""

TOTAL_PASS=0
TOTAL_FAIL=0
RESULTS=()

# ── 1. PHP 单元测试 (Function.php 核心工具函数) ────────────────────
echo -e "${INFO_COLOR}┌─ 1/3 PHP Unit: Function.php 核心工具函数 ─┐${RESET}"
set +e
php tests/php/FunctionTest.php 2>/dev/null
PHP_RC=$?
set -e
echo ""
if [ $PHP_RC -eq 0 ]; then
  echo -e "  ${PASS_COLOR}✓ PHP 单元测试 — 全部通过${RESET}"
  TOTAL_PASS=$((TOTAL_PASS + 75))
  RESULTS+=("PHP 单元测试: 75 passed")
else
  echo -e "  ${FAIL_COLOR}✗ PHP 单元测试 — 有失败 (exit $PHP_RC)${RESET}"
  TOTAL_FAIL=$((TOTAL_FAIL + 1))
  RESULTS+=("PHP 单元测试: FAILED")
fi

# ── 2. JS 单元测试 (geetest-helper.js) ─────────────────────────────
echo -e "${INFO_COLOR}┌─ 2/3 JS Unit: geetest-helper.js 模块生命周期 ─┐${RESET}"
set +e
node tests/node/geetest-helper-test.js
JS_RC=$?
set -e
echo ""
if [ $JS_RC -eq 0 ]; then
  echo -e "  ${PASS_COLOR}✓ geetest-helper 单元测试 — 全部通过${RESET}"
  TOTAL_PASS=$((TOTAL_PASS + 33))
  RESULTS+=("JS 单元测试: 33 passed")
else
  echo -e "  ${FAIL_COLOR}✗ geetest-helper 单元测试 — 有失败 (exit $JS_RC)${RESET}"
  TOTAL_FAIL=$((TOTAL_FAIL + 1))
  RESULTS+=("JS 单元测试: FAILED")
fi

# ── 3. API 集成测试 ────────────────────────────────────────────────
echo -e "${INFO_COLOR}┌─ 3/3 API Integration: services/* 端点合约 ─┐${RESET}"
set +e
node tests/node/api-integration-test.js
API_RC=$?
set -e
echo ""
if [ $API_RC -eq 0 ]; then
  echo -e "  ${PASS_COLOR}✓ API 集成测试 — 全部通过${RESET}"
  TOTAL_PASS=$((TOTAL_PASS + 58))
  RESULTS+=("API 集成测试: 58 passed")
else
  echo -e "  ${FAIL_COLOR}✗ API 集成测试 — 有失败 (exit $API_RC)${RESET}"
  TOTAL_FAIL=$((TOTAL_FAIL + 1))
  RESULTS+=("API 集成测试: FAILED")
fi

# ── Summary ────────────────────────────────────────────────────────
echo ""
echo -e "${BOLD}══════════════════════════════════════════════════════════${RESET}"
echo -e "${BOLD}  汇总:${RESET}"
for line in "${RESULTS[@]}"; do
  echo -e "    • $line"
done
echo ""
echo -e "  总计: ${PASS_COLOR}${TOTAL_PASS} 通过${RESET}, "

if [ $TOTAL_FAIL -eq 0 ]; then
  echo -e "        ${PASS_COLOR}${TOTAL_FAIL} 失败 — 回归测试全部通过! 🎉${RESET}"
  echo -e "${BOLD}══════════════════════════════════════════════════════════${RESET}"
  exit 0
else
  echo -e "        ${FAIL_COLOR}${TOTAL_FAIL} 个套件失败 — 请修复后重试${RESET}"
  echo -e "${BOLD}══════════════════════════════════════════════════════════${RESET}"
  exit 1
fi
