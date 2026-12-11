<?php
require_once __DIR__.'/../../app/helpers.php';require_role(['admin','owner']);verify_csrf();
if($_SERVER['REQUEST_METHOD']==='POST'){
    $name=trim($_POST['name']??'');
    $category=(int)($_POST['category_id']??0);
    $brand=(int)($_POST['brand_id']??0);
    $price=(float)($_POST['price']??0);
    $stock=(int)($_POST['stock']??0);
    $sku=trim($_POST['sku']??'');
    $slug=strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/','-', $name),'-')).'-'.substr(bin2hex(random_bytes(3)),0,6);
    $image=null;
    if(isset($_FILES['image']) && ($_FILES['image']['error']===UPLOAD_ERR_OK)){
        $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        $type=mime_content_type($_FILES['image']['tmp_name']);
        if(!isset($allowed[$type]) || $_FILES['image']['size']>2*1024*1024){
            flash('Gambar harus JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.');
            redirect('admin/products.php');
        }
        if(!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH,0775,true);
        $filename='product-'.substr(bin2hex(random_bytes(8)),0,16).'.'.$allowed[$type];
        if(!move_uploaded_file($_FILES['image']['tmp_name'],UPLOAD_PATH.$filename)){
            flash('Gambar gagal diunggah.');
            redirect('admin/products.php');
        }
        $image='uploads/'.$filename;
    } elseif(isset($_FILES['image']) && $_FILES['image']['error']!==UPLOAD_ERR_NO_FILE){
        flash('Gambar gagal diunggah.');
        redirect('admin/products.php');
    }
    if($name&&$category&&$price>0&&$sku){try{$pdo=db();$pdo->beginTransaction();$s=$pdo->prepare('INSERT INTO products(category_id,brand_id,name,slug,description,warranty_type,warranty_months,weight_gram,image) VALUES(?,?,?,?,?,?,?,?,?)');$s->execute([$category,$brand?:null,$name,$slug,trim($_POST['description']??''),$_POST['warranty_type']??'resmi',(int)($_POST['warranty_months']??12),(int)($_POST['weight_gram']??500),$image]);$pid=$pdo->lastInsertId();$s=$pdo->prepare('INSERT INTO product_variants(product_id,sku,color,capacity,price,stock) VALUES(?,?,?,?,?,?)');$s->execute([$pid,$sku,trim($_POST['color']??''),trim($_POST['capacity']??''),$price,$stock]);$pdo->commit();log_activity('Tambah produk',$name);flash('Produk berhasil ditambahkan.');}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();flash('Gagal menyimpan produk. Periksa SKU dan data.');}}else flash('Nama, kategori, SKU, dan harga wajib diisi.');
    redirect('admin/products.php');
}
require_once __DIR__.'/../../app/layout.php';$rows=db()->query('SELECT p.id,p.name,p.image,c.name category,MIN(v.price) price,SUM(v.stock) stock FROM products p JOIN categories c ON c.id=p.category_id JOIN product_variants v ON v.product_id=p.id GROUP BY p.id ORDER BY p.created_at DESC')->fetchAll();$cats=db()->query('SELECT * FROM categories')->fetchAll();$brands=db()->query('SELECT * FROM brands')->fetchAll();header_html('Produk',true);?>
<div class="page-head"><div><h1>Manajemen Produk</h1><p>Tambah dan pantau katalog gadget.</p></div></div><div class="grid2"><div class="panel"><h3>Tambah Produk + Varian Awal</h3><form method="post" enctype="multipart/form-data"><?=csrf_field()?><div class="field"><label>Nama Produk</label><input name="name" required></div><div class="two-col"><div class="field"><label>Kategori</label><select name="category_id"><?php foreach($cats as $c):?><option value="<?=$c['id']?>"><?=e($c['name'])?></option><?php endforeach;?></select></div><div class="field"><label>Merek</label><select name="brand_id"><option value="">- Pilih -</option><?php foreach($brands as $b):?><option value="<?=$b['id']?>"><?=e($b['name'])?></option><?php endforeach;?></select></div></div><div class="two-col"><div class="field"><label>SKU Varian</label><input name="sku" required></div><div class="field"><label>Warna</label><input name="color"></div></div><div class="two-col"><div class="field"><label>Kapasitas</label><input name="capacity"></div><div class="field"><label>Harga (Rp)</label><input type="number" name="price" min="1" required></div></div><div class="two-col"><div class="field"><label>Stok</label><input type="number" name="stock" min="0" value="0"></div><div class="field"><label>Berat (gram)</label><input type="number" name="weight_gram" value="500"></div></div><div class="field"><label>Gambar Produk</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div><div class="field"><label>Deskripsi</label><textarea name="description"></textarea></div><button class="btn">Simpan Produk</button></form></div><div class="panel"><h3>Daftar Produk</h3><div class="table-wrap"><table><tr><th>Gambar</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th></tr><?php foreach($rows as $r):?><tr><td><?php if(!empty($r['image'])):?><img src="<?=url($r['image'])?>" alt="<?=e($r['name'])?>" style="width:42px;height:42px;object-fit:contain;border-radius:6px;background:#f5f6f8"><?php else:?>-<?php endif;?></td><td><?=e($r['name'])?></td><td><?=e($r['category'])?></td><td><?=money($r['price'])?></td><td><?=$r['stock']?></td></tr><?php endforeach;?></table></div></div></div><?php footer_html(true);?>
