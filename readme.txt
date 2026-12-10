=== Tokino AI Visibility ===
Contributors: tokino
Tags: local seo, schema, llms.txt, ai seo, local business
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add LocalBusiness schema and llms.txt from your business details. Free, no account. Check whether AI recommends you with a free Tokino scan.

== Description ==

Give search engines and AI tools a clear picture of your local business: what you do, where you work and when you are open.

Tokino AI Visibility turns one simple settings screen into two useful parts of your website:

* **LocalBusiness schema** on your home page: your business name, address, phone, service area and opening hours in JSON-LD.
* **/llms.txt**: a readable summary of the same business facts, served from your site without uploading a file.

Start with your WordPress site name and tagline, plus your WooCommerce store address if available. Confirm the details, add your hours and save. No account, subscription, API key or purchase needed.

**Then find out whether AI actually recommends you.** The settings screen links to Tokino's free scan, where you can check whether ChatGPT and other AI assistants name your business and see who they recommend instead.

= Built for the business you run =

Use it for a shop, restaurant, salon, clinic or service business. If customers do not visit your street address, leave it blank and list the cities or regions you serve instead. Each day has its own opening and closing time, including overnight hours.

Already using a schema plugin? Switch off Tokino's schema and use just llms.txt. You can also turn off llms.txt separately. This plugin describes one business location.

= Privacy =

The plugin runs on your WordPress site. It makes no outbound requests, loads no remote assets and sends no business details or analytics to Tokino. Your saved details are published on your site using the outputs you enable. Deleting the plugin removes its saved settings.

The optional free-scan link opens https://tokino.ai/free-scan?utm_source=wordpress&utm_medium=plugin in your browser. You choose what to enter there. The scan is an external Tokino service; its terms and privacy information are available on that site.

== Installation ==

1. Upload the tokino-ai-visibility folder to /wp-content/plugins/, or install the plugin ZIP through Plugins → Add New → Upload Plugin.
2. Activate Tokino AI Visibility.
3. Open Settings → Tokino AI Visibility, confirm your business details and save.
4. Follow “View your business summary” to read /llms.txt. Your home page also includes LocalBusiness JSON-LD when enabled.

== Frequently Asked Questions ==

= Do I need a Tokino account? =

No. The plugin works on its own, for free. The optional free scan also starts without an account or card.

= Will this make ChatGPT recommend me? =

It gives tools clear business facts to read. Recommendations depend on more than your website markup. Use the free scan to find out whether AI names your business today.

= Does it replace my SEO plugin? =

It handles one business's LocalBusiness schema and llms.txt. Keep your SEO plugin for its other features. If that plugin already publishes local business schema or llms.txt, choose which plugin handles each output in Tokino's settings.

= What if /llms.txt already exists? =

An existing physical file may be served by your web server before WordPress runs. Choose which version you want to keep. Tokino does not edit or delete existing files.

= What if I use a cache plugin? =

Clear your page cache after changing business details so visitors get your latest facts.

= What happens when I deactivate or delete the plugin? =

Deactivating stops its schema and business summary, while keeping your settings for next time. Deleting removes those settings. It does not change your posts, pages or other plugins.

== Screenshots ==

1. Confirm your business facts on one screen, with site details filled in to get you started.
2. Set opening hours, choose what to publish and run your free AI visibility scan.
3. Your live /llms.txt business summary, generated from your saved details.

== Changelog ==

= 1.0.0 =
* First release: LocalBusiness JSON-LD, a rewritten /llms.txt endpoint and an optional free AI visibility scan.
