<?php

// Перевіряємо навчальні класи без зміни MySQL та без мережевих запитів.
define('ROOT_PATH', dirname(__DIR__));
spl_autoload_register(function (string $class): void {
    foreach (['includes', 'services', 'frontend/controllers', 'admin/controllers', 'frontend/models', 'admin/models'] as $folder) {
        $file = ROOT_PATH . '/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
require ROOT_PATH . '/includes/movie.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new LogicException($message);
    }
}

// Перевіряємо всі маршрути та відмову для заборонених адрес і методів.
$factory = new ControllerFactory(new PDO('sqlite::memory:'));
foreach (['includes/routes.php' => 'GET', 'includes/actions.php' => 'POST', 'config/admin_routes.php' => 'GET'] as $file => $method) {
    foreach (require ROOT_PATH . '/' . $file as $path => $class) {
        check($factory->create($path, $method) instanceof $class, 'Wrong controller: ' . $path);
    }
}
foreach ([['admin/missing', 'GET', 404], ['checkout', 'GET', 405], ['movies', 'POST', 405], ['', 'PUT', 405]] as $case) {
    try {
        $factory->create($case[0], $case[1]);
        throw new LogicException('Expected route rejection');
    } catch (RuntimeException $error) {
        check(http_response_code() === $case[2], 'Wrong HTTP status');
    }
}
echo "PASS all Factory routes and rejected methods\n";

// Відхиляємо неправильні дати та масив замість текстового поля.
$validator = new ContentValidator();
foreach ([['DatePosted' => '2026-02-30'], ['DatePosted' => ['2026-01-01']]] as $bad) {
    try {
        $validator->validate('news', ['DatePosted' => 'date'], $bad);
        throw new LogicException('Expected validation failure');
    } catch (RuntimeException $error) {
    }
}
check($validator->validate('news', ['DatePosted' => 'date'], ['DatePosted' => '2026-02-28']) === ['2026-02-28'], 'Valid date');
echo "PASS invalid dates and array input\n";

// Перевіряємо справжнє зображення: пропорції, прозорість і заборону збільшення.
$source = tempnam(sys_get_temp_dir(), 'cinema-image-');
$target = tempnam(sys_get_temp_dir(), 'cinema-resized-');
try {
    $image = imagecreatetruecolor(1200, 600);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 20, 30, 40, 127));
    imagepng($image, $source);
    imagedestroy($image);
    $resizer = new ImageResizer($source);
    $resizer->fit(600, 600);
    check($resizer->getWidth() === 600 && $resizer->getHeight() === 300, 'Aspect ratio');
    $resizer->fit(2000, 2000);
    check($resizer->getWidth() === 600, 'Must not upscale');
    $resizer->save($target);
    $result = imagecreatefrompng($target);
    check((imagecolorat($result, 0, 0) >> 24) === 127, 'Alpha channel');
    imagedestroy($result);
    file_put_contents($source, '<?php echo "not an image";');
    try {
        new ImageResizer($source);
        throw new LogicException('Expected invalid image rejection');
    } catch (RuntimeException $error) {
    }
} finally {
    unlink($source);
    unlink($target);
}
echo "PASS resizing, transparency, no upscaling and invalid image rejection\n";
