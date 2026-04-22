<?php
require_once __DIR__ . '/config.php';

// ============================================================
//  Low-level helpers
// ============================================================

/**
 * Open and bind an LDAP connection.
 * Returns the resource on success, or throws RuntimeException.
 */
function ldap_connect_bind(string $bindDn, string $bindPass)
{
    $proto = LDAP_SECURE ? 'ldaps' : 'ldap';
    $uri   = "{$proto}://" . LDAP_HOST . ':' . LDAP_PORT;

    // Disable certificate verification if you use a self-signed cert (dev only)
    putenv('LDAPTLS_REQCERT=never');
    ldap_set_option(null, LDAP_OPT_X_TLS_REQUIRE_CERT, LDAP_OPT_X_TLS_NEVER);

    $conn = ldap_connect($uri);
    if (!$conn) {
        throw new RuntimeException("Impossible de se connecter à $uri");
    }

    ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, LDAP_VERSION);
    ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);
    ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 5);

    if (!@ldap_bind($conn, $bindDn, $bindPass)) {
        $err = ldap_error($conn);
        ldap_close($conn);
        throw new RuntimeException("Échec du bind LDAP : $err");
    }

    return $conn;
}

/**
 * Open a connection using the service-account credentials defined in config.
 */
function ldap_admin_connect()
{
    return ldap_connect_bind(LDAP_ADMIN_DN, LDAP_ADMIN_PASS);
}

// ============================================================
//  Authentication
// ============================================================

/**
 * Try to authenticate a user with their own credentials.
 * Returns true on success, false on failure.
 */
function ldap_authenticate(string $username, string $password): bool
{
    if (empty($username) || empty($password)) {
        return false;
    }

    // Build userPrincipalName  (user@domain)
    $domain = implode('.', array_map(
        fn($part) => str_replace('DC=', '', $part),
        array_filter(explode(',', LDAP_BASE_DN), fn($p) => str_starts_with(trim($p), 'DC='))
    ));
    $upn = strpos($username, '@') === false ? "$username@$domain" : $username;

    try {
        $conn = ldap_connect_bind($upn, $password);
        ldap_close($conn);
        return true;
    } catch (RuntimeException) {
        return false;
    }
}

// ============================================================
//  User listing & search
// ============================================================

/**
 * List all users in the base OU (or full domain).
 * Returns an array of associative arrays.
 */
function ldap_list_users(string $baseDn = ''): array
{
    $baseDn = $baseDn ?: LDAP_BASE_OU ?: LDAP_BASE_DN;
    $conn   = ldap_admin_connect();

    $filter  = '(&(objectClass=user)(objectCategory=person)(!(userAccountControl:1.2.840.113556.1.4.803:=2)))';
    $attrs   = ['cn', 'sAMAccountName', 'mail', 'userPrincipalName',
                 'telephoneNumber', 'department', 'title', 'userAccountControl', 'dn'];

    $result  = @ldap_search($conn, $baseDn, $filter, $attrs);
    if (!$result) {
        ldap_close($conn);
        return [];
    }

    $entries = ldap_get_entries($conn, $result);
    ldap_close($conn);

    return ldap_entries_to_array($entries);
}

/**
 * Search for users matching a keyword (login, name or e-mail).
 */
function ldap_search_user(string $keyword, string $baseDn = ''): array
{
    $baseDn  = $baseDn ?: LDAP_BASE_DN;
    $conn    = ldap_admin_connect();
    $kw      = ldap_escape($keyword, '', LDAP_ESCAPE_FILTER);

    $filter  = "(&(objectClass=user)(objectCategory=person)(|"
             . "(sAMAccountName=*{$kw}*)"
             . "(cn=*{$kw}*)"
             . "(mail=*{$kw}*)"
             . "))";

    $attrs   = ['cn', 'sAMAccountName', 'mail', 'department', 'title',
                 'telephoneNumber', 'userAccountControl', 'dn'];
    $result  = @ldap_search($conn, $baseDn, $filter, $attrs);
    if (!$result) {
        ldap_close($conn);
        return [];
    }

    $entries = ldap_get_entries($conn, $result);
    ldap_close($conn);

    return ldap_entries_to_array($entries);
}

/**
 * Fetch a single user by sAMAccountName.
 */
function ldap_get_user(string $username): ?array
{
    $conn   = ldap_admin_connect();
    $u      = ldap_escape($username, '', LDAP_ESCAPE_FILTER);
    $filter = "(&(objectClass=user)(sAMAccountName={$u}))";
    $attrs  = ['cn', 'sAMAccountName', 'mail', 'userPrincipalName',
                'department', 'title', 'telephoneNumber',
                'userAccountControl', 'memberOf', 'dn', 'distinguishedName'];

    $result = @ldap_search($conn, LDAP_BASE_DN, $filter, $attrs);
    if (!$result) {
        ldap_close($conn);
        return null;
    }

    $entries = ldap_get_entries($conn, $result);
    ldap_close($conn);

    if ($entries['count'] === 0) {
        return null;
    }
    return ldap_entry_to_assoc($entries[0]);
}

// ============================================================
//  Password management
// ============================================================

/**
 * Change a user's password (requires LDAPS and an admin account with
 * "Reset Password" rights).
 */
function ldap_change_password(string $userDn, string $newPassword): bool
{
    $conn = ldap_admin_connect();

    // AD requires the password encoded as UTF-16LE surrounded by double-quotes
    $encoded = mb_convert_encoding('"' . $newPassword . '"', 'UTF-16LE');

    $modification = [
        'unicodePwd' => $encoded,
    ];

    $result = @ldap_mod_replace($conn, $userDn, $modification);
    $error  = $result ? null : ldap_error($conn);
    ldap_close($conn);

    if (!$result) {
        throw new RuntimeException("Erreur changement de mot de passe : $error");
    }
    return true;
}

// ============================================================
//  User creation
// ============================================================

/**
 * Add a new user to Active Directory.
 */
function ldap_add_user(array $data): bool
{
    $conn      = ldap_admin_connect();
    $firstName = trim($data['firstName'] ?? '');
    $lastName  = trim($data['lastName']  ?? '');
    $username  = trim($data['username']  ?? '');
    $email     = trim($data['email']     ?? '');
    $password  = $data['password']       ?? '';
    $ou        = $data['ou']             ?? (LDAP_BASE_OU ?: 'CN=Users,' . LDAP_BASE_DN);
    $department= $data['department']     ?? '';
    $title     = $data['title']          ?? '';
    $phone     = $data['phone']          ?? '';

    $cn  = "$firstName $lastName";
    $dn  = "CN={$cn},{$ou}";
    $upn = $username . '@' . dn_to_domain(LDAP_BASE_DN);

    // 514 = disabled account, 512 = normal active account
    // We create disabled, set password, then enable in one shot
    $entry = [
        'objectClass'       => ['top', 'person', 'organizationalPerson', 'user'],
        'cn'                => $cn,
        'sAMAccountName'    => $username,
        'userPrincipalName' => $upn,
        'givenName'         => $firstName,
        'sn'                => $lastName,
        'displayName'       => $cn,
        'userAccountControl'=> '514',   // disabled initially
    ];
    if ($email)      $entry['mail']            = $email;
    if ($department) $entry['department']      = $department;
    if ($title)      $entry['title']           = $title;
    if ($phone)      $entry['telephoneNumber'] = $phone;

    if (!@ldap_add($conn, $dn, $entry)) {
        $err = ldap_error($conn);
        ldap_close($conn);
        throw new RuntimeException("Erreur création utilisateur : $err");
    }

    // Set password (requires LDAPS)
    try {
        $encoded = mb_convert_encoding('"' . $password . '"', 'UTF-16LE');
        ldap_mod_replace($conn, $dn, ['unicodePwd' => $encoded]);

        // Enable the account  (512 = NORMAL_ACCOUNT)
        ldap_mod_replace($conn, $dn, ['userAccountControl' => '512']);
    } catch (\Throwable $e) {
        ldap_close($conn);
        throw new RuntimeException("Utilisateur créé mais mot de passe non défini : " . $e->getMessage());
    }

    ldap_close($conn);
    return true;
}

// ============================================================
//  User deletion
// ============================================================

/**
 * Delete a user from Active Directory by their DN.
 */
function ldap_delete_user(string $userDn): bool
{
    $conn   = ldap_admin_connect();
    $result = @ldap_delete($conn, $userDn);
    $error  = $result ? null : ldap_error($conn);
    ldap_close($conn);

    if (!$result) {
        throw new RuntimeException("Erreur suppression : $error");
    }
    return true;
}

// ============================================================
//  Enable / Disable user
// ============================================================

function ldap_disable_user(string $userDn): bool
{
    return ldap_set_account_control($userDn, 514);
}

function ldap_enable_user(string $userDn): bool
{
    return ldap_set_account_control($userDn, 512);
}

function ldap_set_account_control(string $userDn, int $uac): bool
{
    $conn   = ldap_admin_connect();
    $result = @ldap_mod_replace($conn, $userDn, ['userAccountControl' => (string)$uac]);
    ldap_close($conn);
    return (bool)$result;
}

// ============================================================
//  Utilities
// ============================================================

/**
 * Convert raw ldap_get_entries() output to a clean PHP array.
 */
function ldap_entries_to_array(array $entries): array
{
    $out = [];
    for ($i = 0; $i < $entries['count']; $i++) {
        $out[] = ldap_entry_to_assoc($entries[$i]);
    }
    return $out;
}

function ldap_entry_to_assoc(array $entry): array
{
    $map = [
        'cn'                 => 'name',
        'samaccountname'     => 'username',
        'mail'               => 'email',
        'userprincipalname'  => 'upn',
        'telephonenumber'    => 'phone',
        'department'         => 'department',
        'title'              => 'title',
        'useraccountcontrol' => 'uac',
        'memberof'           => 'groups',
        'distinguishedname'  => 'dn',
    ];

    $out = [];
    foreach ($map as $ldapKey => $friendlyKey) {
        if (isset($entry[$ldapKey])) {
            $val = $entry[$ldapKey];
            if (is_array($val)) {
                if ($friendlyKey === 'groups') {
                    $groups = [];
                    for ($i = 0; $i < ($val['count'] ?? 0); $i++) {
                        $groups[] = $val[$i];
                    }
                    $out[$friendlyKey] = $groups;
                } else {
                    $out[$friendlyKey] = $val[0] ?? '';
                }
            } else {
                $out[$friendlyKey] = $val;
            }
        }
    }

    // Add DN from the entry's own dn key
    if (!isset($out['dn']) && isset($entry['dn'])) {
        $out['dn'] = $entry['dn'];
    }

    // Decode status
    $uac = (int)($out['uac'] ?? 0);
    $out['enabled'] = !($uac & 2);  // bit 1 = ACCOUNTDISABLE

    return $out;
}

/**
 * Convert a Base DN (DC=basanco,DC=local) to a domain string (basanco.local).
 */
function dn_to_domain(string $baseDn): string
{
    preg_match_all('/DC=([^,]+)/i', $baseDn, $matches);
    return implode('.', $matches[1]);
}
