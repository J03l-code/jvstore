<?php
/**
 * JVSTORE - Admin: Mensajes
 */
$pageTitle = 'Mensajes';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'leer') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE mensajes SET leido = 1 WHERE id = ?")->execute([$id]);
        setFlash('success', 'Mensaje marcado como leído');
        redirect(BASE_URL . 'admin/mensajes.php');
    }
    if ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM mensajes WHERE id = ?")->execute([$id]);
        setFlash('success', 'Mensaje eliminado');
        redirect(BASE_URL . 'admin/mensajes.php');
    }
    if ($_POST['action'] === 'reply') {
        $id = (int)($_POST['id'] ?? 0);
        $to = trim($_POST['to_email'] ?? '');
        $subject = trim($_POST['reply_subject'] ?? 'Respuesta de JVN Soluciones');
        $body = trim($_POST['reply_body'] ?? '');
        if ($to && $body) {
            $htmlBody = '<p>' . nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')) . '</p>';
            $sent = sendEmail($to, $subject, $htmlBody);
            if ($id) {
                $db->prepare("UPDATE mensajes SET leido = 1 WHERE id = ?")->execute([$id]);
            }
            if ($sent) {
                setFlash('success', "Respuesta enviada correctamente a {$to}");
            } else {
                setFlash('warning', "No se pudo enviar automáticamente desde el servidor. Usa el botón 'Abrir en tu correo' o WhatsApp.");
            }
        } else {
            setFlash('danger', 'Completa el mensaje de respuesta.');
        }
        redirect(BASE_URL . 'admin/mensajes.php');
    }
}

$mensajes = $db->query("SELECT * FROM mensajes ORDER BY fecha DESC")->fetchAll();
?>

<div class="adm-card">
  <div class="adm-card-header">
    <h2><i class="fas fa-envelope"></i> Bandeja de Entrada</h2>
  </div>
  <div style="overflow-x:auto;">
    <table class="adm-table">
      <thead>
        <tr>
          <th>Fecha</th>
          <th>Nombre</th>
          <th>Email / Teléfono</th>
          <th>Mensaje</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($mensajes)): ?>
          <tr><td colspan="6" style="text-align:center;padding:40px;color:#94a3b8">No hay mensajes</td></tr>
        <?php else: foreach($mensajes as $m): ?>
          <tr style="<?= !$m['leido'] ? 'background-color:#f8fafc; font-weight:600;' : '' ?>">
            <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($m['fecha'])) ?></td>
            <td><?= sanitize($m['nombre']) ?></td>
            <td>
                <?= sanitize($m['email']) ?>
                <?= $m['telefono'] ? '<br><small class="text-muted"><i class="fas fa-phone"></i> '.sanitize($m['telefono']).'</small>' : '' ?>
            </td>
            <td style="max-width: 300px;">
                <?php if ($m['asunto']): ?>
                    <strong><?= sanitize($m['asunto']) ?></strong><br>
                <?php endif; ?>
                <?= sanitize(truncateText($m['mensaje'], 80)) ?>
            </td>
            <td>
                <?php if ($m['leido']): ?>
                    <span class="badge badge-gray">Leído</span>
                <?php else: ?>
                    <span class="badge badge-info">Nuevo</span>
                <?php endif; ?>
            </td>
            <td>
              <?php
                $waTel = preg_replace('/[^0-9]/', '', (string)($m['telefono'] ?? ''));
                if (strlen($waTel) === 10 && substr($waTel, 0, 2) === '09') {
                    $waTel = '593' . substr($waTel, 1);
                }
                $waReplyUrl = $waTel ? 'https://wa.me/' . $waTel . '?text=' . rawurlencode("Hola {$m['nombre']}, gracias por escribir a JVN Soluciones. ") : '';
                $mailtoSubject = 'Re: ' . ($m['asunto'] ?: 'Consulta en JVN Soluciones');
                $mailtoUrl = 'mailto:' . rawurlencode($m['email']) . '?subject=' . rawurlencode($mailtoSubject);
                $msgPayload = htmlspecialchars(json_encode([
                    'id' => (int)$m['id'],
                    'nombre' => $m['nombre'],
                    'email' => $m['email'],
                    'telefono' => $m['telefono'] ?? '',
                    'asunto' => $m['asunto'] ?? '',
                    'mensaje' => $m['mensaje'] ?? '',
                    'fecha' => date('d/m/Y H:i', strtotime($m['fecha'])),
                    'waUrl' => $waReplyUrl,
                    'mailtoUrl' => $mailtoUrl,
                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
              ?>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <button type="button" onclick="openMsgModal(<?= $msgPayload ?>)" class="btn btn-sm btn-gold" title="Ver y responder"><i class="fas fa-reply"></i> Responder</button>
                <?php if ($waReplyUrl): ?>
                <a href="<?= $waReplyUrl ?>" target="_blank" rel="noopener" class="btn btn-sm" style="background:#25D366;color:#fff;" title="Responder por WhatsApp"><i class="fab fa-whatsapp"></i></a>
                <?php endif; ?>
                <?php if (!$m['leido']): ?>
                <form method="POST" style="margin:0;">
                  <input type="hidden" name="action" value="leer">
                  <input type="hidden" name="id" value="<?= $m['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-navy" title="Marcar como leído"><i class="fas fa-check"></i></button>
                </form>
                <?php endif; ?>
                <form method="POST" onsubmit="return confirm('¿Eliminar mensaje?')" style="margin:0;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $m['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger" title="Eliminar"><i class="fas fa-trash"></i></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Ver y Responder Mensaje -->
<div id="msgModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:9999;align-items:center;justify-content:center;padding:20px;">
  <div style="background:#fff;border-radius:16px;max-width:600px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 20px 50px rgba(0,0,0,.25);">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e2e8f0;">
      <h3 style="margin:0;color:var(--navy);font-size:1.1rem;"><i class="fas fa-envelope-open-text" style="color:var(--gold);margin-right:8px;"></i> Mensaje de <span id="mmNombre"></span></h3>
      <button type="button" onclick="closeMsgModal()" style="background:none;border:none;font-size:20px;color:#64748b;cursor:pointer;">&times;</button>
    </div>
    <div style="padding:20px 22px;">
      <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px;margin-bottom:18px;font-size:13.5px;">
        <div style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:8px;color:#475569;font-size:12.5px;">
          <span><strong>Email:</strong> <span id="mmEmail"></span></span>
          <span id="mmTelWrap"><strong>Teléfono:</strong> <span id="mmTel"></span></span>
          <span><strong>Fecha:</strong> <span id="mmFecha"></span></span>
        </div>
        <div id="mmAsuntoWrap" style="margin-bottom:8px;font-weight:700;color:var(--navy);"></div>
        <div id="mmMensaje" style="white-space:pre-wrap;color:#1e293b;line-height:1.6;"></div>
      </div>

      <form method="POST" style="display:flex;flex-direction:column;gap:12px;">
        <input type="hidden" name="action" value="reply">
        <input type="hidden" name="id" id="mmId">
        <input type="hidden" name="to_email" id="mmToEmail">
        <div class="form-group" style="margin:0;">
          <label class="form-label" style="font-size:12.5px;">Asunto de la respuesta</label>
          <input type="text" name="reply_subject" id="mmReplySubject" class="form-control" required>
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label" style="font-size:12.5px;">Tu respuesta por correo</label>
          <textarea name="reply_body" id="mmReplyBody" rows="4" class="form-control" required placeholder="Escribe aquí tu respuesta al cliente..."></textarea>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:6px;">
          <button type="submit" class="btn btn-gold"><i class="fas fa-paper-plane"></i> Enviar respuesta por correo</button>
          <a id="mmMailtoBtn" href="#" class="btn btn-outline"><i class="fas fa-external-link-alt"></i> Abrir en tu correo</a>
          <a id="mmWaBtn" href="#" target="_blank" rel="noopener" class="btn" style="background:#25D366;color:#fff;display:none;"><i class="fab fa-whatsapp"></i> Responder por WhatsApp</a>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openMsgModal(data) {
  document.getElementById('mmNombre').textContent = data.nombre || '';
  document.getElementById('mmEmail').textContent = data.email || '';
  document.getElementById('mmFecha').textContent = data.fecha || '';
  document.getElementById('mmTel').textContent = data.telefono || '';
  document.getElementById('mmTelWrap').style.display = data.telefono ? 'inline' : 'none';
  document.getElementById('mmAsuntoWrap').textContent = data.asunto ? 'Asunto: ' + data.asunto : '';
  document.getElementById('mmMensaje').textContent = data.mensaje || '';
  document.getElementById('mmId').value = data.id || '';
  document.getElementById('mmToEmail').value = data.email || '';
  document.getElementById('mmReplySubject').value = 'Re: ' + (data.asunto || 'Consulta en JVN Soluciones');
  document.getElementById('mmReplyBody').value = 'Hola ' + (data.nombre || '') + ',\n\nGracias por comunicarte con JVN Soluciones.\n\n';
  document.getElementById('mmMailtoBtn').href = data.mailtoUrl || '#';
  const waBtn = document.getElementById('mmWaBtn');
  if (data.waUrl) {
    waBtn.href = data.waUrl;
    waBtn.style.display = 'inline-flex';
  } else {
    waBtn.style.display = 'none';
  }
  document.getElementById('msgModal').style.display = 'flex';
}
function closeMsgModal() {
  document.getElementById('msgModal').style.display = 'none';
}
document.getElementById('msgModal')?.addEventListener('click', function(e) {
  if (e.target === this) closeMsgModal();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
