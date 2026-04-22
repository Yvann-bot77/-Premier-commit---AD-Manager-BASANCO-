<?php
// ============================================================
//  LDAP / Active Directory Configuration — BASANCO
// ============================================================

// IP address (or hostname) of your Domain Controller
define('LDAP_HOST',   '192.168.1.10');          // ← change to your DC IP
define('LDAP_PORT',   636);                      // 636 = LDAPS (secure), 389 = plain LDAP
define('LDAP_SECURE', true);                     // true = use ldaps://

// Base Distinguished Name of your domain
// Example: domain "basanco.local"  →  DC=basanco,DC=local
define('LDAP_BASE_DN', 'DC=basanco,DC=local');   // ← change to your domain

// Service / admin account used by the application
define('LDAP_ADMIN_DN',   'CN=admin,CN=Users,DC=basanco,DC=local'); // ← service account DN
define('LDAP_ADMIN_PASS', 'YourServiceAccountPassword');             // ← service account password

// OU to browse by default (leave empty to search the whole domain)
define('LDAP_BASE_OU', 'OU=Utilisateurs,DC=basanco,DC=local');

// Session secret (change this to a long random string)
define('SESSION_SECRET', 'changeme_random_secret_key_2024');

// LDAP version
define('LDAP_VERSION', 3);
