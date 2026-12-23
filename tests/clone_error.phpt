--TEST--
Model objects cannot be cloned
--SKIPIF--
<?php if (!extension_loaded("pdlib")) print "skip"; ?>
--FILE--
<?php
class Cnn extends CnnFaceDetection { public function __construct() {} }
class Landmark extends FaceLandmarkDetection { public function __construct() {} }
class Recognition extends FaceRecognition { public function __construct() {} }
foreach ([new Cnn, new Landmark, new Recognition] as $object) {
    try {
        $copy = clone $object;
        echo "cloned\n";
    } catch (Error $e) {
        echo $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
Trying to clone an uncloneable object of class Cnn
Trying to clone an uncloneable object of class Landmark
Trying to clone an uncloneable object of class Recognition
