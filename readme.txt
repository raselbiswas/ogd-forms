=== OGD Forms ===
Contributors: ogrodutit
Tags: form, contact form, form builder, drag and drop, contact
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The lightweight drag-and-drop form builder for WordPress. Build contact forms in minutes, without the bloat.

== Description ==

OGD Forms is a lightweight drag-and-drop form builder for WordPress. If other form plugins feel heavy and complicated, OGD Forms is the simple alternative: build a form visually, drop the shortcode anywhere, and read every submission right inside your WordPress admin.

**Free features**

* Drag-and-drop form builder with Fields, Form Settings and Messages tabs
* Core fields: Text, Email, Number, Textarea, Dropdown, Checkboxes, Radio Buttons
* Unlimited forms and unlimited submissions
* Email notification on every submission
* Submissions stored in the admin panel — list, view and delete
* Spam protection: honeypot, reCAPTCHA (v2 and v3) and Cloudflare Turnstile
* Shortcode to place any form on any page or post
* Field settings: label, required, placeholder, options, default value and default option
* Every visitor message is editable — success, validation, required, spam and error texts
* A custom wrapper CSS class per form, so each form can be styled separately
* Lightweight front-end that follows your theme

OGD Forms loads no heavy libraries and only loads its small CSS and JS on pages that actually contain a form.

== Installation ==

1. Upload the `ogd-forms` folder to the `/wp-content/plugins/` directory, or install it from the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to **OGD Forms → Add New** to build your first form.
4. Copy the shortcode (for example `[ogd-forms id="1"]`) into any page or post.

== Frequently Asked Questions ==

= Where do I read my submissions? =

In your WordPress admin under **OGD Forms → Entries**. You also receive an email notification for every submission.

= How do I stop spam? =

A honeypot check is always on. For stronger protection, go to **OGD Forms → Settings** and connect reCAPTCHA or Cloudflare Turnstile with your own free keys.

= Is there a premium version? =

Yes. OGD Forms Premium adds file uploads, conditional logic, multi-step forms, payment fields, Google Sheets and Mailchimp integrations and CSV export. Learn more at https://ogrodutit.com/wp-plugins/ogd-forms

== Screenshots ==

1. The drag-and-drop builder — add fields, drag to reorder, edit settings on the right.
2. A OGD Forms form on the front end, following the active theme.
3. The Messages tab — every message your visitors see is editable.
4. Submissions stored in the admin, ready to read.

== Changelog ==

= 1.0.7 =
* Added: copyright line in the plugin header.

= 1.0.6 =
* The Entries screen now has search across submissions and 15 entries per page, with search and pagination updating without a page reload.

= 1.0.5 =
* The spam provider dropdown on the Settings page now shows only the key fields for the chosen provider.
* Saving the Settings page now shows a "Settings saved." message, and the form builder now shows an error message when a save fails instead of saying nothing.

= 1.0.4 =
* The shortcode now sits beside the form title on the Edit Form page, instead of on its own line below the heading.

= 1.0.3 =
* The "Form saved." message now shows on the Edit Form page after saving. It was only shown on the Forms list before, while saving returns to the builder page.

= 1.0.2 =
* The form shortcode is now shown on the Edit Form page too, ready to copy.

= 1.0.1 =
* Fixed the builder not loading: the builder script is now enqueued on the correct admin page, and the initial-fields variable name is valid JavaScript, so drag-and-drop and click-to-add work again.

= 1.0.0 =
* Initial release.
