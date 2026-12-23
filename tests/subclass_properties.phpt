--TEST--
Subclasses with many properties keep their values
--SKIPIF--
<?php if (!extension_loaded("pdlib")) print "skip"; ?>
--FILE--
<?php
class Cnn extends CnnFaceDetection {
    public $a = 1; public $b = 2; public $c = 3; public $d = 4;
    public $e = 5; public $f = 6; public $g = 7; public $h = 8;
    public function __construct() {}
}
class Landmark extends FaceLandmarkDetection {
    public $a = 1; public $b = 2; public $c = 3; public $d = 4;
    public $e = 5; public $f = 6; public $g = 7; public $h = 8;
    public function __construct() {}
}
class Recognition extends FaceRecognition {
    public $a = 1; public $b = 2; public $c = 3; public $d = 4;
    public $e = 5; public $f = 6; public $g = 7; public $h = 8;
    public function __construct() {}
}
foreach (["Cnn", "Landmark", "Recognition"] as $class) {
    $objects = [];
    for ($i = 0; $i < 100; $i++) {
        $objects[] = new $class;
    }
    $sums = array_map(function ($o) { return array_sum(get_object_vars($o)); }, $objects);
    var_dump($sums === array_fill(0, 100, 36));
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
