<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?= view('partials/product_cards', ['rows' => $rows]) ?>
<?= $this->endSection() ?>
