# Only for IDEs such as CLion, so that they can index the code.
# To build the extension, use phpize; see README.md.
#
# To choose another PHP version: -DPHP_CONFIG=/path/to/php-config
# If dlib is in a custom location, set PKG_CONFIG_PATH.
cmake_minimum_required(VERSION 3.12)
project(pdlib LANGUAGES C CXX)

find_program(PHP_CONFIG php-config REQUIRED)
execute_process(
        COMMAND ${PHP_CONFIG} --include-dir
        OUTPUT_VARIABLE PHP_INCLUDE_DIR
        OUTPUT_STRIP_TRAILING_WHITESPACE
        RESULT_VARIABLE PHP_CONFIG_RESULT
)
if(NOT PHP_CONFIG_RESULT EQUAL 0 OR NOT EXISTS "${PHP_INCLUDE_DIR}/main/php.h")
    message(FATAL_ERROR "PHP headers not found with ${PHP_CONFIG}. Install the PHP development files.")
endif()

find_package(PkgConfig REQUIRED)
pkg_check_modules(DLIB REQUIRED IMPORTED_TARGET dlib-1)

file(GLOB PDLIB_SOURCES CONFIGURE_DEPENDS pdlib.cc src/*.cc php_pdlib.h src/*.h)

# An object library is compiled but not linked, so no PHP library is needed.
add_library(pdlib OBJECT ${PDLIB_SOURCES})
target_compile_features(pdlib PRIVATE cxx_std_17)
target_compile_definitions(pdlib PRIVATE COMPILE_DL_PDLIB ZEND_ENABLE_STATIC_TSRMLS_CACHE=1)
target_include_directories(pdlib PRIVATE
        ${PHP_INCLUDE_DIR}
        ${PHP_INCLUDE_DIR}/main
        ${PHP_INCLUDE_DIR}/Zend
        ${PHP_INCLUDE_DIR}/TSRM
        ${PHP_INCLUDE_DIR}/ext
)
target_link_libraries(pdlib PRIVATE PkgConfig::DLIB)
