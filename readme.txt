=== Sync CPTs ===
Contributors: rahulthomas  
Tags: custom post types, cpt, sync, meta fields, api, rest api, multisite, content sync, data mapping  
Requires at least: 6.0  
Tested up to: 6.8  
Stable tag: 1.0  
License: GPLv2 or later  
License URI: https://www.gnu.org/licenses/gpl-2.0.html  

Sync custom post types (CPTs) between multiple WordPress websites with meta field mapping and support for multiple post-type relationships.

== Description ==

**Sync CPTs** is a powerful yet lightweight plugin that allows you to **synchronize custom post types between multiple WordPress sites**.  

Ideal for projects where you need to share, replicate, or manage content across different environments — such as staging-to-production sync, multisite setups, or cross-domain content mirroring.

This plugin supports **meta field mapping**, allowing you to control exactly which data fields are synced and how they relate between post types on different sites.  
You can also define **multiple CPT relations**, giving you full flexibility over how content types interact.

== Features ==

* Sync custom post types between WordPress installations.  
* Map meta fields between source and destination post types.  
* Define multiple CPT relations — e.g., “Products” on Site A → “Catalog Items” on Site B.  
* Supports syncing post data, and metadata.  
* Works over the REST API for secure and efficient data transfer.  
* Lightweight and developer-friendly — perfect for custom integrations.  
* Compatible with WordPress 6.8+.

== Use Cases ==

* Syncing product catalogs between sites.  
* Centralized content management across multiple WordPress installs.  
* Auto-publishing posts or events from one site to another.  
* Cloning or mirroring CPT data during migrations or staging updates.

== Installation ==

1. Upload the plugin folder to the `/wp-content/plugins/` directory.  
2. Activate the plugin through the **Plugins** menu in WordPress.  
3. Navigate to the plugin’s settings page to configure your site connections and CPT mappings.  
4. Select which CPTs and meta fields you want to sync.

== Frequently Asked Questions ==

= Does this plugin require both sites to have the same post types? =  
No. You can map a CPT from one site to a different CPT on another site using the field mapping interface.

= How does the plugin handle authentication? =  
Sync CPTs uses the WordPress REST API and supports authentication through application passwords or custom tokens.

= Can it sync taxonomy terms and featured images? =  
Yes, taxonomy terms and media attachments can be synced along with the post data and meta fields.

= Does it work with multisite installations? =  
Yes, it’s fully compatible with WordPress Multisite and standalone installs.

== Future Roadmap ==

* **Bidirectional sync** — update data in both directions between connected sites.  
* **Selective sync filters** — include/exclude posts by taxonomy or meta conditions.  
* **Scheduled syncs** — automate synchronization at defined intervals.  
* **Sync logs and reporting** — track changes, conflicts, and sync history.  
* **Integration with popular plugins** like ACF, WooCommerce, and Pods.

== Changelog ==

= 1.0 =  
* Initial release.  
* Added core functionality for syncing CPTs and meta fields bet*
