#!/bin/sh
# Builds dlib as a shared library without GUI support.
# Usage: build-dlib.sh <git tag> <install prefix>
set -eu

version="$1"
prefix="$2"
work="$(mktemp -d)"

git clone --depth 1 --branch "$version" https://github.com/davisking/dlib.git "$work/dlib"
cmake -S "$work/dlib/dlib" -B "$work/build" \
  -DBUILD_SHARED_LIBS=ON -DCMAKE_BUILD_TYPE=Release \
  -DCMAKE_INSTALL_PREFIX="$prefix" -DCMAKE_INSTALL_LIBDIR=lib \
  -DUSE_AVX_INSTRUCTIONS=OFF -DDLIB_USE_FFMPEG=OFF \
  -DDLIB_NO_GUI_SUPPORT=ON
cmake --build "$work/build" --parallel "$(nproc)" --target install
rm -rf "$work"
