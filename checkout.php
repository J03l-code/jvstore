<?php
/**
 * JVSTORE - Checkout (Finalizar Compra)
 * Usa el esquema correcto: pedidos con cliente_id, items JSON, created_at
 */
$pageTitle = 'Confirmar Pedido por WhatsApp';
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/helpers.php';

$carrito = $_SESSION['carrito'] ?? [];
if (empty($carrito)) {
    setFlash('warning', 'Tu carrito está vacío. Agrega productos antes de continuar.');
    redirect(BASE_URL . 'tienda.php');
}

$user     = isLoggedIn() ? getCurrentUser() : null;
$subtotal = getCartTotal();
$iva      = $subtotal * (IVA_PORCENTAJE / 100);
$envio    = 0.00; // Entrega y pago se coordinan por WhatsApp Business
$total    = $subtotal + $iva;

// ── Procesar pedido (POST) ────────────────────────────────────────────────────
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombreCli  = $user ? $user['nombre'] : trim($_POST['nombre'] ?? '');
    $emailCli   = $user ? $user['email']  : trim($_POST['email']  ?? '');
    $direccion  = trim($_POST['direccion'] ?? '');
    $telefono   = trim($_POST['telefono']  ?? '');
    $notas      = trim($_POST['notas']     ?? '');
    $metodoPago = 'whatsapp';

    if (empty($nombreCli) || empty($direccion) || empty($telefono)) {
        $error = 'Por favor completa tu nombre, teléfono y dirección.';
    } else {
        $codigo = 'JV-' . strtoupper(substr(uniqid(), -6));

        // Si el cliente tiene sesión iniciada, registrar pedido en BD para su historial
        if ($user) {
            $db = getDB();
            try {
                $db->beginTransaction();

                $itemsJson = json_encode(array_values($carrito));

                $stmt = $db->prepare("
                    INSERT INTO pedidos
                        (usuario_id, cliente_id, codigo, nombre_cliente, email_cliente, telefono,
                         direccion, items, subtotal, iva, costo_envio, total,
                         estado, metodo_pago, notas)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', ?, ?)
                ");
                $stmt->execute([
                    $user['id'],
                    $user['id'],
                    $codigo,
                    $nombreCli,
                    $emailCli,
                    $telefono,
                    $direccion,
                    $itemsJson,
                    $subtotal,
                    $iva,
                    $envio,
                    $total,
                    $metodoPago,
                    $notas,
                ]);

                // Descontar stock internamente (sin bloquear si llega a 0)
                foreach ($carrito as $item) {
                    $db->prepare("UPDATE productos SET stock = GREATEST(0, stock - ?) WHERE id = ?")
                       ->execute([$item['cantidad'], $item['id']]);
                }

                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('[Checkout] ' . $e->getMessage());
            }
        }

        // Vaciar carrito
        $_SESSION['carrito'] = [];
        syncCartToDB();

        // ── Mensaje de WhatsApp Business ─────────────────────────────────────
        $waNumber = preg_replace('/[^0-9]/', '', (string)getSiteConfig('whatsapp', WHATSAPP_NUMBER));
        $waText   = "🛒 *Nuevo Pedido #{$codigo} — JVN Soluciones*\n\n";
        $waText  .= "*Cliente:* {$nombreCli}\n";
        $waText  .= "*Teléfono:* {$telefono}\n";
        $waText  .= "*Dirección / Sector:* {$direccion}\n\n";
        $waText  .= "*Detalle del pedido:*\n";
        foreach ($carrito as $item) {
            $sub     = formatPrice($item['precio'] * $item['cantidad']);
            $waText .= "  - {$item['nombre']} ×{$item['cantidad']}: {$sub}\n";
        }
        $waText .= "\n";
        $waText .= "Subtotal: " . formatPrice($subtotal) . "\n";
        $waText .= "IVA (" . IVA_PORCENTAJE . "%): " . formatPrice($iva) . "\n";
        $waText .= "*Total estimado: " . formatPrice($total) . "*\n";
        if ($notas) $waText .= "Notas: {$notas}\n";
        $waText .= "\nHola, envío mi pedido para confirmar disponibilidad, entrega y forma de pago.";

        $waUrl = "https://api.whatsapp.com/send?phone={$waNumber}&text=" . rawurlencode($waText);

        setFlash('success', "¡Pedido #{$codigo} listo! Te estamos conectando con WhatsApp Business.");
        redirect($waUrl);
    }
}

require_once 'includes/header.php';
?>

<style>
.checkout-wrap {
    max-width: 960px;
    margin: 0 auto;
    padding: 2.5rem 1.5rem 4rem;
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 2rem;
    align-items: start;
}
@media(max-width:768px){ .checkout-wrap{grid-template-columns:1fr;} }

/* Formulario */
.checkout-form-card {
    background: #fff;
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 2px 16px rgba(0,0,0,0.07);
    border: 1px solid rgba(0,0,0,0.05);
}
.checkout-form-card h2 {
    font-size: 1.1rem; font-weight: 700; color: #1B2A4A;
    margin: 0 0 1.5rem;
    display: flex; align-items: center; gap: 8px;
}
.checkout-form-card h2 i { color: #0ea5e9; }

.cf-group { margin-bottom: 1rem; }
.cf-group label { display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:5px; }
.cf-group input,
.cf-group textarea,
.cf-group select {
    width: 100%;
    padding: 12px 14px;
    border: 2px solid #e5e7eb;
    border-radius: 10px;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    color: #1B2A4A;
    background: #fff;
    transition: border-color 0.2s;
    outline: none;
    box-sizing: border-box;
}
.cf-group input:focus,
.cf-group textarea:focus,
.cf-group select:focus { border-color: #0ea5e9; }
.cf-group input[readonly] { background: #f9fafb; color: #6b7280; cursor: not-allowed; }
.cf-group textarea { resize: vertical; min-height: 80px; }

.metodo-pago-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 10px;
    margin-top: 6px;
}
.metodo-option { display: none; }
.metodo-label {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 14px 10px;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    text-align: center;
}
.metodo-label i { font-size: 1.4rem; color: #9ca3af; }
.metodo-option:checked + .metodo-label {
    border-color: #0ea5e9;
    background: rgba(14,165,233,0.06);
    color: #0ea5e9;
}
.metodo-option:checked + .metodo-label i { color: #0ea5e9; }

.btn-confirm {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #0ea5e9, #0284c7);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: all 0.25s;
    margin-top: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}
.btn-confirm:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(14,165,233,0.35);
}

/* Resumen */
.checkout-summary {
    background: #1B2A4A;
    border-radius: 20px;
    padding: 1.8rem;
    color: #fff;
    position: sticky;
    top: 90px;
}
.checkout-summary h3 { font-size: 1rem; font-weight: 700; margin: 0 0 1.2rem; opacity: 0.9; }
.summary-items { margin-bottom: 1.2rem; }
.summary-item {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.summary-item:last-child { border-bottom: none; }
.summary-item img {
    width: 44px; height: 44px;
    object-fit: cover; border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.1);
    flex-shrink: 0;
}
.summary-item-info { flex: 1; }
.summary-item-name { font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.9); line-height: 1.3; }
.summary-item-qty  { font-size: 11px; color: rgba(255,255,255,0.5); }
.summary-item-price { font-size: 13px; font-weight: 700; color: #0ea5e9; white-space: nowrap; }

.summary-divider { height: 1px; background: rgba(255,255,255,0.1); margin: 1rem 0; }
.summary-row-num { display:flex; justify-content:space-between; padding:5px 0; font-size:13px; color:rgba(255,255,255,0.7); }
.summary-total-row { display:flex; justify-content:space-between; padding:10px 0 0; font-size:16px; font-weight:800; color:#fff; }
.summary-total-row span:last-child { color: #0ea5e9; }

.envio-gratis-notice {
    display: flex; align-items: center; gap: 6px;
    background: rgba(16,185,129,0.15);
    border: 1px solid rgba(16,185,129,0.3);
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 12px;
    color: #6ee7b7;
    margin-bottom: 1rem;
}
.checkout-error {
    background: rgba(239,68,68,0.08);
    border: 1px solid rgba(239,68,68,0.25);
    border-radius: 10px;
    padding: 12px 14px;
    color: #dc2626;
    font-size: 13px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 8px;
}
</style>

<section class="page-header"
    style="background:linear-gradient(rgba(10,25,47,0.88),rgba(10,25,47,0.92)),url('<?= getHeaderImage() ?>');background-size:cover;background-position:center">
    <div class="container" style="position:relative;z-index:2">
        <h1 style="color:#fff;font-weight:800;font-size:2.2rem">Confirmar Pedido por WhatsApp</h1>
        <div class="breadcrumb" style="background:rgba(0,0,0,0.4);padding:5px 16px;border-radius:20px;display:inline-flex;gap:6px">
            <a href="<?= BASE_URL ?>" style="color:#fff;text-decoration:none">Inicio</a>
            <span style="color:#fff">/</span>
            <a href="<?= BASE_URL ?>carrito.php" style="color:#fff;text-decoration:none">Carrito</a>
            <span style="color:#fff">/</span>
            <span style="color:#0ea5e9">Pedido</span>
        </div>
    </div>
</section>

<div class="checkout-wrap">

    <!-- ── Formulario de envío ──────────────────────────────── -->
    <div>
        <?php if ($error): ?>
            <div class="checkout-error">
                <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="checkoutForm">
            <!-- Datos personales -->
            <div class="checkout-form-card" style="margin-bottom:1.5rem">
                <h2><i class="fas fa-user"></i> Datos del Cliente</h2>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div class="cf-group">
                        <label>Nombre <span style="color:#ef4444">*</span></label>
                        <?php if ($user): ?>
                        <input type="text" value="<?= sanitize($user['nombre']) ?>" readonly>
                        <?php else: ?>
                        <input type="text" name="nombre" required placeholder="Tu nombre completo" value="<?= sanitize($_POST['nombre'] ?? '') ?>">
                        <?php endif; ?>
                    </div>
                    <div class="cf-group">
                        <label>Email <span style="color:#9ca3af"><?= $user ? '' : '(opcional)' ?></span></label>
                        <?php if ($user): ?>
                        <input type="email" value="<?= sanitize($user['email']) ?>" readonly>
                        <?php else: ?>
                        <input type="email" name="email" placeholder="tu@email.com" value="<?= sanitize($_POST['email'] ?? '') ?>">
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Datos de entrega -->
            <div class="checkout-form-card" style="margin-bottom:1.5rem">
                <h2><i class="fas fa-map-marker-alt"></i> Datos para Coordinar Entrega en Riobamba</h2>
                <div class="cf-group">
                    <label for="telefono">Teléfono / WhatsApp <span style="color:#ef4444">*</span></label>
                    <input type="tel" id="telefono" name="telefono" required
                           placeholder="+593 99 000 0000"
                           value="<?= sanitize($_POST['telefono'] ?? '') ?>">
                </div>
                <div class="cf-group">
                    <label for="direccion">Dirección / Sector <span style="color:#ef4444">*</span></label>
                    <textarea id="direccion" name="direccion" required
                              placeholder="Calle principal, sector, referencia en Riobamba..."><?= sanitize($_POST['direccion'] ?? '') ?></textarea>
                </div>
                <div class="cf-group">
                    <label for="notas">Notas adicionales <span style="color:#9ca3af">(opcional)</span></label>
                    <textarea id="notas" name="notas" rows="2"
                              placeholder="Horario preferido, referencias, etc."><?= sanitize($_POST['notas'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="checkout-form-card">
                <button type="submit" class="btn-confirm" style="background:linear-gradient(135deg,#25D366,#1ebe5d);">
                    <i class="fab fa-whatsapp"></i>
                    Enviar Pedido a WhatsApp Business
                </button>
                <p style="text-align:center;font-size:12px;color:#64748b;margin-top:10px">
                    <i class="fas fa-comments" style="color:#25D366"></i>
                    Sin pagos en línea — confirmamos disponibilidad, entrega y pago por WhatsApp Business.
                </p>
            </div>
        </form>
    </div>

    <!-- ── Resumen del pedido ───────────────────────────────── -->
    <div class="checkout-summary">
        <h3><i class="fas fa-receipt" style="color:#0ea5e9;margin-right:6px"></i> Tu Pedido</h3>

        <div class="summary-items">
            <?php foreach ($carrito as $item): ?>
                <div class="summary-item">
                    <img src="<?= getProductImage($item['imagen'] ?? '') ?>"
                         alt="<?= sanitize($item['nombre']) ?>">
                    <div class="summary-item-info">
                        <div class="summary-item-name"><?= sanitize($item['nombre']) ?></div>
                        <div class="summary-item-qty">×<?= $item['cantidad'] ?> · <?= formatPrice($item['precio']) ?> c/u</div>
                    </div>
                    <div class="summary-item-price"><?= formatPrice($item['precio'] * $item['cantidad']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="summary-divider"></div>

        <div class="summary-row-num"><span>Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
        <div class="summary-row-num">
            <span>IVA (<?= IVA_PORCENTAJE ?>%)</span>
            <span><?= formatPrice($iva) ?></span>
        </div>
        <div class="summary-row-num">
            <span>Envío</span>
            <span><span style="color:#9ca3af;font-size:12px">Por coordinar</span></span>
        </div>

        <div class="summary-divider"></div>

        <div class="summary-total-row">
            <span>TOTAL</span>
            <span><?= formatPrice($total) ?></span>
        </div>

        <div style="margin-top:1.5rem;padding-top:1.2rem;border-top:1px solid rgba(255,255,255,0.08)">
            <a href="<?= BASE_URL ?>carrito.php"
               style="color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;display:flex;align-items:center;gap:6px">
                <i class="fas fa-arrow-left"></i> Editar carrito
            </a>
        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>