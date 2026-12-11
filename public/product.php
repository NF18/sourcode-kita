<?php
require_once __DIR__.'/../app/layout.php';
$s=db()->prepare("SELECT p.*,c.name category,b.name brand FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE p.id=? AND p.is_active=1");$s->execute([(int)($_GET['id']??0)]);$p=$s->fetch();if(!$p){http_response_code(404);exit('Produk tidak ditemukan');}
$v=db()->prepare('SELECT * FROM product_variants WHERE product_id=?');$v->execute([$p['id']]);$variants=$v->fetchAll();
$specifications=json_decode($p['specifications']??'{}',true,512,JSON_THROW_ON_ERROR)??[];
$specificationLabels=[
    'Storage'=>'Kapasitas penyimpanan',
    'Memori'=>'Kapasitas penyimpanan',
    'RAM'=>'Memori (RAM)',
    'Koneksi'=>'Konektivitas',
    'Chip'=>'Chipset',
    'GPU'=>'Kartu grafis',
    'Tahan Air'=>'Ketahanan air',
    'Ukuran'=>'Ukuran casing',
    'Jenis'=>'Jenis produk',
    'Fitur'=>'Fitur utama',
    'Daya'=>'Daya keluaran',
    'Kapasitas'=>'Kapasitas',
];
$specificationValues=[
    'ANC'=>'Peredam bising aktif (ANC)',
    'Wireless Charger'=>'Pengisi daya nirkabel',
    'Bluetooth / USB receiver'=>'Bluetooth / receiver USB',
    'USB / 3.5 mm'=>'USB / jack audio 3,5 mm',
];
header_html($p['name']);?>
<div class="product-detail">
  <div class="product-image"><?php if(!empty($p['image'])):?><img src="<?=url($p['image'])?>" alt="<?=e($p['name'])?>"><?php else:?><?=e($p['image']?:'📱')?><?php endif;?></div>
  <div>
    <p class="muted"><?=e($p['category'])?> · <?=e($p['brand']??'')?></p>
    <h1><?=e($p['name'])?></h1>
    <p><?=e($p['description'])?></p>
    <p><b>Garansi:</b> <?=e($p['warranty_type'])?> <?= (int)$p['warranty_months']?> bulan</p>
    <h3>Pilih Varian</h3>
    <form method="post" action="<?=url('cart.php')?>"><?=csrf_field()?>
      <select name="variant_id"><?php foreach($variants as $v):?><option value="<?=$v['id']?>"><?=e(trim(($v['color']??'').' '.($v['capacity']??'').' '.($v['ram']??'')))?> — <?=money($v['price'])?> (Stok <?=$v['stock']?>)</option><?php endforeach;?></select>
      <div class="field" style="margin-top:12px"><label>Jumlah</label><input type="number" name="quantity" min="1" value="1"></div>
      <button class="btn">Tambah ke Keranjang</button>
    </form>
    <h3>Spesifikasi</h3>
    <?php if($specifications):?>
      <dl class="product-spec-list">
        <?php foreach($specifications as $label=>$value):?>
          <div class="product-spec-item">
            <dt><?=e($specificationLabels[$label]??$label)?></dt>
            <dd><?=e($specificationValues[$value]??$value)?></dd>
          </div>
        <?php endforeach;?>
      </dl>
    <?php else:?>
      <p class="muted">Spesifikasi belum tersedia.</p>
    <?php endif;?>
  </div>
</div>
<?php footer_html();?>
