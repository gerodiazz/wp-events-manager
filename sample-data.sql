-- WP Events Manager — Sample Data
-- Import via: wp db import sample-data.sql
-- (Assumes WordPress is already installed and tables use the default 'wp_' prefix)
-- ─────────────────────────────────────────────────────────────────────────────

-- ── Event Type terms ──────────────────────────────────────────────────────────
INSERT INTO `wp_terms` (`term_id`, `name`, `slug`, `term_group`) VALUES
(100, 'Conference', 'conference', 0),
(101, 'Workshop',   'workshop',   0),
(102, 'Meetup',     'meetup',     0);

INSERT INTO `wp_term_taxonomy` (`term_taxonomy_id`, `term_id`, `taxonomy`, `description`, `parent`, `count`) VALUES
(100, 100, 'event_type', 'Large multi-track gatherings.',  0, 0),
(101, 101, 'event_type', 'Hands-on learning sessions.',    0, 0),
(102, 102, 'event_type', 'Informal networking events.',    0, 0);

-- ── Event Location terms ──────────────────────────────────────────────────────
INSERT INTO `wp_terms` (`term_id`, `name`, `slug`, `term_group`) VALUES
(103, 'Buenos Aires', 'buenos-aires', 0),
(104, 'Online',       'online',       0);

INSERT INTO `wp_term_taxonomy` (`term_taxonomy_id`, `term_id`, `taxonomy`, `description`, `parent`, `count`) VALUES
(103, 103, 'event_location', '', 0, 0),
(104, 104, 'event_location', '', 0, 0);

-- ── Event posts ───────────────────────────────────────────────────────────────
INSERT INTO `wp_posts`
  (`ID`, `post_author`, `post_date`, `post_content`, `post_title`, `post_excerpt`, `post_status`, `post_name`, `post_type`)
VALUES
(1001, 1, NOW(), 'Join us for a full day of tech talks, workshops, and networking.', 'WordCamp Buenos Aires 2025', 'Annual WordPress community event.', 'publish', 'wordcamp-bsas-2025', 'event'),
(1002, 1, NOW(), 'A hands-on afternoon building custom Gutenberg blocks from scratch.', 'Gutenberg Blocks Workshop', 'Learn block development in an afternoon.', 'publish', 'gutenberg-blocks-workshop', 'event'),
(1003, 1, NOW(), 'Monthly PHP developers meetup — open to all skill levels.', 'PHP Developers Meetup — July', 'Monthly gathering for PHP devs.', 'publish', 'php-meetup-july', 'event');

-- ── Post meta ─────────────────────────────────────────────────────────────────
INSERT INTO `wp_postmeta` (`post_id`, `meta_key`, `meta_value`) VALUES
(1001, '_wpem_start_date',  '2025-09-20'),
(1001, '_wpem_start_time',  '09:00'),
(1001, '_wpem_end_date',    '2025-09-20'),
(1001, '_wpem_end_time',    '18:00'),
(1001, '_wpem_venue',       'Centro Cultural Kirchner'),
(1001, '_wpem_address',     'Sarmiento 151, Buenos Aires'),
(1001, '_wpem_capacity',    '300'),
(1001, '_wpem_organizer',   'WP Community Argentina'),

(1002, '_wpem_start_date',  '2025-08-10'),
(1002, '_wpem_start_time',  '14:00'),
(1002, '_wpem_end_date',    '2025-08-10'),
(1002, '_wpem_end_time',    '18:00'),
(1002, '_wpem_venue',       'Hub Cero'),
(1002, '_wpem_address',     'Av. Corrientes 4444, Buenos Aires'),
(1002, '_wpem_capacity',    '30'),
(1002, '_wpem_organizer',   'Dev Community BA'),

(1003, '_wpem_start_date',  '2025-07-15'),
(1003, '_wpem_start_time',  '19:00'),
(1003, '_wpem_end_date',    '2025-07-15'),
(1003, '_wpem_end_time',    '21:00'),
(1003, '_wpem_venue',       'Fábrica de Espacios Creativos'),
(1003, '_wpem_address',     'Armenia 1353, Buenos Aires'),
(1003, '_wpem_capacity',    '0'),
(1003, '_wpem_organizer',   'PHP BA');

-- ── Term relationships ────────────────────────────────────────────────────────
INSERT INTO `wp_term_relationships` (`object_id`, `term_taxonomy_id`) VALUES
(1001, 100), -- WordCamp → Conference
(1001, 103), -- WordCamp → Buenos Aires
(1002, 101), -- Workshop → Workshop
(1002, 103), -- Workshop → Buenos Aires
(1003, 102), -- Meetup → Meetup
(1003, 103); -- Meetup → Buenos Aires
