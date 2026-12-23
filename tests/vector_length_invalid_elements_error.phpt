--TEST--
dlib_vector_length rejects missing indexes and non-numeric values
--SKIPIF--
<?php if (!extension_loaded("pdlib")) print "skip"; ?>
--FILE--
<?php
$cases = [
    [["a" => 1.0], ["a" => 2.0]],
    [[1.0], [1 => 2.0]],
    [["x"], [1.0]],
];
foreach ($cases as $case) {
    try {
        dlib_vector_length($case[0], $case[1]);
        echo "no exception\n";
    } catch (Exception $e) {
        echo $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
Arrays must be indexed sequentially from 0
Arrays must be indexed sequentially from 0
Array elements must be of type int or float
