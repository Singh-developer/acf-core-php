<?php

/**
 * Full integration example: a "product" entity with custom fields,
 * wired up the way you'd actually use this in a Core PHP app —
 * a bootstrap file, a save handler, and a display page.
 *
 * This file is illustrative, not meant to be run directly (though it
 * will work if you point the DB config at a real database with the
 * schema loaded).
 */

require_once __DIR__ . '/../autoload.php';

use ACF\ACF;
use ACF\Exceptions\ValidationException;

// ---------------------------------------------------------------------
// 1. Bootstrap — call this once, e.g. in your app's config/bootstrap.php
// ---------------------------------------------------------------------
ACF::configure([
    'host'     => 'localhost',
    'dbname'   => 'my_app',
    'username' => 'db_user',
    'password' => 'db_password',
], [
    // Where uploaded files actually get written, and the public URL
    // prefix used when building <a>/<img> tags for them.
    'base_path' => __DIR__ . '/../../public/uploads/acf',
    'base_url'  => '/uploads/acf',
]);

// ---------------------------------------------------------------------
// 2. One-time setup — run this from a migration/seed script, not on
//    every request. Safe to wrap in "if not exists" checks.
// ---------------------------------------------------------------------
function setUpProductFields(): void
{
    $groupId = ACF::createFieldGroup([
        'title'       => 'Product Details',
        'entity_type' => 'product',
    ]);

    ACF::addField($groupId, [
        'label' => 'Tagline', 'name' => 'tagline', 'type' => 'text',
        'required' => true, 'validation_rules' => ['max_length' => 120],
    ]);

    ACF::addField($groupId, [
        'label' => 'Description', 'name' => 'description', 'type' => 'textarea',
    ]);

    ACF::addField($groupId, [
        'label' => 'Price (USD)', 'name' => 'price', 'type' => 'number',
        'required' => true, 'validation_rules' => ['min' => 0, 'step' => 0.01],
    ]);

    ACF::addField($groupId, [
        'label' => 'Category', 'name' => 'category', 'type' => 'select',
        'options' => ['choices' => [
            'electronics' => 'Electronics',
            'home'        => 'Home & Garden',
            'apparel'     => 'Apparel',
        ]],
        'required' => true,
    ]);

    ACF::addField($groupId, [
        'label' => 'Available Sizes', 'name' => 'sizes', 'type' => 'checkbox',
        'options' => ['choices' => ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large']],
    ]);

    ACF::addField($groupId, [
        'label' => 'Launch Date', 'name' => 'launch_date', 'type' => 'date',
    ]);

    ACF::addField($groupId, [
        'label' => 'Product Image', 'name' => 'product_image', 'type' => 'image',
        'options' => ['subdir' => 'products'],
    ]);

    ACF::addField($groupId, [
        'label' => 'Spec Sheet (PDF)', 'name' => 'spec_sheet', 'type' => 'file',
        'options' => ['accept' => '.pdf', 'subdir' => 'products/specs'],
    ]);
}

// ---------------------------------------------------------------------
// 3. Create / edit form — e.g. GET /admin/products/edit?id=42
// ---------------------------------------------------------------------
function showProductForm(?int $productId): string
{
    return ACF::renderForm('product', $productId, [
        'wrap_form'  => true,
        'form_attrs' => ['action' => '/admin/products/save', 'method' => 'post'],
    ]);
}

// ---------------------------------------------------------------------
// 4. Save handler — e.g. POST /admin/products/save
// ---------------------------------------------------------------------
function saveProduct(int $productId, array $postData, array $files): array
{
    try {
        ACF::save('product', $productId, $postData, $files);
        return ['success' => true];
    } catch (ValidationException $e) {
        // Re-render the form with the submitted values and inline errors.
        $formHtml = ACF::renderForm('product', null, [
            'errors' => $e->getErrors(),
        ]);
        return ['success' => false, 'errors' => $e->getErrors(), 'form_html' => $formHtml];
    }
}

// ---------------------------------------------------------------------
// 5. Front-end display — e.g. the public product page template
// ---------------------------------------------------------------------
function renderProductPage(int $productId): string
{
    $values = ACF::getValues('product', $productId, true); // true = display-ready HTML/strings

    return <<<HTML
        <article class="product">
            <h1>{$values['tagline']}</h1>
            {$values['product_image']}
            <p class="price">\${$values['price']}</p>
            <div class="description">{$values['description']}</div>
            <p>Category: {$values['category']}</p>
            <p>Sizes: {$values['sizes']}</p>
            <p>Launches: {$values['launch_date']}</p>
            {$values['spec_sheet']}
        </article>
        HTML;
}

// ---------------------------------------------------------------------
// 6. Deleting a product should also clean up its field values
// ---------------------------------------------------------------------
function deleteProduct(int $productId): void
{
    // ... your own product-deletion logic here ...
    ACF::deleteEntityValues('product', $productId);
}
