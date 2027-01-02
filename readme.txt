=== Really Simple Calendar ===
Contributors: sandman.jp
Donate link: https://paypal.me/sandmanjp
Tags: calendar, events, widget, shortcode, schedule
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.6.10
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show a monthly, weekly, or daily calendar from settings, a shortcode, a widget, or a block.

== Description ==

Really Simple Calendar displays events on a monthly, weekly, or daily calendar. You add events and choose the display range in the WordPress admin. The public site shows the calendar with the `[rsc]` shortcode or the Really Simple Calendar widget.

On the settings screen you can:

* Add events with a display name, a CSS class, and a date.
* Turn on Advanced Event Field to also set a date range, text color, background color, weekly repeat, and excluded dates.
* Choose Monthly, Weekly, or Daily view, the start point, the display period, and the first day of the week.
* Edit the calendar CSS.
* Lock a view setting so shortcodes and widgets cannot override it.
* Give each user role Read, Edit, or Settings access.

An administrator can enable these bundled extensions from Configuration:

* Multi Calendar adds the RS Multi Calendars menu. Each calendar is a separate post with its own events and settings. Display it with `[rsc id="POST_ID"]`. On that calendar's Style Sheet panel, General Settings is the shared CSS and For this post is the CSS for that calendar.
* Custom Label adds field types for the event display name: Text Field, Text Area, Radio Button, Dropdown, Email Field, Image File, Time Field, and Pair Field. A time field is shown as the start time, a tilde, and the end time. A pair field shows two child fields as one display name, with the second child in parentheses unless it is an image.
* Visual Editor adds the Really Simple Calendar block to posts and pages. The widgets screen keeps the classic widget, and does not use Visual Editor. In the block editor, a user with the required access can open an event on the calendar and change its display name. A locked event cannot have its display name changed there, including by the user who locked it. An event hidden from the calendar cannot have its display name changed there either. When the event repeats, or covers more than one day, saving offers This event only and All events. This event only excludes that day and creates a new single-day event with the new display name. All events changes the display name of every occurrence.

Common events are the events saved on the main Really Simple Calendar settings screen. The main calendar always shows them. When Multi Calendar is enabled, each extra calendar can show or hide those common events.

**Important: this version is not compatible with versions earlier than 0.6.** Events are stored differently since 0.6, so settings and events from versions earlier than 0.6 are not carried over. If you are updating from a version earlier than 0.6, back up your site before updating, and enter your settings and events again after the update.

== Installation ==

1. In the WordPress admin, go to **Plugins > Add New Plugin**.
1. Search for Really Simple Calendar, or upload the plugin zip with **Upload Plugin**.
1. Activate the plugin.
1. Open **Really Simple Calendar** in the admin menu. The page title is **Really Simple Calendar - General Settings**.
1. If the calendar has never been saved, **View Settings** opens first. After the first save, **Event Settings** opens first.
1. Save the settings you need, then place `[rsc]` in a post or page, or add the **Really Simple Calendar** widget under **Appearance > Widgets**.
1. To use an extension, open **Configuration** (administrators only), enable it, and save.

== Frequently Asked Questions ==

= Where do I change the calendar settings? =

Open **Really Simple Calendar** in the admin menu. Use the tabs on that page. **Configuration** appears only for administrators. **Custom Label** appears only when that extension is enabled and your role has Settings access for it.

= I changed the preview, but the public calendar did not change. Why? =

**Reload preview** updates only the preview on the settings screen. Click the save button to store the settings. After a successful save, the screen shows "Parameters are saved."

= Why can I not change a setting? =

An administrator can lock Calendar Type, Start From, Display Period, Start day of week, Show common events, the style sheet, and individual events. A locked setting cannot be changed by other users, and a shortcode or widget cannot override a locked view setting. A locked event also cannot have its display name changed in the Visual Editor, including by the user who locked it. An event hidden from the calendar cannot have its display name changed there either.

= The calendar does not appear on the site. What should I check? =

The plugin does not create a public calendar page by itself. Add `[rsc]` to a post or page, or add the Really Simple Calendar widget. If you use Multi Calendar, use the shortcode shown on that calendar, in the form `[rsc id="POST_ID"]`. The Really Simple Calendar block is available only when Visual Editor is enabled, and only in the post editor.

= What happens to calendar data when I delete the plugin? =

When you delete the plugin from the Plugins screen in the browser, WordPress asks whether to delete all Really Simple Calendar data. If you keep the data, a later install can use it again. Uninstalls that cannot show that question, such as WP-CLI, keep the data and remove only the plugin files.

== Screenshots ==

1. View Settings, with calendar type, start, display period, and week start.
2. Event Settings, with the event list and date filter.
3. Style Sheet, with the calendar CSS.
4. Configuration, with extension checkboxes and role permissions. Administrators only.
5. Shortcode field and calendar preview on the settings screen.
6. Monthly calendar on the public site.

== Changelog ==

= 0.6.10 =

* On screens 1024 pixels wide or narrower, each display-name field in an event row places its label and control side by side and centers them vertically. An error message for that field appears below the control.
* The first event row and the first custom label row can now be deleted.
* Deleting every event on the main calendar or on a Multi Calendar now saves an empty list, including for users with Settings access. Deleting every event of a Multi Calendar keeps the common events. The event preview no longer shows deleted events from the saved list. Locked rows keep weekday, excluded dates, and colors in the preview when those fields are not posted.
* Deleting every custom label now saves an empty custom label list.
* Pressing the save button more than once submits the form only once. A submission that does not include the event list or the custom label list no longer deletes the saved items.
* When a user with Settings access saves a Multi Calendar, its locked events are now always kept with their saved values. Previously they were deleted when there were no common events, or when no common event had a stored lock value. When common events had stored lock values, the server did not check the locks of that calendar's events.
* Deleting a custom label that events use now asks for confirmation, shows how many events use it, and suggests hiding it instead.
* Filtering the event list with unsaved changes now asks for confirmation.
* Event Settings can be saved while the empty starter row is left untouched.

= 0.6.9 =

* The Custom Label field and event filter admin Ajax requests require Settings. The main calendar requires core Settings. A Multi Calendar requires Multi Calendar Settings, a calendar post, and edit_post for that post.
* Shortcode previews on the main calendar and on a Multi Calendar require core Edit when the shortcode has no id. A Multi Calendar shortcode preview also requires Multi Calendar Edit, whether or not the shortcode has an id. A shortcode with a calendar id shows that calendar, and requires a calendar post that is not trash or auto-draft, read_post when the calendar is unpublished, and edit_post. An invalid calendar id is rejected. The main-calendar preview with an id also requires Multi Calendar to be enabled and Multi Calendar Edit.
* A failed shortcode preview shows the existing load-failed message.

= 0.6.8 =

* After filtering the event list by period, Custom Label type changes and image buttons work on the rows shown by the filter.
* Saving while a period filter is active keeps the hidden events, including their Custom Label selections.
* On a Multi Calendar, after filtering the event list by period, Custom Label type changes and image buttons work on the rows shown by the filter.
* Saving a Multi Calendar while a period filter is active keeps the hidden events, including their Custom Label selections.
* A time custom field saves the start and end times and shows them as start ~ end.
* A pair custom field saves two child fields and shows them as one display name. The second child is in parentheses unless it is an image.
* A time custom field, including a time inside a pair, now rejects an end time earlier than the start time when saving or previewing.

= 0.6.7 =

* Saving a repeating event, or an event that covers more than one day, in the Visual Editor now offers This event only and All events.
* Choosing an image for an image custom label now saves an img tag in the event display name, so the image still appears when Custom Label is unavailable.
* The widgets screen uses the classic Really Simple Calendar widget again. Selecting it shows the settings, and leaving it shows the calendar. Visual Editor is not used on the widgets screen.
* The event display name is now required. Previewing or saving with an empty display name shows an error.

= 0.6.6 =

* Saving a Multi Calendar post now stores the public calendar HTML in its content.
* Saving a Multi Calendar post no longer hides common events when that field is not sent.
* Preview requests now verify the nonce before reading the posted data.
* Text domain, nonce, input sanitizing, and database update fixes from Plugin Check.

= 0.6.5 =

* The highest assignable capability is now labeled Settings.
* The Custom Label field type Select is now labeled Dropdown.
* On a Multi Calendar post, Style Sheet labels the shared CSS General Settings and that calendar's CSS For this post.
* Locked, hidden, or deleted events cannot have their display names changed in the Visual Editor.
* Source code was reviewed and refactored.
* Other bug fixes.

= 0.6.4 =

* Fix: event styles were not applied to the calendar in the block editor.
* Calendar styles are now wrapped in @scope so they only affect the calendar.

= 0.6.3 =

* Documentation: the readme now states that this version is not compatible with earlier versions.

= 0.6.2 =

* Events are saved as posts. The event list is sent as JSON when settings are saved.
* View Settings can show or hide common events. This setting applies to Multi Calendar displays. The main `[rsc]` calendar still shows common events.
* Multi Calendar, Custom Label, and Visual Editor can be enabled from Configuration. Each extension has its own role permissions.
* Visual Editor adds the Really Simple Calendar block. Display names can be edited from that block in the post editor.
* Uninstall asks whether to delete plugin data.

== Upgrade Notice ==

= 0.6.10 =

You can now delete the first row or every row of events and custom labels. Repeated saves are blocked, and deleting a custom label in use or filtering with unsaved changes asks for confirmation.

= 0.6.5 =

The capability label Manage is now Settings, the Custom Label type Select is now Dropdown, and locked, hidden, or deleted events cannot have their display names changed in the Visual Editor.

= 0.6.3 =

Not compatible with earlier versions. Back up your site before updating; settings and events must be entered again.

= 0.6.2 =

This version stores events as posts and adds optional Multi Calendar, Custom Label, and Visual Editor extensions.
