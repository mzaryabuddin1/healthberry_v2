<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php if (! $products): ?><div class="hbf-card hbf-muted">No active products available.</div><?php else: ?>
<form method="post" action="<?= site_url($inv ? 'field/invoices/' . $inv['id'] : 'field/invoices') ?>" id="invForm">
  <?= csrf_field() ?><input type="hidden" name="visit_id" value="<?= (int) $visit_id ?>">
  <div id="lines">
    <?php foreach (($items ?: [['product_id' => '', 'qty' => 1]]) as $it): ?>
      <div class="hbf-card line">
        <div class="hbf-field"><label>Medicine</label><select name="product_id[]" onchange="calc()">
          <option value="" data-price="0">Select medicine</option>
          <?php foreach ($products as $p): $tp = ($p['tp'] === null || $p['tp'] === '') ? null : $p['tp']; ?><option value="<?= $p['id'] ?>" data-price="<?= $tp ?? 0 ?>" <?= $p['id'] == $it['product_id'] ? 'selected' : '' ?>><?= esc($p['name']) ?> - <?= $tp === null ? 'No TP' : 'TP ' . money($tp) ?></option><?php endforeach; ?></select></div>
        <div class="hbf-row" style="align-items:end;gap:10px"><div class="hbf-field" style="flex:1;margin:0"><label>Quantity</label><input type="number" min="1" name="qty[]" value="<?= (int) $it['qty'] ?>" oninput="calc()"></div>
          <div class="hbf-field" style="flex:1;margin:0"><label>Bonus qty</label><input type="number" min="0" name="bonus[]" value="<?= (int) ($it['bonus'] ?? 0) ?>" placeholder="0"></div>
          <button type="button" class="hbf-btn danger sm" onclick="rm(this)">Remove</button></div>
      </div>
    <?php endforeach; ?>
  </div>
  <button type="button" class="hbf-btn alt" style="margin-bottom:12px" onclick="addLine()"><?= icon('plus', 18) ?> Add medicine</button>
  <div class="hbf-card">
    <div class="hbf-row"><span>TP total</span><b id="gross">PKR 0</b></div>
    <div class="hbf-field" style="margin:10px 0 0"><label for="discount">Discount (%)</label><input id="discount" name="discount" type="number" min="0" max="100" step="0.01" value="<?= esc($inv['discount'] ?? 0) ?>" inputmode="decimal" oninput="calc()"></div>
    <div class="hbf-row" style="margin-top:8px"><span>Net total</span><b id="total" style="font-size:20px">PKR 0</b></div>
    <div class="hbf-muted">Quantity times trade price (TP), then this discount.</div></div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
    <button class="hbf-btn alt" name="do" value="draft">Save draft</button>
    <button class="hbf-btn" name="do" value="submit">Submit</button>
  </div>
</form>
<?php endif; ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
function calc(){var t=0;document.querySelectorAll('.line').forEach(function(l){var s=l.querySelector('select'),q=+l.querySelector('[name="qty[]"]').value||0,p=+(s.selectedOptions[0]||{dataset:{}}).dataset.price||0;t+=p*q;});var d=+document.getElementById('discount').value||0;if(d<0)d=0;if(d>100)d=100;var g=document.getElementById('gross');if(g)g.textContent='PKR '+Math.round(t).toLocaleString();document.getElementById('total').textContent='PKR '+Math.round(t*(1-d/100)).toLocaleString();}
function addLine(){var f=document.querySelector('.line').cloneNode(true);f.querySelector('select').selectedIndex=0;f.querySelector('input').value=1;document.getElementById('lines').appendChild(f);calc();}
function rm(b){var ls=document.querySelectorAll('.line');if(ls.length>1){b.closest('.line').remove();calc();}}
calc();
</script>
<?= $this->endSection() ?>
