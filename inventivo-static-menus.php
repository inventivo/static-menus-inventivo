<?php /*
Contributors: inventivogermany
Plugin Name:  Static Menus | inventivo
Plugin URI:   https://www.inventivo.de/webseiten/wordpress-plugins
Description:  Save WordPress menus as static files for faster page loading times
Version:      1.0.1
Author:       Nils Harder
Author URI:   https://www.inventivo.de
Tags: static menus, page speed
Requires at least: 5.0
Requires PHP: 7.4
Stable tag: 1.0.1
Text Domain: inventivo-static-menus
Domain Path: /languages
License:      GPL2
License URI:  https://www.gnu.org/licenses/gpl-2.0.html

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
*/

if (!defined('ABSPATH') ) {
    exit;
}

class InventivoStaticMenus
{
    const VERSION = '1.0.1';

    /**
     * True, sobald die Dateien in diesem Aufruf neu geschrieben werden sollen.
     *
     * @var bool
     */
    private $outdated = false;

    /**
     * Fehler, die beim letzten Schreiblauf aufgetreten sind.
     *
     * @var array
     */
    private $errors = array();

    public function __construct()
    {
        // Hier wird nur vorgemerkt und einmal am Ende geschrieben. So sind alle
        // Menüpunkte gespeichert, auch bei REST-API und WP-CLI.
        add_action('wp_update_nav_menu', array($this, 'mark_outdated'));
        add_action('wp_delete_nav_menu', array($this, 'mark_outdated'));
        add_action('save_post', array($this, 'check_saved_post'));
        add_action('delete_post', array($this, 'check_deleted_post'));
        add_action('add_option_theme_mods_' . get_stylesheet(), array($this, 'mark_outdated'));
        add_action('update_option_theme_mods_' . get_stylesheet(), array($this, 'check_locations'), 10, 2);
        add_action('admin_init', array($this, 'check_version'));
        add_action('inventivo_static_menus_write', array($this, 'mark_outdated'));
        add_action('shutdown', array($this, 'write_outdated'));
        add_action('admin_notices', array($this, 'show_write_errors'));
    }

    public function mark_outdated()
    {
        $this->outdated = true;
    }

    /**
     * Menüpunkte und Beiträge, auf die ein Menü verweist. Deckt auch den
     * Papierkorb und das Wiederherstellen ab.
     */
    public function check_saved_post($post_id)
    {
        if ($this->outdated || wp_is_post_revision($post_id)) {
            return;
        }

        if ('nav_menu_item' === get_post_type($post_id) || wp_get_associated_nav_menu_items($post_id)) {
            $this->mark_outdated();
        }
    }

    /**
     * WordPress löscht beim endgültigen Löschen eines Beitrags auch dessen
     * Menüpunkte, deshalb genügt hier der Menüpunkt.
     */
    public function check_deleted_post($post_id)
    {
        if ('nav_menu_item' === get_post_type($post_id)) {
            $this->mark_outdated();
        }
    }

    public function check_locations($old, $new)
    {
        $old = isset($old['nav_menu_locations']) ? $old['nav_menu_locations'] : array();
        $new = isset($new['nav_menu_locations']) ? $new['nav_menu_locations'] : array();

        if ($old != $new) {
            $this->mark_outdated();
        }
    }

    /**
     * Schreibt die Dateien nach einem Plugin-Update einmal neu.
     */
    public function check_version()
    {
        if (wp_doing_ajax() || self::VERSION === get_option('inventivo_static_menus_version')) {
            return;
        }

        update_option('inventivo_static_menus_version', self::VERSION);
        $this->mark_outdated();
    }

    public function write_outdated()
    {
        if (!$this->outdated) {
            return;
        }

        $this->outdated = false;

        // Auf einer Besucherseite trüge das Menü deren Zustand, etwa
        // current-menu-item. Dann schreibt der nächste Cron-Lauf.
        $is_rest = defined('REST_REQUEST') && REST_REQUEST;
        $is_cli  = defined('WP_CLI') && WP_CLI;

        if (!is_admin() && !wp_doing_cron() && !$is_rest && !$is_cli) {
            wp_schedule_single_event(time(), 'inventivo_static_menus_write');
            return;
        }

        $this->inv_staticnav();
    }

    /**
     * Entfernt Punkte, deren Ziel fehlt oder im Papierkorb liegt.
     *
     * WordPress macht das nur außerhalb des Admin-Bereichs selbst.
     */
    public function remove_invalid_items($items)
    {
        return array_filter($items, function ($item) {
            return empty($item->_invalid);
        });
    }

    /**
     * Zielverzeichnis der statischen Menuedateien.
     *
     * Liegt innerhalb von wp-content/uploads, weil DOCUMENT_ROOT je nach
     * Serverkonfiguration ausserhalb der Installation liegen oder nicht
     * beschreibbar sein kann.
     */
    public function get_target_dir()
    {
        $uploads = wp_upload_dir();

        if (!empty($uploads['error'])) {
            return false;
        }

        return trailingslashit($uploads['basedir']) . 'inventivo-static-menus';
    }

    /**
     * Sprachkuerzel fuer den Dateinamen.
     *
     * ICL_LANGUAGE_CODE stammt von WPML und ist ohne WPML nicht definiert.
     * Seit PHP 8 ist der Zugriff auf eine undefinierte Konstante ein Fatal
     * Error, deshalb wird sie hier geprueft.
     */
    public function get_language_code()
    {
        if (defined('ICL_LANGUAGE_CODE')) {
            return (string) ICL_LANGUAGE_CODE;
        }

        return '';
    }

    public function inv_staticnav()
    {
        $dir = $this->get_target_dir();

        if (false === $dir) {
            $this->errors[] = __('The upload directory is not available.', 'inventivo-static-menus');
            $this->store_errors();
            return;
        }

        $this->errors = array();

        $menus = get_registered_nav_menus();
        $lang  = $this->get_language_code();

        add_filter('wp_get_nav_menu_items', array($this, 'remove_invalid_items'));

        foreach ($menus as $location => $description) {
            $file = trailingslashit($dir) . sanitize_file_name($location . $lang) . '.html';

            ob_start();
            wp_nav_menu(array('theme_location' => $location, 'menu_class' => 'nav-menu'));
            $output = ob_get_clean();

            $this->file_force_contents($file, $output);
        }

        remove_filter('wp_get_nav_menu_items', array($this, 'remove_invalid_items'));

        $this->store_errors();
    }

    /**
     * Schreibt eine Datei und legt das Verzeichnis bei Bedarf an.
     *
     * Rueckgabewerte von mkdir und file_put_contents werden geprueft, damit ein
     * Fehlschlag nicht unbemerkt bleibt.
     */
    public function file_force_contents($file, $contents)
    {
        $dir = dirname($file);

        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            $this->errors[] = sprintf(
                /* translators: %s: directory path */
                __('The directory %s could not be created.', 'inventivo-static-menus'),
                $dir
            );
            return false;
        }

        if (!is_writable($dir)) {
            $this->errors[] = sprintf(
                /* translators: %s: directory path */
                __('The directory %s is not writable.', 'inventivo-static-menus'),
                $dir
            );
            return false;
        }

        if (false === file_put_contents($file, $contents)) {
            $this->errors[] = sprintf(
                /* translators: %s: file path */
                __('The file %s could not be written.', 'inventivo-static-menus'),
                $file
            );
            return false;
        }

        return true;
    }

    private function store_errors()
    {
        if (empty($this->errors)) {
            delete_transient('inventivo_static_menus_errors');
            return;
        }

        set_transient('inventivo_static_menus_errors', $this->errors, 5 * MINUTE_IN_SECONDS);
    }

    /**
     * Meldet Schreibfehler im Backend, statt sie stillschweigend zu verschlucken.
     */
    public function show_write_errors()
    {
        // Vorher schreiben, damit ein Fehler sofort nach dem Speichern erscheint.
        $this->write_outdated();

        if (!current_user_can('edit_theme_options')) {
            return;
        }

        $errors = get_transient('inventivo_static_menus_errors');

        if (empty($errors) || !is_array($errors)) {
            return;
        }

        echo '<div class="notice notice-error"><p><strong>Static Menus | inventivo</strong></p><ul>';
        foreach ($errors as $error) {
            echo '<li>' . esc_html($error) . '</li>';
        }
        echo '</ul></div>';

        delete_transient('inventivo_static_menus_errors');
    }
}

// Nicht nur im Admin-Bereich, denn auch REST-API und WP-CLI können Menüs ändern.
$inventivoStaticMenus = new InventivoStaticMenus();
