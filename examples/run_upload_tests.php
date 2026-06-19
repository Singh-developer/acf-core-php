<?php

require_once __DIR__ . '/../autoload.php';

use ACF\ACF;
use ACF\Exceptions\ValidationException;

function check2(string $label, bool $condition): void
{
    echo ($condition ? "PASS" : "FAIL") . " — {$label}\n";
}

ACF::configure([
    'host'     => '127.0.0.1',
    'dbname'   => 'acf_test',
    'username' => 'acftest',
    'password' => 'acftestpass',
], [
    'base_path' => __DIR__ . '/test_uploads',
    'base_url'  => '/uploads/acf',
]);

$groupId = ACF::createFieldGroup(['title' => 'Document Library', 'entity_type' => 'asset']);
ACF::addField($groupId, ['label' => 'Attachment', 'name' => 'attachment', 'type' => 'file', 'required' => true]);
ACF::addField($groupId, ['label' => 'Thumbnail', 'name' => 'thumbnail', 'type' => 'image']);

$tmpDir = sys_get_temp_dir();

// A plain text "document" upload.
$docPath = $tmpDir . '/acf_test_doc.txt';
file_put_contents($docPath, 'fake document contents');

// A real tiny valid PNG (1x1 pixel) so getimagesize() succeeds.
$pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
$pngPath = $tmpDir . '/acf_test_cover.png';
file_put_contents($pngPath, $pngData);

$goodFiles = [
    'attachment' => ['name' => 'manual.txt', 'type' => 'text/plain', 'tmp_name' => $docPath, 'error' => UPLOAD_ERR_OK, 'size' => filesize($docPath)],
    'thumbnail'  => ['name' => 'cover.png', 'type' => 'image/png', 'tmp_name' => $pngPath, 'error' => UPLOAD_ERR_OK, 'size' => filesize($pngPath)],
];

$errorsMissing = ACF::validate('asset', [], []);
check2('required file field flagged when no file given', isset($errorsMissing['attachment']));

$errorsGood = ACF::validate('asset', [], $goodFiles);
check2('valid file + image uploads pass validation', empty($errorsGood));

$saved = ACF::save('asset', 5001, [], $goodFiles);
check2('save() succeeds with valid uploads', $saved === true);

$raw = ACF::getValues('asset', 5001);
check2('attachment path stored with correct extension', !empty($raw['attachment']) && strpos($raw['attachment'], '.txt') !== false);
check2('thumbnail path stored with correct extension', !empty($raw['thumbnail']) && strpos($raw['thumbnail'], '.png') !== false);
check2('uploaded document physically exists on disk', file_exists(__DIR__ . '/test_uploads/' . $raw['attachment']));
check2('uploaded image physically exists on disk', file_exists(__DIR__ . '/test_uploads/' . $raw['thumbnail']));

$display = ACF::getValues('asset', 5001, true);
check2('file display renders an <a> tag', strpos($display['attachment'], '<a href=') !== false);
check2('image display renders an <img> tag', strpos($display['thumbnail'], '<img src=') !== false);

// Wrong extension should fail validation.
$badExtPath = $tmpDir . '/acf_test_virus.exe';
file_put_contents($badExtPath, 'binary-ish');
$badFiles = ['attachment' => ['name' => 'virus.exe', 'type' => 'application/octet-stream', 'tmp_name' => $badExtPath, 'error' => UPLOAD_ERR_OK, 'size' => filesize($badExtPath)]];
$errorsBadExt = ACF::validate('asset', [], $badFiles);
check2('disallowed file extension is rejected', isset($errorsBadExt['attachment']));

// Fake "image" that is not actually a valid image should be rejected by ImageField's getimagesize check.
$fakeImagePath = $tmpDir . '/acf_test_not_image.png';
file_put_contents($fakeImagePath, 'plain text, not real image data');
$badImageFiles = ['thumbnail' => ['name' => 'fake.png', 'type' => 'image/png', 'tmp_name' => $fakeImagePath, 'error' => UPLOAD_ERR_OK, 'size' => filesize($fakeImagePath)]];
$errorsBadImage = ACF::validate('asset', [], $badImageFiles);
check2('non-image content rejected by image field', isset($errorsBadImage['thumbnail']));

// Re-saving with no new file (UPLOAD_ERR_NO_FILE) should preserve the previous stored path.
ACF::save('asset', 5001, [], ['attachment' => ['name' => '', 'type' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0]]);
$afterResave = ACF::getValues('asset', 5001);
check2('omitting file on resave preserves previous stored value', $afterResave['attachment'] === $raw['attachment']);

@unlink($docPath);
@unlink($pngPath);
@unlink($badExtPath);
@unlink($fakeImagePath);

echo "\nFile/image upload tests complete.\n";
