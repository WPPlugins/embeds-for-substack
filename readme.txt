=== Embeds for Substack: Subscribe Form, Feed & Popup by Supascribe ===
Contributors: supascribe
Tags: substack, newsletter, subscribe form, embed, popup
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed your Substack subscribe form, post feed and popup on WordPress. Native blocks that match your site, connected in one click.

== Description ==

**The easy way to put your Substack on WordPress.** Embed a Substack subscribe form, a live feed of your latest Substack posts, or a newsletter popup on any page. Connect once, pick what you want, choose the page, done. No code and no copying embed snippets.

Substack's own embed is a plain iframe you cannot style, and it has no post feed or popup. These embeds match your site, load fast, and send new readers straight to your Substack list.

Built by Supascribe, an independent tool for Substack writers. Not made by or affiliated with Substack.

= What you can add =

* **Substack subscribe form block.** A custom signup form with your colors, button text and layout, aligned left, centre or right. New subscribers go directly to your Substack publication.
* **Newsletter popup.** Show a Substack signup popup on a timer, on scroll, or on exit intent. Run one site-wide in two clicks, or place it on a single page.
* **Substack post feed block.** Show your latest Substack posts on your WordPress site, kept up to date automatically. Great for homepages and sidebars.
* **Subscribe button block.** A button that opens your popup when clicked, styled with your theme's colors and typography.
* **Shortcodes** for the classic editor and page builders: `[supascribe id="..."]` and `[supascribe_button id="..."]Subscribe[/supascribe_button]`. Add `align="center"` to centre them.
* **Ready-made "Newsletter signup" block pattern.**

= Built to feel native =

* **Create and place widgets without leaving WordPress.** Pick subscribe form, post feed or popup, click Create, and add it to a page in one more click. Your Substack is filled in for you.
* **Quick edit with a live preview.** Change button text, messages, colours, feed layout and popup timing from WordPress. The full designer on supascribe.com is there for everything else.
* **One-click connect.** Click "Connect to Supascribe", log in or create a free account, and you land back in WordPress, connected. Prefer not to use a redirect? Paste an API key instead.
* **Live previews in the block editor.** See the real widget as you build, not a grey box.
* **Looks right on any theme.** Your theme's button and font styles can't change your forms and popups, so they look exactly as you designed them. You can still restyle them with your own CSS.
* **A status screen that tells you what is live.** See your plan, every widget, whether it is published, and which posts use it.
* **Plan changes show up automatically.** Upgrade on supascribe.com and the plugin picks up your new plan the next time you look.
* **Fast by default.** One small script, loaded asynchronously in the footer, and only on pages that show a widget. Nothing render-blocking, no jQuery.
* **Keeps working.** Widgets render from Supascribe's public loader, so a page view never waits on an API call, and a connection that needs refreshing never takes your forms down.
* **Works with block themes and classic themes**, multisite, and any page builder that supports shortcodes.

= Who it is for =

Writers, creators and businesses who publish on Substack and want their WordPress site to grow their list: bloggers moving to Substack, podcasters, coaches, indie publishers and companies with a Substack newsletter.

= Free and paid plans =

The plugin is free. Supascribe has a free plan to get started, and paid plans for more widgets, views and subscribers. Billing happens on supascribe.com; the plugin never asks for payment details.

== Installation ==

1. In WordPress, go to **Plugins > Add New**, search for **Substack embed** or **Supascribe**, then click **Install Now** and **Activate**.
2. The setup wizard opens. Click **Connect to Supascribe**.
3. Log in, or create a free Supascribe account. You come straight back to WordPress.
4. Pick one of your widgets, or create one in a click, then choose the page to add it to. You land in the editor with the widget in place.

To add more later: click **New widget** on the Supascribe screen, or in any page click **+**, search **Substack**, and pick or create a widget.

To show a popup on every page, open the **Supascribe** screen, turn on the site-wide popup, choose a popup and save.

== Frequently Asked Questions ==

= Is this made by Substack? =

No. It is built by Supascribe, an independent tool used by Substack writers. It works with any Substack publication, including custom domains.

= Will my theme change how the widgets look? =

No. Your subscribe forms and popups keep the design you set in Supascribe, whatever theme you use. To restyle them yourself, add CSS under Appearance > Customize > Additional CSS and use `!important`, for example: `.supascribe-widget--subscribe button { border-radius: 999px !important; }`

= Do I need a Supascribe account? =

Yes. Widgets are designed and hosted by Supascribe. You can create a free account during setup without leaving the connect flow.

= Is the plugin free? =

Yes. Supascribe itself has a free plan and paid plans. You can upgrade from the plugin; checkout happens on supascribe.com.

= How do I embed a Substack subscribe form in WordPress? =

Install this plugin, connect your account, then add the "Subscribe Form for Substack" block to any post or page. Readers who sign up are added to your Substack publication.

= Can I show my Substack posts on my WordPress site? =

Yes. Add the "Post Feed for Substack" block. It shows your latest Substack posts and updates on its own when you publish.

= Does it work with Elementor, Divi or the classic editor? =

Yes. Use the shortcodes shown on the Supascribe screen: `[supascribe id="..."]` for any widget, or `[supascribe_button id="..."]Subscribe[/supascribe_button]` for a button that opens a popup. Add `align="center"` or `align="right"` to line up a subscribe form or button.

= Will it slow down my site? =

No. The widget script loads asynchronously in the footer and only on pages that contain a widget or the site-wide popup.

= My host blocks the "Connect" button. What now? =

Create an API key on supascribe.com under Integrations > WordPress, then open "Use an API key instead" on the plugin's connect screen and paste it.

= Why does my widget not show to visitors? =

Only published widgets show on your site. The Supascribe screen and the block sidebar tell you if a widget is not published yet. Publish it on supascribe.com and it appears straight away. Widgets you create or quick-edit in WordPress are published for you.

= Is it GDPR friendly? =

The plugin itself sends no usage data from your WordPress site. The Supascribe widgets record views, clicks and signups so you can see how they perform (details under External services), and a reader's email is sent to Supascribe and Substack only when they choose to subscribe. Suggested text for your privacy policy is added under Settings > Privacy.

= What happens if I disconnect or uninstall? =

Disconnecting stops widgets loading and revokes the site's access. Uninstalling also deletes every setting the plugin stored. Your posts are not changed.

== External services ==

This plugin connects to Supascribe (https://supascribe.com), the service that designs, hosts and runs your newsletter widgets. It cannot work without it.

**Supascribe account and API (supascribe.com).**
Used to connect your site and to list your widgets and plan.

* When you click "Connect to Supascribe", your browser is sent to supascribe.com with your site's address and name so you can approve the connection.
* After you approve, and whenever you open the Supascribe screen or add a Supascribe block, your server sends the connection token (or API key) to supascribe.com to fetch your plan and widget list.
* When you create or quick-edit a widget, your server sends the widget type, your Substack address and the text and settings you entered to supascribe.com, which saves and publishes the widget.
* When you disconnect or uninstall, your server tells supascribe.com to revoke the token.

**Widget loader (js.supascribe.com).**
On pages that contain a Supascribe widget, or where the site-wide popup is enabled, the visitor's browser loads a script from js.supascribe.com that renders your widgets. The same script loads in the block editor and the plugin's admin screens to show widget previews. As with any web request, the visitor's IP address and browser details are sent to that server.

**Widget activity (events.supascribe.com) and subscriptions (supascribe.com, substack.com).**
For your analytics, the widgets send view, click and signup events to events.supascribe.com. Each event includes the widget, the page URL and a random session id kept in the visitor's session storage; signup events also include the email address entered. The widgets keep small counters in the visitor's browser storage, for example so a popup isn't shown again to someone who closed it. When a visitor submits a subscribe form, the email address they enter is sent to Supascribe and to the Substack publication you connected, to create the subscription. Post feed widgets request your public Substack posts from supascribe.com. Images may load from images.supascribe.com and from Substack's image server, substackcdn.com.

Supascribe terms of service: https://supascribe.com/resources/terms-of-service
Supascribe privacy policy: https://supascribe.com/resources/privacy-policy
Substack terms of use: https://substack.com/tos
Substack privacy policy: https://substack.com/privacy

== Screenshots ==

1. Connect in one click, or create a free Supascribe account on the way.
2. Pick one of your widgets and add it to any existing page.
3. Search "Substack" in the block inserter to find all four blocks.
4. The subscribe form and post feed preview live in the editor. Align the form left, centre or right.
5. The Supascribe screen shows your plan, every widget, whether it is live and where it is used.
6. Change a form's text and colour without leaving WordPress. It is live within a minute.
7. Run one popup across your whole site, with simple display rules.
8. Live on a block theme (Twenty Twenty-Five).
9. The same widgets on a classic theme (Twenty Twenty-One). Your theme can't restyle them.
10. The site-wide popup as a new visitor sees it.

== Changelog ==

= 1.0.0 =
* First release: Substack subscribe form, post feed, popup and subscribe button blocks, shortcodes, site-wide popup, create and quick edit from WordPress, setup wizard, one-click connect with API key fallback.

== Upgrade Notice ==

= 1.0.0 =
First release.
