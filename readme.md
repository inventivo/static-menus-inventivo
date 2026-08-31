![Illustration: Static menus Plugin for WordPress](http://plugins.svn.wordpress.org/static-menus-inventivo/assets/banner-1544x500-rtl.png)

# Static menus for WordPress | inventivo

This plugin saves every WordPress menu as a static HTML file in the folder wp-content/uploads/inventivo-static-menus. Whenever you save a menu the HTML files are recreated.
Including the menus as static files saves time for rendering the menus which results in faster page loading times.

**This is an example for including the files in your WordPress Theme:**

```<?php require_once ( trailingslashit( wp_upload_dir()['basedir'] ) . 'inventivo-static-menus/primary.html' ); ?>```

The filename is created from the menu location plus .html, for example primary.html. Please note for upgrades from version 0.0.4: without WPML the old files carried the literal suffix ICL_LANGUAGE_CODE in their name, so both the folder and the filename change with this version.

This plugin is tested with WordPress native menus and Max Megamenu Plugin.

Visit our <a href="https://www.inventivo.de">website</a> in order to see the plugin in action.

**Small and simple:**
* Responsive - fits to all screens
* Easy configuration
* Lightweight code

**Get your copy of the Static menus Plugin now!**

### Prerequisites

* WordPress 3.0 and later
* Tested up to 5.2.2

### Installing

Use WordPress' Add New Plugin feature, searching "Static menus | inventivo", or download the archive and:

1. Unzip the archive on your computer  
2. Upload `inventivo-static-menus` directory to the `/wp-content/plugins/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Save any WordPress menu
5. Include the file(s) from the wp-content/uploads/inventivo-static-menus directory in your WordPress Theme


## Deployment

Add additional notes about how to deploy this on a live system

## Built With

* [WordPress](https://www.wordpress.org) - The famous Open Source CMS Software

## Versioning

For the versions available, see the [tags on this repository](https://github.com/your/project/tags). 

## Authors

* **Nils Harder** [inventivo](https://www.inventivo.de)

## License

* License:      GPL2
* License URI:  https://www.gnu.org/licenses/gpl-2.0.html

## NOTE

INSTALLING THIS PLUGIN ALONE DOES NOT MAKE YOUR SITE GDPR COMPLIANT. PLEASE CONSULT A LAWYER IF YOU ARE NOT SURE WHAT TO DO.
