<?php

require_once __DIR__ . '/../autoload.php';

use ACF\ACF;
use ACF\Exceptions\ValidationException;

function check(string $label, bool $condition): void
{
    echo ($condition ? "PASS" : "FAIL") . " — {$label}\n";
    if (!$condition) {
        global $anyFailure;
        $anyFailure = true;
    }
}

$anyFailure = false;

ACF::configure([
    'host'     => '127.0.0.1',
    'dbname'   => 'acf_test',
    'username' => 'acftest',
    'password' => 'acftestpass',
], [
    'base_path' => __DIR__ . '/test_uploads',
    'base_url'  => '/uploads/acf',
]);

// ---------------------------------------------------------------------
// 1. Create a field group + one field of every type
// ---------------------------------------------------------------------
$groupId = ACF::createFieldGroup([
    'title'       => 'Product Details',
    'entity_type' => 'product',
]);
check('field group created', $groupId > 0);

ACF::addField($groupId, ['label' => 'Product Name', 'name' => 'product_name', 'type' => 'text', 'required' => true]);
ACF::addField($groupId, ['label' => 'Description', 'name' => 'description', 'type' => 'textarea']);
ACF::addField($groupId, ['label' => 'Price', 'name' => 'price', 'type' => 'number', 'required' => true, 'validation_rules' => ['min' => 0]]);
ACF::addField($groupId, ['label' => 'Contact Email', 'name' => 'contact_email', 'type' => 'email']);
ACF::addField($groupId, ['label' => 'Product URL', 'name' => 'product_url', 'type' => 'url']);
ACF::addField($groupId, ['label' => 'Category', 'name' => 'category', 'type' => 'select', 'options' => ['choices' => ['electronics' => 'Electronics', 'home' => 'Home']]]);
ACF::addField($groupId, ['label' => 'Tags', 'name' => 'tags', 'type' => 'select', 'options' => ['choices' => ['new' => 'New', 'sale' => 'Sale'], 'multiple' => true]]);
ACF::addField($groupId, ['label' => 'Amenities', 'name' => 'amenities', 'type' => 'checkbox', 'options' => ['choices' => ['wifi' => 'WiFi', 'parking' => 'Parking']]]);
ACF::addField($groupId, ['label' => 'In Stock', 'name' => 'in_stock', 'type' => 'radio', 'options' => ['choices' => ['yes' => 'Yes', 'no' => 'No']]]);
ACF::addField($groupId, ['label' => 'Release Date', 'name' => 'release_date', 'type' => 'date']);
ACF::addField($groupId, ['label' => 'Full Review', 'name' => 'full_review', 'type' => 'richtext']);

$fields = ACF::getFields('product');
check('all 11 fields registered', count($fields) === 11);

// ---------------------------------------------------------------------
// 2. Render a form (no entity yet — create mode)
// ---------------------------------------------------------------------
$formHtml = ACF::renderForm('product', null, ['wrap_form' => true, 'form_attrs' => ['action' => '/products/save']]);
check('form contains text input for product_name', strpos($formHtml, 'name="product_name"') !== false);
check('form contains number input for price', strpos($formHtml, 'type="number"') !== false);
check('form wraps in <form> with multipart enctype', strpos($formHtml, 'enctype="multipart/form-data"') !== false);
check('select renders option tags', strpos($formHtml, '<option value="electronics"') !== false);
check('checkbox group renders', strpos($formHtml, 'acf-checkbox-group') !== false);

// ---------------------------------------------------------------------
// 3. Validation: missing required fields should fail
// ---------------------------------------------------------------------
$badData = ['description' => 'Missing required fields'];
$errors = ACF::validate('product', $badData);
check('validation catches missing required product_name', isset($errors['product_name']));
check('validation catches missing required price', isset($errors['price']));

// Bad email + bad url + bad number
$badData2 = [
    'product_name'  => 'Test Widget',
    'price'         => 'not-a-number',
    'contact_email' => 'not-an-email',
    'product_url'   => 'not-a-url',
];
$errors2 = ACF::validate('product', $badData2);
check('validation catches invalid number', isset($errors2['price']));
check('validation catches invalid email', isset($errors2['contact_email']));
check('validation catches invalid url', isset($errors2['product_url']));

// ---------------------------------------------------------------------
// 4. Save valid data for a real entity, then read it back
// ---------------------------------------------------------------------
$goodData = [
    'product_name'  => 'Wireless Mouse',
    'description'   => "Smooth & reliable.\nTwo line description.",
    'price'         => '29.99',
    'contact_email' => 'sales@example.com',
    'product_url'   => 'https://example.com/mouse',
    'category'      => 'electronics',
    'tags'          => ['new', 'sale'],
    'amenities'     => ['wifi'],
    'in_stock'      => 'yes',
    'release_date'  => '2026-05-01',
    'full_review'   => '<p>Great <strong>mouse</strong>.</p><script>alert(1)</script>',
];

$productId = 1001;
try {
    $saveResult = ACF::save('product', $productId, $goodData);
    check('save() returns true for valid data', $saveResult === true);
} catch (ValidationException $e) {
    check('save() returns true for valid data', false);
    echo "  Validation errors: " . print_r($e->getErrors(), true) . "\n";
}

$values = ACF::getValues('product', $productId);
check('product_name round-trips correctly', $values['product_name'] === 'Wireless Mouse');
check('price round-trips as numeric 29.99', (float) $values['price'] === 29.99);
check('multi-select tags round-trip as array', $values['tags'] === ['new', 'sale']);
check('checkbox amenities round-trip as array', $values['amenities'] === ['wifi']);
check('richtext script tag was stripped', strpos($values['full_review'], '<script>') === false);
check('richtext safe tags preserved', strpos($values['full_review'], '<strong>mouse</strong>') !== false);

$displayValues = ACF::getValues('product', $productId, true);
check('select display shows human label', $displayValues['category'] === 'Electronics');
check('checkbox display shows human label', $displayValues['amenities'] === 'WiFi');
check('date display formats nicely', $displayValues['release_date'] === 'May 1, 2026');

// ---------------------------------------------------------------------
// 5. Saving invalid data throws ValidationException and does NOT persist
// ---------------------------------------------------------------------
$threw = false;
try {
    ACF::save('product', 9999, ['description' => 'no required fields']);
} catch (ValidationException $e) {
    $threw = true;
    check('ValidationException carries field errors', isset($e->getErrors()['product_name']));
}
check('save() throws ValidationException on invalid data', $threw);

$shouldBeEmpty = ACF::getValues('product', 9999);
check('invalid save did not persist any values', $shouldBeEmpty['product_name'] === null);

// ---------------------------------------------------------------------
// 6. Edit form pre-fills existing values
// ---------------------------------------------------------------------
$editForm = ACF::renderForm('product', $productId);
check('edit form pre-fills product name', strpos($editForm, 'value="Wireless Mouse"') !== false);
check('edit form pre-selects category', strpos($editForm, '<option value="electronics" selected>') !== false);

// ---------------------------------------------------------------------
// 7. Custom field type registration
// ---------------------------------------------------------------------
require_once __DIR__ . '/CustomColorField.php';
ACF::registerFieldType('color', \ACF\Examples\CustomColorField::class);
$customGroupId = ACF::createFieldGroup(['title' => 'Branding', 'entity_type' => 'site_setting']);
ACF::addField($customGroupId, ['label' => 'Brand Color', 'name' => 'brand_color', 'type' => 'color']);
$customFields = ACF::getFields('site_setting');
check('custom field type registered and retrievable', $customFields[0]['type'] === 'color');
$customFormHtml = ACF::renderForm('site_setting');
check('custom field type renders correctly', strpos($customFormHtml, 'type="color"') !== false);

// ---------------------------------------------------------------------
// 8. Cleanup helper
// ---------------------------------------------------------------------
ACF::deleteEntityValues('product', $productId);
$afterDelete = ACF::getValues('product', $productId);
check('deleteEntityValues clears stored data', $afterDelete['product_name'] === null);

echo "\n" . ($anyFailure ? "*** SOME CHECKS FAILED ***" : "ALL CHECKS PASSED") . "\n";
