--TEST--
Using an object whose parent constructor was not called throws
--SKIPIF--
<?php if (!extension_loaded("pdlib")) print "skip"; ?>
--FILE--
<?php
class Cnn extends CnnFaceDetection { public function __construct() {} }
class Landmark extends FaceLandmarkDetection { public function __construct() {} }
class Recognition extends FaceRecognition { public function __construct() {} }
$img = __DIR__ . "/lenna.jpg";
$rect = ["left" => 50, "top" => 50, "right" => 150, "bottom" => 150];
$parts = array_fill(0, 5, ["x" => 100, "y" => 100]);
$calls = [
    function () use ($img) { (new Cnn)->detect($img); },
    function () use ($img, $rect) { (new Landmark)->detect($img, $rect); },
    function () use ($img, $rect, $parts) {
        (new Recognition)->computeDescriptor($img, ["rect" => $rect, "parts" => $parts]);
    },
];
foreach ($calls as $call) {
    try {
        $call();
        echo "no exception\n";
    } catch (Exception $e) {
        echo $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
CnnFaceDetection object is not initialized
FaceLandmarkDetection object is not initialized
FaceRecognition object is not initialized
