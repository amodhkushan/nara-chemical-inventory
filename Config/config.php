<?php
/**
 * Application configuration (read through Inventory\Config\Settings::get('app.timezone')).
 * STANDALONE build: the database connection below is used by Config/standalone/platform.php.
 */
return [

    'app' => [
        'name'                => 'Chemical Inventory',
        'timezone'            => 'Asia/Colombo',
        'expiry_warning_days' => 30,     // "Expiring soon" window
        'date_format'         => 'd/m/Y', // how dates are shown (14/10/2026)
    ],

    // Automatic chemical code:  [institution] / [section] / [chemical abbreviation] / [sequence]   e.g. NARA/ACL/ACT/01
    // Every receipt (new chemical or new batch) gets the next sequence number for its abbreviation.
    'coding' => [
        'institution'     => 'NARA',
        'default_section' => 'ACL',
        'sections'        => [                       // code => name; the receive form shows a picker only when there is more than one
            'ACL' => 'Analytical Chemistry Lab',
        ],
        'sequence_digits' => 2,                      // 01, 02 ... (grows automatically past 99)
    ],

    // API rate limit per signed-in user + IP. Generous on purpose: one dashboard visit is 3 requests and every
    // (debounced) keystroke in the search box is one more. Only runaway scripts / brute force should ever hit it.
    'security' => [
        'rate_limit'  => 300,
        'rate_window' => 60,   // seconds
    ],

    // XAMPP defaults (root, no password). Override with the CHEM_INV_DB* environment variables.
    'db' => [
        'host'     => getenv('CHEM_INV_DB_HOST') ?: '127.0.0.1',
        'port'     => (int) (getenv('CHEM_INV_DB_PORT') ?: 3306),
        'database' => getenv('CHEM_INV_DB') ?: 'chemical_inventory',
        'username' => getenv('CHEM_INV_DB_USER') ?: 'root',
        'password' => getenv('CHEM_INV_DB_PASS') ?: '',
    ],

    // Role names exactly as stored in identity_db.system_access.role for lab_code 'inventory'
    // (the platform puts that string in $_SESSION['role'] at system-select; super_admin is mapped to 'Admin').
    // Everyone signed in to the inventory system can view. Compared case-insensitively.
    'roles' => [
        'write'  => ['Admin', 'LabManager', 'LabTechnician', 'Scientist'],   // receive + record usage
        'manage' => ['Admin', 'LabManager'],                                  // categories, suppliers + edit chemicals
    ],
];
