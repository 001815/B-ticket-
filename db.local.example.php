<?php
/*
 * Copy this file to db.local.php and put your real password in it.
 * db.local.php is git-ignored and must NEVER be committed.
 *
 * Values below are the InfinityFree settings for the live site; the
 * password is deliberately blank. Local XAMPP example:
 *   host 'localhost', dbname 'bticket', user 'root', pass ''
 */
return [
    'host'     => 'sql204.infinityfree.com',
    'dbname'   => 'if0_42745469_bticket_db',
    'username' => 'if0_42745469',
    'password' => 'PUT_YOUR_DB_PASSWORD_HERE',

    // Required only to run setup-admin.php once. Use a long random string,
    // then REMOVE it (or delete setup-admin.php) after creating the admin.
    'setup_key' => '',
];
