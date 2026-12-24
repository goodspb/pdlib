# AGENTS.md

Guidance for coding agents working in this repository.

## Project

pdlib is a PHP extension, written in C++17, that exposes parts of [dlib](https://github.com/davisking/dlib): face detection, face landmarks, 128D face descriptors, chinese whispers clustering and vector distance. Many users run it for face recognition in Nextcloud, so keep the PHP API backward compatible.

Supported: PHP 7.4+ and dlib 19.13+. CI covers PHP 7.4 to 8.5 with dlib 19.24 and 20.1, the dlib packages of Ubuntu, Debian and FreeBSD, and Alpine.

## Layout

- `pdlib.cc`: module entry, class registration, object allocation and freeing, `phpinfo()` output
- `php_pdlib.h`: version constant and shared macros
- `src/<feature>.{h,cc}`: one pair per feature; the header holds the arginfo, the source holds the implementation
- `tests/*.phpt`: PHP tests
- `composer.json`: package definition for [PIE](https://github.com/php/pie), the PHP extension installer
- `config.m4`: build configuration for Linux, macOS and BSD
- `.github/workflows/tests.yml`: CI; `.github/build-dlib.sh` and `.github/run-tests.sh` are the scripts its jobs share

`CMakeLists.txt` only helps IDEs such as CLion index the code. It does not build the extension.

## Build

dlib must be installed as a shared library and visible to `pkg-config`.

```bash
phpize
./configure        # set PKG_CONFIG_PATH if dlib is in a custom prefix
make -j1
```

**Do not raise `-j` without checking free memory.** dlib's templates need a lot of memory per compiler process, and parallel builds can exhaust a 16 GB machine. Never build two copies at the same time.

`phpize` and `make` leave many generated files behind. Most are in `.gitignore`, but check `git status` before committing.

## Test

```bash
SKIP_ONLINE_TESTS=0 NO_INTERACTION=1 TEST_PHP_EXECUTABLE="$(command -v php)" \
  php run-tests.php -n -q --show-diff -d extension="$PWD/modules/pdlib.so" tests
```

- `run-tests.php` is created by `phpize`.
- Add `-d extension=bz2` if bz2 is a shared extension, as on Debian and Ubuntu.
- `integration_face_recognition.phpt` downloads models from dlib.net into the system temp directory on its first run.
- Check the skipped count. Every test skips itself when the extension fails to load, and `make test` can skip the integration test, so a run without failures may have tested very little. CI fails if any test is skipped.

For a bug fix, add a `.phpt` test that fails without the fix. Tests that do not need a model can use a subclass with an empty constructor; see `tests/uninitialized_object_error.phpt`.

## Code rules

PHP code must never be able to crash the process. In particular:

- Validate array keys, types and ranges before use. `zend_hash_index_find()` returns `nullptr` for a missing key, and `Z_LVAL_P`/`Z_DVAL_P` do not check types.
- Do not include dlib GUI headers (`gui_widgets.h`, `render_face_detections.h`); many dlib builds have no GUI support.
- Use `zend_long`, not `long`, for `l` parameters.
- Wrap dlib calls in `try`/`catch` and rethrow with `zend_throw_exception_ex()`. C++ exceptions must not reach the Zend engine.
- A subclass may skip the parent constructor, so check the model pointer before using it.
- Constructors can be called twice. Load the new model into a `std::unique_ptr` first, then delete the old one and store the new pointer.

For structs that wrap a PHP object:

- Keep `zend_object std` as the last member, because PHP stores properties right after it.
- Allocate `sizeof(struct) + zend_object_properties_size(class_type)`.
- `ecalloc` does not run C++ constructors, so hold C++ objects through pointers and delete them in the free handler.
- Keep `clone_obj = nullptr`, because the default handler does not copy the model.

When adding a source file, also add it to `pdlib_src_files` in `config.m4`. Match the indentation of the file you edit; the codebase mixes tabs and spaces.

## Commits and releases

- Use conventional commit messages: `fix:`, `feat:`, `docs:`, `ci:`, `test:`.
- Do not add AI attribution or co-author lines to commits, pull requests or release notes.
- Work on a branch and open a pull request; merge once CI is green.
- The version appears in `php_pdlib.h`, `config.m4` and `tests/version.phpt`. Update all three before creating the release tag. `composer.json` has no version; Packagist reads it from the tag.
- To support a new PHP version, first add it to the CI matrix, then raise the upper bound of `php` in `composer.json`.
