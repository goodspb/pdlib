#!/bin/sh
# Prints the Dockerfile from the README, changed to install pdlib from the
# current source tree (the build context) instead of the released version.
set -eu

dockerfile="$(sed -n '/^```dockerfile$/,/^```$/p' README.md | sed '/^```/d')"
install='RUN pie install -j1 goodspb/pdlib'

if [ "$(printf '%s\n' "$dockerfile" | grep -cxF "$install")" -ne 1 ]; then
  echo "README.md must have exactly one Dockerfile with the line: $install" >&2
  exit 1
fi

printf '%s\n' "$dockerfile" | sed "s|^$install\$|COPY . /src\\
WORKDIR /src\\
RUN pie install -j1|"
