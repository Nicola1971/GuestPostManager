<?php
/**
 * GuestPostReminder - looks once a day for the guest posts whose time is over
 *
 * Included by the plugin, after a page of the site was sent or when somebody
 * signs in to the manager. Whatever goes wrong here must not touch the page.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('MODX_BASE_PATH')) {
    die('No direct access');
}
return (function ($modx) {
    // almost always it ends here: one look every hour, without asking the database
    $stamp = MODX_BASE_PATH . 'assets/cache/guestpostreminder.txt';
    if (is_file($stamp) && filemtime($stamp) > time() - 3600) {
        return '';
    }
    @file_put_contents($stamp, '');
    try {
        $path = MODX_BASE_PATH . 'assets/modules/guestpostmanager/';
        require_once $path . 'includes/functions.php';
        foreach (array('GuestStore', 'GuestLinks', 'GuestPosts', 'GuestMail') as $class) {
            require_once $path . 'classes/' . $class . '.php';
        }
        $store = new GuestStore($modx);
        $store->everything = true;
        // the addresses and the names of the TVs are in the configuration of the module
        $module = $store->rows('SELECT properties FROM ' . $store->table('site_modules') . " WHERE disabled=0 AND modulecode LIKE '%guestpostmanager/guestpostmanager.module.php%' LIMIT 1");
        $cfg = count($module) ? gp_config((array)$modx->parseProperties((string)$module[0]['properties'])) : array('mail_to' => '');
        if (!count(GuestMail::addresses($cfg['mail_to']))) {
            return '';
        }
        if (function_exists('fastcgi_finish_request') && !(defined('IN_MANAGER_MODE') && IN_MANAGER_MODE)) {
            // the visitor already has the page and does not wait
            fastcgi_finish_request();
        }
        $store->install();
        $mail = new GuestMail($modx, $store, $cfg, gp_load_lang($path . 'lang/', gp_cfg($modx, 'manager_language', 'english')));
        $mail->run();
    } catch (Throwable $e) {
        error_log('GuestPostReminder: ' . $e->getMessage());
    }
    return '';
})($modx);
