<?php

/**
 * SupportCare MVC - Legacy Compatibility Bridge
 *
 * Existing application pages continue to load db.php.
 * The MVC bootstrap now handles session initialization,
 * security helpers, database connection and account verification.
 */

require_once __DIR__ . '/Core/bootstrap.php';
