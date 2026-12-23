
#include "../php_pdlib.h"

#include "vector.h"

#include <cmath>
#include <zend_exceptions.h>
#include <iostream>

using namespace std;

static inline bool pdlib_is_number(const zval *value)
{
	return Z_TYPE_P(value) == IS_LONG || Z_TYPE_P(value) == IS_DOUBLE;
}

PHP_FUNCTION(dlib_vector_length)
{
	zval *x_arg, *y_arg;

	if (zend_parse_parameters_throw(ZEND_NUM_ARGS(), "aa", &x_arg, &y_arg) == FAILURE) {
		return;
	}

	zval *elem_x, *elem_y;
	double sum = 0.0;
	unsigned int i, len;

	len = zend_hash_num_elements(Z_ARRVAL_P(x_arg));

	if (len != zend_hash_num_elements(Z_ARRVAL_P(y_arg))) {
		zend_throw_exception_ex(
			zend_ce_exception,
			0,
			"The arrays have different sizes");
		return;
	}

	for (i = 0 ; i < len ; i++) {
		elem_x = zend_hash_index_find(Z_ARRVAL_P(x_arg), i);
		elem_y = zend_hash_index_find(Z_ARRVAL_P(y_arg), i);

		if (elem_x == nullptr || elem_y == nullptr) {
			zend_throw_exception_ex(zend_ce_exception, 0, "Arrays must be indexed sequentially from 0");
			return;
		}

		ZVAL_DEREF(elem_x);
		ZVAL_DEREF(elem_y);
		if (!pdlib_is_number(elem_x) || !pdlib_is_number(elem_y)) {
			zend_throw_exception_ex(zend_ce_exception, 0, "Array elements must be of type int or float");
			return;
		}

		const double diff = zval_get_double(elem_x) - zval_get_double(elem_y);
		sum += diff * diff;
	}

	RETURN_DOUBLE(sqrt(sum));
}

