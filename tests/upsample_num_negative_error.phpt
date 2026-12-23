--TEST--
Negative upsample_num is rejected
--SKIPIF--
<?php if (!extension_loaded("pdlib")) print "skip"; ?>
--FILE--
<?php
class Cnn extends CnnFaceDetection { public function __construct() {} }
$img = __DIR__ . "/lenna.jpg";
$calls = [
    function () use ($img) { dlib_face_detection($img, -1); },
    function () use ($img) { (new Cnn)->detect($img, -1); },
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
upsample_num must not be negative
upsample_num must not be negative
