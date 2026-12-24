#!/usr/bin/env bash
# Runs the test suite against modules/pdlib.so and fails if any test is skipped.
#
# "make test" ignores the system php.ini and so runs without bz2, which the
# face recognition test needs. Load both extensions explicitly instead.
set -euo pipefail

export NO_INTERACTION=1
export REPORT_EXIT_STATUS=1
export SKIP_ONLINE_TESTS=0 # PHP 8.4+ skips online tests unless this is set
TEST_PHP_EXECUTABLE="$(command -v php)"
export TEST_PHP_EXECUTABLE

# Every test skips itself when the extension is missing, so check that it loads.
php -d extension="$PWD/modules/pdlib.so" -r 'exit(extension_loaded("pdlib") ? 0 : 1);'

mkdir -p .models
php run-tests.php -n -q --show-diff \
  -d extension=bz2 \
  -d extension="$PWD/modules/pdlib.so" \
  -d sys_temp_dir="$PWD/.models" \
  tests | tee test-output.txt

if grep -aq 'SKIP.*\.phpt' test-output.txt; then
  echo "::error::Some tests were skipped"
  exit 1
fi
