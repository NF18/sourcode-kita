<?php
require_once __DIR__.'/../app/layout.php';
header_html('Beranda');
$rows=db()->query("SELECT p.id,p.name,p.description,p.image,c.name category,MAX(b.name) brand,MIN(v.price) price,SUM(v.stock) stock,(SELECT v2.id FROM product_variants v2 WHERE v2.product_id=p.id ORDER BY v2.price LIMIT 1) variant_id,(SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN product_variants sv ON sv.id=oi.variant_id JOIN orders so ON so.id=oi.order_id WHERE sv.product_id=p.id AND so.status<>'Dibatalkan') sold FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id JOIN product_variants v ON v.product_id=p.id WHERE p.is_active=1 GROUP BY p.id ORDER BY p.created_at DESC")->fetchAll();
$categoryRows=db()->query("SELECT c.name,COUNT(DISTINCT p.id) product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_active=1 GROUP BY c.id ORDER BY c.name")->fetchAll();
$query=trim($_GET['q']??'');
$categoryIcons=['Smartphone'=>'📱','Laptop'=>'💻','Aksesori'=>'🎧','Tablet'=>'🖥️','Smartwatch'=>'⌚'];
$categoryLabels=['Smartphone'=>'Ponsel','Laptop'=>'Komputer','Aksesori'=>'Aksesori','Tablet'=>'Tablet','Smartwatch'=>'Jam Pintar'];
?>
<section class="nova-hero">
  <div class="nova-hero-copy">
    <span class="nova-kicker"><b></b> Produk Terbaru</span>
    <h1>Headphone Nirkabel<br>Roco</h1>
    <p>Nikmati kualitas suara jernih dengan bass mantap dan nyaman digunakan sepanjang hari.</p>
    <a class="nova-primary-btn" href="<?=url('products.php')?>">Belanja Sekarang <span>→</span></a>
  </div>
  <div class="nova-hero-product">
    <div class="nova-price-badge">Pilihan<br><strong>Unggulan</strong></div>
    <div class="nova-headphones" aria-label="Headphone nirkabel">🎧</div>
  </div>
</section>

<section class="nova-section nova-category-section">
  <div class="nova-section-heading"><div><span class="nova-kicker"><b></b> Belanja Berdasarkan Kategori</span><h2>Pilih Kategori</h2></div></div>
  <div class="nova-categories">
    <?php foreach($categoryRows as $item): ?>
      <a href="<?=url('products.php?category='.rawurlencode($item['name']))?>">
        <span><?=e($categoryIcons[$item['name']]??'✦')?></span>
        <b><?=e($categoryLabels[$item['name']]??$item['name'])?></b>
        <small><?= (int)$item['product_count'] ?> produk</small>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="nova-promo">
  <div class="nova-promo-copy"><span class="nova-kicker"><b></b> Penawaran Spesial</span><h2>Tingkatkan<br>Pengalaman Musik</h2><div class="nova-countdown"><span><strong>16</strong><small>Hari</small></span><span><strong>10</strong><small>Jam</small></span><span><strong>56</strong><small>Menit</small></span><span><strong>54</strong><small>Detik</small></span></div><a class="nova-primary-btn" href="<?=url('products.php?category=Aksesori')?>">Lihat Produk <span>→</span></a></div>
  <div class="nova-promo-product">🎧</div>
</section>

<section class="nova-section" id="products">
  <div class="nova-section-heading nova-products-heading"><div><span class="nova-kicker"><b></b> Koleksi Kami</span><h2>Produk Pilihan Terlaris</h2></div><a href="<?=url('products.php')?>">Lihat Semua Produk <span>→</span></a></div>
  <?php if($query): ?><p class="nova-search-result">Hasil pencarian: <strong><?=e($query)?></strong></p><?php endif; ?>
  <div class="products-dashboard-grid">
  <?php foreach($rows as $p): if($query && stripos($p['name'].' '.$p['category'],$query)===false) continue; ?>
    <article class="products-dashboard-card">
      <a class="products-dashboard-image" href="<?=url('product.php?id='.$p['id'])?>">
        <?php if(!empty($p['image'])): ?><img src="<?=url($p['image'])?>" alt="<?=e($p['name'])?>"><?php else: ?><span><?=e($categoryIcons[$p['category']]??'✦')?></span><?php endif; ?>
      </a>
      <div class="products-dashboard-card-heading">
        <div><a href="<?=url('product.php?id='.$p['id'])?>"><?=e($p['name'])?></a><small><?=e($p['category'])?><?=!empty($p['brand'])?' · '.e($p['brand']):''?></small></div>
        <strong><?=money($p['price'])?></strong>
      </div>
      <div class="products-dashboard-card-footer">
        <div><span>Stok: <b><?= (int)$p['stock'] ?></b></span><span>Terjual: <b><?= (int)$p['sold'] ?></b></span></div>
        <a class="products-detail-arrow" href="<?=url('product.php?id='.$p['id'])?>" aria-label="Detail <?=e($p['name'])?>">↗</a>
      </div>
      <form class="products-quick-add" method="post" action="<?=url('cart.php')?>"><?=csrf_field()?><input type="hidden" name="variant_id" value="<?=(int)$p['variant_id']?>"><input type="hidden" name="quantity" value="1"><button type="submit" <?=((int)$p['stock']<1)?'disabled':''?>>＋ Tambah ke Keranjang</button></form>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<section class="nova-services"><div><span>▣</span><p><strong>Pengiriman</strong><small>Ongkir simulasi <?=money(15000)?></small></p></div><div><span>↻</span><p><strong>Layanan Retur</strong><small>Lihat ketentuan toko</small></p></div><div><span>▤</span><p><strong>Pembayaran</strong><small>Pemrosesan pembayaran masih simulasi</small></p></div><div><span>◇</span><p><strong>Bantuan Pelanggan</strong><small>Informasi dan layanan pelanggan</small></p></div></section>
<?php footer_html(); ?>
