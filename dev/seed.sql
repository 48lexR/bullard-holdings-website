-- Local test data. NOT for production: creates an admin/admin login.
-- Safe to re-run; rows that already exist are skipped. Photos and leases
-- aren't seeded: upload them from the admin pages. Apply with:
--   ./dev/seed.sh

-- Test user: username "admin", password "admin" (bcrypt hash).
INSERT OR IGNORE INTO users (username, password_hash)
VALUES ('admin', '$2y$10$pa0q4zy1mj24FNOxbKlgp.rwtrPf8RYfHiqX83H65CAkyUoVug1wu');

INSERT INTO properties (name, summary, description)
SELECT name, summary, description FROM (
    SELECT 'Faison Farmhouse' AS name,
           'Three-bedroom, two-bath farmhouse on a quiet country road, with a wraparound porch and one acre of yard.' AS summary,
           'This farmhouse sits on a full acre at the end of a quiet country road, a few minutes from downtown Faison.\n\nInside are three bedrooms and two full baths. The kitchen was updated with new counters and appliances, and the living room opens onto the wraparound porch.\n\nA detached two-car garage has room for a workbench. Tenants handle lawn care; water is from a private well.' AS description
    UNION ALL SELECT 'Downtown Duplex, Unit A',
           'Two-bedroom, one-bath unit within walking distance of downtown shops, with off-street parking.',
           'Unit A is the front half of a well-kept duplex, a short walk from downtown shops and restaurants.\n\nIt has two bedrooms, one bath, washer and dryer hookups, and a dedicated off-street parking space.\n\nPets are considered case by case with a pet deposit.'
    UNION ALL SELECT 'Downtown Duplex, Unit B',
           'Two-bedroom, one-bath unit with a fenced backyard and new flooring throughout.',
           'Unit B mirrors Unit A''s layout and adds a fenced backyard, good for a garden or a dog.\n\nNew flooring was installed throughout this year. Washer and dryer hookups and off-street parking are included.'
    UNION ALL SELECT 'Cleared Farmland Tract',
           'Twelve acres of cleared, level farmland with road frontage, available for annual lease.',
           'Twelve acres of cleared, level, well-drained farmland with frontage on a paved road.\n\nThe tract has been in row crops for the last several seasons and is available on an annual lease. Ask about the lease terms and the planting history.'
    UNION ALL SELECT 'Brick Ranch near Warsaw',
           'Four-bedroom, two-bath brick ranch with central air, a den with a fireplace, and a storage building.',
           'A roomy four-bedroom, two-bath brick ranch a short drive from Warsaw.\n\nThe large den has a wood-burning fireplace, and central heat and air keep the house comfortable year round. Out back there is a storage building and a covered patio.\n\nAvailable for a twelve-month lease.'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM properties p WHERE p.name = seed.name);
