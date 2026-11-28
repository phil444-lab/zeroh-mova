-- ---------------------------------------------------------------------
-- Migration : messages de contact (ZEROH MOVA)
-- Crée la table contact_messages : les visiteurs écrivent depuis la page
-- Contact (contact.php), l'admin consulte et répond depuis le back-office
-- (admin/messages.php).
-- Appliquée automatiquement par : php database/migrate.php
-- @check: SELECT EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'contact_messages') AS applied
-- ---------------------------------------------------------------------

CREATE TABLE contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(20) NOT NULL,                        -- commande | info | autre
    message TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new',           -- new | answered
    admin_reply TEXT NULL,
    replied_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_contact_status ON contact_messages (status);