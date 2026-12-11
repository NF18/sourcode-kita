<?php
require_once __DIR__.'/../app/layout.php';
header_html('Produk');
$query=trim($_GET['q']??'');
$category=trim($_GET['category']??'');
$brand=trim($_GET['brand']??'');
$tab=$_GET['tab']??'all';
$sortSql=['popular'=>'sold DESC','newest'=>'p.created_at DESC','deals'=>'price ASC','all'=>'p.created_at DESC'][$tab]??'p.created_at DESC';
$rows=db()->query("SELECT p.id,p.name,p.description,p.image,c.name category,MAX(b.name) brand,MIN(v.price) price,SUM(v.stock) stock,(SELECT v2.id FROM product_variants v2 WHERE v2.product_id=p.id ORDER BY v2.price LIMIT 1) variant_id,(SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN product_variants sv ON sv.id=oi.variant_id JOIN orders so ON so.id=oi.order_id WHERE sv.product_id=p.id AND so.status<>'Dibatalkan') sold FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id JOIN product_variants v ON v.product_id=p.id WHERE p.is_active=1 GROUP BY p.id ORDER BY {$sortSql}")->fetchAll();
$categories=db()->query('SELECT c.name,COUNT(DISTINCT p.id) product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_active=1 GROUP BY c.id ORDER BY c.name')->fetchAll();
$brands=db()->query('SELECT DISTINCT b.name FROM brands b JOIN products p ON p.brand_id=b.id WHERE p.is_active=1 ORDER BY b.name')->fetchAll(PDO::FETCH_COLUMN);
$visibleRows=array_values(array_filter($rows,static function($product) use($query,$category,$brand) {
    return (!$query||stripos($product['name'].' '.$product['category'].' '.$product['brand'],$query)!==false)
        &&(!$category||$product['category']===$category)
        &&(!$brand||$product['brand']===$brand);
}));
$categoryIcons=['Smartphone'=>'📱','Laptop'=>'💻','Tablet'=>'▣','Smartwatch'=>'⌚','Aksesori'=>'🎧'];
$categoryLabels=['Smartphone'=>'Ponsel','Laptop'=>'Komputer','Tablet'=>'Tablet','Smartwatch'=>'Jam Pintar','Aksesori'=>'Aksesori'];
$filterParams=array_filter(['q'=>$query,'category'=>$category,'brand'=>$brand],static function($value){return $value!=='';});
$tabUrl=static function(string $value) use($filterParams): string {return url('products.php?'.http_build_query(array_merge($filterParams,['tab'=>$value])));};
$user=current_user();
?>
<div class="products-dashboard">
  <aside class="products-dash-sidebar">
    <p class="products-side-label">KATALOG</p>
    <h2>Jelajahi Produk</h2>
    <a class="products-side-link <?=$category===''?'active':''?>" href="<?=url('products.php')?>"><span>▦</span> Semua Produk <small><?=count($rows)?></small></a>
    <p class="products-side-label products-side-heading">BERDASARKAN KATEGORI</p>
    <?php foreach($categories as $item): ?>
      <a class="products-side-link <?=$category===$item['name']?'active':''?>" href="<?=url('products.php?category='.rawurlencode($item['name']))?>">
        <span><?=e($categoryIcons[$item['name']]??'◈')?></span><?=e($categoryLabels[$item['name']]??$item['name'])?><small><?= (int)$item['product_count'] ?></small>
      </a>
    <?php endforeach; ?>
    <div class="products-side-bottom"><span>◇</span> Belanja aman dan nyaman</div>
  </aside>

  <section class="products-dashboard-main">
    <div class="products-dashboard-heading">
      <div><small>KATALOG GADGETSHOP</small><h1>Produk</h1></div>
      <form class="products-search" method="get">
        <?php if($category): ?><input type="hidden" name="category" value="<?=e($category)?>"><?php endif; ?>
        <?php if($tab!=='all'): ?><input type="hidden" name="tab" value="<?=e($tab)?>"><?php endif; ?>
        <span>⌕</span><input type="search" name="q" value="<?=e($query)?>" placeholder="Cari produk">
        <button type="submit">Cari</button>
      </form>
      <?php if($user && in_array($user['role'],['admin','owner'],true)): ?>
        <a class="products-add-button" href="<?=url('admin/products.php')?>">＋ &nbsp; Kelola Produk</a>
      <?php else: ?>
        <a class="products-add-button" href="<?=url('cart.php')?>">＋ &nbsp; Keranjang</a>
      <?php endif; ?>
    </div>

    <div class="products-filter-row">
      <nav class="products-tabs" aria-label="Urutkan produk">
        <a class="<?=$tab==='all'?'active':''?>" href="<?=$tabUrl('all')?>">Semua Produk</a>
        <a class="<?=$tab==='popular'?'active':''?>" href="<?=$tabUrl('popular')?>">Paling Banyak Dibeli</a>
        <a class="<?=$tab==='newest'?'active':''?>" href="<?=$tabUrl('newest')?>">Produk Terbaru</a>
        <a class="<?=$tab==='deals'?'active':''?>" href="<?=$tabUrl('deals')?>">Harga Terbaik</a>
        <?php foreach($categories as $item): ?>
          <a class="<?=$category===$item['name']?'active':''?>" href="<?=url('products.php?category='.rawurlencode($item['name']))?>"><?=e($categoryLabels[$item['name']]??$item['name'])?></a>
        <?php endforeach; ?>
      </nav>
      <form class="products-brand-filter" method="get">
        <?php if($query): ?><input type="hidden" name="q" value="<?=e($query)?>"><?php endif; ?>
        <?php if($category): ?><input type="hidden" name="category" value="<?=e($category)?>"><?php endif; ?>
        <?php if($tab!=='all'): ?><input type="hidden" name="tab" value="<?=e($tab)?>"><?php endif; ?>
        <select name="brand" aria-label="Filter merek" onchange="this.form.submit()">
          <option value="">Semua Merek</option>
          <?php foreach($brands as $brandName): ?><option value="<?=e($brandName)?>" <?=$brand===$brandName?'selected':''?>><?=e($brandName)?></option><?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if($query): ?><p class="products-search-result">Hasil pencarian untuk <strong><?=e($query)?></strong></p><?php endif; ?>
    <div class="products-dashboard-grid">
      <?php foreach($visibleRows as $p): ?>
        <article class="products-dashboard-card">
          <a class="products-dashboard-image" href="<?=url('product.php?id='.$p['id'])?>">
            <?php if($p['image']): ?><img src="<?=url($p['image'])?>" alt="<?=e($p['name'])?>"><?php else: ?><span><?=e($categoryIcons[$p['category']]??'✦')?></span><?php endif; ?>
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
      <?php if(!$visibleRows): ?><p class="products-empty">Produk tidak ditemukan. Coba kata kunci atau filter lain.</p><?php endif; ?>
    </div>
  </section>
</div>
<?php footer_html(false,true); ?>
