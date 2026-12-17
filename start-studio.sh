#!/usr/bin/env bash
# LaunchKit Studio Launcher (Mac & Linux)
cd "$(dirname "$0")"

echo "====================================================="
echo " 🚀 Launching LaunchKit Studio..."
echo "====================================================="

if command -v python3 &>/dev/null; then
  python3 studio.py 3000
elif command -v node &>/dev/null; then
  node studio.js 3000
else
  echo "Error: Python 3 or Node.js is required to run LaunchKit Studio."
  echo "Please install Python 3 or Node.js and try again."
  exit 1
fi
