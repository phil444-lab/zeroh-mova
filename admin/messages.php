<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
$titre_page = 'Messages — Admin';
$active_nav = 'messages';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $action = $_POST['action'] ?? '';

    // Répondre à un message : envoi de l'email + enregistrement de la réponse.
    if ($action === 'reply') {
        $stmt = db()->prepare('SELECT * FROM contact_messages WHERE id = :id');
        $stmt->execute(['id' => (int) $_POST['id']]);
        $msg = $stmt->fetch();
        $reply = trim($_POST['reply'] ?? '');

        if ($msg && $reply !== '') {
            $sujetLabel = libelle_sujet_contact($msg['subject']);
            $subject = 'Réponse à ton message — ' . SITE_NOM;
            $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#222222;line-height:1.6;">'
                . '<p>Bonjour ' . htmlspecialchars($msg['name'], ENT_QUOTES) . ',</p>'
                . '<p>Nous revenons vers toi concernant ton message (« ' . htmlspecialchars($sujetLabel, ENT_QUOTES) . ' ») :</p>'
                . '<blockquote style="margin:16px 0;padding:12px 16px;border-left:3px solid #ff6a00;background:#f7f7f8;color:#555555;">'
                . nl2br(htmlspecialchars($msg['message'], ENT_QUOTES))
                . '</blockquote>'
                . '<p>' . nl2br(htmlspecialchars($reply, ENT_QUOTES)) . '</p>'
                . '<p>À bientôt,<br><strong>L\'équipe ' . htmlspecialchars(SITE_NOM, ENT_QUOTES) . '</strong></p>'
                . '</div>';
            $sent = zm_send_mail_html($msg['email'], $subject, $html);

            db()->prepare("UPDATE contact_messages SET status = 'answered', admin_reply = :reply, replied_at = NOW() WHERE id = :id")
                ->execute(['reply' => $reply, 'id' => (int) $msg['id']]);

            $_SESSION['messages_admin_flash'] = $sent
                ? ['message' => 'Réponse envoyée à ' . $msg['email'] . '.', 'variant' => 'success', 'delay' => 6000]
                : ['message' => 'Réponse enregistrée, mais l\'envoi de l\'email a échoué (vérifie la configuration SMTP).', 'variant' => 'danger', 'delay' => 8000];
        }
    }

    // Suppression d'un message.
    if ($action === 'delete') {
        db()->prepare('DELETE FROM contact_messages WHERE id = :id')->execute(['id' => (int) $_POST['id']]);
        $_SESSION['messages_admin_flash'] = ['message' => 'Message supprimé.', 'variant' => 'success', 'delay' => 4000];
        redirect(BASE_URL . '/admin/messages.php');
    }

    redirect(BASE_URL . '/admin/messages.php');
}

$flash = $_SESSION['messages_admin_flash'] ?? null;
unset($_SESSION['messages_admin_flash']);
if ($flash) {
    $toasts[] = ['message' => e($flash['message']), 'variant' => $flash['variant'], 'delay' => $flash['delay'] ?? 6000];
}

$messages = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h1 class="h3 mb-0">Messages clients</h1>
  <span class="text-secondary small">
    <?= count(array_filter($messages, fn($m) => $m['status'] === 'new')) ?> non traité(s) · <?= count($messages) ?> au total
  </span>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-admin">
      <thead><tr><th>Reçu le</th><th>Nom</th><th>Email</th><th>Sujet</th><th>Message</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($messages as $m): ?>
          <tr>
            <td class="text-secondary"><?= e(date('d/m/Y à H:i', strtotime($m['created_at']))) ?></td>
            <td><strong><?= e($m['name']) ?></strong></td>
            <td class="text-break"><?= e($m['email']) ?></td>
            <td><span class="badge-status <?= $m['subject'] === 'commande' ? 'badge-blue' : ($m['subject'] === 'info' ? 'badge-amber' : 'badge-gray') ?>"><?= e(libelle_sujet_contact($m['subject'])) ?></span></td>
            <td style="max-width:260px;" class="text-secondary"><?= e(mb_strimwidth($m['message'], 0, 80, '…')) ?></td>
            <td><span class="badge-status <?= $m['status'] === 'answered' ? 'badge-green' : 'badge-red' ?>"><?= $m['status'] === 'answered' ? 'Répondu' : 'Nouveau' ?></span></td>
            <td class="text-nowrap">
              <button type="button" class="btn btn-sm btn-outline-brand" onclick='openReplyModal(<?= json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Répondre</button>
              <button type="button" class="btn btn-sm btn-outline-danger" onclick='openDeleteModal(<?= json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Suppr.</button>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($messages)): ?>
          <tr><td colspan="7" class="text-secondary">Aucun message pour le moment. Ils arriveront depuis la page Contact du site.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal de réponse -->
<div class="modal fade" id="replyModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reply">
        <input type="hidden" name="id" id="cm_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title">Répondre au message</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2 mb-3 small">
            <div class="col-md-4"><strong>De :</strong> <span id="cm_name" class="text-secondary"></span></div>
            <div class="col-md-5"><strong>Email :</strong> <span id="cm_email" class="text-secondary"></span></div>
            <div class="col-md-3"><strong>Sujet :</strong> <span id="cm_subject" class="text-secondary"></span></div>
          </div>
          <div class="p-3 mb-3" style="background:rgba(255,255,255,0.05); border-radius:6px;">
            <div class="small text-secondary mb-1" id="cm_date"></div>
            <div id="cm_message" style="white-space:pre-wrap;"></div>
          </div>
          <label class="form-label">Ta réponse</label>
          <textarea name="reply" id="cm_reply" class="form-control" rows="5" required placeholder="Bonjour, …"></textarea>
          <div class="form-text">La réponse part par email à l'adresse du client, puis le message passe en « Répondu ».</div>
        </div>
        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-send"></i> Envoyer la réponse</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal de confirmation de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background:var(--zm-panel); border:1px solid var(--zm-border); color:var(--zm-white);">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="dm_id">
        <div class="modal-header" style="border-color:var(--zm-border);">
          <h5 class="modal-title">Supprimer le message</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="mb-2">Confirmer la suppression définitive du message reçu de :</p>
          <div class="p-3" style="background:rgba(255,255,255,0.05); border-radius:6px;">
            <div><strong id="dm_name"></strong> <span class="text-secondary" id="dm_email"></span></div>
            <div class="small text-secondary" id="dm_date"></div>
          </div>
          <p class="small text-secondary mt-3 mb-0">Action irréversible : le message et l'éventuelle réponse enregistrée seront perdus.</p>
        </div>
        <div class="modal-footer" style="border-color:var(--zm-border);">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Supprimer définitivement</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openReplyModal(m) {
  const sujets = <?= json_encode(['commande' => 'Question sur une commande', 'info' => "Demande d'information", 'autre' => 'Autre']) ?>;
  document.getElementById('cm_id').value = m.id;
  document.getElementById('cm_name').textContent = m.name;
  document.getElementById('cm_email').textContent = m.email;
  document.getElementById('cm_subject').textContent = sujets[m.subject] || m.subject;
  document.getElementById('cm_date').textContent = 'Reçu le ' + m.created_at;
  document.getElementById('cm_message').textContent = m.message;
  document.getElementById('cm_reply').value = m.admin_reply || '';
  new bootstrap.Modal(document.getElementById('replyModal')).show();
}

function openDeleteModal(m) {
  document.getElementById('dm_id').value = m.id;
  document.getElementById('dm_name').textContent = m.name;
  document.getElementById('dm_email').textContent = '<' + m.email + '>';
  document.getElementById('dm_date').textContent = 'Reçu le ' + m.created_at;
  new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>