-- Path: database/sql/15_seed_reference_data.sql
USE `hotel_la_source`;

-- Devises
INSERT INTO `currencies` (`code`, `name`, `symbol`, `exchange_rate`, `is_default`) VALUES
('XOF', 'Franc CFA (BCEAO)', 'FCFA', 1.000000, TRUE),
('EUR', 'Euro', '€', 655.957000, FALSE);

-- Taxes
INSERT INTO `taxes` (`name`, `rate`, `is_active`) VALUES
('TVA Restauration', 18.00, TRUE),
('Taxe de Séjour', 5.00, TRUE);

-- Modes de paiement
INSERT INTO `payment_types` (`code`, `label`, `requires_reference`, `is_active`) VALUES
('cash', 'Espèces', FALSE, TRUE),
('card', 'Carte Bancaire (TPE)', TRUE, TRUE),
('wave', 'Wave Mobile Money', TRUE, TRUE),
('om', 'Orange Money', TRUE, TRUE),
('bank_transfer', 'Virement Bancaire', TRUE, TRUE);

-- Statuts Généraux
INSERT INTO `statuses` (`domain`, `code`, `label`, `color_code`) VALUES
('room', 'available', 'Disponible', '#10B981'),
('room', 'occupied', 'Occupée', '#EF4444'),
('room', 'cleaning', 'En Nettoyage', '#F59E0B'),
('room', 'maintenance', 'Maintenance', '#6B7280'),
('reservation', 'pending', 'En Attente', '#F59E0B'),
('reservation', 'confirmed', 'Confirmée', '#10B981'),
('reservation', 'cancelled', 'Annulée', '#EF4444'),
('invoice', 'unpaid', 'Impayée', '#EF4444'),
('invoice', 'paid', 'Payée', '#10B981');

-- Unités de Mesure
INSERT INTO `unit_measures` (`name`, `symbol`) VALUES
('Kilogramme', 'kg'),
('Litre', 'L'),
('Unité', 'U'),
('Bouteille', 'Btl'),
('Carton', 'Ctn');

-- Configuration Système
INSERT INTO `settings` (`key`, `value`, `type`, `group`) VALUES
('hotel_name', 'Hôtel La Source d''Adzopé', 'string', 'general'),
('hotel_address', 'Adzopé, Côte d''Ivoire', 'string', 'general'),
('hotel_phone', '+225 07 00 00 00 00', 'string', 'general'),
('check_in_time', '12:00', 'string', 'hotel'),
('check_out_time', '12:00', 'string', 'hotel');