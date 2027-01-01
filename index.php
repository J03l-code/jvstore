<?php
/**
 * JVSTORE - index.php (Página Principal)
 */
$pageTitle = 'Inicio';
$pageDescription = 'Tu tienda online de confianza - Productos y Servicios';
require_once 'includes/header.php';

$db = getDB();

// Banners para el hero
$banners = $db->query("SELECT * FROM banners WHERE activo=1 AND posicion='principal' ORDER BY orden LIMIT 5")->fetchAll();

// Marcas
$marcas = [];
try {
    $marcas = $db->query("SELECT * FROM marcas WHERE activo=1 ORDER BY orden")->fetchAll();
} catch (Exception $e) {}

// Productos destacados
$destacados = $db->query("
  SELECT p.*, c.nombre AS cat_nombre, c.slug AS cat_slug
  FROM productos p
  LEFT JOIN categorias c ON p.categoria_id = c.id
  WHERE p.activo=1 AND p.destacado=1
  ORDER BY p.created_at DESC LIMIT 8
")->fetchAll();

// Productos nuevos
$nuevos = $db->query("
  SELECT p.*, c.nombre AS cat_nombre
  FROM productos p
  LEFT JOIN categorias c ON p.categoria_id = c.id
  WHERE p.activo=1 AND p.nuevo=1
  ORDER BY p.created_at DESC LIMIT 4
")->fetchAll();

// Productos para los 2 cuadros laterales junto al banner principal (con carrusel si hay 3+)
$bannerLateral = $db->query("
  SELECT p.*, c.nombre AS cat_nombre
  FROM productos p
  LEFT JOIN categorias c ON p.categoria_id = c.id
  WHERE p.activo=1 AND p.en_banner_lateral=1
  ORDER BY p.updated_at DESC, p.id DESC LIMIT 12
")->fetchAll();

if (empty($bannerLateral)) {
    $bannerLateral = $db->query("
      SELECT p.*, c.nombre AS cat_nombre
      FROM productos p
      LEFT JOIN categorias c ON p.categoria_id = c.id
      WHERE p.activo=1 AND p.destacado=1
      ORDER BY p.updated_at DESC, p.id DESC LIMIT 8
    ")->fetchAll();
}
if (empty($bannerLateral)) {
    $bannerLateral = $db->query("
      SELECT p.*, c.nombre AS cat_nombre
      FROM productos p
      LEFT JOIN categorias c ON p.categoria_id = c.id
      WHERE p.activo=1
      ORDER BY p.created_at DESC LIMIT 4
    ")->fetchAll();
}

$mostrarBotonesHero = getSiteConfig('mostrar_botones_hero', '0') === '1';
$mostrarBarraStats  = getSiteConfig('mostrar_barra_stats', '0') === '1';
$mostrarServicios   = getSiteConfig('mostrar_servicios', '1') === '1';
$mostrarProductos   = getSiteConfig('mostrar_productos', '1') === '1';

// Categorías de productos
$productCats = $db->query("SELECT * FROM categorias WHERE activo=1 AND tipo IN ('producto','ambos') ORDER BY orden,id LIMIT 12")->fetchAll();
// Servicios principales (que actúan como categorías)
$mainServices = $db->query("SELECT * FROM servicios WHERE parent_id IS NULL AND activo=1 ORDER BY orden,id LIMIT 12")->fetchAll();

// Servicios destacados
$servicios = $db->query("
  SELECT s.*, c.nombre AS cat_nombre
  FROM servicios s
  LEFT JOIN categorias c ON s.categoria_id = c.id
  WHERE s.activo=1 AND s.destacado=1
  ORDER BY s.orden LIMIT 4
")->fetchAll();

$totalProductos = $db->query("SELECT COUNT(*) FROM productos WHERE activo=1")->fetchColumn();
$totalCategorias = $db->query("SELECT COUNT(*) FROM categorias WHERE activo=1")->fetchColumn();
$testimonios = $db->query("SELECT * FROM testimonios WHERE activo=1 ORDER BY orden, id LIMIT 6")->fetchAll();
$whatsapp = getSiteConfig('whatsapp', WHATSAPP_NUMBER);
$siteName = getSiteConfig('site_name', SITE_NAME);
?>

<!-- HERO -->
<section style="background:var(--offwhite);padding:10px 0 0;">
<div class="container">
<div class="jv-hero">

  <!-- Slider principal -->
  <div class="jv-hero-main">
    <?php if(empty($banners)): ?>
    <div class="jv-hero-slide active" style="background-image:url('https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=1200&q=80')"></div>
    <?php else: foreach($banners as $i=>$b): ?>
    <div class="jv-hero-slide <?= $i===0?'active':'' ?>" style="background-image:url('<?= sanitize($b['imagen_url']) ?>')"></div>
    <?php endforeach; endif; ?>
    <div class="jv-hero-overlay"></div>
    <div class="jv-hero-content">
      <?php if(!empty($banners)): $b=$banners[0]; ?>
      <h1><?= sanitize($b['titulo'] ?? 'JVN Soluciones') ?></h1>
      <p><?= sanitize($b['subtitulo'] ?? 'Productos y servicios profesionales con atención personalizada en Riobamba') ?></p>
      <?php if($mostrarBotonesHero): ?>
      <div class="jv-hero-btns">
        <a href="<?= BASE_URL ?>tienda.php" class="btn-primary"><i class="fas fa-store"></i> Ver Productos</a>
        <a href="<?= BASE_URL ?>servicios.php" class="btn-outline"><i class="fas fa-cogs"></i> Ver Servicios</a>
      </div>
      <?php endif; ?>
      <?php else: ?>
      <h1>Catálogo Comercial y <em>Soluciones</em></h1>
      <p>Productos de calidad y servicios profesionales con atención personalizada en Riobamba.</p>
      <?php if($mostrarBotonesHero): ?>
      <div class="jv-hero-btns">
        <a href="<?= BASE_URL ?>tienda.php" class="btn-primary"><i class="fas fa-store"></i> Ver Productos</a>
        <a href="<?= BASE_URL ?>servicios.php" class="btn-outline"><i class="fas fa-cogs"></i> Ver Servicios</a>
      </div>
      <?php endif; ?>
      <?php endif; ?>
      <div class="jv-hero-dots" id="heroDots">
        <?php $count=max(1,count($banners)); for($i=0;$i<$count;$i++): ?>
        <button class="jv-dot <?= $i===0?'active':'' ?>" onclick="jvGoSlide(<?=$i?>)"></button>
        <?php endfor; ?>
      </div>
    </div>
  </div>

  <!-- Banners laterales (productos destacados en carrusel) -->
  <div class="jv-hero-side" id="heroSideCarousel" data-total="<?= count($bannerLateral) ?>">
    <?php if(!empty($bannerLateral)):
      foreach($bannerLateral as $idx => $item):
        $esAsesItem = isAsesoramientoProduct($item);
        $tagText = $esAsesItem ? 'ASESORÍA' : (!empty($item['precio_oferta']) ? 'OFERTA' : 'DESTACADO');
        $isInitialVisible = $idx < 2;
    ?>
    <a href="<?= BASE_URL ?>producto.php?id=<?= $item['id'] ?>"
       class="jv-hero-card<?= $isInitialVisible ? ' side-visible' : ' side-hidden' ?>"
       data-side-idx="<?= $idx ?>">
      <img src="<?= getProductImage($item['imagen_url']) ?>" alt="<?= sanitize($item['nombre']) ?>">
      <div class="jv-hero-card-overlay"></div>
      <div class="jv-hero-card-body">
        <div class="tag<?= $esAsesItem ? ' tag-wa' : '' ?>"><?= $tagText ?></div>
        <h3><?= sanitize($item['nombre']) ?></h3>
        <?php if($esAsesItem): ?>
        <div class="side-wa-pill"><i class="fab fa-whatsapp"></i> Solicitar asesoramiento</div>
        <?php else: ?>
        <div class="price">
          <?= formatPrice($item['precio_oferta'] ?: $item['precio']) ?>
          <?php if(!empty($item['precio_oferta'])): ?>
          <s style="font-size:11px;opacity:.75;margin-left:4px"><?= formatPrice($item['precio']) ?></s>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </a>
    <?php endforeach; ?>
    <?php if(count($bannerLateral) > 2): ?>
    <div class="jv-side-controls" aria-label="Cambiar destacados">
      <button type="button" onclick="jvSideStep(-1)" title="Anterior"><i class="fas fa-chevron-up"></i></button>
      <button type="button" onclick="jvSideStep(1)" title="Siguiente"><i class="fas fa-chevron-down"></i></button>
    </div>
    <?php endif; ?>
    <?php else: ?>
    <a href="<?= BASE_URL ?>tienda.php" class="jv-hero-card side-visible"
       style="background:linear-gradient(135deg,var(--navy),var(--navy-mid));">
      <div class="jv-hero-card-body" style="justify-content:center;text-align:center;">
        <div class="tag">CATÁLOGO</div>
        <h3>Ver todos los productos</h3>
      </div>
    </a>
    <?php endif; ?>
  </div>

</div>
</div>
</section>

<!-- BRANDS -->
<?php if(!empty($marcas)): ?>
<div class="jv-brands">
  <div class="jv-brands-track" id="brandsTrack">
    <?php for($r=0;$r<2;$r++): foreach($marcas as $m): ?>
    <img src="<?= BASE_URL . $m['imagen_url'] ?>" alt="<?= sanitize($m['nombre']) ?>">
    <?php endforeach; endfor; ?>
  </div>
</div>
<?php else: ?>
<div class="jv-brands">
  <div class="jv-brands-track" id="brandsTrack">
    <?php for($r=0;$r<2;$r++): ?>
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2f/Mastercard-logo.svg/200px-Mastercard-logo.svg.png" alt="Mastercard">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5e/Visa_Inc._logo.svg/200px-Visa_Inc._logo.svg.png" alt="Visa">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/b5/PayPal.svg/200px-PayPal.svg.png" alt="PayPal">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/f/fa/Apple_logo_black.svg/100px-Apple_logo_black.svg.png" alt="Apple">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/24/Samsung_Logo.svg/200px-Samsung_Logo.svg.png" alt="Samsung">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2f/Bosch-logo.svg/200px-Bosch-logo.svg.png" alt="Bosch">
    <?php endfor; ?>
  </div>
</div>
<?php endif; ?>

<!-- STATS (opcional desde Configuración) -->
<?php if($mostrarBarraStats): ?>
<div style="background:var(--navy);padding:20px 0;">
  <div class="container jv-stats-grid">
    <div style="padding:10px;border-right:1px solid rgba(255,255,255,.1)">
      <div style="font-family:'Plus Jakarta Sans',system-ui,sans-serif;font-size:1.6rem;font-weight:900;color:var(--gold)"><?= number_format($totalProductos) ?>+</div>
      <div style="font-size:12px;color:var(--silver);text-transform:uppercase;letter-spacing:1px">Productos</div>
    </div>
    <div style="padding:10px;border-right:1px solid rgba(255,255,255,.1)">
      <div style="font-family:'Plus Jakarta Sans',system-ui,sans-serif;font-size:1.6rem;font-weight:900;color:var(--gold)"><?= $totalCategorias ?>+</div>
      <div style="font-size:12px;color:var(--silver);text-transform:uppercase;letter-spacing:1px">Categorías</div>
    </div>
    <div style="padding:10px;border-right:1px solid rgba(255,255,255,.1)">
      <div style="font-family:'Plus Jakarta Sans',system-ui,sans-serif;font-size:1.35rem;font-weight:900;color:var(--gold)">Directa</div>
      <div style="font-size:12px;color:var(--silver);text-transform:uppercase;letter-spacing:1px">Asesoría Comercial</div>
    </div>
    <div style="padding:10px;">
      <div style="font-family:'Plus Jakarta Sans',system-ui,sans-serif;font-size:1.35rem;font-weight:900;color:var(--gold)">Riobamba</div>
      <div style="font-size:12px;color:var(--silver);text-transform:uppercase;letter-spacing:1px">Atención Personalizada</div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- CATEGORÍAS DE PRODUCTOS -->
<?php if(!empty($productCats)): ?>
<section class="jv-section bg-white" style="padding-bottom: 20px;">
<div class="container">
  <div class="jv-section-header">
    <h2>Categorías de Productos</h2>
    <a href="<?= BASE_URL ?>tienda.php">Ver Tienda <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="jv-cats-grid">
    <?php foreach($productCats as $c): ?>
    <a href="<?= BASE_URL ?>tienda.php?categoria=<?= $c['slug'] ?>" class="jv-cat-card">
      <div class="jv-cat-icon" style="background:<?= sanitize($c['color'] ?? '#1B2A4A') ?>"><i class="<?= sanitize($c['icono']) ?>"></i></div>
      <h3><?= sanitize($c['nombre']) ?></h3>
    </a>
    <?php endforeach; ?>
  </div>
</div>
</section>
<?php endif; ?>

<!-- SERVICIOS -->
<?php if(!empty($mainServices)): ?>
<section class="jv-section bg-white" style="padding-top: 20px;">
<div class="container">
  <div class="jv-section-header" style="border-top: 1px solid #f1f5f9; padding-top: 30px;">
    <h2>Servicios</h2>
    <a href="<?= BASE_URL ?>servicios.php">Ver Todos <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="jv-cats-grid">
    <?php foreach($mainServices as $s): ?>
    <a href="<?= BASE_URL ?>servicio.php?id=<?= $s['id'] ?>" class="jv-cat-card">
      <div class="jv-cat-icon" style="background:#1B2A4A"><i class="<?= sanitize($s['icono'] ?? 'fas fa-cog') ?>"></i></div>
      <h3><?= sanitize($s['titulo']) ?></h3>
    </a>
    <?php endforeach; ?>
  </div>
</div>
</section>
<?php endif; ?>

<!-- PRODUCTOS DESTACADOS -->
<?php if(!empty($destacados)): ?>
<section class="jv-section">
<div class="container">
  <div class="jv-section-header">
    <h2>Productos Destacados</h2>
    <a href="<?= BASE_URL ?>tienda.php?destacado=1">Ver todos <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="jv-products-grid">
    <?php foreach($destacados as $p): $esAses = isAsesoramientoProduct($p); ?>
    <div class="jv-card">
      <a href="<?= BASE_URL ?>producto.php?id=<?= $p['id'] ?>">
        <div class="jv-card-img">
          <img src="<?= getProductImage($p['imagen_url']) ?>" alt="<?= sanitize($p['nombre']) ?>" loading="lazy">
          <?php if(!$esAses && $p['precio_oferta'] && $p['precio'] > 0): $pct=round(100-($p['precio_oferta']/$p['precio']*100)); ?>
          <span class="jv-badge sale">-<?=$pct?>%</span><?php endif; ?>
          <?php if($p['nuevo']): ?><span class="jv-badge new" style="top:<?= (!$esAses && $p['precio_oferta'])?'34':'10' ?>px">NUEVO</span><?php endif; ?>
        </div>
      </a>
      <div class="jv-card-body">
        <div class="jv-card-cat"><?= sanitize($p['cat_nombre']??'') ?></div>
        <a href="<?= BASE_URL ?>producto.php?id=<?= $p['id'] ?>">
          <h3 class="jv-card-title"><?= sanitize($p['nombre']) ?></h3>
        </a>
        <?php if(!empty($p['descripcion_corta'])): ?>
          <p style="font-size:12.3px; color:#64748b; line-height:1.4; margin: 4px 0 8px; display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical; overflow:hidden; font-weight:500;">
            <?= sanitize($p['descripcion_corta']) ?>
          </p>
        <?php endif; ?>
        <div class="jv-card-footer">
          <?php if($esAses): ?>
          <a href="<?= getAsesoramientoWhatsAppUrl($p, $whatsapp) ?>" target="_blank" rel="noopener" class="btn-asesoramiento">
            <i class="fab fa-whatsapp"></i> Solicitar asesoramiento
          </a>
          <?php else: ?>
          <div class="jv-price-wrap">
            <span class="jv-price"><?= formatPrice($p['precio_oferta']??$p['precio']) ?></span>
            <?php if($p['precio_oferta']): ?><span class="jv-price-old"><?= formatPrice($p['precio']) ?></span><?php endif; ?>
          </div>
          <button class="btn-cart" onclick="addToCart(<?= $p['id'] ?>)" title="Agregar al carrito">
            <i class="fas fa-cart-plus"></i>
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
</section>
<?php endif; ?>

<!-- BANNER PROMO -->
<section class="jv-section bg-offwhite" style="padding:30px 0;">
<div class="container">
  <div class="jv-promo-banner">
    <div class="jv-promo-text">
      <h2>¿Necesitas <em>asesoría</em> personalizada?</h2>
      <p>Contáctanos por WhatsApp y te ayudamos a encontrar lo que necesitas.</p>
    </div>
    <div class="jv-promo-cta">
      <a href="https://wa.me/<?= $whatsapp ?>?text=Hola,%20necesito%20información" target="_blank" class="btn-wa">
        <i class="fab fa-whatsapp"></i> Chatear por WhatsApp
      </a>
      <a href="<?= BASE_URL ?>contacto.php" class="btn-outline" style="text-align:center;padding:13px 24px;border-color:rgba(255,255,255,.3);color:#fff">
        <i class="fas fa-envelope"></i> Enviar Mensaje
      </a>
    </div>
  </div>
</div>
</section>

<!-- SERVICIOS -->
<?php if(!empty($servicios)): ?>
<section class="jv-section bg-white">
<div class="container">
  <div class="jv-section-header">
    <div>
      <span class="section-tag">Lo que ofrecemos</span>
      <h2>Nuestros Servicios</h2>
    </div>
    <a href="<?= BASE_URL ?>servicios.php">Ver todos <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="jv-services-grid">
    <?php foreach($servicios as $s): ?>
    <div class="jv-service-card">
      <div class="jv-service-icon"><i class="<?= sanitize($s['icono']) ?>"></i></div>
      <h3><?= sanitize($s['titulo']) ?></h3>
      <p><?= sanitize($s['descripcion_corta']??'') ?></p>
      <?php if($s['precio_desde']): ?>
      <div class="jv-service-price">Desde <strong><?= formatPrice($s['precio_desde']) ?></strong></div>
      <?php endif; ?>
      <br>
      <a href="<?= BASE_URL ?>servicio.php?id=<?= $s['id'] ?>" class="btn-service">
        Ver Detalles <i class="fas fa-arrow-right"></i>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</div>
</section>
<?php endif; ?>

<!-- NUEVOS PRODUCTOS -->
<?php if(!empty($nuevos)): ?>
<section class="jv-section">
<div class="container">
  <div class="jv-section-header">
    <div>
      <span class="section-tag">Recién llegados</span>
      <h2>Nuevos en Tienda</h2>
    </div>
    <a href="<?= BASE_URL ?>tienda.php?nuevo=1">Ver todos <i class="fas fa-arrow-right"></i></a>
  </div>
  <div class="jv-products-grid">
    <?php foreach($nuevos as $p): $esAses = isAsesoramientoProduct($p); ?>
    <div class="jv-card">
      <a href="<?= BASE_URL ?>producto.php?id=<?= $p['id'] ?>">
        <div class="jv-card-img">
          <img src="<?= getProductImage($p['imagen_url']) ?>" alt="<?= sanitize($p['nombre']) ?>" loading="lazy">
          <span class="jv-badge new">NUEVO</span>
        </div>
      </a>
      <div class="jv-card-body">
        <div class="jv-card-cat"><?= sanitize($p['cat_nombre']??'') ?></div>
        <a href="<?= BASE_URL ?>producto.php?id=<?= $p['id'] ?>"><h3 class="jv-card-title"><?= sanitize($p['nombre']) ?></h3></a>
        <?php if(!empty($p['descripcion_corta'])): ?>
          <p style="font-size:12.3px; color:#64748b; line-height:1.4; margin: 4px 0 8px; display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical; overflow:hidden; font-weight:500;">
            <?= sanitize($p['descripcion_corta']) ?>
          </p>
        <?php endif; ?>
        <div class="jv-card-footer">
          <?php if($esAses): ?>
          <a href="<?= getAsesoramientoWhatsAppUrl($p, $whatsapp) ?>" target="_blank" rel="noopener" class="btn-asesoramiento">
            <i class="fab fa-whatsapp"></i> Solicitar asesoramiento
          </a>
          <?php else: ?>
          <span class="jv-price"><?= formatPrice($p['precio_oferta']??$p['precio']) ?></span>
          <button class="btn-cart" onclick="addToCart(<?= $p['id'] ?>)" title="Agregar al carrito"><i class="fas fa-cart-plus"></i></button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
</section>
<?php endif; ?>

<!-- TESTIMONIOS -->
<section class="jv-section bg-white">
<div class="container">
  <div class="jv-section-header">
    <div><span class="section-tag">Opiniones</span><h2>Lo que dicen nuestros clientes</h2></div>
  </div>
  <div class="jv-testimonials-grid">
    <?php if(!empty($testimonios)): ?>
      <?php foreach($testimonios as $t): ?>
      <div class="jv-testi">
        <div class="jv-testi-stars" style="color:#d4af37; margin-bottom:10px;">
          <?php for($i=1; $i<=5; $i++): ?>
            <i class="<?= $i <= $t['estrellas'] ? 'fas fa-star' : 'far fa-star' ?>"></i>
          <?php endfor; ?>
        </div>
        <p style="font-style:italic; color:#334155; line-height:1.6;">"<?= sanitize($t['comentario']) ?>"</p>
        <div style="display:flex; align-items:center; gap:12px; margin-top:20px; border-top:1px solid #f1f5f9; padding-top:12px;">
          <?php if($t['imagen_url']): ?>
            <img src="<?= BASE_URL . $t['imagen_url'] ?>" style="width:42px; height:42px; border-radius:50%; object-fit:cover; border:2px solid #e2e8f0;">
          <?php else: ?>
            <div style="width:42px; height:42px; border-radius:50%; background:#e2e8f0; display:flex; align-items:center; justify-content:center; color:#94a3b8; border:2px solid #e2e8f0;"><i class="fas fa-user"></i></div>
          <?php endif; ?>
          <div>
            <div class="jv-testi-author" style="margin:0; font-weight:700; color:var(--navy); font-size:14px;"><?= sanitize($t['nombre_cliente']) ?></div>
            <?php if($t['cargo_empresa']): ?>
              <div class="jv-testi-role" style="margin:0; font-size:11px; color:#64748b; font-weight:500;"><?= sanitize($t['cargo_empresa']) ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="jv-testi">
        <div class="jv-testi-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
        <p>"Excelente servicio, recibí mi pedido en tiempo récord y la calidad superó mis expectativas. 100% recomendado."</p>
        <div class="jv-testi-author">Carlos M.</div><div class="jv-testi-role">Cliente verificado</div>
      </div>
      <div class="jv-testi">
        <div class="jv-testi-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i></div>
        <p>"Contraté el servicio de consultoría y fue muy profesional. Me ayudaron a mejorar mi negocio significativamente."</p>
        <div class="jv-testi-author">María F.</div><div class="jv-testi-role">Empresaria</div>
      </div>
      <div class="jv-testi">
        <div class="jv-testi-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
        <p>"Los productos son de primera calidad y el soporte al cliente es excelente. Ya hice mi tercera compra."</p>
        <div class="jv-testi-author">Roberto L.</div><div class="jv-testi-role">Cliente frecuente</div>
      </div>
    <?php endif; ?>
  </div>
</div>
</section>

<script>
(function(){
  const wrap = document.getElementById('heroSideCarousel');
  if (!wrap) return;
  const cards = Array.from(wrap.querySelectorAll('.jv-hero-card[data-side-idx]'));
  if (cards.length <= 2) return;
  let offset = 0;
  let timer = null;

  function renderSide() {
    const first = offset % cards.length;
    const second = (offset + 1) % cards.length;
    cards.forEach((c, i) => {
      if (i === first || i === second) {
        c.classList.remove('side-hidden');
        c.classList.add('side-visible');
        c.style.order = (i === first) ? '1' : '2';
      } else {
        c.classList.remove('side-visible');
        c.classList.add('side-hidden');
        c.style.order = '9';
      }
    });
  }

  window.jvSideStep = function(delta) {
    offset = (offset + delta + cards.length) % cards.length;
    renderSide();
  };

  function startAuto() {
    if (timer) clearInterval(timer);
    timer = setInterval(() => window.jvSideStep(1), 4500);
  }

  wrap.addEventListener('mouseenter', () => { if (timer) clearInterval(timer); });
  wrap.addEventListener('mouseleave', startAuto);

  renderSide();
  startAuto();
})();
</script>

<?php
require_once 'includes/footer.php';
?>