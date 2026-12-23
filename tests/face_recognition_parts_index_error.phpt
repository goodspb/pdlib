--TEST--
computeDescriptor rejects a parts index equal to the number of parts
--SKIPIF--
<?php if (!extension_loaded("pdlib")) print "skip"; ?>
--FILE--
<?php
class Recognition extends FaceRecognition { public function __construct() {} }
$parts = array_fill(1, 5, ["x" => 100, "y" => 100]);
$rect = ["left" => 50, "top" => 50, "right" => 150, "bottom" => 150];
try {
    (new Recognition)->computeDescriptor(__DIR__ . "/lenna.jpg", ["rect" => $rect, "parts" => $parts]);
    echo "no exception\n";
} catch (Exception $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
Parts array must be indexed sequentially from 0
