--TEST--
dlib_vector_length accepts integers and mixed numbers
--SKIPIF--
<?php if (!extension_loaded("pdlib")) print "skip"; ?>
--FILE--
<?php
var_dump(dlib_vector_length([0, 0], [3, 4]));
var_dump(dlib_vector_length([0, 0.0], [3.0, 4]));
?>
--EXPECT--
float(5)
float(5)
