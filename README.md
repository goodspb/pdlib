# PDlib - A PHP extension for Dlib

[![Tests](https://github.com/goodspb/pdlib/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/goodspb/pdlib/actions/workflows/tests.yml)
[![Latest release](https://img.shields.io/github/v/release/goodspb/pdlib)](https://github.com/goodspb/pdlib/releases/latest)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](#requirements)
[![dlib 19.13+](https://img.shields.io/badge/dlib-19.13%2B-008000)](#requirements)
[![License](https://img.shields.io/github/license/goodspb/pdlib)](LICENSE)

## Requirements
- PHP 7.4+ and its development files (`phpize`)
- Dlib 19.13+, installed as a shared library
- C++17 compiler
- pkg-config

X11 is not needed.

## Installation

pdlib needs dlib, so there are two steps:

1. [Install dlib](#step-1-install-dlib)
2. [Install pdlib](#step-2-install-pdlib)

## Step 1: Install dlib

| System | How to install dlib |
|---|---|
| Ubuntu 24.04, Debian 13 | [System package](#ubuntu-and-debian) |
| FreeBSD 14 | [System package](#freebsd) |
| Alpine 3.25 | [Build from source](#build-dlib-from-source) |
| Other systems | System package if there is one, otherwise [build from source](#build-dlib-from-source) |

CI tests pdlib on the systems named in this table.

### Ubuntu and Debian

```bash
sudo apt-get install libdlib-dev
```

### FreeBSD

```bash
pkg install dlib-cpp
```

The package is called `dlib-cpp`; `dlib` is an unrelated library for the D language.

### Build dlib from source

First install the build tools and libraries. OpenBLAS is optional, but makes dlib faster.

On Ubuntu and Debian:

```bash
sudo apt-get install g++ make cmake git libopenblas-dev liblapack-dev libjpeg-dev libpng-dev
```

On Alpine:

```bash
apk add g++ make cmake git openblas-dev libjpeg-turbo-dev libpng-dev
```

Then build dlib as a shared library. Leave out `sudo` if you are root, for example in a Docker container:

```bash
git clone --depth 1 --branch v20.1 https://github.com/davisking/dlib.git
cd dlib/dlib
mkdir build
cd build
cmake -DBUILD_SHARED_LIBS=ON -DCMAKE_INSTALL_LIBDIR=lib ..
make
sudo make install
```

dlib built this way reads JPEG and PNG images. To read GIF images too, install `libgif-dev` (Ubuntu, Debian) or `giflib-dev` (Alpine) before you run `cmake`.

The `libdlib-dev` package from Ubuntu and Debian has no GIF support. If you need it, build dlib from source, or convert your images to JPEG or PNG first.

## Step 2: Install pdlib

### Install the build tools

pdlib is compiled on your machine, which needs a compiler, pkg-config and the PHP development files.

| System | Command |
|---|---|
| Ubuntu, Debian | `sudo apt-get install g++ make pkg-config php-cli php-dev` |
| FreeBSD | `pkg install autoconf pkgconf php84` |
| Alpine (official PHP Docker images) | `apk add $PHPIZE_DEPS` |

`php-dev` and `php84` are examples. Use the package for your PHP version, such as `php8.4-dev` or `php83`.

Then choose one of the two methods below. Compiling needs a lot of memory, so both use a single job. With plenty of free memory, a higher `-j` is faster.

### Option A: With PIE (recommended)

[PIE](https://github.com/php/pie) is the official installer for PHP extensions. It downloads, compiles, installs and enables pdlib. Install PIE first; on FreeBSD, use `pkg install php84-pie`.

```bash
pie install -j1 goodspb/pdlib
```

PIE itself needs PHP 8.1 or later. To install pdlib for another PHP version, add `--with-php-config=/path/to/php-config`.

### Option B: From source

```bash
git clone https://github.com/goodspb/pdlib.git
cd pdlib
phpize
./configure
make -j1
sudo make install
```

Then enable the extension in your `php.ini`:

```ini
extension=pdlib.so
```

### Docker

This Dockerfile uses the dlib package of Debian and installs pdlib with PIE:

```dockerfile
FROM php:8.4-cli-trixie

RUN apt-get update \
    && apt-get install -y --no-install-recommends libdlib-dev unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=ghcr.io/php/pie:bin /pie /usr/local/bin/pie
RUN pie install -j1 goodspb/pdlib
```

It needs pdlib 1.3.0 or later. For PHP-FPM, use `php:8.4-fpm-trixie`.

### If dlib is not found

If the build stops with `dlib-1 not found`, dlib is in a location that pkg-config does not search. Set `PKG_CONFIG_PATH` to the directory that contains `dlib-1.pc`, then try again:

```bash
export PKG_CONFIG_PATH=/usr/local/lib/pkgconfig
```

### Check the installation

```bash
php --ri pdlib
```

## Tests

The face recognition test needs the bz2 extension (`php-bz2` on Ubuntu and Debian, `php84-bz2` on FreeBSD) and downloads its models from dlib.net on the first run.

After compiling from source, run:

```bash
SKIP_ONLINE_TESTS=0 NO_INTERACTION=1 TEST_PHP_EXECUTABLE="$(command -v php)" \
  php run-tests.php -n -q --show-diff -d extension=bz2 -d extension="$PWD/modules/pdlib.so" tests
```

Leave out `-d extension=bz2` if bz2 is built into your PHP. `make test` also works, but it can skip the face recognition test.

## Usage

### General Usage

Good starting point can be `tests/integration_face_recognition.phpt`. Check that first.

Basically, if you just quickly want to get from your image to 128D descriptor of faces in image,
here is really minimal example how:

```php
<?php
$img_path = "image.jpg";
$fd = new CnnFaceDetection("detection_cnn_model.dat");
$detected_faces = $fd->detect($img_path);
foreach($detected_faces as $detected_face) {
  $fld = new FaceLandmarkDetection("landmark_model.dat");
  $landmarks = $fld->detect($img_path, $detected_face);
  $fr = new FaceRecognition("recognition_model.dat");
  $descriptor = $fr->computeDescriptor($img_path, $landmarks);
  // Optionally use descriptor later in `dlib_chinese_whispers` function
}
```

Location from where to get these models can be found on DLib website, as well as in `tests/integration_face_recognition.phpt` test.

### Specific use cases

#### face detection

If you want to use HOG based approach:

```php
<?php

// face detection
$detected_faces = dlib_face_detection("image.jpg");
// $detected_faces is indexed array, where values are assoc arrays with "top", "bottom", "left" and "right" values
```

If you want to use CNN approach (and CNN model):

```php
<?php
$fd = new CnnFaceDetection("detection_cnn_model.dat");
$detected_faces = $fd->detect("image.jpg");
// $detected_face is indexed array, where values are assoc arrays with "top", "bottom", "left" and "right" values
```

CNN model can get you slightly better results, but is much, much more demanding (CPU and memory, GPU is also preferred).

#### face landmark detection

```php
<?php

// face landmark detection
// You can download a trained facial shape predictor from:
// http://dlib.net/files/shape_predictor_5_face_landmarks.dat.bz2
$landmarks = dlib_face_landmark_detection("path/to/shape/predictor/model", "path/to/image.jpg");
var_dump($landmarks);
```

dlib also offers a [68 point model](http://dlib.net/files/shape_predictor_68_face_landmarks.dat.bz2). The license of its training data excludes commercial use; see [dlib-models](https://github.com/davisking/dlib-models#shape_predictor_68_face_landmarksdatbz2) before using it.

Additionally, you can also use class-based approach:
```php
$rect = array("left"=>value, "top"=>value, "right"=>value, "bottom"=>value);
// You can download a trained facial shape predictor from:
// http://dlib.net/files/shape_predictor_5_face_landmarks.dat.bz2
$fld = new FaceLandmarkDetection("path/to/shape/predictor/model");
$parts = $fld->detect("path/to/image.jpg", $rect);
// $parts is integer array where keys are associative values with "x" and "y" for keys
```

Note that, if you use class-based approach, you need to feed bounding box rectangle with values obtained from `dlib_face_detection`. If you use `dlib_face_landmark_detection`, everything is already done for you (and you are using HOG face detection model).

#### face recognition (aka getting face descriptor)

```php
<?php

$fr = new FaceRecognition($model_path);
$landmarks = array(
    "rect" => $rect_of_faces_obtained_with_CnnFaceDetection,
    "parts" => $parts_obtained_with_FaceLandmarkDetection);
$descriptor = $fr->computeDescriptor($img_path, $landmarks);
// $descriptor is 128D array
```

#### chinese whispers

Provides raw access to dlib's `chinese_whispers` function.
Client need to build and provide edges. Edges are provided
as numeric array. Each element of this array should also be
numeric array with 2 elements of long type.

Returned value is also numeric array, containing obtained labels.

```php
<?php
// This example will cluster nodes 0 and 1, but would leave 2 out.
// $labels will look like [0,0,1].
$edges = [[0,0], [0,1], [1,1], [2,2]];
$labels = dlib_chinese_whispers($edges);
```

## Features
- [x] 1.Face Detection
- [x] 2.Face Landmark Detection
- [x] 3.Deep Face Recognition
- [x] 4.Deep Learning Face Detection
- [x] 5. Raw chinese_whispers

