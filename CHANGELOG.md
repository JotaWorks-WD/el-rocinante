# El Rocinante Changelog

All notable changes to the El Rocinante parent theme are recorded here. Entries are newest-first. Dates are omitted for entries migrated from the style.css rolling block, which did not record them.

---

## [8.46.4] — 2026-12-29

**FEAT: the catch-up status says whether the child theme needs changes, and one link opens Systems Check.**

**In plain English (2026-12-29):** The dashboard now says plainly whether the child theme needs any changes, with one link to the full Systems Check.

**Child action:** None.

PATCH.

- **Nothing to do** reads "✓ No child changes needed. 4 newer parent releases since Tested 8.46.0", in green. It used to read "4 releases behind · 0 with child actions", in amber.
- **Something to do** reads "3 child changes to do (8.27.0, 8.30.0, 8.32.0)", in amber: the releases that ask for a change, oldest first, five at most and then "…". "View changes" lists the newer releases, as before.
- **The same words everywhere:** the Dashboard block, Site Health (the catch-up test and the Pre-flight Checklist row) and `wp roci catch-up`, from `roci_catch_up_summary()`. The JSON keeps its keys; its `summary` has the new words. In Site Health → Info → El Rocinante, "Releases behind" is now "Newer parent releases" and "Actions pending" is "Child changes to do". What is counted did not change.
- **One link, "Open Systems Check →",** on its own line under the feature counts, opens that section of Site Health → Info. The link beside Status is gone; the counts still link to the same place.
- `roci_catch_up_ready()` is the one test for "nothing to do".

---

## [8.46.3] — 2026-12-29

**FIX: hidden columns on the 404 log stay hidden, and the Dashboard and Site Health agree when an update is waiting.**

**In plain English (2026-12-29):** Hidden columns on the 404 log stay hidden, and the dashboard and Site Health now agree when a theme update is waiting.

**Child action:** None.

PATCH.

- **Columns unticked in Screen Options stay hidden** on Insights → 404 log: after a reload, on other pages, in every view and with the filters. WordPress saved the choice, but the list did not read it. Insights → Redirects had the same fault. The panel that opens on a row is as wide as the columns shown.
- **One count.** While a parent update waited, the Dashboard counted one more "needs attention" than Site Health → Systems Check. Both already read the same rows, but Git Updater adds a waiting update only on some screens, and Site Health is not one of them. What it says elsewhere is now kept and used there.
- **The Pre-flight Checklist row** says "Update available" with the version, on both.
- **Latest version not checked yet,** for example right after "Refresh update check", is said as information and does not count as attention. The Dashboard could show "latest" at that moment.

---

## [8.46.2] — 2026-12-29

**FEAT: more rows per page, and one action for a whole view of the 404 log. FIX: pointing a redirect at another redirect offers the final address.**

**In plain English (2026-12-29):** Lists like the 404 log can now show more rows per page and apply an action to every row at once, and pointing a redirect at another redirect offers the right final address.

**Child action:** None.

PATCH.

- **Number of items per page** is in Screen Options on Insights → 404 log and Forms → Mail log: 50 to start with, 200 at most, kept for each user and each list. Changing it, and going to another page, keeps the view, the search and the filters.
- **Select all in this view,** on the 404 log. Once every row on the page is ticked, a line offers every row of the view, on all its pages. The action then asks first, with the number, and takes exactly the rows that were in the view at that moment, filters included. Mark as okay can be undone as before. Without JavaScript, actions take the ticked rows only.
- **Large views** are marked, moved back and deleted 200 rows at a time.
- **Bulk actions on the 404 log are sent as a form,** no longer in the page's address, which became too long with many rows.
- **A new address that this site itself redirects** was only refused. The message now names the address it ends at, with a button to use it, after checking that it works. A redirect still never points at another redirect.

---

## [8.46.1] — 2026-12-29

**FIX: a missing page can no longer be redirected to another missing page. FEAT: "Refresh update check" on the Dashboard.**

**In plain English (2026-12-29):** A missing page can no longer be redirected to another missing page by mistake, and the theme's update check can be refreshed from the dashboard.

**Child action:** None.

PATCH.

- **A new address that does not exist (404) is refused, with nothing to press.** The panel also showed "Save … anyway" and an empty button there: both were marked as hidden, but WordPress's own button style showed them again.
- **"Save anyway" is now a box to tick,** "I understand the new address couldn't be checked; save anyway". It appears only when the check could not run (no answer, an error, a bot check), is never ticked beforehand, and does not save by itself.
- **Every save runs the check,** also with the box ticked. An address that could not be checked at first and then answers 404 is refused.
- **A new address that redirects** can only be replaced by the address it ends at. It can no longer be saved as typed.
- **On phones and small tablets** the panel is as wide as the table, with the same space on both sides.
- **Refresh update check** in the El Rocinante block on the Dashboard, beside the parent's version. It sends the same request as Git Updater's own "Refresh Cache" and comes back to the Dashboard; Git Updater does the work, in the background. Shown only to people who can update themes, while Git Updater is active. Not on a multisite.

---

## [8.46.0] — 2026-12-29

**FEAT: a redirect can be made on the row of the 404 log, with suggestions and a check of the new address.**

**In plain English (2026-12-29):** Missing pages can now be redirected right from the 404 log, with suggested destinations and a check that the new address works.

**Child action:** None.

MINOR. One small table of its own is created on the first visit to wp-admin, or by the hourly check.

- **Redirect opens on the row,** with the old address filled in. Without JavaScript the form above the table still works. Once saved, the row shows where it goes and leaves To check; the redirect is in the same list as Insights → Redirects.
- **The new address is found by title** among all published pages, posts and public post types, no longer only the 300 changed last. It works with the keyboard and is announced to screen readers.
- **Suggestions:** up to 3, the same address ending first, then similar addresses and titles. They are shown only when the first is a strong match, never for files or scanner addresses or for what an "Always okay" rule covers, and never applied by themselves.
- **The new address is checked before saving.** One that does not exist (404) is refused. One that redirects offers the address it ends at. When the check cannot run (no answer, an error, a bot check), it warns, and the redirect can still be saved.
- **Delete redirect** on a redirected row, which asks first. The address goes back to To check, unless a rule covers it. The row also links to its redirect.
- **FIX:** a visit to a redirect saved the whole list of redirects again, so one added or deleted at that moment could be lost. Visits are now counted in a table of their own. The counts so far are brought over once.
- **FIX:** an old or new address with percent codes (`/caf%C3%A9/`) lost them in the form.
- **"Common scanner paths"** also covers config.js, runtime-config.js, asset-manifest.json, env.json and firebase-config.json. It stays off until turned on; a site that turned it on keeps what it has and is offered the new ones.
- **WP-CLI:** `wp roci redirect add` runs the same save guards as before, without the check of the new address.

---

## [8.45.0] — 2026-12-28

**FEAT: the 404 log can be cleared: every address ends in Redirect or Mark as okay.**

**In plain English (2026-12-28):** Each missing page in the log can now be redirected or marked as okay, so the list only shows what still needs a look.

**Child action:** None.

MINOR. Two small tables of its own are created on the first visit to wp-admin; the log itself does not change.

- **Four views:** To check (the default, now the whole log and not the last 7 days), Redirected, Okay and All, each with its count.
- **Mark as okay,** on a row or in bulk, with undo. It covers the address with any query string and lasts until it is undone, also after the log has dropped the address. New hits still count.
- **An okay address comes back** when a page of the site links to it, with the reason ("Linked from /about/"). A referrer alone is not believed, because bots fake them: once an hour the site reads the page and looks for the link.
- **A page that cannot be read is never taken as "no link".** A bot check, an error, a timeout or any answer that does not prove it is that page is tried again after 1, 6 and 24 hours; then the address comes back with "Couldn't check /about/".
- **Limits:** 10 pages an hour (`roci_404_log_pages_per_hour`), each page read once per address until it is edited, 500 checks waiting at most.
- **"Always okay" rules** for addresses that contain, start with or end with a text. You see what a rule covers before saving it; one that covers a published page is refused. Suggested rules for phone links, .map files, /.well-known/, common scanner paths and archives hidden on purpose are off until turned on. Administrators only.
- **A redirect takes the address out of To check;** deleting the redirect brings it back.
- **The dashboard widget** is now "Missing pages to check". It, the Insights overview and a new number on the menu count only what is left to check.
- **A referrer that is not a web address** is marked "not a real site".
- **Delete** is offered under All only: a deleted address returns on its next hit.
- **WP-CLI:** `wp roci 404-log status`, and `wp roci 404-log check /about/`, which says whether the site can read its own page.

---

## [8.44.2] — 2026-12-28

**FEAT: "Mark all as seen" where the mail problems are shown.**

**In plain English (2026-12-28):** Mail problems can now be cleared from the dashboard and the mail log, and the setup steps match Brevo's current menus.

**Child action:** None.

PATCH.

- **The notice** has "Mark all as seen" next to "Dismiss until the next failure", and says how they differ: Dismiss hides it for you only, Mark all as seen clears it for the whole site.
- **Forms → Mail log** says how many problems are not seen yet, marks those rows "Not seen yet", and has the button, which asks first. "Problems only" still lists the ones already seen: nothing is deleted.
- **The dashboard widget** has the button too.
- **After it,** the notice and the widget go, and Systems Check → Damage Report is Ready again. You stay on the screen you were on.
- **FIX:** dismissing the notice also took the Mail failures widget off the Dashboard and out of Screen Options. It now stays until the problems are marked as seen.
- **DOCS:** the steps for delivery reports follow Brevo's current menus and event names, in the README and on Theme Settings → Integrations.

---

## [8.44.1] — 2026-12-28

**FEAT: delivery reports: bounces, blocks and spam complaints in the mail log.**

**In plain English (2026-12-28):** The site now hears back from the email service when a message bounces or is blocked, and shows it in the mail log.

**Child action:** None. To receive delivery reports, add ROCI_MAIL_WEBHOOK_SECRET to wp-config and create the webhook in Brevo.

PATCH. Without that constant the endpoint does not exist. Steps: the README, "Delivery reports from Brevo".

- **New results in the mail log:** Delivered, Delayed, Bounced, Invalid address, Blocked, Spam complaint and Error, with the reason the email service gave.
- **A dead address counts as bounced** even when Brevo calls it a soft bounce, if the reason starts with a permanent (5xx) code.
- **Problems show where failures already did:** the notice, the dashboard widget, Systems Check and `wp roci mail-failures`. Their wording now covers mail that did not arrive or was marked as spam.
- **On a submission,** a bounced auto-reply reads "Bounced — the visitor's address may be wrong".
- **Sites can share one Brevo account.** An event counts only when its code or Message-ID, and its recipient, are in this site's own log. Any other is ignored and nothing of it is stored.
- **The endpoint,** `POST /wp-json/roci/v1/mail-events`, takes the secret as a Bearer token. `?key=` works too but is weaker, because web servers log addresses. Large bodies and floods are refused.
- **Stored:** the result, the reason and the time. Never the event itself, or its link to a web copy of the email.
- **Message-ID:** every email's now ends in the site's own domain instead of the server's name. One set by a plugin is kept.
- **Integrations** has a row for the webhook, with its address and the steps, and `wp roci mail-status` shows when the last report arrived.
- **FIX:** `wp help roci mail-test` lists the optional address.

---

## [8.44.0] — 2026-12-24

**FEAT: a log of every email the site sends.**

**In plain English (2026-12-24):** Every email the site sends is now listed in a mail log, so you can see what went out and what failed.

**Child action:** None.

MINOR. A new table, `roci_mail_log`, is made the next time an administrator opens wp-admin (or on the first WP-CLI command). Nothing a visitor sees changes.

- **Forms → Mail log** (under Theme Settings on a site without forms), for administrators: time, type, recipient, subject and result, with filters for type, result and date, a search by address or subject, and a link to the submission. A submission lists its own emails too.
- **One line per recipient.** When the server refuses one address and accepts the others, only that one is marked as failed. A send that stops half way stays listed as Unfinished; it is not counted as a failure.
- **Never the text of an email**, its headers, its attachments or a password.
- **Kept 90 days**, failures included (`roci_mail_log_retention_days`), and 20,000 lines at most, cleaned up daily.
- **Mail failures** now come from the log: the notice, the dashboard widget, Systems Check and `wp roci mail-failures`, which adds the result. Dismissing the notice hides the widget as well. "Clear the list" and `--clear` are now "mark all as seen", for everybody, and delete nothing. The failures recorded before are brought in once; the old list stays for one release, in case a site goes back to 8.43.0.
- **WP-CLI:** `wp roci mail-log [--type=] [--result=] [--since=] [--search=] [--format=<table|json>]`; `wp roci mail-status` adds the totals.
- **Each email carries a random code** in the `X-Mailin-custom` header, so that a later release can match delivery reports to the log. It holds nothing about the person or the site.
- **Personal data:** WordPress's export and erase tools find the lines sent to an address and those about that person's submissions. Deleting a submission deletes its lines.
- **While an SMTP plugin sends the mail,** the screen says that the log may not be complete.
- **For developers:** `roci_mail_alert_channels` adds a way to be told about a failure outside wp-admin. There is none by default.

---

## [8.43.0] — 2026-12-24

**FEAT: one list of every connected service on the Integrations tab.**

**In plain English (2026-12-24):** The Integrations tab now shows every connected service in one list, with what's set up, what's missing and where to fix it.

**Child action:** None. A child can add its own API rows to the Integrations overview with `roci_integrations_rows`.

MINOR. wp-admin only. Nothing a visitor sees changes, no field has moved and nothing stored changes.

- **The overview**, at the top of Theme Settings → Integrations: Google Analytics, Tag Manager, Facebook Pixel, custom scripts, the bot check, SMTP, the From address, the form recipient, IndexNow, Google Business Profile, Bing Places and Google Maps. Each says Set, Missing, Check or Not used, where it is set, and links to its one field.
- **Values kept in wp-config.php** are named one by one with "set" or "not set", so one key missing of two can be seen. The values are never shown.
- **IndexNow:** "Check now" asks for the key file and keeps the answer with its time. The page itself asks for nothing.
- **New warnings:** a custom script that loads a Google or Facebook tag whose ID is filled in too, and a Facebook Pixel ID that is not digits only (it is still printed).
- **Systems Check** uses the same rules. A site with forms and no SMTP now needs attention there, because the server's own mail often lands in spam. The new warnings, an unknown bot-check provider and an IndexNow key that is not valid show there too.
- **A form recipient saved in the old place** is now shown on the Mail tab, still in use while the field there is empty.

---

## [8.42.1] — 2026-12-24

**FIX: a submission restored from the trash comes back as it was.**

**In plain English (2026-12-24):** Submissions restored from the trash now come back exactly as they were.

**Child action:** None.

PATCH. The Submissions screens only.

- **The fault:** since version 5.6 WordPress restores anything from the trash as a draft. A restored submission was in the list, but missing from the unread and other counts, and it could not be sent again or marked as handled: the screen said it was in the trash.
- **Now:** it is New, Read, Held or Spam again, as before, with its notes and its Handled mark, one by one or in bulk.
- **Submissions restored earlier** are repaired by the daily cleanup. `wp roci forms repair-restored` repairs them at once (`--dry-run` only counts).

---

## [8.42.0] — 2026-12-24

**FEAT: find submissions by what is in them and by date, and download them as a spreadsheet.**

**In plain English (2026-12-24):** Submissions can now be searched, filtered by date and downloaded as a spreadsheet.

**Child action:** None.

MINOR. The Submissions screens only. Nothing changes for visitors or in any email.

- **Search:** the search box on Submissions finds a name, an email address, the text of any answer, a note, and a phone number however it is typed. The labels of a form's questions are not searched, so "hotel" does not find every submission of a form that asks for one.
- **Older submissions** join the search 200 a day. `wp roci forms index-submissions` adds them all at once (`--dry-run` only counts). Until then they are found by name, as before, and the screen says how many are left.
- **Dates:** From and To replace the list of months, and work together with the form, the views and the search. The numbers beside the views follow.
- **Download CSV:** exactly the submissions listed, on every page. One form gives one column per question; all forms together give one "Answers" column. Spam is only in the file from the Spam view. A value that starts with =, +, - or @ gets an apostrophe in front, so a spreadsheet cannot run it as a formula; phone numbers such as +506… show it. Nothing is left on the server.
- **Notes:** a single note can be deleted by its author or an administrator, after a question. The submission says who deleted one, and when.
- **"Mark all as read"** is not offered while a search or a date narrows the list, because it would mark more than is shown.

---

## [8.41.0] — 2026-12-24

**FEAT/FIX: send a submission's emails again, private notes, a Handled mark, and emails built from what the visitor really sent.**

**In plain English (2026-12-24):** You can now resend a form's email, add private notes to a submission, and mark submissions as handled.

**Child action:** None.

MINOR. The Submissions screens and the business email of a released submission. Nothing changes for visitors, and a new submission's emails are the same as before.

- **Send again, the email to you:** on a submission, or for up to 20 from the list, after a page that asks. It goes to the form's present addresses with their copies, or to one typed address instead of all of them. The subject starts with "[Resent]" and the text says when the message first arrived. Not for held, spam or trashed submissions.
- **Send again, the auto-reply:** one submission at a time, as the form words it today. It skips the 24-hour limit, and the 24 hours start again when it goes out.
- **Every attempt is listed** on the submission: when, who, to whom and the result. One that fails never turns an earlier "Sent" into "Failed". No lead event is sent.
- **Notes:** private, each with its author and time. They are part of WordPress's personal-data export and are erased with the submission.
- **Handled:** a mark beside the status, set one by one or in bulk, with a "Not handled" view. Unread, held and all the counts work as before.
- **FIX: releasing a held submission mailed today's form.** An answer to a field deleted since was left out without a word, a field added since showed as "—", and labels had today's wording. The email now has the stored answers, labels and order.
- **FIX: a switched-off form's submissions were mailed to the site's default address.** They now go to the form's own. If the form was deleted, nothing is sent, and the notice, the Mail column and the submission say why.
- **FIX: the views above the list** (All, Unread, …) dropped the Form filter, and choosing a form dropped the view. Both are kept, and the numbers are the chosen form's.

---

## [8.40.1] — 2026-12-24

**FIX: fairer SEO Health rules for share images and featured images, and a command that starts with published pages.**

**In plain English (2026-12-24):** The SEO checklist no longer asks for WebP share images or featured images on pages that don't need them.

**Child action:** None.

PATCH. The edit screen and `wp roci seo-health` only: no page changes.

- **Share image format:** JPEG and PNG pass. WebP passes too, with a note that some apps don't show WebP previews. Any other format fails. The size rule is unchanged, and the help texts now recommend JPEG or PNG.
- **A missing featured image** fails only where a listing shows it: on posts, and on custom types that have an archive or a published page at the type's own address. On pages it is a note. On a page that prints "noindex" it is not judged. An image that is set is checked as before.
- **New filter `roci_seo_featured_required( $required, $post )`**, for a custom type listed at another address.
- **`wp roci seo-health --all` and `--type`** check published content only. `--status=<status>` or `--status=any` asks for the rest. IDs are checked whatever their status.
- **The summary** has a second line that counts published content only.

---

## [8.40.0] — 2026-12-24

**FEAT/FIX: the SEO Health checklist reads what is really set, and `wp roci seo-health` prints it for saved pages.**

**In plain English (2026-12-24):** The SEO checklist on each page now reads your images and settings correctly, accepts small punctuation differences in your search phrase, and gives clearer advice.

**Child action:** None.

MINOR. The edit screen only: no page, tag or email changes. Verdicts change, mostly from a fail to a note.

### The checklist

- **Search phrase.** Capitals, accents and punctuation no longer matter: "Santa Rosa beach tours" is found in "Santa Rosa: Beach Tours". Endings may go on ("charter" in "charters"), but a word is no longer found in the middle of another.
  - Meta title: the phrase passes; every word in another order is a note; otherwise a fail.
  - Meta description: every word passes, in any order; half or more is a note; fewer is a fail.
  - Slug: unchanged.
- **Meta title length:** 50–60 passes, shorter is a note, over 60 fails. The Google tab's counter and colours follow the same rule; it still counted to 80.
- **Meta description length:** 120–160 passes, shorter is a note, over 160 fails. It was 150–160 only.
- **Fallbacks are notes.** An empty title, description or share image says what is used in its place, and the phrase is looked for in the text that will print. It is a fail only when nothing prints at all.
- **Featured image** is read from the editor's own value. It was read from the picture in the sidebar, so it failed whenever that panel was closed, and always in the classic editor. WebP goes by the file's type, not its address, and the size is checked now: 1200 px wide or more passes, less is a note.
- **The slug and the OG image follow every change**, without a reload. A new post has its slug after the first save.
- **No pasted schema** is a note: the theme prints its own.
- **Pasted schema** that names the same business with a related type is found too: a `LocalBusiness` or `Hotel` on the front page of a `LodgingBusiness` site.
- **A page that prints "noindex"** says so in the first row.
- Everything is drawn as text, so HTML typed in a field stays text.

### The Page Slug field put an old slug back

- **What happened:** the field kept the slug the page had when it was opened, and saving wrote it to the page. A slug changed in the editor's own settings, or in Quick Edit, came back to the old one on the next save.
- **Now** the field always shows the page's current slug, and the two are kept the same while you edit: the last change wins. This also works with the preview panels switched off.

### `wp roci seo-health`

- **`wp roci seo-health <id>... | --type=<post_type> | --all [--format=table|json]`** prints every verdict with what it read, from the saved page. It writes nothing. A verdict that differs from the box means the box holds something not saved yet.

### For developers

- **One set of rules:** limits and texts in `inc/metabox/seo-health-rules.php`, for the command and the box. `dist/js/seo-panel.js` repeats the logic for live typing and replaces both inline scripts.
- **New** `roci_schema_duplicate_types( $post_id )` and `roci_schema_business_family( $type )`. The filter `roci_schema_parent_nodes` is unchanged.

---

## [8.39.0] — 2026-12-24

**FEAT: a form field can be shown only when an earlier choice has a given answer.**

**In plain English (2026-12-24):** Form fields can now appear only when they're needed, for example a hotel field that shows only when someone asks for transport.

**Child action:** None. Forms can show a field only when an earlier choice has a given answer.

MINOR. Only for sites with `roci-forms`. The pages, emails and stored submissions of a form without rules are byte-identical to 8.38.4.

- **In the editor:** each field has "Show this field only when…": the field that decides, "is one of these" or "is none of these", and its answers. The field that decides is a drop-down list, radio buttons or tick boxes above it. A rule whose option or field is gone, or whose field was moved below, can't be saved until someone changes it.
- **In code:** `'show_if' => array( 'field' => 'transport', 'is' => array( 'yes' ) )`, or `'is_not'`. The values are option names; a ticked single box is `'1'`. One rule per field.
- **The server decides, not the browser.** A field that was not shown is never required, and whatever was sent for it is ignored. It is left out of the emails and the submission.
- **For visitors:** fields appear and go without the focus moving, a screen reader hears which ones, and what was typed is still there when a field comes back. Without JavaScript every field shows, with a note such as "(only if "Transport" is "Yes")".
- **A rule that can't be used** leaves its field always shown, and optional. Systems Check then says "Needs attention".
- **An email field with a rule** doesn't count as the form's required email field.
- **The preview** of a form with rules now follows them. Nothing can be sent from it, as before.
- **Import from Gravity Forms** brings over conditional logic that is one question about one earlier choice. Other logic is written out in the report and the field is always shown, as before. Logic on sections, pages and HTML blocks is now in the report too.
- **`wp roci forms import-code`** copies the rules.
- **Field ids ending in `--rule`** are reserved.

---

## [8.38.4] — 2026-12-23

**FEAT: a form in the theme's code can be moved into the dashboard, from the terminal.**

**In plain English (2026-12-23):** Forms written into the theme's code can now be moved into the dashboard so they can be edited there.

**Child action:** None. A child can move its code forms into wp-admin with `wp roci forms import-code`, then remove them from code.

PATCH. Only for sites with `roci-forms`. The pages and emails of forms in code are byte-identical to 8.38.3.

- **`wp roci forms import-code <id>|--all [--dry-run] --user=<login>`** copies a form with the same id, field ids, option names and settings. Its submissions and limits stay with it.
- **The copy is published but not in use.** The form in code is used until it is removed from the child theme; the copy takes over from the next request, with nothing to save.
- **It never overwrites.** It refuses when a form made in the dashboard has the id, the trash included, and when the copy would not be exactly the form in code. It then lists the differences.
- **`--dry-run`** prints every setting and writes nothing. Texts the code translates or works out are copied as they read now.
- **A real run needs `--user`.** Without it, the command lists the administrators' logins.
- **Systems Check** says how many forms are waiting to take over. Don't switch one to draft or put it in the trash before the form is removed from code: the page would have no form.

---

## [8.38.3] — 2026-12-23

**FEAT: any form can be duplicated, and a duplicate gets its id from a person.**

**In plain English (2026-12-23):** Any form can now be duplicated as a separate draft, and you choose the copy's own id before it goes live, so two forms can never be mixed up.

**Child action:** None.

PATCH. Only for sites with `roci-forms`. The pages and emails of forms in code are byte-identical to 8.38.2.

- **Duplicate** is on every form, those in the theme's code included. It makes a separate draft with the same fields and settings. Submissions are not copied, and the original stays as it is.
- **A duplicate's Id starts empty and is required.** It is never filled in automatically. The draft can be saved without one; publishing asks for it. "(copy)" is added to the name only.
- **Field ids are copied**, so tags and reply variants keep working. They can be changed until the duplicate is published.
- **Copy to admin is gone.** Duplicate replaces it.
- **An id that a form in the theme's code uses** is now an error in the editor. A form that already has such an id can still be saved, and says "Not in use: the theme's code has a form with this id."
- **Fixed:** deleting a form for good no longer retires an id that a form in the theme's code uses.

---

## [8.38.2] — 2026-12-23

**FEAT: one Forms menu, and forms can be copied over from Gravity Forms.**

**In plain English (2026-12-23):** Forms and their submissions now live together under one Forms menu, and forms can be copied over from Gravity Forms in one step, ready to check before they go live.

**Child action:** None.

PATCH. Only for sites with `roci-forms`. The pages and emails of forms in code are byte-identical to 8.38.1.

- **Forms menu:** All forms, Add form, Submissions and Import from Gravity Forms, for administrators. Theme Settings → Forms still shows the same list.
- **Submissions moved** from a menu of its own to Forms → Submissions. Its address and saved Screen Options stay the same.
- **The number on the menu** is now the unread submissions, on Forms and on Submissions. It was the ones held for review; those are in the Forms box on the dashboard and in the Flagged view.
- **Import from Gravity Forms** (shown when there is Gravity Forms data), or `wp roci forms import-gf <id>|--all [--dry-run] [--force] --user=<login>`. A report lists every field and email with what it became, what needs a decision and what was left out. Forms arrive as drafts. Gravity Forms is only read: its forms stay as they are, and entries are never read.
- **A form is imported once.** A second run says so and changes nothing; `--force` makes another draft.
- **From the terminal, an import needs `--user`,** because a form needs an author. A dry run works without it.
- **Copy to admin:** a form in code can be copied to an editable draft with the same id. The one in code stays in use until it is removed.
- **Systems Check** counts imported forms that are not published yet.

---

## [8.38.1] — 2026-12-23

**FIX: "Mark all as read" always asks first, on a page of its own.**

**In plain English (2026-12-23):** Marking all form submissions as read now opens a clear yes-or-no page, and a submission no longer says "Public", which it never was.

**Child action:** None.

PATCH. Only for sites with `roci-forms`.

- **"Mark all as read"** opens a page with the question, the number of submissions and the form's name. It was a notice above the list, which was easy to miss and which a plugin can hide.
- **A submission's screen** no longer shows WordPress's "Status: Published" and "Visibility: Public" lines. Submissions have no public address, and are not in search, the REST API or the sitemap.

---

## [8.38.0] — 2026-12-23

**FEAT: form choices are edited as simple lines of text, and a Forms box on the dashboard.**

**In plain English (2026-12-23):** Form choices are now edited as simple lines of text, and a new Forms box on the dashboard shows new and total submissions for each form.

**Child action:** None.

MINOR. Only for sites with `roci-forms`. The pages and emails of forms in code are byte-identical to 8.37.1.

### Options in the form editor

- **One box per option, with only the text visitors see.** Add, Remove, Move up and Move down, with the keyboard too. "Paste a list" makes a box of every line. The "value | label" format is gone; a "|" is plain text.
- **An option's internal name is made from its text and never shown.** While a form has never been published the name follows the text. From the first publish it is fixed: an option can be reworded and stays the same answer for old submissions, reply variants and tags.
- **A name is not used twice.** A different text never gets the name of an option that was removed; exactly the same text gets it back. Forms that are already published start with the options they have, and nothing is converted.
- **Reply variants follow the option** while its text changes. Two options with the same text in one field is an error.

### Submissions

- **A drop-down answer keeps the text the visitor picked,** as the other choices already did. An older one shows the form's present text for that option, or its name when the option is gone. Nothing stored is rewritten.
- **Releasing a held submission** mails the answers as they read when it was sent, also when the form has changed since.
- **Unread:** unread rows are bold, and there is an Unread view, "Mark as unread" (row and bulk) and "Mark all as read", which asks first. It follows the form filter, leaves held submissions alone and skips any that arrived after the question.

### Dashboard

- **A "Forms" widget** for administrators: each form on the site with its unread and total submissions, linked to the list, and the number held for review. Names and numbers only. Spam and trash are not counted.
- **The menu bubble, the list's views and the widget share one cached count,** made again when a submission arrives, changes status, or is trashed or deleted.

### For developers

- `roci_form_save()` does not create a form without a current user. In WP-CLI, run with `--user=<login>`.
- New: `roci_submission_counts()`, `roci_submission_answer()`, `roci_submission_known_form()`, `roci_submission_mark()`; `roci_submission_count()` takes `unread` and a form id. `roci_form_parse_options()` is gone.

---

## [8.37.1] — 2026-12-23

**FIX: the 24-hour auto-reply limit holds, and no version of a form is lost.**

**In plain English (2026-12-23):** Visitors no longer get a second automatic reply within a day after a form is edited, and you can always go back to any earlier version of a form.

**Child action:** None.

PATCH. Only for sites with `roci-forms`.

### For every form, in code too

- **One auto-reply per address, per form, every 24 hours, also after a cache purge.** The limit was a transient. With a persistent object cache a transient is lost when that cache is flushed, and some page-cache plugins flush it with every full purge. Saving a form purges, so it reset the limit; so did any other full purge. The time a reply was sent is now kept on the submission (`_roci_autoreply_at`) and read from there. Replies sent before this update are not known to the new check.

### In the form editor

- **Earlier versions:** the version you replace is always kept, and so is a form's very first one. The list shows each version's name and number of fields, and leaves out the ones that are the same as the form now.
- **"Send me a preview of the last saved reply"** is there as soon as a subject and a text are saved. It was hidden while the auto-reply was off. Without a saved reply, a note says how to get it.
- **After Remove,** the panel that gets the focus is moved into the middle of the window and always outlined.
- **Saving warns** when an auto-reply has a subject and a text but is switched off.
- The note at the options says which side of "|" visitors see.

---

## [8.37.0] — 2026-12-23

**FEAT: forms can be made and edited in the dashboard, in Theme Settings → Forms.**

**In plain English (2026-12-23):** You can now create and edit your website's forms from the dashboard, with a preview before publishing.

**Child action:** None. Forms can now be made and edited in Theme Settings → Forms; code-registered forms keep working and win on a shared id.

MINOR. Only for sites with `roci-forms`. Forms in code render and send byte-identical to 8.36.1.

### The Forms tab

- **A list of every form**, from the dashboard and from code: shortcode with a copy button, where it is made, status, number of submissions. Add form and Duplicate.
- **One screen per form:** its texts, addresses and subject; the auto-reply with variants by answer; and every field type, with options, limits, role, help text and width. Fields are sorted with Move up and Move down buttons, which work with the keyboard and are announced.
- **Drafts and preview.** A draft is not on the site. The preview shows the last saved version inside the site; nothing can be sent from it, and it is not cached or indexed. The auto-reply can be sent to yourself. On WordPress 6.4 or later, earlier versions can be used again.
- **Administrators only.** The filter `roci_forms_editor_capability` changes that. Editors place forms with the shortcode, as before.
- **Code wins on a shared id.** The dashboard copy can still be edited; it takes over when the code version is removed.

### Rules on saving

- Nothing is dropped in silence: every problem is listed at the top, linked to its control, and nothing is saved until it is fixed. Checked: reserved and duplicate ids, one field per role, options, variant answers, addresses, line breaks, limits, tags, and an auto-reply without a subject or a text.
- **Ids are fixed once a form is published**, because submissions are kept under them. An id that has submissions is never used again, even after its form is deleted.
- **Trash switches a form off** and keeps its submissions; it is never emptied by itself. Deleting for good shows the number of submissions and asks first.
- Saving, trashing or deleting a form clears the page cache.

### For every form

- **A send to a form that no longer exists** now tells the visitor that the message was not sent. Before, the page reloaded as if nothing had happened.
- **Email subjects are always on one line**, with or without tags.
- **An auto-reply that is on but has no subject or text** is noted in Mail failures, once a day per form. It used to be skipped without a word.
- **Systems Check** counts forms in code, in the dashboard and drafts, forms that use the default address, inactive copies and forms without a submission in 90 days. A form with no valid address, no required email field or an empty auto-reply needs attention. No address is shown.
- With `WP_DEBUG` on, a form in code gets a note for what the editor would refuse. Its behaviour does not change.

### For developers

- Private post type `roci_form`; the form is one meta row, `_roci_form_definition`. No REST, no public URL, not in search, the sitemap, llms.txt or IndexNow.
- New filters: `roci_forms_editor_capability`, `roci_settings_tab_saves`. New keys in `roci_form_strings`: `unavailable`, `not_sent_title`, `preview`.
- A field has a reserved `show_if` key for conditional logic; nothing reads it yet.

---

## [8.36.1] — 2026-12-22

**Systems Check is grouped by deck, with a light beside each state.**

**In plain English (2026-12-22):** Systems Check is now grouped by area, with a coloured light beside each status.

**Child action:** None.

PATCH. Admin and WP-CLI only: nothing on the front end changes.

- **Grouped by deck:** in Site Health → Info each deck is a heading, with its features under it and sub-lines indented under their feature. Every feature is under its deck, Cargo Hold and Dry Dock included. "Copy site info" leaves the headings out.
- **`wp roci systems`** prints a line per deck, then its features, instead of a table. `--format=json` keeps its shape.
- **Lights:** a green, amber or grey dot before every state word, in Site Health and in the Dashboard's Systems line. The word always stays, and the dot is hidden from screen readers. In a terminal the WP-CLI list is coloured too; into a pipe or a file it is plain.
- **Spelling:** maintenance mode's display name is "Dry Dock", like its deck, on the Maintenance tab as well.
- **Fixed:** the changelog comment at the end of `style.css` was missing its closing mark since 8.32.0. It had no effect on any site.

---

## [8.36.0] — 2026-12-22

**FEAT: Systems Check, a list of which theme features are on, half set up, or off; and display names for them.**

**In plain English (2026-12-22):** A new Systems Check shows which theme features are on, which need setting up, and which are off.

**Child action:** None. Systems Check shows each parent feature's state in Site Health → Info, the dashboard and wp roci systems; ship names are display only.

MINOR. Admin and WP-CLI only: nothing on the front end changes.

### Systems Check

- **One row per feature**, with a state in words (Ready, Needs attention, Off) and one line saying what is set up or missing. Some rows have sub-lines: mail failures, llms.txt, redirect rules, visitor stats, the 404 log, form events. A row whose sub-line needs attention needs it too.
- **Where:** its own section in Site Health → Info; one line in the Dashboard's El Rocinante block ("Systems: 14 ready · 2 need attention · 4 off") that opens it; and `wp roci systems [--format=table|json]`, whose JSON uses code keys and states.
- **Nothing secret:** keys, passwords, logins, IDs and addresses show only as present, missing or valid. No row makes a web request.
- **Said, not guessed:** the top bar, light and dark mode, text size and icons read "On; shown where the child theme places it", because the parent cannot see that.
- Maintenance mode is the other way round: on is what needs attention.

### Display names

- Each feature has a ship name, always beside its plain name: in Systems Check ("Airlock (Popups)"), on four Theme Settings tabs (SEO, Integrations, Mail, Maintenance) and in the headings of the Insights and Popups screens ("Popups · Airlock").
- **Display only.** Menu titles, widget titles, notices, WP-CLI help, Site Health test labels and everything visitors see stay plain. Slugs, tab keys, option keys, hooks and CSS classes are unchanged.
- **`roci_display_names`** changes a name; **`roci_display_names_plain`** returning `true` shows plain names everywhere. New helpers: `roci_display_names()`, `roci_display_name( $key )`, `roci_display_label( $label, $key )`, `roci_systems()`.

---

## [8.35.0] — 2026-12-22

**FEAT: booking details in the customer email, field values in subjects, several recipients, and an alert for held messages.**

**In plain English (2026-12-22):** Booking confirmation emails can now show the customer's booking details, email subjects can include the tour and date, and you get an alert if a booking is held for review.

**Child action:** None. Forms can opt in to an entries summary in the customer email, field values in subjects, several recipients, and a held-booking alert.

MINOR. Every part is set per form; a form that sets none of it sends the same emails as before. No markup or style change.

### Customer email

- **`autoreply_entries`** lists the visitor's own answers under the message, in form order, in the HTML and the plain-text version: choices, dates, numbers and phone as entered; single-line text and names without links and at most 100 characters. Empty answers get no line. Multi-line messages and web addresses are never repeated.
- **`autoreply_booked_from`** adds the title of the page the form was sent from (a hidden `page_title` field).
- Unchanged: none for a blocked or held message, one per address per form in 24 hours.

### Subjects

- **Tags `{field:id}` and `{booked_from}`** work in the notification's `subject`, and in the customer email's subject and body, under the same rules. An answer left empty reads "—". A tag typed by a visitor is not filled in.

### Recipients

- **`recipient`** takes several addresses, separated by commas or as an array; **`cc`** and **`bcc`** are new, for the notification only. An invalid address is dropped, with a comment in the page source under `WP_DEBUG`.
- The `roci_form_recipient` filter also receives the submitted values, and may return several addresses. The customer email's Reply-To is the first recipient.

### Held messages

- **`held_alert`** emails the form's recipient when a message is held: the form, the sender's name, the time, the reasons and the link to review it. At most one per form every 15 minutes; the ones held meanwhile are counted in the next. Not sent for blocked messages, nor when `roci_forms_notify_held` mails the message in full.

### Files

- New: `inc/forms/forms-held-alert.php` 1.0.0.
- `inc/forms/forms-registry.php` 1.4.0, `inc/forms/forms-handler.php` 1.10.0, `inc/forms/forms-autoreply.php` 1.3.0, `inc/forms/forms-render.php` 1.7.0, `inc/forms/forms-loader.php` 1.6.0.

---

## [8.34.1] — 2026-12-22

**FIX: the sender's name in Reply-To, and a success message that stayed behind.**

**In plain English (2026-12-22):** Fixes how the sender's name appears when you reply to a form email, and clears a leftover message after a form is sent.

**Child action:** None.

PATCH. No markup, style or database change.

- **Reply-To name.** A form notification's Reply-To showed the visitor's name with stray quotes and backslashes; the address was always right. The theme put its own quotes around the name and the mail library then quoted it again. The name now goes in plain: line breaks, double quotes, backslashes and address separators are removed, apostrophes and accents stay.
- **Leftover success.** After a form was sent by a full page load, its result stayed in the page address (`roci_sent`, `roci_v`, `roci_at`, `roci_ok`), so a reload, or a later POST to that address, showed the message again. The script now takes those out of the address once the message is shown, keeping every other parameter and the fragment, and the server ignores them on a POST. The lead event is still sent once.

### Files

- `inc/forms/forms-handler.php` 1.9.1, `inc/forms/forms-render.php` 1.6.1, `dist/js/forms.js` 1.7.1, `dist/js/form-events.js` 1.0.2.

---

## [8.34.0] — 2026-12-22

**FEAT: popups, with roci-forms working inside them.**

**In plain English (2026-12-22):** Sites can now have their own popups, edited like pages, with booking forms working inside them, on phones and without JavaScript.

**Child action:** None. Popups are available with the roci-popups flag; children moving off Popup Maker can map old popup IDs and use roci_popup_link().

MINOR. Off by default: without `add_theme_support( 'roci-popups' )` there is no post type, markup or script. Popups open on a click only; ones that open by themselves come later.

### Popups

- **A Popups screen** in wp-admin: block editor, for Editors and administrators. A popup has no public page and is not in search, the sitemap or `llms.txt`; the REST API shows popups only to people who can edit them. The list and the editor show each popup's link with a Copy button, and Preview opens it on the home page.
- **Settings:** size (small, medium, large, full screen), on phones (from the bottom edge, centred, full screen), close label, close when clicking outside, hide the title, old Popup Maker ID.
- **Popups in code:** the `roci_popups` filter. Code wins over a wp-admin popup with the same link name.
- **Opening one:** a link to `#popup-{slug}`, `data-roci-popup="{slug}"` on any element, or `roci_popup_link()` in a template, which prints nothing when the popup is missing or not published.
- **A page prints only the popups it can open.** Links are found in the content and in `jw_wysiwyg_body()` text; `roci_popup_needed()` asks for one by hand; `roci_popups_on_page` has the last word.
- **Without JavaScript** the link shows the popup as a section of the page, and a form in it sends and answers there.
- **Accessibility:** a native `<dialog>`: focus stays inside and returns to the control that opened it, Esc and a 44px button close it, the page behind is inert.
- **On phones** the popup stays above the on-screen keyboard and keeps the focused field in view.
- **Moving from Popup Maker:** give a popup its old ID. `roci_popup_from_old_id()` and old `popmake-{id}` buttons then find it, once Popup Maker is deactivated.

### Forms

- **The same form can be on a page more than once.** Each copy has its own ids (`roci-form-{id}`, then `--2`, or `--popup-{slug}` in a popup) and answers only for itself. The first copy's markup is unchanged.
- **In a popup,** errors and the success message appear inside it, also after a full page reload.
- **Turnstile** in a popup is created when the popup opens.

### Fixed

- After a form was sent by a full page load with errors, Chrome dropped keyboard focus from the error summary. It now stays there.

### Files

- New: `inc/popups/popups.php` 1.0.0, `inc/popups/popups-cpt.php` 1.0.0, `template-parts/popup.php` 1.0.0, `dist/js/popups.js` 1.0.0
- `functions.php` 1.39.0, `inc/helpers.php` 1.30.1, `inc/forms/forms-render.php` 1.6.0, `inc/forms/forms-handler.php` 1.9.0, `inc/forms/forms-rest.php` 1.5.1, `template-parts/form.php` 1.4.0, `dist/js/forms.js` 1.7.0, `dist/css/style.css` (`components/_popups.scss` 1.0.0)

---

## [8.33.0] — 2026-12-22

**FEAT: roci-forms gets six new field types, separate first and last names, and columns.**

**In plain English (2026-12-22):** Forms can now ask for phone numbers, dates, numbers, choices and first/last names, and lay fields out in columns.

**Child action:** None. New field types (phone, date, number, radio, checkbox, hidden, first/last name) and a width setting are available to forms.

MINOR. roci-forms only. A form that uses only the older types (text, email, url, select, textarea) and no `width` prints exactly the same HTML, email and stored row as before.

### New field types

- **`tel`**: international phone number. Digits, spaces and `+ ( ) - .`, 7 to 15 digits, kept as typed.
- **`date`**: the browser's own date picker. `min` and `max` take a date (`YYYY-MM-DD`) or `'today'`, which is today in the site's timezone. Shown in the site's date format in the email and the admin.
- **`number`**: `min`, `max` and `step`. Whole numbers unless `step` says otherwise (`'any'` for any decimal).
- **`radio`**: `options`, one choice.
- **`checkbox`**: with `options`, any number of choices (required = at least one). Without, a single box such as a consent, with its label beside it.
- **`hidden`**: `source` is `'page_title'` or `'page_url'`, the page the form was sent from. The server works it out; it is not in the page's markup, and a posted value is ignored.

### Names and columns

- **Roles `first_name` and `last_name`** on two text fields: joined for the subject, the submission's title and Reply-To. The auto-reply's `{name}` is the first name.
- **`width`**: `full` (the default), `half` or `third`. One column on small screens. The grid, `.roci-form__fields`, prints only when a field uses it.

### Also

- **The same checks and messages** on the background submit and the page POST. Every new message goes through `roci_form_strings`.
- **Accessibility:** a group is a `<fieldset>` with a `<legend>`; its help and error belong to the group, and its line in the error summary moves focus to its first control.
- **Readable values** (option labels, Yes / No, dates) in the notification, the submission screen and the personal-data export. Code on `roci_form_submitted` still gets one string per field: the option value, a checkbox group's values joined by commas, a date as `YYYY-MM-DD`.
- **Auto-reply variants** can match a radio value or a ticked checkbox option.
- **A `WP_DEBUG` comment** when a form has no required field with `'role' => 'email'`, since its notification may then have no Reply-To.
- New classes for a child to style: `__fields`, `__field--half`, `__field--third`, `__options`, `__option`, `__choice`, `__option-label`.

### Files

- `inc/forms/`: `forms-registry.php` 1.3.0, `forms-render.php` 1.5.0, `forms-handler.php` 1.8.0, `forms-verdict.php` 1.1.2, `forms-autoreply.php` 1.2.0, `forms-cpt.php` 1.6.0, `forms-review.php` 1.1.0, `forms-privacy.php` 1.3.2
- `template-parts/form.php` 1.3.0, `dist/js/forms.js` 1.6.0, `dist/css/style.css` (`components/_forms.scss` 1.2.0)

---

## [8.32.1] — 2026-12-22

**FIX: a blocked, held or flagged form submission no longer sends the `generate_lead` event.**

**In plain English (2026-12-22):** Blocked spam no longer counts as a lead in analytics.

**Child action:** None.

PATCH. roci-forms only; Gravity Forms is unchanged. Without `roci-form-events` nothing visible changes.

### Why

A blocked submission is answered like a success on purpose, so a bot learns nothing. The browser therefore counted one blocked by a site's own `roci_forms_verdict` rule, and a held or flagged one, as a lead. Only a filled honeypot was left out.

### What changed

- **The server decides.** `roci_process_form_submission()` returns `lead`: true only for a submission that passed and was stored. The REST reply carries it as `lead`; the page POST's success address carries it as `roci_ok`.
- **`roci_ok` is a one-time token,** not a fixed value: `form-events.js` makes one per submit (`roci_lead_token`), the server returns it only for a lead, and the next page uses it up. A reloaded, shared or hand-typed success address sends nothing.
- **The event needs it.** `forms.js` passes `lead` on in `roci:form-sent` (it replaces `trapped`), and `form-events.js` sends `generate_lead` only when it is true.
- **The visitor sees no difference:** the same status and the same message. On a form with auto-reply variants, a blocked submission now also gets its variant's message; it always got the default one, which gave the block away.
- A rate-limited submission or a failed security check still shows its error, and never sent the event.

### Files

- `inc/forms/forms-handler.php` 1.7.0, `inc/forms/forms-rest.php` 1.5.0, `inc/forms/forms-render.php` 1.4.2
- `dist/js/forms.js` 1.5.1, `dist/js/form-events.js` 1.0.1, `inc/form-events.php` 1.0.1

---

## [8.32.0] — 2026-12-22

**FEAT: a mail failure log with an alert in wp-admin, and conversion events for sent forms.**

**In plain English (2026-12-22):** If the site can't send an email, wp-admin now says so and keeps a list of what failed. Sites that turn it on can also count each sent form as a lead in Google Analytics or Tag Manager.

**Child action:** To send form conversions to GA4 or GTM, declare `roci-form-events` (roci-forms and Gravity Forms). A site leaving Post SMTP or another SMTP plugin: follow README → "Switching from an SMTP plugin".

MINOR. One always-loaded file, one opt-in module. Nothing changes on the front end without the new flag.

### Mail failures: `inc/mail/mail-failures.php` 1.0.0

- **Every `wp_mail_failed` is logged**, whoever sent it: the forms module, a form plugin, a password reset. Kept: time, recipient, subject and the error (the SMTP password removed, the login masked). Never the message body.
- **One option, `roci_mail_failures`** (not autoloaded): the newest 100, for 30 days. No table, no cron event.
- **The alert is in wp-admin, not an email:** a notice on every admin screen for administrators, with the last failure and whether mail has gone out since. Dismissing it is per user and lasts until the next failure.
- **The list:** Theme Settings → Mail → Mail failures, with "Clear the list". A "Mail failures" dashboard widget appears only while there are any, and Insights → Overview has a Mail panel.
- **WP-CLI:** `wp roci mail-status` adds a summary line; `wp roci mail-failures [--format=<table|json|csv>] [--clear]`.
- **Personal data:** entries are found by recipient address in WordPress's export and erase tools.
- **Not seen:** a message the provider accepted and later bounced.

### Form events: `inc/form-events.php` 1.0.0, `dist/js/form-events.js` 1.0.0 (flag `roci-form-events`)

- **One `generate_lead` event per sent form**, with `form_id`, `form_name`, `form_system` (`roci` or `gravity`) and `page_path` (no query string). No field values.
- **To one place only:** `gtag()` when the parent prints the GA4 tag, otherwise `dataLayer` when it prints GTM. With neither, no script loads.
- **roci-forms:** counted on the browser's own success, background submit or page POST; a reload or a shared success link is not counted, nor a filled honeypot. Held and flagged messages count.
- **Gravity Forms:** a hidden marker in the confirmation, added by the server for real entries only (not spam), so page, AJAX and popup forms work the same way. A same-site redirect confirmation carries `?roci_lead=`, which the script removes from the address. An off-site one can't be counted.
- **No consent handling:** the event is sent wherever the Google tag loads.
- **To finish in Google:** with GTM, add a Custom Event trigger on `generate_lead` and a GA4 event tag. In GA4, mark `generate_lead` as a key event.

### Files

- `dist/js/forms.js` 1.5.0: fires `roci:form-sent` on `document` after a background success (detail: `form`, `trapped`)
- `functions.php` 1.38.0, `inc/mail/mail.php` 1.1.0, `inc/insights/insights.php` 1.3.0
- `README.md`: "Switching from an SMTP plugin", "Mail failures", "Form conversion events"

---

## [8.31.0] — 2026-12-21

**FEAT: one address per post when a child moves its posts under a section address.**

**In plain English (2026-12-21):** Posts moved under a section address no longer show up at their old address too; visitors and search engines are sent to the right one.

**Child action:** None. A child that added its own redirect for posts moved under a base can remove it.

MINOR. A new always-loaded file and a filter. It does nothing on a site that doesn't filter post links.

### Why

A child theme that filters `post_link` (or `post_type_link`) to move its posts under a base, such as `/guide/{slug}/`, and adds a rewrite rule for that address still leaves WordPress's own `/%postname%/` rule matching the bare `/{slug}/`. Core's `redirect_canonical()` fixes `?p=` and `?name=` requests, hosts and trailing slashes, but never compares a pretty request path with the permalink, so each post answered 200 at both addresses.

### `inc/canonical-redirect.php` 1.0.0

- **`roci_canonical_permalink_redirect()`** on `template_redirect` **priority 9**: after maintenance mode (0) and the Insights redirects (1), before core's `redirect_canonical()` and the 404 logger (both 10). A request for a post at any path but its permalink's gets **one 301** to `get_permalink()`. A bare slug without its trailing slash takes one hop, not core's slash fix and then this one.
- **Only when a link filter is in use:** `post_link` for posts, `post_type_link` for custom post types, under pretty permalinks. Pages and attachments are never redirected.
- **Kept from the request:** `/N/` and `/page/N/` (a paged post), `comment-page-N/`, and the query string minus `p`, `name` and `post_type` (which only selected the post). `/slug/2/` goes to `/guide/slug/2/`.
- **Compared:** paths percent-decoded, case-insensitive, trailing slash ignored. A request already at the permalink without its slash is left to core.
- **Skipped:** previews, feeds, embeds, the Customizer, REST, AJAX, the admin, anything but GET and HEAD, a post behind a password form, and drafts and private posts.
- **`roci_canonical_permalink_target()`** returns the target URL, or `''` when the request is left alone.
- **Filter `roci_canonical_permalink_redirect( true, $post, $target )`:** return `false` to switch it off, for every post or for one post or target.
- **`functions.php` 1.37.0** requires the file.

### For a child

- A child that moved its posts under a base and added its own 301 for the old address can remove it after updating. Both can run together meanwhile: the parent's redirect runs first, and the child's only sees requests the parent left alone.
- The redirect keeps paged and comment-page parts, so the child's rewrite rule should also accept `/base/slug/N/` and `/base/slug/comment-page-N/` if its posts use either.

---

## [8.30.0] — 2026-12-21

**FEAT/FIX: the type scale meets the type floor, a standard "Get directions" link, filled brand icons, a fairer redirect check, the page-bundle stylesheet handle, and a note for the theme's credit wording.**

**In plain English (2026-12-21):** Fixes small text sizes in the theme's type scale, adds a standard 'Get directions' button and filled brand icons, and makes redirect checks less strict where WordPress allows it.

**Child action:** Check the type floor after updating; tokens --fs-1…--fs-4 are larger. A child with its own Get directions markup can switch to roci_directions_link().

MINOR. New helpers, a template part, a filter pair and a theme-support flag; four type tokens render larger on narrow screens (and `--fs-1` on wide ones); the redirect save guard refuses less.

### Type tokens: the type floor

- **`Build/scss/abstracts/_variables.scss` 2.2.0.** `type-clamp( $v, $floor )` takes an optional floor in rem: the minimum becomes the larger of `0.8 × V` and the floor, and the maximum is raised to the floor if it was below it. The middle (fluid) term never changes. Without the argument the output is unchanged.
- **`Build/scss/base/_tokens.scss` 1.6.0.** The four text-tier tokens below the floor now carry it:

  | Token | Role | Before (min → max) | Now |
  |---|---|---|---|
  | `--fs-1` | label | 8 → 12px | 13px at every width |
  | `--fs-2` | label | 9.6 → 14.4px | 13 → 14.4px |
  | `--fs-3` | label | 12 → 18px | 13 → 18px |
  | `--fs-4` | reading | 13.6 → 20.4px | 16 → 20.4px |

  Above the width where each ramp passes its floor (about 720px for `--fs-3`, 880px for `--fs-4`, 1190px for `--fs-2`) those three render exactly as before; below it they hold at the floor. `--fs-1` is 1px larger on wide screens too. `--fs-5`, `--fs-6`, `--fs-7` and the display tier (`--fs-h1`…`--fs-h6`) are unchanged; none goes below 12px.
- **Compiled `dist/css/style.css`:** the four declarations change, plus the directions rules below; nothing else.
- **For a child:** a local `max( floor, var(--fs-n) )` wrapper keeps working and now has no effect where its floor is at or below the new minimum. Check your own type floor after updating: text set in `--fs-1`…`--fs-4` is larger on narrow screens.

### Directions: `roci_directions_link( $args = array() )`

- **New helper** (`inc/helpers.php` 1.30.0) and **template part** `template-parts/directions-link.php` 1.0.0 (a child may override the part). Built on `roci_directions_url()`; returns the HTML, or `''` when there is no directions URL, so a site with no Business location prints nothing.
- **Args:** `label` (default "Get directions"), `style` (`button`, the default, or `link`), `icon` (default on: a line "directions" icon), `class`, and `url_args` (passed to `roci_directions_url()`). **Filter `roci_directions_link_args( $args )`.**
- **Opens in a new tab** with the theme's screen-reader new-tab note (`jw_link_atts()`, `jw_new_tab_note()`).
- **Markup:** `a.roci-directions.roci-directions--{style}` › `svg.roci-icon.roci-directions__icon` + `span.roci-directions__text`.
- **Styles** (`Build/scss/components/_directions.scss` 1.0.0, `main.scss` 1.7.0): all under `:where()`, so any child rule wins. The button reads `--color-action`, `--color-action-hover`, `--color-text-invert` and `--radius-4`, at least 44px tall, with a forced-colors border; the link variant is an inline text link with its icon.

### Icons: filled brand glyphs

- **`inc/icons.php` 1.1.0.** `roci_icon( $name, $args )`: the second argument is still a class string, or now `array( 'class' => …, 'style' => 'line' | 'filled' )`. Line stays the default, and every line icon's markup is byte-identical to 8.29.0.
- **Filled:** whatsapp, facebook, instagram, tiktok, youtube, twitter (alias x) and tripadvisor, filled in `currentColor` with no stroke, class `roci-icon--filled`. The paths are Simple Icons' (CC0 1.0); the marks remain their owners' trademarks. A name with no filled glyph (linkedin, and every non-brand icon) falls back to its line glyph.
- **New filter `roci_icons_filled( $icons )`**, the filled counterpart of `roci_icons`, which can still replace or add line glyphs.
- **New line icon** `directions` (used by the directions link).
- `Build/scss/components/_icons.scss` 1.0.1: comment only.

### Redirects: a fairer content check

- **`inc/404-log/redirects.php` 1.1.0.** The save guard used to refuse any old address WordPress resolved to a published post or page. It now refuses only when the address **is that post's own permalink** (compared case-insensitively, percent-decoded, trailing slash ignored). The refusal names the post: *That address is the published page or post "{title}". A redirect would hide it. Unpublish it or change its address first.*
- **An address WordPress only resolves to a post whose permalink is elsewhere** (a bare slug when posts live under a parent path, a `?p=` link) is allowed, with the note *WordPress resolves this to {permalink}.*:
  - in the success notice on Insights → Redirects (`redirects-admin.php` 1.1.0);
  - as a `Note:` line after `wp roci redirect add` (`redirects-cli.php` 1.1.0);
  - beside the rule in the list (`class-roci-redirects-table.php` 1.1.0).
- **New helpers:** `roci_redirect_source_resolution( $source )` (the resolved post, its permalink and whether the source is its own address) and `roci_redirect_source_note( $source )`. `roci_redirect_source_is_content()` keeps its name and now means "the post's own address".

### Page bundles: the stylesheet handle

- **`inc/pages/page-assets.php` 1.1.0.** `roci_page_asset_dependency` now defaults to the handle the child's stylesheet is **actually registered under**, found by its source (`dist/css/style.css`, else the root `style.css`; an enqueued one first), through the new `roci_page_asset_child_handle()`. Before, the default was `get_stylesheet() . '-style'`, which missed a child that names its handle and a theme folder whose name differs from that handle (a folder name with a space included).
- **No match:** the old name is used if it is registered; otherwise, under `WP_DEBUG`, a notice names the expected handle, and the page bundle still loads, without a dependency, instead of being dropped by WordPress without a word. The same applies when the filter returns a handle that is not registered.

### Footer credit: the theme's wording, shown in the settings

- **Behaviour is unchanged:** a child's `lead` / `name` still replace the preset wording; None, and followed / nofollow, still come from the setting; with no arguments the output is byte-identical.
- **New `roci_footer_credit_words( $credit, $args )`** (`inc/helpers.php` 1.30.0) resolves the words, the later winning: the preset → **`add_theme_support( 'roci-footer-credit', array( 'lead' => …, 'name' => … ) )`** (new, optional) → call-site `$args` → the `roci_footer_credit_text` filter.
- **Theme Settings → Footer → Credit** (`tab-footer.php` 1.3.0) shows *Wording set by the theme: '{lead} {name}'* when the declaration or the filter changes the words. The settings screen cannot see a template's call-site arguments, so a child that passes its own words should also declare them to get the note.

### Checks

- `php -l` clean on all nine changed and new PHP files; the build passes, and the compiled CSS differs from 8.29.0 only in the four tokens and the directions rules.
- Harness, 31 checks: tokens (none under 12px, labels ≥ 13px, reading ≥ 16px); the handle resolved for a folder name with a space, the notice and the dependency-free bundle when there is none, the `{stylesheet}-style` case unchanged; filled and line icons, string and array classes, the fallback and the filter; own permalink refused and naming the post, a different resolved permalink allowed with the note; the credit note with and without a declaration, the declared and call-site wording, None; directions button and link variants, the filter, and empty output with no URL. 31 pass; against 8.29.0, 20 fail. Every line icon and the footer credit (with and without arguments) render byte-identical to 8.29.0.

---

## [8.29.0] — 2026-12-21

**FEAT/FIX: fairer SEO Health title and slug checks, a built-in "Get directions" link, and lodging-only schema properties only on lodging businesses.**

**In plain English (2026-12-21):** The editor's SEO checks now use the right title length and a fairer slug check, sites get a built-in 'Get directions' link, and room and amenity details only appear in search data for lodging businesses.

**Child action:** None. A child with its own directions helper can switch to roci_directions_url().

MINOR. One new helper, one new filter pair and two new Business fields; the SEO Health panel's verdicts change (editor only); a non-lodging site with leftover lodging data stops publishing it.

### SEO Health: Meta Title length

- **`inc/metabox/metabox-seo-health.php` 1.4.0.** The check aims for **50–60 characters** (Google shows about 580px of a title, roughly 60 characters). Above 60 fails ("too long, trim to 60"); below 30 is a note ("short, aim for 50–60"), not a fail; 30–49 passes. It was 70–80, which passed titles Google cuts and failed ones it shows whole.
- **No pixel-width check existed** in the panel, so there was none to keep; the character count is the check.

### SEO Health: Query in Slug

- **Skipped on the static front page** (`show_on_front` = page and the edited post is `page_on_front`): its URL is the home URL, so its slug is never seen.
- **Matches words, not the whole phrase.** Both sides are lowercased and accent-folded, and split on anything that isn't a letter or digit, so hyphens and spaces count the same and numbers are words. Common words are dropped from the query: a, an, the, and, or, of, in, on, at, to, for, with, by, from, de, del, la, las, el, los, y, en, con, para, al.
- **Passes when at least half of the query's remaining words, rounded up, are in the slug.** "2 hour ATV tour in the hills" against `2-hour-atv-tour` passes, 4 of 5. The note says how many matched, which words, and which are missing.
- Before, the whole query had to appear in the slug as one phrase, so almost every real query failed.

### Directions: `roci_directions_url( $args = array() )`

- **New helper** (`inc/helpers.php` 1.29.0): a Google Maps directions link, `https://www.google.com/maps/dir/?api=1&destination=…`. The destination is the first that the Business settings can fill:
  1. the business name + street and / or city;
  2. the Plus Code, plus the city when set (a short code needs it to resolve);
  3. the coordinates.
- **Why the name leads:** by coordinates alone Google routes to whichever listing is nearest the pin, which can be a neighbouring business; the name with an address resolves to the business's own listing.
- **`&destination_place_id=`** is added when a place ID is stored; it pins the exact listing.
- `''` when none of the three can be built. Any key in `$args` (name, street, locality, plus_code, latitude, longitude, place_id) replaces its setting. **Filter `roci_directions_url( $url, $parts )`.** Escape with `esc_url()` on output.
- **`roci_maps_link_url()` is unchanged** (the pasted "Open in Google Maps" link).
- **Two new Business fields** (`tabs/tab-business.php` 1.12.0, `settings-sanitize.php` 1.18.0, same commit): **Plus Code** (`plus_code`, text) and **Google place ID** (`place_id`, letters, digits, `-` and `_` only). Read only by `roci_directions_url()`; neither is published as structured data.

### Schema: lodging-only properties

- **New `roci_business_type_is_lodging( $slug = null )`** (`inc/schema/business-types.php` 1.1.0): true when the type's schema `@type` is `LodgingBusiness` or a subtype (BedAndBreakfast, Campground, Hostel, Hotel, Motel, Resort, VacationRental; filter `roci_lodging_schema_types`). Of the built-in types only Lodging / Rental is.
- **`header.php` 2.13.0** prints `numberOfRooms`, `petsAllowed` and `amenityFeature` only on a lodging type. The type still has to declare the field, as before; what's new is that a non-lodging type declaring it (a child vertical, or a type switched after the fields were filled) never prints it. Stored values are kept.
- **Built-in types:** no change in output; General, Tourism and Restaurant never declared these fields.

### Checks

- `php -l` clean on all six changed files.
- Harness (17 checks from the brief: title 61 fails, 29 notes, 55 passes; the example slug passes and names its words, an unrelated slug fails, no slug check on the front page; directions by name + street, name + city, the Plus Code fallback with and without a city, the coordinates fallback, the place ID, empty when nothing is usable, `$args` overriding; a lodging type prints `numberOfRooms`, a general type with it set doesn't): 17 pass; against 8.28.1, 12 fail. Three extra checks (a 75-character title fails, accents fold, a child tourism type declaring `numberOfRooms` prints none): pass; against 8.28.1, all 3 fail.

---

## [8.28.1] — 2026-12-19

**FIX: a Child action that starts with "None." no longer counts as an action.**

**In plain English (2026-12-19):** The catch-up check no longer counts releases that need no site changes as needing action.

**Child action:** None.

PATCH. One new helper; no markup, setting or child-facing output changes. Some sites' "N with a child action" count goes down.

### One test for "no action"

- **New `roci_catch_up_is_none( $action )`** (`inc/catch-up.php` 1.1.0): with backticks removed and the text trimmed, an action that starts with `none` (any case) followed by the end of the text, `.` or `:` is no action: `None.`, `None`, `none:`, `None. Optional: …`. Anything else is an action: `Nonetheless, …`, `none (opt-in)`, or an entry with no Child action line.
- **Used everywhere the decision is made.** `roci_catch_up_parse()` calls it, so `wp roci catch-up` (its summary line and table, and `--all`), the Site Health test and Info section and the Dashboard status count agree. `inc/version-status.php` 1.0.1 calls it for the Dashboard's "View changes" entries, which are dimmed when there's no action. The two places used to carry their own copies of the old test.
- **Before:** only a bare `none` or `none.` was no action, so a `None. <note>` line counted as pending. In this CHANGELOG that was 8.25.0, 8.26.0 and 8.28.0; they now count as no action.
- **The text is kept as written.** A `None. …` note still shows in the table, Site Health and the Dashboard.

### Checks

- `php -l` clean on both files.
- Harness (17 checks: `None.`, `None`, `none:` and `None. More text` are no action, `Nonetheless, do X` and `Update the selector` are actions, each through both the catch-up parser and the Dashboard entries; the note's text kept in both; the status counts and the summary line, "6 releases behind, 2 with a child action"; the shared helper exists): 17 pass; against 8.28.0, 7 fail.

---

## [8.28.0] — 2026-12-19

**FEAT: UTM tags on the footer credit link.**

**In plain English (2026-12-19):** The 'Website by' link in each site's footer now carries tracking tags, so visits from client sites show up in analytics.

**Child action:** None. A child with a hand-typed credit link can switch to roci_footer_credit() to get the tagged link.

MINOR. One new filter and one internal helper; the line's text, target and `rel` are unchanged. The link's URL changes on every site with the credit on.

### Footer credit: tagged link

- **`roci_footer_credit()`** (`inc/helpers.php` 1.28.0) now links with three query parameters:
  - `utm_source`: the site's host from `home_url()`, lowercased, without a leading `www.`;
  - `utm_medium`: `referral`;
  - `utm_campaign`: `footer-credit`.
- **New filter `roci_footer_credit_utm( $params, $credit )`** has the last word: change, add or drop keys, or return an empty array for the bare URL (the 8.27.0 output). Keys keep letters, digits, `_` and `-`; a non-scalar or empty value drops its key; anything but an array falls back to the defaults.
- **How the URL is built** (the internal `roci_footer_credit_tagged_url()`): values are `rawurlencode()`d and added with `add_query_arg()`, which keeps a query already on the URL and replaces a repeated key; `esc_url()` at output.
- **Not on the credited site itself.** There the credit is an internal link (no new tab, no `rel`), and a UTM tag on an internal link starts a new analytics session, so the default there is no tags. The filter can still add them.
- **Unchanged:** Theme Settings → Footer → Credit decides whether the line prints (None prints nothing) and whether the link is followed; the words (8.27.0 argument and filter), the target, the `rel` and the new-tab note.
- **`inc/theme-settings/tabs/tab-footer.php` 1.2.3:** the Credit note says the link carries UTM tags. Text only.

### Checks

- `php -l` clean on both files.
- Harness (12 checks: the three default parameters and the host, `www.` stripped, the filter changing and adding parameters, an empty array giving the bare URL, a hostile value staying encoded, the exact markup with `&#038;`, None, the 8.27.0 wording, an existing query kept, no tags on a same-host link): 12 pass; against 8.27.0, 9 fail.

---

## [8.27.0] — 2026-12-19

**FEAT/FIX: no `role="list"` in the top bar, the footer credit takes a child's own wording, and the SEO Health panel warns when pasted schema repeats a node the theme already prints.**

**In plain English (2026-12-19):** Fixes a small accessibility markup issue in the top bar, lets each site keep its own footer credit wording, and warns in the editor when pasted schema duplicates what the theme already adds.

**Child action:** If the child styled the top-bar social list through [role=list], change the selector. A child with a hand-typed footer credit can now pass its own wording to roci_footer_credit().

MINOR. One new argument and three new filters; nothing a child calls today changes its output.

### Top bar: no `role="list"`

- **The socials `<ul>` drops `role="list"`** (`inc/topbar.php` 1.1.1). The 8.4.2 rule applies here too: the parent's zero-width list marker keeps Safari's list semantics, and the W3C validator flags the role as redundant. The list keeps its name, "Social media". A child rule that selected `.roci-topbar__social[role="list"]` stops matching: select `.roci-topbar__social`.
- **Its markers are hidden with `"\200B"`, not `none`** (Build `components/_topbar.scss` 1.1.1). Nothing changes on screen: the global `ul` rule already won over the zero-specificity `:where()` rule. The compiled `style.css` changes in that one declaration.

### Footer credit: a child's own wording

- **`roci_footer_credit( $args )`** (`inc/helpers.php` 1.27.0) takes `'lead'` (the text before the link; `''` for none) and `'name'` (the linked text; empty keeps "Jota Works"):

  ```php
  echo roci_footer_credit( array( 'lead' => 'Website by', 'name' => 'Jota Works Web Development' ) );
  ```

- **New filter `roci_footer_credit_text( $words, $credit )`** has the last word on the same two keys (`$credit` is the stored `built` / `powered`).
- **What stays the parent's:** Theme Settings → Footer → Credit still decides whether the line prints (None prints nothing, whatever the wording) and whether the link is followed. The link, its target and its `rel` are unchanged. There is no settings field for the words.
- Both values are plain text, escaped on output. With no argument and no filter the output is byte-identical to 8.26.0.

### Duplicate-schema warning

- **The SEO Health panel warns when the page's Schema JSON-LD field repeats a node the theme already prints for that post** (`inc/metabox/metabox-seo-health.php` 1.3.0), one line per node, naming it and saying to remove it from the field:
  - **FAQPage** when the post has complete FAQ Items (`jw_faq_schema()` prints one where the FAQ renders);
  - **WebSite**, on every page;
  - **the business node's types** (the Business tab's type and its `Organization` / `LocalBusiness` pair) on the front page, when Business → Name is set.
- **Warn, never block.** The save is unchanged and the paste still prints. Invalid JSON keeps its own "not valid" line, and the duplicate check is skipped. Nothing is checked while an SEO plugin owns the structured data.
- **New in `inc/schema/schema-tokens.php` 1.2.0:** `roci_schema_json_node_types( $json )` (the top-level node, each node of a top-level array, and each `@graph` node; nested values such as a `publisher` are not nodes), `roci_schema_parent_nodes( $post_id )` with the filter `roci_schema_parent_nodes( $nodes, $post_id )` (a child that prints its own node adds it), and `roci_schema_duplicate_warnings( $json, $post_id )`. The panel's JS mirrors the node walk.
- BlogPosting is not checked: the article node already steps aside for a pasted Article-family type.
- The panel now escapes the JSON parser's error text before showing it.

---

## [8.26.0] — 2026-12-15

**FEAT: llms.txt can set the order of its pages and move less important links into an "## Optional" section at the end.**

**In plain English (2026-12-15):** Sites can now set the order of pages in llms.txt and move less important links into an Optional section at the end.

**Child action:** None. Optional: use roci_llms_section to move items into an '## Optional' section and roci_llms_page_order to set the page order.

MINOR. Only `/llms.txt` changes, and only when a child hooks one of the two new filters. With neither hooked, the file is byte-identical to 8.25.0.

- **New filter `roci_llms_section( $section, $post_id, $post_type )`** (`inc/llms-txt.php` 1.2.0). `$section` starts as the item's own post type. Return `'optional'` to move that item out of its section and into `## Optional`; any other value keeps it where it is. Nothing goes to Optional by default.
  - **Optional prints last**, after Pages, Posts and the custom post type sections, and only when it has items. The llmstxt.org format names this section for links a reader can skip.
  - **The same rules apply first:** published only, no password, no `noindex`, then `roci_llms_include_post`. An item left out there never reaches Optional.
  - **Order inside Optional:** the sections' order (Pages, Posts, then each custom type), and inside each, that type's own order. Same line format.
  - **The link cap fills Optional last.** `roci_llms_max_links` still counts every line; the regular sections fill first, then Optional takes what is left. A tight cap drops Optional links before any other.
- **New filter `roci_llms_page_order( array() )`.** A list of page IDs or page paths (`"services/web-design"`, the full path of a child page, as `get_page_by_path()` takes it). The listed pages come first, in that order; every other page follows in the default order (the front page, then menu order, then title). An entry that names no published, password-free page is ignored, a page listed twice appears once, and the front page may be listed. An empty list changes nothing.

---

## [8.25.0] — 2026-12-15

**FEAT: llms.txt lists entries from public custom post types, each in its own section after Pages and Posts.**

**In plain English (2026-12-15):** The site's llms.txt now lists entries from custom content types such as case studies, not just pages and posts.

**Child action:** None. Public custom post types now appear in llms.txt automatically; use the roci_llms_post_types filter to change which ones.

MINOR. Only `/llms.txt` changes, and only on a site that serves it (Theme Settings → SEO → "Serve /llms.txt").

- **Public custom post types get their own sections** (`inc/llms-txt.php` 1.1.0). Until now the automatic file listed Pages and Posts only, so a custom post type's entries were missing and only its landing page showed. A type qualifies when it is public, publicly queryable and viewable (`is_post_type_viewable()`), and is not built in. Each one gets a `## {plural label}` section, from the type's own `labels->name`, after Pages and Posts, in the order the types were registered.
- **The same rules as Pages and Posts.** Inside a section: published only, no password-protected entries, nothing whose robots value is `noindex`, the same `- [Title](URL): meta description` line, newest first. A type with nothing to list gets no section. All sections share the existing 40-link cap (`roci_llms_max_links`), filled in section order, so custom types come last.
- **Never listed:** media (`attachment`), form submissions (`roci_submission`), and any type that isn't viewable. These stay out even if `roci_llms_post_types` returns them, and a type the filter returns twice gets one section.
- **`roci_llms_post_types` now receives the full default list** (`page`, `post`, then each qualifying custom type), so a child can add a type or remove one. A child that already added a type keeps it; it now gets one section, not two.
- **New filter `roci_llms_include_post( true, $post_id, $type )`.** Return false to leave out one published, indexable entry, for a child whose own rules hide some entries from visitors.
- **Caching: nothing to purge.** The file is built on every request and sent with no-cache headers, so a newly published entry shows on the next request. Saving Theme Settings → SEO still purges the page cache, as before.
- **A physical `llms.txt` still wins.** The web server answers it before WordPress loads, so a site with its own file sees no change. "Custom llms.txt" in the SEO tab still replaces the whole automatic file.
- **The SEO tab's note** names public content types (`inc/theme-settings/tabs/tab-seo.php` 1.4.2).

---

## [8.24.2] — 2026-12-15

**FIX: without JavaScript, forms show the site's own error summary again instead of the browser's pop-up; web address fields accept an address typed without https://; no redundant aria-required.**

**In plain English (2026-12-15):** Forms without JavaScript now show the same error list as everyone else instead of the browser's pop-up, and the Website field accepts addresses typed without https://.

**Child action:** If the child overrides template-parts/form.php: put novalidate back on the <form>, drop aria-required where required is set, and render url fields as type=text inputmode=url.

PATCH. Front end, forms only.

- **`novalidate` is back on the `<form>`** (`template-parts/form.php` 1.2.2). 8.24.1 took it out of the markup so a visitor without JavaScript got the browser's own check. That was the wrong fallback: the server's error summary uses the same words as everyone else's, takes focus and works with screen readers. Without JavaScript the form now posts and the page comes back with that summary. `forms.js` (1.4.2) still sets `form.noValidate`, which is now redundant but harmless.
- **No `aria-required` beside `required`.** Every required control keeps the HTML `required` attribute, which already tells assistive technology the field is required. The extra `aria-required="true"` was redundant and is gone (W3C validator warning). The parent's forms have no group (fieldset or radio group) that would need `aria-required`. `forms.js` still honours `aria-required` if a child's own markup uses it on a group.
- **Web address fields are `type="text" inputmode="url" autocomplete="url" spellcheck="false"`** (no longer `type="url"`). `type="url"` made the browser refuse "example.com" without a scheme, although the server accepts it: it adds `https://` before checking, and requires a host with a dot. Phones still show the web address keyboard. The field keeps its `roci-form__field--url` class. `forms.js` recognises a web address field by `inputmode="url"` as well as by type, so a fixed address still clears its error. The server check is unchanged.

---

## [8.24.1] — 2026-12-15

**FIX: with JavaScript, form errors always show in the form's own error summary, never the browser's pop-up; question labels read cleanly in the error summary.**

**In plain English (2026-12-15):** Form errors now always show in the page's own error box instead of the browser's pop-up, and question labels read cleanly in the error list.

**Child action:** None.

PATCH. Front end, forms only.

- **`novalidate` moved from the markup to the script** (`template-parts/form.php` 1.2.1, `dist/js/forms.js` 1.4.1). The form no longer prints `novalidate`, so without JavaScript the browser runs its own checks before sending (the `required` fields, and the email and web address input types). `forms.js` sets `form.noValidate = true` when it starts, so with JavaScript every error is the site's own: the summary and the message above each field. The server checks everything again either way. `required` and `aria-required` are unchanged.
- **No colon after a label that already ends in punctuation** (`inc/forms/forms-render.php` 1.4.1). When a field's label ends in `?`, `!`, `.` or `:`, its summary line is "{Label} {message}", for example "What is your site built on? Choose one."; any other label keeps "{Label}: {message}", for example "Your name: Fill this in." The line is still built in one place, `roci_form_summary_line()`, which the page, the background submit's reply and `forms.js` all use. The `summary_line` string still applies to ordinary labels; a new string, `summary_line_punct` (`%1$s %2$s`), on the same `roci_form_strings` filter, applies to labels that end in punctuation.

---

## [8.24.0] — 2026-12-15

**FEAT: contact forms mark the optional fields instead of the required ones, their error messages are shorter and the error summary names each field; all form copy can be changed with one filter.**

**In plain English (2026-12-15):** Contact forms now say which fields are optional instead of which are required, and their error messages are shorter and name the field. This makes them easier to use with screen readers.

**Child action:** If the child overrides template-parts/form.php, add the optional marker, the intro line, aria-describedby/aria-invalid and the field-named error summary, or remove the override. Check that no form field id is hp, errors, success or intro, or ends in -help or -error; such fields are now dropped.

MINOR. Front end, forms only. A child that styled `.roci-form__note` or `.roci-form__required` moves those rules to `.roci-form__intro` and `.roci-form__optional`.

### Optional, not required (`template-parts/form.php` 1.2.0)

- **A field that is not required has "(optional)" inside its `<label>`** (`span.roci-form__optional`), so it is read with the field's name. "(required)" (`.roci-form__required`) is gone, and there is no asterisk.
- **A form with at least one optional field opens with "All fields are required unless marked optional."** (`p.roci-form__intro`, id `roci-form-{id}-intro`), inside the `<form>`, before the first field. A form where every field is required doesn't print it. It replaces "Fields marked (required) must be filled in." (`.roci-form__note`).
- **Every required control carries `required` as well as `aria-required="true"`.** The form keeps `novalidate`, so the browser shows no bubbles of its own: every message is still the site's.
- **`intro` is a reserved field id** (`inc/forms/forms-registry.php` 1.2.0), with `hp`, `errors`, `success` and any id ending in `-help` or `-error`. A field declared with one is dropped, with a `WP_DEBUG` notice.

### Errors

- **Messages no longer repeat the label.** A required field left empty says "Fill this in." A select says "Choose one." when its label ends in "?", else "Choose an option.", also when a value that isn't one of its options is sent. The email, web address and length messages are unchanged.
- **Each error-summary line names its field: "{Label}: {message}"**, with the declared label (never "(optional)"), and links to the control. The page POST prints it, and the background submit's reply carries the same lines (`lines`, `inc/forms/forms-rest.php` 1.4.0), built by one function, so both paths say exactly the same words.
- **`aria-describedby` lists the help id, then the error id, and only ids that exist; a field with an error has `aria-invalid="true"`.** `forms.js` 1.4.0 now removes it as the visitor fixes the field: once the field looks valid by the server's rules, it loses `aria-invalid`, its message, the error id in `aria-describedby` and `--invalid`. The server checks everything again on the next send.
- **Colour is never the only sign:** each error is a text message above its field and a line in the summary.

### One filter for all form copy (`inc/forms/forms-render.php` 1.4.0)

- **`roci_form_strings()` holds every string the parent's forms print**, through one filter, `roci_form_strings` (an array): `intro`, `optional`, `select_question`, `select_default`, `required`, `too_long`, `email`, `url`, `rate_limited`, `summary_line`, `errors_title` (plural-aware), `error_prefix`, `select_prompt`, `sending` and `honeypot`. Every default goes through `__()` with the `rocinante` text domain. A key the filter drops, or sets to something that isn't a string, gets its default back. The bot-check providers keep their own messages.
- **`forms.js` gets its strings from PHP** (`rociForms`, `functions.php` 1.36.1) and has no copies of its own.
- New helpers: `roci_form_string()`, `roci_form_select_error()`, `roci_form_summary_line()` / `roci_form_summary_lines()` and `roci_form_has_optional()`. `inc/forms/forms-handler.php` 1.6.0 reads its messages from them.

### Styles (Build `components/_forms.scss` 1.1.0)

- "(optional)" is never smaller than 13px (`max(1.3rem, 0.875em)`) and the intro line never smaller than 16px (`max(1.6rem, 1em)`), under `:where()` like the rest of the forms' structure, one compound per `:where()`. `dist/css/style.css` gains those two rules (13,064 → 13,214 bytes); nothing else in it changed.

---

## [8.23.3] — 2026-12-15

**FIX: the honeypot repeated a form field's id; the Pages list's status tabs jumped back to All under Fauxlders. BUILD: the stylesheet builder moves to clean-css 5 and checks it keeps every @container rule.**

**In plain English (2026-12-15):** Fixes a code error on every contact form and the Pages list tabs in the dashboard; the stylesheet builder no longer drops newer CSS rules.

**Child action:** If the child overrides template-parts/form.php: give the honeypot input id roci-form-{form_id}-hp and point its label at it (name stays roci_website). Child Build repos: move to clean-css 5 and add the @container build check at the next catch-up.

PATCH.

### Forms: the honeypot has its own id (`template-parts/form.php` 1.1.1)

- **The bug.** The honeypot input's id was `roci-form-{id}-website`. A form that declares a field called `website` (the natural id for the URL field) renders that field as `roci-form-{id}-website` too, so every such form had a duplicate id (a W3C error), and the honeypot's "Leave this field empty" label pointed at the real Website field, which then had two labels.
- **The fix.** The honeypot input is `roci-form-{id}-hp` and its label points at it. Nothing else about it changes: the name stays `roci_website` (the page POST and the REST submit read it by name), it stays off-screen in its `aria-hidden` wrapper, `tabindex="-1"`, `autocomplete="off"`. The real Website field keeps `roci-form-{id}-website`, so the error summary's links and `forms.js` still find it.
- **Every id in a form is now unique** (`inc/forms/forms-registry.php` 1.1.2). A field's control is `roci-form-{form}-{field id}`, so a field id of `hp`, `errors` or `success`, or one ending in `-help` or `-error`, would repeat an id the form part already prints. Those ids are reserved: such a field is dropped, with a `WP_DEBUG` notice, like any other invalid field.

### Fauxlders: the list's status tabs and filters survive a folder (`inc/folders/sidebar.php` 1.15.0)

On the Pages list (and Posts, and any post type with Fauxlders), the status tabs (All / Published / Drafts …) seemed to jump back to All:

- **The sidebar's links dropped the list's arguments.** Its base URL was the bare list screen, so picking a folder from Drafts landed on that folder with every status, and core's tab went back to All. Every sidebar link now keeps the current list's own arguments: `post_status`, `orderby`, `order`, `s`, `author`, `m`, `cat`, `post_format`, `mode`, `all_posts`, `show_sticky` (on the Media Library: `mode`, `s`, `orderby`, `order`, `m`, `attachment-filter`, `post_mime_type`). `paged` is dropped, so a new folder starts at page 1. The create-folder refresh rebuilds its tree from the sidebar's "All" link, so it keeps them too.
- **The sidebar's "All Pages" was highlighted on every status tab.** It is now active only on the unfiltered list: no folder, and no status tab, Mine or Sticky view.
- **Core's status tabs dropped the folder.** With a folder (or Unassigned) applied, every tab now keeps it (`views_edit-{type}`, `roci_folder_status_views()`), so switching between Drafts and Published stays inside the folder. Core marks its "All" tab current only on a bare request, so with a folder and no status it showed no tab selected; "All" is now marked current there (`class="current"`, `aria-current="page"`). Without a folder the tabs are untouched.

### Build: clean-css 5 and the @container check (Build `gulpfile.js` 1.6.0)

- **clean-css 5.3.3 replaces gulp-clean-css.** gulp-clean-css's last release (4.3.0) pins clean-css 4.2.3, which silently drops `@container` rules and the rule after them. No gulp-clean-css release uses clean-css 5, so the Build calls clean-css 5 through a small stream step of its own (`lib/minify-css.js`), with the same options (`zeroUnits: false`, level 1) and the same dev source maps.
- **The build fails if a rule is lost.** `build` ends with a check (`lib/container-check.js`): for each output file it counts the `@container` rules Sass compiles from the entry point and the rules in the minified file, and fails the build if the minified file has fewer. The parent's own SCSS has no `@container` rules today.
- **The output:** `dist/css/style.css` 13,061 → 13,064 bytes. The only change is three leading zeros clean-css 4 stripped (`.0625em` → `0.0625em`, `.125em`, `.15em`) in the editor-prose link underline. `admin-folders.css` and `admin-brand-scheme.css` are byte-identical. The reduced-motion block keeps `0.01ms` (clean-css 5 still rounds it, so its ignore wrapper stays).
- **One minifier trap is gone:** clean-css 5 keeps the descendant space inside `:where()` (`:where(.js .x)`), which clean-css 4 dropped. Writing one compound per `:where()` stays the house style.

---

## [8.23.2] — 2026-12-12

**FIX: a false "MB Settings Page is missing" warning. The theme is tested up to WordPress 7.2.**

**In plain English (2026-12-12):** Fixes a false warning that a Meta Box add-on was missing.

**Child action:** none

PATCH. Admin only. The front end is unchanged.

- **The MB Settings Page check** (`inc/requirements.php` 1.0.1) tested only the class `MB_Settings_Page`, which current releases don't define. So 8.23.1 reported MB Settings Page as missing on every site: an error notice, and a recommended Site Health item. It now tests the current namespaced class `MBSP\SettingsPage` first, with `MB_Settings_Page` kept as a fallback for older releases.
- **The class names are confirmed on a live site** (Meta Box 5.15.7, 2026-12-12): `MBSP\SettingsPage`, `RWMB_Group_Field` (and `RWMB_Group`) and `MB_Conditional_Logic`. The Group and Conditional Logic checks were already right.
- **`style.css`: `Tested up to: 7.2`**, the WordPress version the sites run (8.23.1 said 6.9).

---

## [8.23.1] — 2026-12-12

**FEAT: the theme states the PHP and WordPress versions it needs, and checks that the Meta Box plugins it relies on are active. CHORE: the Build's output folder is configurable.**

**In plain English (2026-12-12):** The theme now says which PHP and WordPress versions it needs, and warns in the dashboard if a required Meta Box add-on is missing.

**Child action:** none

PATCH. Admin only: the front end is unchanged, and the compiled CSS is byte-identical.

### Requirement headers (`style.css`)

- **`Requires at least: 5.7`.** The newest core function the theme calls without a guard is `wp_print_inline_script_tag()` (5.7), and the robots output uses the `wp_robots` filter (5.7). The rest is older: `wp_after_insert_post` (5.6), the core sitemap filters and `get_template_part()` with `$args` (5.5), `wp_date()` (5.3), `wp_body_open` and Site Health (5.2). The `'strategy' => 'defer'` script args need 6.3 to take effect. On 5.7–6.2 those scripts still load in the footer, just without `defer`.
- **`Tested up to: 6.9`.**
- **`Requires PHP: 8.0`.** The family floor. The code itself needs only 7.3 (`array_key_first()`): it uses no PHP 8 syntax or functions.

### The Meta Box check (new `inc/requirements.php` 1.0.0, always loaded)

Until now the theme tested only `function_exists( 'rwmb_meta' )`, so a missing extension failed silently. Without MB Group, the FAQ Items field had no editor. Without MB Settings Page, a child's Pages settings screens vanished. Without MB Conditional Logic, a conditional field always showed.

- **`roci_requirements_missing()`** returns the missing pieces, key => label: Meta Box (`meta_box`, tested by `rwmb_meta()`, as every guard does), MB Settings Page (`settings_page`), MB Group (`group`, tested by its field class `RWMB_Group_Field`) and MB Conditional Logic (`conditional_logic`). It is read only after `plugins_loaded`, and cached for the request. The tests are in `roci_requirements_checks()`. The new filter **`roci_requirements_missing( $missing, $checks )`** corrects the result, e.g. for an extension bundled under another class name.
- **An admin notice** on every admin screen, for users with `manage_options`, while anything is missing: "El Rocinante needs Meta Box (or Meta Box AIO) with: {list}. Page settings (Theme Settings → Pages), page SEO fields and FAQ fields won't work until they're active.", with a link to Plugins. It is an error notice and not dismissible, because it is a real fault.
- **Site Health:** a new direct test, "El Rocinante requirements": good when nothing is missing, critical without Meta Box itself, recommended when only an extension is missing. The "El Rocinante" section of Site Health → Info gains a "Requires:" row for each piece (Active, with the Meta Box version, or Missing).
- Every existing guard stays. The new file only reports.

### Build: the output folder is configurable (`gulpfile.js` 1.5.0)

- The theme folder comes from the first of these that is set: the **`ROCI_THEME_DIR`** environment variable, then **`"themeDir"` in `build.local.json`** (gitignored; copy `build.local.example.json`), then the default **`../El Rocinante`**. With neither set, the build writes exactly where it always has, and the output is byte-identical.
- The folder must hold the theme's `style.css` with `Theme Name: El Rocinante`. If it doesn't, every task stops before compiling and names the folder and where it came from. The Build's `README.md` documents both options, with a macOS path.

`functions.php` 1.36.0.

---

## [8.23.0] — 2026-12-12

**FEAT: the top bar completes (icons, a middle zone, email and hours, a Contact class), and the parent gets a general icon helper. DOCS: this CHANGELOG names no client or site.**

**In plain English (2026-12-12):** The top bar now shows icons, can centre extra information, and can show the business email and hours.

**Child action:** none (opt-in)

MINOR. Everything new is in the `roci-topbar` component, which prints only where a child echoes `roci_topbar()`, plus one always-loaded helper that prints nothing by itself. **`'icons' => false` gives the 8.22.0 markup byte for byte.** No site uses the top bar yet, so the new default (icons on) changes no live page.

### The icon helper (new `inc/icons.php` 1.0.0, always loaded)

- `roci_icon( $name, $class = '' )` returns a decorative inline SVG, or `''` for an unknown name: `class="roci-icon roci-icon--{name} …"`, a 24 × 24 viewBox, stroked in `currentColor` (fill none, stroke-width 2, round caps and joins), `aria-hidden="true" focusable="false"`, no `<title>`. The name lives on the link or button around it.
- The set: `whatsapp`, `email`, `clock`, `phone`, `link` (the fallback for an unknown network), and one per `roci_social_platforms()` key: `google_business`, `bing_places`, `facebook`, `instagram`, `tiktok`, `youtube`, `linkedin`, `twitter` (alias `x`), `tripadvisor`. Brand icons are simplified single-colour line glyphs, not the brands' official marks.
- `roci_icons()` returns the set after the new filter **`roci_icons( $icons )`**: name => the inner markup of the `<svg>` (paths, circles …) on the 24 × 24 grid. The wrapper and its attributes stay the parent's, so a child-added icon is decorative and sized like the rest. Not memoized.
- The dark-mode toggle and the blog shortcodes keep their own icons; their markup is unchanged.
- **The icon-markup convention is now "use the parent icon helper"** (`roci_icon()`, extended through `roci_icons`).

### `roci_topbar()` (`inc/topbar.php` 1.1.0)

New args:

- **`'icons'`** (bool, default true): WhatsApp, email, hours and each social render the icon, then the text. With icons, the text is visually hidden (still the accessible name) unless a label arg shows it. **`false` prints the 8.22.0 text links, byte for byte.**
- **`'show_labels'`** (bool, default false): shows the text next to every icon.
- **`'whatsapp_label'`** gains **`'number'`**: the display number, shown next to the icon. It is the Business phone (primary, then secondary) whose digits are the WhatsApp number's, else "+" and the digits. Screen readers hear "{number} on WhatsApp", so the visible text starts the accessible name (WCAG 2.5.3). Any other non-empty text is shown as before; `''` is "WhatsApp", hidden with icons.
- **`'email'`** (bool, default false): Theme Settings → Business → Email as a `mailto:` link (`antispambot()` on the text and the address). The hidden name is "Email {address}"; shown, it is the address. Nothing when empty or invalid.
- **`'hours'`** (bool or text, default false): `true` prints the Business hours as one line from the schema's own grouping (`roci_group_business_hours()`), e.g. "Mon–Fri 8:00 am – 5:00 pm · Sat 9:00 am – 1:00 pm · Sun Open 24 hours", times in the site's time format; text prints that text. Plain text in `span.roci-topbar__hours`, with the clock icon and a hidden "Opening hours:". **Its text is always shown**: it is not a link, so an icon alone could not be read by sight. Nothing when no day is open.
- **`'contact_class'`**: extra classes on the Contact link.

Order of the start zone: WhatsApp → email → hours → socials → `roci_topbar_start`.

**The middle zone.** New action **`roci_topbar_middle`**, fired between the start and end zones and printed as `<div class="roci-topbar__middle">` only when a callback prints something. Then the bar also carries **`roci-topbar--has-middle`**. Slot output alone keeps the bar. Order: start (parent items, then `roci_topbar_start`) → middle (`roci_topbar_middle` alone) → end (`roci_topbar_end`, then the parent items).

### CSS (Build `components/_topbar.scss` 1.1.0, new `components/_icons.scss` 1.0.0, `main.scss` 1.6.0)

Appended after the 8.22.0 rules; every existing compiled rule is byte-identical. New selectors:

- `:where(.roci-topbar--has-middle)`: a grid, `minmax(0, 1fr) auto minmax(0, 1fr)`, so the middle zone is truly centred whatever the widths of start and end. No absolute positioning; narrow widths are the child's call.
- `:where(.roci-topbar__middle)`: a centred, wrapping flex row.
- `:where(.roci-topbar__hours)`: icon and text, `--target-min` high.
- `:where(.roci-topbar)` (a second rule): `--roci-icon-size: 1.25em`.
- `:where(.roci-icon)`: `inline-block`, `flex: 0 0 auto`, `var(--roci-icon-size, 1em)` square, `vertical-align: middle`. A component sets `--roci-icon-size` on its box, so the order the rules compile in does not matter.

### This CHANGELOG is client-visible

The Dashboard's "View changes" (8.21.0) shows these entries to site admins. **From now on it never names a client, site, person or domain**; site-specific notes go in that site's own docs. Every earlier entry was rewritten to match ("a child", "one site", "Child A … E" where several are compared); versions, dates, facts and Child action lines are unchanged in meaning.

---

## [8.22.0] — 2026-12-12

**FEAT: a shared utility top bar above the main nav (F9), opt-in flag `roci-topbar`.**

**In plain English (2026-12-12):** Sites can now show a slim bar above the menu with WhatsApp, social links and the display buttons, shared by every site that wants it.

**Child action:** none (opt-in; see the migration notes)

MINOR. Decided 2026-12-12. Two children each carried their own copy of a top bar (WhatsApp + socials at the start, a weather chip and Contact at the end) and a third was building one. This is the one parent component. **Without the flag nothing loads**: `inc/topbar.php` is never required, `roci_topbar()` returns `''`, and every page's markup is unchanged. The only output change without the flag is CSS: new zero-specificity rules appended to `dist/css/style.css` (every existing rule byte-identical).

### The function (`functions.php` 1.34.0; new `inc/topbar.php` 1.0.0)

- `el_rocinante_load_topbar()` on `after_setup_theme` 100 requires `inc/topbar.php` when the child declares `add_theme_support( 'roci-topbar' )`.
- `roci_topbar( $args = array() )` is **always defined** and **returns** the markup, like `roci_text_size_toggle()`. The child echoes it where it wants, normally first in its `roci_nav` callback, before its `<nav>`:

  ```php
  echo roci_topbar( array( 'theme_toggle' => true, 'text_size' => 'short-step' ) );
  ```

- Markup: `<div class="roci-topbar [class]">` with `<div class="roci-topbar__start">` and `<div class="roci-topbar__end">`. `''` when both zones are empty.
- Args (all optional; unknown keys ignored):
  - `'whatsapp'` (bool, default true): a text link "WhatsApp" to `roci_whatsapp_url()`; nothing when that is `''`. `'whatsapp_label'` replaces the visible text (e.g. the display number from `roci_phone_number()`).
  - `'socials'` (bool, default true): `roci_social_links()` as `<ul class="roci-topbar__social" role="list" aria-label="Social media">`, one text link per profile (`roci-topbar__social-link--{network}`).
  - `'theme_toggle'` (bool, default false): `roci_get_theme_toggle()`, only with `roci-dark-mode` (and Colour mode "toggle").
  - `'text_size'` (`false` | `'none'` | `'short'` | `'short-step'`, default false): `roci_text_size_toggle( …, array( 'visible' => … ) )`, only with `roci-text-size`. The button is byte-identical to calling it directly with the bar's class.
  - `'contact'` (`false` | a URL | `true`, default false): `true` resolves the Contact page with `roci_get_page_url( 'pages/page-contact.php', 'contact' )`; no link when nothing resolves. `'contact_label'` replaces "Contact".
  - `'class'`: extra classes on the bar.
- Links get `jw_link_atts()`, `jw_new_tab_note()` and `roci_current_atts()`; a URL that `esc_url()` rejects prints nothing.

### Slots and filter

- **Order (fixed):** start = WhatsApp → socials → `do_action( 'roci_topbar_start', $args )`; end = `do_action( 'roci_topbar_end', $args )` → theme toggle → text size → Contact. So a child's own item (a weather chip, an email link) sits in the middle of the bar, between the parent's groups. DOM order = visual order = tab order.
- Slot callbacks echo; their output is captured into the zone. Slot output alone keeps the bar.
- `roci_topbar_args( $args )` filters the merged args; a non-array return gives the defaults.

### Accessibility

- No landmark role on the bar: it sits inside the header's banner, before the primary nav.
- Every parent control names itself in text; the buttons keep the names their own builders give them.
- Targets: `.roci-topbar__link` is at least `--target-min` both ways.

### CSS (Build `components/_topbar.scss` 1.0.0, `main.scss` 1.5.0)

Structure only, every rule under `:where()`: flex row with wrap, zones pushed apart (`__end` has `margin-inline-start: auto`), vertical centring, `--space-*` gaps and padding, a `--color-border` rule under the bar, the socials list unstyled. No brand colour, no font, no breakpoint hiding: the child decides colours and where the bar shows.

**`--roci-topbar-h`** is declared on `:root` (so the header, an ancestor, can read it): `calc(var(--target-min) + 2 * var(--space-10) + 1px)`, the bar's minimum height. The bar uses it as its `min-height`. **Where the bar shows, add `--roci-topbar-h` to `--site-header-h` / `scroll-padding-top`**; a child whose items are taller sets `--roci-topbar-h` to its measured height.

New selectors: `:where(:root)` (the custom property), `:where(.roci-topbar)`, `:where(.roci-topbar__start)`, `:where(.roci-topbar__end)`, `:where(.roci-topbar__social)`, `:where(.roci-topbar__link)`.

### Migration notes (optional)

- **Children with their own two-zone top bar:** optional, at their catch-ups: replace their bar with `echo roci_topbar( array( 'whatsapp_label' => roci_phone_number(), 'contact' => true ) );` and hook the weather chip on `roci_topbar_end`. Their skin moves to the `roci-topbar__*` classes. What the component doesn't do for them: icons (the parent prints text links; a child adds its SVGs through its own markup or keeps its icon-only styling with the text visually hidden), the absolutely centred chip (CSS the child keeps), and their Contact link helper classes.
- **A child with its own bar for the display buttons:** use `roci_topbar( array( 'theme_toggle' => true, 'text_size' => 'short-step' ) )` instead of its own markup; an email link or hours go on `roci_topbar_end` (or `roci_topbar_start`).

---

## [8.21.1] — 2026-12-12

**FEAT: the text-size button can show a short visible label (F14).**

**In plain English (2026-12-12):** The text-size button can now show a short visible label, such as "Text size 115%", next to its icon.

**Child action:** none

PATCH. Requested for a child's top bar, which will pass `'short-step'`. Opt-in per call: **without the new argument the button's markup and the inline style are byte-identical to 8.21.0**, at every step and for any `roci_text_size_steps` set. Only on a site that declares `roci-text-size`.

### The arguments (`roci_text_size_toggle()`, `functions.php` 1.33.1; `inc/text-size.php` 1.1.0)

- `roci_text_size_toggle( $class = '', $args = array() )`, passed through to `roci_text_size_toggle_markup( $class, $args )`.
- `'visible'`:
  - `'none'` (default): today's markup exactly.
  - `'short'`: a visible "Text size" at every step.
  - `'short-step'`: a visible "Text size" at 100%, "Text size 115%" / "Text size 130%" at the other steps.
  - Any other value (wrong case, empty, not a string) falls back to `'none'`, as does an `$args` that isn't an array.
- `'short_label'`: the short text, default "Text size" (translatable). Empty or not a string → the default.

### The markup with a visible mode

- Each step's label keeps `roci-text-size__label` and its `data-roci-text-size-step` / `data-roci-text-size-status`. It drops `screen-reader-text` and gains `roci-text-size__label--visible`, and holds two spans:
  - `<span class="roci-text-size__text">Text size 115%</span>`: the visible text;
  - `<span class="screen-reader-text">. Make text larger</span>`: the rest of the full wording.
- **The same first-paint mechanism** as before shows only the current step's label: the `data-text-size` attribute and the existing inline style. No CSS was added.
- **The accessible name stays the full wording.** The label's text is still "Text size 115%. Make text larger", so `dist/js/text-size.js` (unchanged, 1.0.0) still copies the full wording into `aria-label` after each click, and the live region announces "Text size 115%" as before.
- **Label in name (WCAG 2.5.3):** the visible text is always the start of the accessible name.
- **Styling is the child's:** the gap and size of `.roci-text-size__text`.

### The filter `roci_text_size_labels` (new)

- `roci_text_size_labels()` builds `step => array( 'full', 'short', 'status' )` and passes it through `roci_text_size_labels( $labels, $args )`. `$args` holds the normalized `visible` and `short_label`.
- The defaults equal today's wording: `full` "Text size 115%. Make text larger" ("… Reset text size" on the last step), `status` "Text size 115%". `short` is `''` with `'none'`, else as above.
- A site can reword both. Afterwards, per step:
  - a missing or empty `full` / `status` falls back to the default;
  - `short` is ignored with `'none'`;
  - when a shown `short` is not the exact start of `full`, `full` becomes "{short}. {full}", so label-in-name always holds.
- A filter that returns something other than an array gives the defaults.

### Checks

- `php -l` clean on both files; `node --check` on `text-size.js`.
- A harness compared the default output with 8.21.0: byte-identical for the markup (with and without a class), the inline style and the pre-paint line, for the default steps, three steps and one step.
- The `'short'` and `'short-step'` modes were checked: the visible text and the screen-reader text per step, the accessible name starting with the visible text, `short_label`, the filter, unknown values and escaping.
- `text-size.js` was run against the real markup in node with a stub DOM, four clicks per mode:
  - `'short-step'`: the attribute, `aria-label` (the full wording) and the shown visible text cycle together;
  - `'none'`: the trace is identical to 8.21.0's;
  - `'short'`: "Text size" stays visible while `aria-label` follows the step.

---

## [8.21.0] — 2026-12-12

**FEAT: the Dashboard shows El Rocinante's version status inside core's Site Health widget (F10), and redirects can be managed from WP-CLI (F11). Plus two CHANGELOG fixes.**

**In plain English (2026-12-12):** The Dashboard now shows whether the theme is up to date and what changed, and redirects can be managed from the command line.

**Child action:** none

MINOR. Decided 2026-12-11/12: show the status inside core's Site Health dashboard widget by wrapping its callback, with a small widget as the fallback. Admin and WP-CLI only; no front-end change. **No setting changes and no cache purge needed.**

### F10: the version status block (`inc/version-status.php` 1.0.0, new)

- **Where it shows.** On `wp_dashboard_setup` at priority 999, for `manage_options` only (`roci_version_status_dashboard()`):
  - `dashboard_site_health` is found in `$wp_meta_boxes['dashboard']` in any context and priority. Core's callback is kept in the box's `args` (`roci_core_callback`) and replaced by `roci_version_status_site_health_wrap()`, which prints core's output first, then the block.
  - **When the widget isn't registered,** a small "El Rocinante" widget shows the same block (`roci_version_status_widget()`). That covers no `view_site_health_checks` (for example `DISALLOW_FILE_MODS`), a plugin removing it, or a core change.
  - Users without `manage_options` see core's widget untouched.
  - When Site Health is hidden in Screen Options, the box still renders hidden, so the block hides with it.
- **The block** (`roci_version_status_block()`):
  - **Parent:** the installed version, and the latest one from core's `update_themes` site transient (`response[ get_template() ]['new_version']`, else `no_update[…]`). **No network call** (`roci_version_status_parent()`). When newer: "Update available → x.y.z", linking to update-core.php.
  - **Child:** name, version, El Rocinante Tested (or "not recorded").
  - **Status:** "Caught up" (green), or "N releases behind · M with child actions" (amber, prefixed "Not recorded" when the header is missing), from `roci_catch_up_status()`. It links to Site Health → Info.
- **"View changes"** is a native `<details>`, shown only when something is behind:
  - **The parent is behind the latest version.** The remote CHANGELOG entries after the installed version, up to the latest, newest first.
    - They are fetched only when the disclosure is opened, never on a Dashboard load. `dist/js/version-status.js` 1.0.0 (new, admin) calls admin-ajax **`roci_version_changes`** (`roci_version_status_changes_ajax()`, nonce `roci_version_changes` + `manage_options`, else 403).
    - That makes one GET of `https://raw.githubusercontent.com/JotaWorks-WD/el-rocinante/main/CHANGELOG.md`, cached 12h in the transient **`roci_version_remote_changelog`**. A cached copy without the latest version's heading is fetched again.
    - On failure: the summary plus a link to the repo CHANGELOG. Without JavaScript the disclosure holds that link.
  - **The child is behind the installed parent.** The local CHANGELOG entries after El Rocinante Tested, newest first, capped at 20. The summary reads "N releases behind: 8.1.0, 8.2.0, 8.2.1". Each entry is a nested `<details>` with its Child action highlighted in the summary; "none" entries are dimmed.
- **Markdown:** `roci_version_status_markdown()` (blocks) and `roci_version_status_inline()` escape everything first, then convert:
  - headings (`##` → h4);
  - paragraphs, bold / italic, inline code;
  - lists, one nested level;
  - links, through `esc_url` with http / https / mailto only and `rel="noopener noreferrer"`. Any other scheme keeps the text and drops the link.

  No raw HTML passes through. `roci_version_status_entries()` splits CHANGELOG text with the same heading rule as `roci_catch_up_parse()`.
- **Styling:** core admin colours; the disclosure and links follow the admin colour scheme. One small inline stylesheet (`roci_version_status_styles()`), fitted to the dashboard's narrow column.
- **Git Updater:** its own cache is not read. Its option shape isn't documented and its source isn't in this workspace. The latest version comes from core's transient, which Git Updater fills.

### F11: WP-CLI redirects (`inc/404-log/redirects-cli.php` 1.0.0, new)

Registered only under WP-CLI with `roci-404-log` (required by `404-log.php`).

- **`wp roci redirect add <source> <target> [--type=301|302]`** calls `roci_redirect_add()` with all its guards. It prints the id, or the guard's message with exit 1.
- **`wp roci redirect list [--format=table|json|csv]`** prints id, source, target, type, hits, last_hit and created.
- **`wp roci redirect delete <id|source>`** deletes by id, or by the old address normalized like a save. It uses `roci_redirect_delete()`, which purges the page cache like the admin screen.
- **Who:** without the global `--user`, the commands run as the first administrator (lowest ID; `roci_redirect_cli_user()`), so "created by" matches an admin save.

### CHANGELOG fixes

- **8.12.1 Child action** now adds "then run `wp git-updater cache delete` and Refresh Cache in the browser (Settings → Git Updater) before updating".
- **8.6.0 Child action:** checked. The raw file already has spaces around "and" (`roci_maps_embed_url()` and `roci_footer_tagline()`), so nothing changed.

### Files

- `inc/version-status.php`: 1.0.0 (new)
- `dist/js/version-status.js`: 1.0.0 (new)
- `inc/404-log/redirects-cli.php`: 1.0.0 (new)
- `inc/404-log/404-log.php`: 1.2.1 → 1.3.0 (requires the CLI file under WP-CLI)
- `functions.php`: 1.32.0 → 1.33.0 (requires `inc/version-status.php` in the admin)
- `CHANGELOG.md`: the 8.12.1 Child action

---

## [8.20.0] — 2026-12-12

**FEAT / FIX: IndexNow skips non-public posts (#27), submits every page at launch (F12) and can be triggered by hand (F13); the Insights chart's hidden table is clipped again (#28).**

**In plain English (2026-12-12):** IndexNow now ignores private posts like form messages, sends every page to search engines automatically when a site goes live, and can be triggered by hand from Insights.

**Child action:** none

MINOR. Decided 2026-12-12, from a child catch-up (2026-12-11/12). On one site the log showed form submissions (`roci_submission`, p=212–215, 2026-12-07) queued for pings and stopped only because `blog_public` was 0, and all 35 launch URLs had to be submitted by hand. Everything except #28 works only with `roci-indexnow`. **No setting changes and no cache purge needed.**

### #27: the gate runs first

- **`roci_indexnow_post_is_eligible( $post )`** returns false unless:
  - the post exists;
  - `is_post_type_viewable()` is true for its type;
  - its status is `publish`;
  - it has no password.
- **`roci_indexnow_ineligible_reason( $post )`** gives the reason: `no post`, `not viewable`, `not published` or `password`.
- **The gate runs first:** in `roci_indexnow_on_save()` before the post is queued, and again on shutdown before anything else. An ineligible post is never queued and never logged, even on a public site. `roci_submission` is `public` / `publicly_queryable` false, so it is not viewable.
- **Every existing check after it is unchanged,** in the same order: `blog_public`, Maintenance mode, viewable, password, `roci_effective_robots()` noindex, the 5-minute debounce.
- The automatic ping keeps its non-blocking 2s request and its per-URL `sent` entries. The checks after the gate moved, unchanged, into `roci_indexnow_prepare()`, which the manual pings share.

### Batch submissions

- **`roci_indexnow_submit_urls( array $urls, string $kind )`** (kind `backfill` | `manual` | `ping`) sends one JSON POST to `https://api.indexnow.org/indexnow` with `host`, `key`, `keyLocation` and `urlList`.
  - It sends 10,000 URLs per request, with a 10s timeout.
  - It logs **one entry per request**: `"{kind} {N} URLs → {HTTP code}"`, in `roci_indexnow_log` with the same 20-entry cap. A batch entry's `url` is `''`.
  - It returns the HTTP code (the first non-2xx when there were several requests), or the `WP_Error` message.
- **It refuses** while `blog_public` is 0, Maintenance mode is on, or there is no valid key. It then sends no request, logs `"{kind} refused: {reason}"` and returns the reason.
- Helpers:
  - `roci_indexnow_submit_refusal()`;
  - `roci_indexnow_code_ok()`;
  - `roci_indexnow_key_file_check( $key )`, one HEAD loopback to `/{key}.txt`.

### The URL list

- **`roci_indexnow_all_urls()`** lists every URL the core sitemap would list. It is read in PHP from the sitemap server's providers (each subtype, each page), with no HTTP loopback, so the parent's sitemap filters apply: no users, no category / tag / format archives, the `roci_sitemap_post_types` allowlist, no noindex entries.
  - Post entries go through the gate (`wp_sitemaps_posts_entry`, only while it runs). Core lists password-protected posts; this list does not.
  - Same host only, de-duplicated.
  - **Filter `roci_indexnow_backfill_urls( $urls )`.** The filter's return is cleaned the same way.
- When core sitemaps are switched off (`wp_sitemaps_enabled` false, as an SEO plugin does), the three core providers are registered fresh, through `wp_sitemaps_add_provider`, so the list is the same.

### F12: the launch backfill

- **`blog_public` 0 → 1** (`update_option_blog_public`) schedules one single event, **`roci_indexnow_backfill`**, 60s later. Nothing runs during the settings save.
- **`admin_init`:** a public site with no run recorded gets the event once. This covers a site that switched IndexNow on after launch.
- **The event** (`roci_indexnow_run_backfill()`):
  - it does nothing while `blog_public` is 0 or once a run is recorded;
  - with Maintenance mode on, it is rescheduled in 1 hour and sends no request;
  - otherwise it ensures the key exists (`roci_indexnow_key()`, as before) and calls `roci_indexnow_submit_all( 'backfill' )`.
- **Option `roci_indexnow_backfill`** (autoload off) holds `array( time, count, code, kind )`. Manual "submit all" runs write it too. A run that was refused is not recorded. A run with a failed code is recorded and not retried automatically; use the button.
- **`blog_public` 1 → 0** clears the record and any pending event, so a relaunch submits again.

### F13: manual triggers

All of these need a nonce and `manage_options`, and none is registered without `roci-indexnow`.

- **Insights → IndexNow** (`roci-insights-indexnow`, new `inc/indexnow-admin.php`):
  - the key, and the key-file URL with the HTTP code it answers (one `wp_remote_head` loopback per load, or the error text when the loopback fails);
  - the last backfill / manual run (time, count, code) and the last 10 log entries;
  - **"Submit all URLs now"** (kind `manual`, `roci_indexnow_submit_all()`). It is disabled with a one-line reason when `blog_public` is 0, Maintenance mode is on, there is no key, or the key file doesn't answer 200 (`roci_indexnow_manual_block()`). The handler (`admin-post.php?action=roci_indexnow_submit_all`) checks the same four again.
  - Insights now also loads for `roci-indexnow` alone. Overview gains an IndexNow panel (`roci_indexnow_overview_panel()`).
- **"Ping IndexNow" row action** (`post_row_actions`, `page_row_actions`), shown only on rows that pass the gate.
  - It runs `roci_indexnow_ping_post()`: the gate, the automatic path's checks and the per-URL debounce, then `roci_indexnow_submit_urls( …, 'ping' )`.
  - The notice gives the result code, or says the URL was debounced.
  - Debounce transients are set only on a 2xx.
- **WP-CLI** (new `inc/indexnow-cli.php`, loaded only under WP-CLI):
  - **`wp roci indexnow submit-all [--yes]`** asks for confirmation unless `--yes`.
  - **`wp roci indexnow ping <url|post-id>`**: a post ID goes through the gate. A URL must be on the site's host; one that resolves to a post is pinged as that post, and any other URL is debounced and sent as `ping`.
  - **`wp roci indexnow status [--format=json]`**: the flag, `blog_public`, Maintenance mode, the key, the key-file URL and its HTTP code, the last run and the last 10 log entries.

### #28: the Insights hidden table

- `roci_insights_chart()` printed `<table class="screen-reader-text">`. A table ignores `width: 1px` / `overflow: hidden`, so it was not clipped.
- It is now `<div class="screen-reader-text"><table>…</table></div>`, with the table left plain.
- A grep of the parent found no other visually hidden `<table>`.

### Files

- `inc/indexnow.php`: 1.2.1 → 1.3.0
- `inc/indexnow-admin.php`: 1.0.0 (new)
- `inc/indexnow-cli.php`: 1.0.0 (new)
- `inc/insights/insights.php`: 1.1.1 → 1.2.0
- `functions.php`: 1.31.0 → 1.32.0. `el_rocinante_load_indexnow()` requires the two new files (admin / WP-CLI); `el_rocinante_load_insights()` also loads for `roci-indexnow`.

To remove for good: `wp cron event unschedule roci_indexnow_backfill` · `wp option delete roci_indexnow_key roci_indexnow_log roci_indexnow_backfill`.

---

## [8.19.0] — 2026-12-10

**FEAT: child catch-up tracking. A child records the parent version it was last caught up to; Site Health and WP-CLI show how far behind it is and what to do.**

**In plain English (2026-12-10):** Site Health now shows when a site's design theme is behind the main theme and what needs doing to catch it up.

**Child action:** add `El Rocinante Tested: 8.19.0` to style.css at the end of your catch-up.

MINOR. Decided 2026-12-10. Admin and WP-CLI only; no front-end change. **No setting changes and no cache purge needed.** All five children have no header yet, so each shows as "not recorded" until its catch-up.

### The child header

- **`El Rocinante Tested: X.Y.Z`** in the child's `style.css` header: the parent version the child was last caught up to. Registered through `extra_theme_headers` and read with `wp_get_theme()->get( 'El Rocinante Tested' )`, falling back to reading the file when the theme object was built before the filter.
- **Missing, or not a plain X.Y.Z, means "not recorded".** Then every release back to 7.4.0 is listed.

### Child action lines

- **Every release entry now carries `**Child action:** none` or `**Child action:** <what to do>`**, right after the "In plain English" line (or the title line on older entries). Backfilled for every entry from 7.4.0 to 8.18.0 from the entries themselves, the 2026-12-10 recons and CONVENTIONS. An action that applies to only some children says which ("if the child overrides `template-parts/form.php`: …").
- **The rule** is in CONVENTIONS → "Child catch-up tracking": no release entry without the line. An entry without it counts as an action.

### `inc/catch-up.php` 1.0.0 (new)

- **`roci_catch_up_status()`** returns:
  - the parent version, the child's name and version;
  - the tested version (or null) and the header as written;
  - releases behind, and the list of releases after the tested version with their date and child action (all since 7.4.0 when not recorded);
  - the count whose action isn't "none".
- **Up to date:** a parent-only site, or a child tested at the parent's version or later. Releases newer than the deployed `style.css` are ignored.
- **The CHANGELOG is parsed once and cached** in a transient keyed on the parent version and the file's mtime (`roci_catch_up_{md5}`, a week), so a deploy or an edit re-reads it.
- Helpers: `roci_catch_up_summary()` (one plain-text line), `roci_catch_up_parse()`, `roci_catch_up_releases()`, `roci_catch_up_tested_raw()`.

### Site Health

- **A direct test, "Child theme is caught up with El Rocinante"** (`site_status_tests`), badge "El Rocinante".
  - **Good:** up to date, or behind with no action pending.
  - **Recommended:** actions pending, or the header isn't recorded.
  - The description gives the counts and the actions (version → action), capped at ten with "and N more", and links to the Info tab.
- **Info → "El Rocinante"** (`debug_information`): parent version, child theme and version, El Rocinante Tested, releases behind, actions pending.
- No dashboard notice: the Site Health widget already counts a recommended item.

### WP-CLI

**`wp roci catch-up [--all] [--format=<table|json>]`**, registered only under WP-CLI. It prints the summary, then a table of version | date | child action for every release after the tested version. Rows whose action is "none" show only with `--all`. `--format=json` prints the status, the summary and the same rows. It always exits 0.

### Files

- `inc/catch-up.php` — 1.0.0 (new)
- `functions.php` — 1.30.0 → 1.31.0
- `CHANGELOG.md` — a Child action line in every entry from 7.4.0

---

## [8.18.0] — 2026-12-10

**FEAT: a visitor text-size button (features list F7), opt-in with the flag `roci-text-size`.**

**In plain English (2026-12-10):** Sites can now offer visitors a button to make the text larger, remembered as they move between pages.

**Child action:** none

MINOR. **No site switches it on in this release.** A site without the flag renders byte-identical to 8.17.3. Browser zoom already meets WCAG 1.4.4; this is a convenience.

### How it works

- **The flag:** `add_theme_support( 'roci-text-size' )`. `el_rocinante_load_text_size()` (`after_setup_theme` 100) then loads the new `inc/text-size.php` 1.0.0.
- **The steps.** Each click goes 100% → 115% → 130% → 100%. The family sizes everything in rem on a 62.5% root, so the only mechanism is the root font-size: 62.5% → 71.875% → 81.25%. 100% sets no attribute, so the child's own root applies.
  - **Filter `roci_text_size_steps`** (step => root font-size) is for a site whose root isn't 62.5%.
  - Keys must be whole numbers other than 100, and values plain lengths or percentages. Anything else is dropped.
- **Storage key `roci-text-size`** (localStorage).
  - The existing pre-paint script (`#roci-pre-paint`, `wp_head` 1, still `data-no-optimize`) reads it in a try/catch and sets `data-text-size="115"` or `"130"` on `<html>` before first paint. It accepts only a known step.
  - With dark mode also on, it is still one script carrying both lines.
- **An inline `<style id="roci-text-size-css">`**, printed once right after that script (no Build change). It holds:
  - `:root[data-text-size="115"]{font-size:71.875%}` and the 130 rule;
  - the button's rules, all `:where()`, so the child's skin wins.
- **`roci_text_size_toggle( $class = '' )`** is always defined and **returns** the button markup ('' without the flag); the child places it, e.g. `echo roci_text_size_toggle();` beside `roci_theme_toggle()`.
  - It is a real `<button type="button" data-roci-text-size>` with a small and a large "A" (aria-hidden).
  - Its box is at least `--target-min` (24px at 100%), and it is hidden until `html.js`, like the theme toggle.
  - It carries one screen-reader label per step: "Text size 100%. Make text larger", "Text size 115%. Make text larger", "Text size 130%. Reset text size". The inline CSS displays only the current one, so the accessible name is right on first paint. There is no `aria-pressed`.
- **`dist/js/text-size.js` 1.0.0**, hand-written, enqueued in the footer only with the flag. On click it:
  - steps to the next size;
  - sets or removes `data-text-size`;
  - saves the size, or removes the key at 100% (try/catch);
  - sets each button's `aria-label` to the new label;
  - announces "Text size 115%" (and so on) through one polite live region, which it creates on load.
- **Cache-safe:** the HTML is the same for every visitor; the choice is applied in the browser.

### For a site that enables it

**Children place `roci_text_size_toggle()` and check reflow at 130%.** Anything sized in px won't scale, and fixed-height boxes may clip.

### Files

- `inc/text-size.php` — 1.0.0 (new)
- `dist/js/text-size.js` — 1.0.0 (new)
- `functions.php` — 1.29.0 → 1.30.0

---

## [8.17.3] — 2026-12-10

**SECURITY: wp-admin's Theme File Editor and Plugin File Editor are off on every site; committed code is the only way to re-enable them.**

**In plain English (2026-12-10):** The code editors in the WordPress dashboard are now switched off on every site, so a stolen admin login can't be used to change the site's code.

**Child action:** add `define( 'DISALLOW_FILE_EDIT', true );` to the site's wp-config.php as the backup for when roci-standby is active (no theme change).

PATCH. Decided 2026-12-10. Nothing to do per site beyond deploying; the editors disappear from Appearance and Plugins on the next request.

### What changed

- **New `inc/file-edit-lock.php` 1.0.0**, required from `functions.php` 1.29.0 with the always-on includes. `roci_file_edit_lock()` runs on `map_meta_cap` at `PHP_INT_MAX`, after core's own mapping. It turns `edit_themes`, `edit_plugins` and `edit_files` into `do_not_allow` for every user, administrators included. Opening an editor screen by URL answers "Sorry, you are not allowed".
- **The only override is the new filter `roci_allow_file_edit( false )`**, in committed code: `add_filter( 'roci_allow_file_edit', '__return_true' );`. Then the three capabilities fall back to core's own answer. That answer still honours wp-config's `DISALLOW_FILE_EDIT` true, `DISALLOW_FILE_MODS` and multisite. There is no Theme Settings field and no option.
- **wp-config:** it works with or without `DISALLOW_FILE_EDIT`. Setting the constant to `false` does **not** re-open the editors. `DISALLOW_FILE_EDIT` true is still added to every site's wp-config as a backup, because while roci-standby is the active theme the parent (and this file) does not load.
- **Untouched:** every other capability. `install_*`, `update_*` and `delete_*` for themes and plugins keep core's mapping, so core and plugin updates, Git Updater, and the Maintenance tab's roci-standby installers work as before. The installers are gated on `manage_options` plus `wp_is_file_mod_allowed()` and never check an edit capability.

### Files

- `inc/file-edit-lock.php` — 1.0.0 (new)
- `functions.php` — 1.28.0 → 1.29.0

---

## [8.17.2] — 2026-12-10

**FIX: analytics — when a Google Tag Manager ID is set, only Tag Manager loads; GTM gets its `<noscript>`; both IDs are validated (cleanup list item 23).**

**In plain English (2026-12-10):** If a site uses Google Tag Manager, the theme no longer also loads Google Analytics separately, so visits aren't counted twice.

**Child action:** if the site has a GTM ID: purge the page cache after deploying (no theme change).

PATCH. **Purge the page cache on any site with a GTM ID** so cached pages pick up the change. A GA-only site's output is unchanged. Consent gating stays parked (decided 2026-12-10).

### The rule

Theme Settings → Integrations stores `ga_id` and `gtm_id` in `roci_integrations`. `el_rocinante_analytics()` (`wp_head`, priority 10) prints the head tags as before. Which ones print is now decided by the new **`roci_analytics_ids()`** (new file `inc/analytics.php` 1.0.0, required from `functions.php` 1.28.0):

| IDs set | Head | First thing in `<body>` |
|---|---|---|
| GA only | the GA tag, **byte-identical to 8.17.1** | nothing |
| GTM only | the GTM snippet, unchanged | **new:** GTM's `<noscript>` iframe |
| Both | **GTM only**; the direct GA tag is skipped | GTM's `<noscript>` |
| Both, with the filter returning true | both, as in 8.17.1 | GTM's `<noscript>` |
| Neither | nothing | nothing |

- **New filter `roci_analytics_load_ga_with_gtm( false, $ga_id, $gtm_id )`.** Return true to load the direct GA tag next to GTM, for a site whose GTM container has no GA tag of its own. Default false, because GA set up inside GTM plus the direct tag counts every visit twice.
- **IDs are validated before output:**
  - GA must be `G-` plus 4–20 upper-case letters or digits;
  - GTM must be `GTM-` plus 4–12.
  - An invalid ID counts as not set: it prints nothing, and the Integrations tab says so. An old `UA-…` ID no longer prints (Universal Analytics stopped processing in 2023). A lower-case ID is invalid, because Google issues them upper case. With an invalid GTM ID, a valid GA ID still loads.
- **The noscript** is `roci_gtm_noscript()` on `wp_body_open` priority 0, ahead of the skip link (1) and the loader (5). It is `display:none` and not focusable, so the skip link is still the first tab stop. Google's snippet, plus `title="Google Tag Manager"` on the iframe.
- **Children without `wp_body_open()` don't get the GTM noscript.** Today every child uses the parent's `header.php`, which calls it right after `<body>`.
- **Logged-in users, administrators included, still get the tags**, as before; nothing is skipped for them.

### The Integrations tab (`inc/theme-settings/tabs/tab-integrations.php` 1.2.0)

Warnings above the Analytics fields, for `manage_options` users only (`roci_analytics_notices()`):
- **Both IDs set:** "Google Tag Manager is set, so the separate Google Analytics tag is skipped. Add GA inside Tag Manager instead."
- **An invalid GA or GTM ID:** it names the ID and the expected form, and says nothing is printed.

Saving is unchanged: the sanitiser still stores what was typed.

---

## [8.17.1] — 2026-12-10

**CHORE: hygiene from the 2026-12-10 cleanup list (items 7–24). One deprecation, one `<head>` change, sixteen empty files deleted, and the rest documentation.**

**In plain English (2026-12-10):** A behind-the-scenes tidy-up. The only visible change: single-language sites no longer print two unneeded language tags.

**Child action:** if the child calls `roci_get_setting()`: switch to `roci_get_setting_raw()`, or `rwmb_meta()` for hydration; if the site is multilingual: declare `roci-i18n` to keep its hreflang tags.

PATCH. **No setting changes and no cache purge needed.** The hreflang change reaches each page as its cache refreshes. Out of scope: item 10 (FAQ accordion), 17 (text domain), 21 (done in 8.12.1), 23 (analytics policy).

### Deprecated

- **`roci_get_setting()` is deprecated** (`inc/metabox/metabox-readers.php` 1.3.0). It had 0 callers in the parent, the Boilerplate or any child. It still works, and now fires `_deprecated_function()` (a notice under `WP_DEBUG`).
  - **Use `roci_get_setting_raw()`** for the same option row as stored. It's what every child already reads.
  - **For MB Pro's hydration** (an image field as an array, an expanded clone group), call `rwmb_meta( $field, array( 'object_type' => 'setting' ), roci_page_option_prefix() . $page )` behind `function_exists( 'rwmb_meta' )`. That's exactly what the deprecated function does.
- The docblocks of `roci_setting()` (`inc/theme-settings/settings-register.php` 1.8.1), `roci_get_setting()` and `roci_get_setting_raw()` now say which reader to use when.

### hreflang only with `roci-i18n` (`header.php` 2.12.0)

- **Without `add_theme_support( 'roci-i18n' )`, no hreflang `<link>` prints.** Until now every site printed two self-referential alternates (its own locale and `x-default`, both the canonical), which tell a search engine nothing on a single-language site. No child declares the flag, so every live site drops the two lines.
- The `<!-- hreflang -->` banner still prints. Checked on the front page, a page, a post and a CPT single: each `<head>` is byte-identical to 8.17.0 except those two lines.
- **With the flag, nothing changes.** The same two rows are the default `roci_hreflang_alternates` receives (`array()` on a route with no canonical), and the output is byte-identical to 8.17.0.

### Deleted

- **The eight empty `dist/css/page-*.css`** (home, service, discover, faq, blog, single, 404, search). They were 0 bytes and never loaded:
  - `roci_enqueue_page_bundle()` reads only the active child's `dist/css/`;
  - on a parent-only install, its zero-byte guard skipped them.
- **In the Build repo (gulpfile 1.4.0):** the eight `scss/pages/page-*.scss` stubs and the gulp page task. `style.css`, `admin-folders.css` and `admin-brand-scheme.css` rebuild byte-identical.
- Per-page bundles stay a child feature, unchanged.

### One ABSPATH style across `inc/`

Every PHP file under `inc/` (82) now opens with its docblock and then `defined( 'ABSPATH' ) || exit;`.
- **Added to 13 files that had no guard:**
  - `inc/blog-shortcodes.php`, `inc/helpers.php`, `inc/rest-gate.php`;
  - `inc/layout-bundles/layout-bundles.php` and `tour-layout.php`;
  - `inc/metabox/metabox-faq-fields.php`, `metabox-loader.php`, `metabox-readers.php`, `metabox-registration.php`, `metabox-schema-fields.php`, `metabox-seo-fields.php`, `metabox-seo-health.php` and `metabox-seo-preview.php`.
- **Converted 66 files from the three other styles:**
  - `if ( ! defined( 'ABSPATH' ) ) exit;`
  - the braced block over three lines
  - `if ( ! defined( 'ABSPATH' ) ) { exit; }`
- Each of those 79 files is patch-bumped; the docblock tables list them all.
- Template files outside `inc/` are unchanged.

### Documentation only (no behaviour change)

- **The contrast algorithm** (`inc/maintenance-mode.php` 1.3.3): `roci_brand_page_colors()` names roci-standby's `roci_standby_colors()` as the other copy, with "change both together". Both copies stay, because roci-standby must never call a `roci_` function. roci-standby's docblock names this one.
- **The loader's critical CSS** (`functions.php` 1.27.1): "keep in sync with `components/_loader.scss`", and the reverse note in the SCSS. No build change.
- **`jw_faq_heading`** (`inc/metabox/metabox-faq-fields.php` 1.4.1): children don't need to inject the field. The parent's priority-30 dedupe covers it, and an older child's injector is safe to delete.
- **`template-parts/entry-meta.php`** 1.1.1: `$args['context']` is accepted for children and unused by the parent.
- **Stale docblocks fixed:**
  - `metabox-seo-fields.php` (`File:` gave the bare filename);
  - `inc/theme-settings/settings-loader.php` (it said "Replace inc/theme-settings.php with this file");
  - the `functions.php` Maintenance banner (it said "under the SEO tab"; the tab is its own since 8.9.0);
  - the `File:` fields of `dist/js/faq-accordion.js` 1.0.1, `dist/js/forms.js` 1.3.1 and `dist/js/theme-settings.js` 1.4.2 (bare filenames, not `dist/js/…`).

---

## [8.17.0] — 2026-12-10

**FEAT: "Create redirect" from the 404 log (F2b) — the missing-page report becomes a fix-it tool.**

**In plain English (2026-12-10):** You can now fix a broken link straight from the 404 report by sending it to the right page.

**Child action:** if the site redirects URLs with a plugin or mu-plugin: declare `roci-404-log`, move the rules into Insights → Redirects, and remove the plugin.

**⚠ Sites with a redirects mu-plugin: move its rules into Insights → Redirects at the site's catch-up.** None are in the repos. A plugin or mu-plugin that redirects the same URL on `init`, `parse_request` or `template_redirect` priority 0 runs first and wins; one on `template_redirect` after priority 1 never sees a URL this list redirects.

MINOR. Only sites with `roci-404-log` declared are affected (one site today); without the flag nothing new is loaded, hooked or shown. **No setting changes and no cache purge needed.** New files (all 1.0.0): `inc/404-log/redirects.php`, `inc/404-log/redirects-admin.php`, `inc/404-log/class-roci-redirects-table.php`. Changed: `inc/404-log/404-log.php` 1.2.0, `inc/404-log/class-roci-404-log-table.php` 1.2.0, `inc/insights/insights.php` 1.1.0, `inc/cache-purge.php` 1.0.1 (docblock only).

- **The store.** **New option `roci_redirects`** (autoload off): one rule per source, with `source`, `target`, `type` (301, the default, or 302), `created` (time and user), `hits` and `last_hit`.
  - A **source** is a path from the domain root: leading slash, no domain, no trailing slash (except `/`), no fragment. A query string is kept only when the rule is given one, sorted so parameter order does not matter.
  - A **target** is a same-site path (a full URL on this site, or a path without its leading slash, is turned into one) or an absolute `https://` URL on an allowed host.
- **The handler.** **New `roci_redirect_handle()` on `template_redirect` priority 1:**
  - after Maintenance mode (priority 0, which exits for visitors), so a site in maintenance shows the maintenance page and never a redirect;
  - before the 404 logger (priority 10), so a redirected URL is not logged;
  - archive suppression runs earlier still, in `pre_get_posts`, and only marks the query a 404, so a rule on a suppressed archive URL still redirects.
  - **Exact match** (case-insensitive, percent-decoded; no regex or wildcards). `/old-page`, `/old-page/` and `/old-page?utm=x` all match a `/old-page` rule; a rule with a query matches only that query. The request's query is not passed on.
  - GET and HEAD only, so a form POST is never turned into a GET. Same-site targets go through `wp_safe_redirect()`; an off-site target only while its host is still allowed. `X-Redirect-By: El Rocinante`. No-cache headers, so a deleted rule stops at once. Administrators' hits are not counted, as in the 404 log.
- **Off-site targets.** **New filter `roci_redirect_allowed_hosts( array() )`**. Empty by default, so an off-site target is refused at save time. Checked again when a rule fires.
- **Save guards.** **New `roci_redirect_add( $source, $target, $type )`** refuses, with a message: the same address as source and target; a chain (the target is itself a source, or the source is already another rule's target: one hop only); a source that is a published post or page; the home page; `wp-admin`, `wp-login.php` and `wp-json`; a second rule for the same source; an address with spaces; an `http://` or unlisted off-site target. **New `roci_redirect_delete( $ids )`.** Both purge the page cache with **`roci_purge_page_cache( 'redirect' )`** (a new context), once per action.
- **The 404 log.** Under each URL, **Create redirect** opens the form above the table: the source from the log row (path only; any `?utm=…` is left off so every version redirects), shown read-only; the target with suggestions from the 300 most recently modified published pages and posts, or a typed path; 301 or 302. Once a rule covers a URL, its row shows a **Redirected** badge and "Redirected to {target}". Nothing is written to the log table, so deleting the rule restores the row.
- **New Insights → Redirects** (`roci-insights-redirects`): the rules (old address, new address, type, hits, last hit, created and by whom), Delete as a row action and in bulk, and an **Add redirect** form for rules not from the log. A rule whose source has since become a published page, or whose off-site host is no longer allowed, says so.
- **Security.** Every action checks a nonce (`roci_redirect_add`; `roci_redirect_delete_{id}`; `bulk-roci_redirects`) and `manage_options`. Results show as a one-time notice (transient `roci_redirect_notice_{user}`).
- **New functions:** `roci_redirects()`, `roci_redirect_add()`, `roci_redirect_delete()`, `roci_redirect_match()`, `roci_redirect_normalize_source()`, `roci_redirect_normalize_target()`, `roci_redirect_source_is_content()`, `roci_redirect_allowed_hosts()`, `roci_redirect_handle()`; admin: `roci_redirect_form()`, `roci_redirect_log_panel()`, `roci_redirects_screen()`, `roci_redirects_load()`, `roci_redirect_add_action()`, class `Roci_Redirects_Table`.

**Deploy:** update the parent. Nothing else.

## [8.16.0] — 2026-12-10

**FEAT: review held submissions — release the real ones to your inbox, mark the rest as spam.**

**In plain English (2026-12-10):** You can now review held messages, send the real ones to your inbox with one click, and mark the rest as spam.

**Child action:** none

MINOR. Only sites with `roci-forms` declared are affected. **No setting changes and no cache purge needed** (admin only; the front end is unchanged). New `inc/forms/forms-review.php` 1.0.0. Changed: `inc/forms/forms-cpt.php` 1.5.0, `inc/forms/forms-privacy.php` 1.3.0, `inc/forms/forms-verdict.php` 1.1.0, `inc/forms/forms-loader.php` 1.5.0.

- **New status `spam`.** It lives in `_roci_form_status` like the others (`new` | `read` | `held` | `spam`), with no new post status. `held` now reads "Held" (it read "Held — unverified"); the Verdict column says why.
- **The list screen.**
  - **Views:** All (everything but spam) | Flagged (held) | Passed (new and read) | Spam, each with its count. They combine with the Form filter; Trash still lists everything trashed.
  - **New Verdict column:** "Passed" ("Passed, released" after a release), "Flagged: sent too fast, 3 links" (the 8.15.0 reason labels; a no-JS hold reads "Flagged: no JavaScript"), or "Spam (flagged: …)". The Status column now shows the bare status.
  - **Menu bubble:** Submissions shows the number of held submissions waiting, like Comments. Hidden at 0.
  - **Reset counters:** the "Blocked since…" line gains a link that sets every `roci_forms_blocked` total to zero and the date to now. **New function `roci_forms_reset_blocked()`**; the link is nonced and needs `manage_options`, and is shown only to users who have it.
- **Three review actions**, as row actions, bulk actions and buttons in a new **Review** box on the submission's own screen. Each checks a nonce (row and button: `roci_submission_{action}_{id}`; bulk: core's) and `edit_post` on the submission. Each skips a row it does not apply to, and a notice reports how many changed.
  - **Release** (held only): `_roci_verdict` becomes `pass`, `_roci_verdict_reasons` is kept for the record, **new meta `_roci_released`** = `array( time, user )`, the status becomes `read`, and **the notification is sent now** through the same builder, `roci_send_form_notification()`, without "[Flagged]" or "[Unverified]". **No auto-reply** (a late one reads oddly). **New filter `roci_forms_release_autoreply( false, $post_id, $form_id )`** sends it. If Akismet flagged it, Akismet gets a `submit-ham`. A submission whose form is no longer declared is still mailed, using its stored labels.
  - **Mark as spam** (held only): the status becomes `spam`, **new meta `_roci_spam`** = `array( time, user )`, and it leaves the menu count. With Akismet active and keyed, Akismet gets a `submit-spam`.
  - **Not spam** (spam only): back to `held`, reasons unchanged, `_roci_spam` removed. It can then be released.
  - **Akismet never fails an action.** **New function `roci_forms_akismet_submit( $type, $form, $values, $source )`** returns `sent`, `error` or `off`; the result is kept in **new meta `_roci_akismet_report`** = `array( type, result, time )`. Submissions store no IP address or browser details, so these reports go without them, and Akismet may answer them with an error; the action completes either way.
- **Mark as read** (row and bulk) now changes only a `new` row. A held or spam row keeps its status, so it cannot drop out of review by being read.
- **Spam retention.** **New filter `roci_forms_spam_retention_days( 30 )`**: the daily `roci_forms_cleanup` first deletes spam older than that (200 per run; 0 keeps spam), then applies the site's retention to everything exactly as before. The suggested privacy-policy text adds "Messages marked as spam are deleted after 30 days." while spam is kept for less time than the rest.
- **Internal:** `roci_forms_akismet_params()` (the Akismet fields a submission supplies, shared by the live check and the reports; the live check is unchanged), `roci_submission_verdict_label()`, `roci_submission_reasons()`, `roci_submission_values()`, `roci_submission_form()`, `roci_submission_release()`, `roci_submission_mark_spam()`, `roci_submission_not_spam()`, `roci_submission_count()`, `roci_submissions_waiting()`.

**Deploy:** update the parent. Nothing else.

## [8.15.0] — 2026-12-10

**FEAT: layered pass / flag / block for the forms — suspicious messages are kept aside for review, never thrown away.**

**In plain English (2026-12-10):** Suspicious form messages are now kept aside for you to review instead of landing in your inbox, and real messages are never thrown away.

**Child action:** If the site uses roci-forms: purge the page cache after deploying (forms.js changed).

**⚠ Deploy note: Switching a site needs a Breeze purge (forms.js changed)** (`wp breeze purge --cache=all`). Cached pages keep loading the old forms.js until the purge. Nothing breaks before it: those pages just send no timing, so the "sent too fast" signal stays quiet on them.

MINOR. Only sites with `roci-forms` declared are affected. New `inc/forms/forms-verdict.php` 1.0.0. Changed: `inc/forms/forms-handler.php` 1.5.0, `inc/forms/forms-cpt.php` 1.4.0, `inc/forms/forms-autoreply.php` 1.1.0, `inc/forms/forms-rest.php` 1.3.0, `inc/forms/forms-loader.php` 1.4.0, `inc/forms/forms-privacy.php` 1.2.0, `inc/forms/antibot/class-roci-antibot-recaptcha-v3.php` 1.0.1 (docblock only), `dist/js/forms.js` 1.3.0.

- **Three outcomes.**
  - **Block (unchanged):** the honeypot (silent), the rate limit, a failed bot check. Never stored; counted only, as before.
  - **Flag (new):** stored with the existing "held" status, **not emailed, no auto-reply**, counted as `flagged`. `roci_forms_notify_held` still opts back into email, for held and flagged alike; a flagged email's subject starts "[Flagged]" and the body names the reasons (a no-JS one keeps "[Unverified]").
  - **Pass:** stored, emailed and auto-replied, exactly as in 8.14.0.
  - **The rule:** a new signal only ever flags. It never blocks.
- **The verdict.** **New function `roci_form_verdict( $form, $values, $context )`** runs every signal after the blocks pass and returns `array( 'verdict', 'reasons' )`. **New filter `roci_forms_verdict( $verdict, $reasons, $data, $form_id )`** has the last word: return `pass` (promote a flag), `flag`, or `block` (not stored, counted as `verdict_blocked`, the visitor sees the usual success, and it uses up the sender's rate limit). `$data` carries `values`, `js`, `elapsed`, `score`, `source` and `provider`.
- **The signals.** Each returns a reason slug or nothing. Each has its own on/off filter, **`roci_forms_signal_{slug}( true, $form_id )`**, on by default.
  - `no_js`: an active bot check and no JavaScript, as in 8.13.1.
  - `too_fast`: sent under **`roci_forms_min_seconds( 3, $form_id )`** seconds after the form became interactive. forms.js measures it in the browser and sends **`roci_elapsed_ms`** on both the background and page-POST paths, in an input the script adds. The page markup carries no time, so a cached page is timed from when the visitor loaded it. No measurement (no JS, or a page with the old forms.js) means no signal.
  - `links`: more than **`roci_forms_max_links( 2, $form_id )`** URLs (`http://`, `https://` or `www.`) in the text fields. URL- and email-type fields are not counted.
  - `disallowed`: any field matches Settings → Discussion → **Disallowed Comment Keys**, through core's own `wp_check_comment_disallowed_list()`, so the matching is core's.
  - `akismet`: only when Akismet is active with an API key. One `comment-check` with `comment_type` `contact-form`; "spam" flags. An Akismet error, or no Akismet, never flags.
  - `email_domain`: the email's domain has no MX, A or AAAA record. Each answer is cached for 24 hours (transient `roci_dns_{md5}`); a DNS error counts as a pass and is not cached. **New pre-filter `roci_forms_dns_lookup( null, $domain, $type )`** can answer instead of `dns_get_record()`.
  - `low_score`: a reCAPTCHA v3 score below `ROCI_RECAPTCHA_THRESHOLD` **now flags instead of failing**. A missing score, wrong action, wrong hostname or a timeout still fail, as in 8.14.0. Turning `roci_forms_signal_low_score` off restores 8.14.0's fail. Turnstile has no score.
- **Stored meta.** **New `_roci_verdict`** (`pass` | `flag`) and **`_roci_verdict_reasons`** (an array of slugs; it keeps the reasons on a pass the filter promoted) on every stored submission. `_roci_hold_reason` = `no_js` is still written on a no-JS hold, and `no_js` is also in the reasons. New **`roci_forms_reasons_text()`** turns reasons into plain words ("sent too fast, 3 links").
- **Counters.** `roci_forms_blocked` gains **`flagged`** and **`verdict_blocked`**. The Submissions line reads "Blocked since {date}: honeypot n, failed security check n, rate limited n · Flagged n." (", blocked by a site rule n" appears only once that has happened).
- **Admin (minimal).** The Status column and the submission screen read e.g. "Flagged: sent too fast, 3 links, not emailed", using the existing held display. A flag the filter made with no signal reads "Flagged by a site rule". No-JS holds and rows from before 8.15.0 read as before. The auto-reply's skip reason names the flag.
- **Privacy.** While Akismet is active with a key, the suggested privacy-policy text adds a paragraph saying submissions (name, email, website, message, IP, browser details) are sent to Akismet. The DNS check sends only the domain. Nothing new is stored on the submission besides the verdict.
- **Docs.** `forms-autoreply.php`'s note said "a failed Turnstile"; it now says "a failed bot check".

**Deploy:** update the parent, then purge the page cache (above). No setting changes. Optional: fill Settings → Discussion → Disallowed Comment Keys; install Akismet with a key to add its check.

## [8.14.0] — 2026-12-10

**FEAT: the forms' bot check is now a choice of provider — Cloudflare Turnstile (the default), Google reCAPTCHA v3, or none.**

**In plain English (2026-12-10):** Forms can now use Google reCAPTCHA instead of Cloudflare Turnstile if a site needs it; nothing changes on sites already using Turnstile.

**Child action:** if the child overrides `template-parts/form.php`: print the `antibot` arg after the honeypot and call `roci_antibot_enqueue()`.

MINOR. Only sites with `roci-forms` declared are affected. **No setting changes and no cache purge needed:** with `ROCI_ANTIBOT_PROVIDER` unset, the form markup, the enqueued scripts and every check behave exactly as in 8.13.1, and Turnstile keeps its `cf-turnstile-response` field and `roci-form-{id}` action, so cached pages keep working.

New files (all 1.0.0): `inc/forms/antibot/antibot.php`, `class-roci-antibot-turnstile.php`, `class-roci-antibot-recaptcha-v3.php`, `class-roci-antibot-none.php`. Changed: `inc/forms/forms-handler.php` 1.4.0, `inc/forms/forms-loader.php` 1.3.0, `inc/forms/forms-render.php` 1.3.0, `inc/forms/forms-rest.php` 1.2.0, `inc/forms/forms-cpt.php` 1.3.0, `inc/forms/forms-privacy.php` 1.1.0, `template-parts/form.php` 1.1.0, `dist/js/forms.js` 1.2.0.

- **Choosing the provider.** **New constant `ROCI_ANTIBOT_PROVIDER`** (wp-config.php): `turnstile`, `recaptcha_v3` or `none`.
  - Unset or `''` = `turnstile`, including "no keys, no check".
  - **New filter `roci_antibot_provider( $id )`** changes it in code.
  - An unknown value falls back to `turnstile`, and each `manage_options` user sees a one-time notice naming the value (remembered per user in the user meta `roci_antibot_notice`).
  - `none` = no bot check. The honeypot, field checks and rate limit still run, and a no-JS submission is an ordinary one (stored and emailed), as on a site without keys.
- **The provider layer.** **New interface `Roci_Antibot_Provider`**: `is_active()` (keys present), `enqueue()`, `markup( $form_id )`, `token_from_request()`, `verify( $token, $form_id )` → `array( 'ok', 'reason', 'score' )`, plus `id()`, `label()` and `message()`. **New functions** `roci_antibot_provider()`, `roci_antibot()` (the active provider object), `roci_antibot_enqueue()` and `roci_antibot_providers()`.
  - `roci_process_form_submission()` runs the active provider's check. The page POST and the REST submit both read the token through the provider.
  - Turnstile's code moved into `Roci_Antibot_Turnstile` unchanged: hostname and action checks, 5 s timeout, fail-closed, rate-limit counting. `roci_verify_turnstile()` and `roci_forms_turnstile_hostnames()` remain, as wrappers.
- **Google reCAPTCHA v3.** **New constants `ROCI_RECAPTCHA_SITE_KEY`, `ROCI_RECAPTCHA_SECRET_KEY` and `ROCI_RECAPTCHA_THRESHOLD`** (default `0.5`), read only with `ROCI_ANTIBOT_PROVIDER` `recaptcha_v3`. Without both keys there is no check, like Turnstile without keys.
  - The browser script `https://www.google.com/recaptcha/api.js?render={site key}` (handle `el-rocinante-recaptcha`, deferred) loads on form pages only.
  - The form carries a hidden `roci_recaptcha_token` field. forms.js fills it **at submit time** with `grecaptcha.execute()`, using the action from the **new helper `roci_recaptcha_action()`** (`roci_form_{id}`, reduced to reCAPTCHA's letters, digits, `/` and `_`). This happens on both the background (REST) submit and the page POST; a page POST after a failed background send gets a fresh token. forms.js waits up to 8 s for reCAPTCHA to load; if it doesn't, the form is sent without a token and the visitor is asked to reload.
  - The server checks success, hostname, action and **score ≥ threshold** (a score equal to the threshold passes). A lower score is a failed check: the message says so, it counts toward the rate limit and `antibot_failed` goes up by 1. Same 5 s timeout and fail-closed rule as Turnstile.
  - Google's reCAPTCHA badge shows on form pages (Google's terms require the badge, or their notice text, on the page).
- **Provider-neutral filters.** **New `roci_antibot_timeout( 5, $provider )` and `roci_antibot_allowed_hostnames( $hosts, $form_id, $provider )`** apply to every provider. On Turnstile, `roci_turnstile_timeout` and `roci_turnstile_allowed_hostnames` run **after** them, so hooks written for 8.13.1 still have the last word.
- **The held rule covers any active provider.** No JavaScript + an active check = held, not emailed, no auto-reply; `roci_forms_notify_held` still opts back in.
- **Counter change.** In `roci_forms_blocked`, `turnstile_failed` is now **`antibot_failed`** and counts failures from any provider. `roci_forms_blocked()` still reads the old key and adds it in, so 8.13.1 counts carry over; the next write stores `antibot_failed` only. The Submissions line ("failed security check {n}") is unchanged in wording. `roci_forms_count_blocked( 'turnstile_failed' )` still counts.
- **The form part.** New args **`antibot`** (the active provider's escaped markup) and **`provider`** (its id). The part prints `antibot` after the honeypot and calls `roci_antibot_enqueue()`. `site_key` still carries Turnstile's key **only while Turnstile is the provider**, so an override written before 8.14.0 keeps working on Turnstile.
- **Admin and privacy text follow the provider.**
  - Integrations → Forms names the active provider and its constants (`none` shows "Off").
  - The Submissions key reminder covers Turnstile or reCAPTCHA, and shows nothing for `none`.
  - The suggested privacy-policy paragraph names Cloudflare Turnstile (unchanged), Google reCAPTCHA, or nothing.

**Deploy:** update the parent. Nothing else on Turnstile sites. To switch a site to reCAPTCHA v3: create a v3 key for the site's domain, add the three `ROCI_RECAPTCHA_*` lines and `define( 'ROCI_ANTIBOT_PROVIDER', 'recaptcha_v3' );` to wp-config.php, then purge the page cache (`wp breeze purge --cache=all`), because cached pages still carry the Turnstile widget.

## [8.13.1] — 2026-12-10

**FIX: forms hardening — held submissions stay out of the inbox, one rate limit per sender, a stricter Turnstile check, blocked-attempt counters.**

**In plain English (2026-12-10):** Spam bots that skip the security check no longer reach your inbox, failed attempts now count against the sender's limit, and the form screen shows how much spam was blocked.

**Child action:** If the child overrides template-parts/form.php: print roci_forms_turnstile_action( $form_id ) as the Turnstile widget's data-action. If the site uses roci-forms: purge the page cache after deploying.

**⚠ Deploy note: purge the page cache after updating** (`wp breeze purge --cache=all`). The Turnstile widget's action changed to `roci-form-{id}`, and the server now requires it. A page cached before the update still carries the old action, so its JavaScript submissions fail the security check until the cache is purged.

PATCH. `inc/forms/forms-handler.php` 1.3.1, `inc/forms/forms-cpt.php` 1.2.1, `inc/forms/forms-loader.php` 1.2.1, `template-parts/form.php` 1.0.2. Only sites with `roci-forms` declared are affected.

- **Held submissions are not emailed (sites WITH Turnstile keys).** A submission with no JavaScript and no token is still stored as held, but it sends no notification and no auto-reply. It is visible in the admin only.
  - **New meta `_roci_hold_reason`** = `no_js` on a held submission.
  - **`_roci_mail_status` gains `skipped`** (held, deliberately not mailed). `_roci_form_mailed` stays `'0'`.
  - **New filter `roci_forms_notify_held( false, $post_id, $form_id )`.** Return true to mail held submissions "[Unverified]", as in 8.13.0. The auto-reply stays off for held submissions either way.
  - **Admin:** the Status column and the submission screen read "Held: no JavaScript, not emailed" ("Held: no JavaScript" when mailed through the filter); the Mail column reads "Notification: Not sent (held)". Submissions held before 8.13.1 keep "Held — unverified".
  - **Sites without Turnstile keys are unchanged.** There is no held state there; a no-JS submission is stored as new and emailed, byte-identical to 8.13.0.
  - `roci_form_submitted` is unchanged: it still fires for every stored submission, held ones included, after storage, mail and auto-reply.
- **Rate limit: one per IP across every form.** `roci_form_rate_key()` drops the form ID, so 5 submissions per 10 minutes counts all forms together (was 5 per form). `roci_form_rate_limit` still sets the limit; its `$form_id` is the form being sent.
  - **Failed Turnstile checks count toward it**, so spraying tokens runs into the limit. Field errors, a missing token and the honeypot do not count.
  - **Two storage paths.** With a persistent object cache (`wp_using_ext_object_cache()`, e.g. Object Cache Pro), the count is `wp_cache_add( $key, 0, 'roci_forms_rl', $window )` then `wp_cache_incr()`: atomic, fixed window. Otherwise the 8.13.0 transient (read then write, not atomic).
- **Turnstile verification is stricter.** `roci_verify_turnstile( $token, $secret, $form_id = '' )`:
  - **Timeout 5 seconds** (was 10). **New filter `roci_turnstile_timeout`** (minimum 1).
  - **The response's `hostname` must be the site's host, with or without `www.`.** **New filter `roci_turnstile_allowed_hostnames( $hosts, $form_id )`**, for a staging host or Cloudflare's test keys.
  - **The response's `action` must equal `roci_forms_turnstile_action( $form_id )`** (new helper: `roci-form-{id}`, reduced to Cloudflare's letters, digits, `-` and `_`, at most 32). The form part prints the same value as `data-action`. A child that overrides `template-parts/form.php` must print it too.
  - A missing hostname or action, or a mismatch, is a failed check. An unreachable Cloudflare is still a failed check (fail-closed).
- **Blocked counters.** **New option `roci_forms_blocked`** (autoload off): counts for `honeypot`, `turnstile_failed` and `rate_limited`, the time counting started and each type's last hit. No submission is stored and nothing is mailed for these. Totals only: no IP, no email, no text. The Submissions list shows one line above it: "Blocked since {date}: honeypot {n}, failed security check {n}, rate limited {n}." No reset UI; `wp option delete roci_forms_blocked` resets it. The counters are read then written, so two simultaneous hits may count as one.

**Deploy:** update the parent, then purge the page cache (above). No setting changes.

## [8.13.0] — 2026-12-10

**FEAT: standard security headers, sent from PHP on every site; accurate Design-tab notes.**

**In plain English (2026-12-10):** Every site now sends standard security headers that help browsers block clickjacking and other common attacks.

**Child action:** if the site has a security-headers mu-plugin: delete it (the theme sends the same headers now).

**⚠ Release note — a site that runs the security-headers mu-plugin: after updating to 8.13.0, delete `wp-content/mu-plugins/roci-security-headers.php`.** The theme now sends the same headers. Until the file is deleted, the theme sends with replace = true, so a header the mu-plugin set first is replaced, not repeated.

MINOR. New `inc/security-headers.php` 1.0.0; `functions.php` 1.27.0 (requires it with the always-on includes), `inc/theme-settings/tabs/tab-design.php` 2.1.2 (labels only).

- **The headers.** `roci_send_security_headers()` runs on `send_headers` (front end) and `login_init` (wp-login.php). It sends each header with replace = true, then calls `header_remove( 'X-Powered-By' )`. The defaults:
  - `Referrer-Policy: strict-origin-when-cross-origin`. Other sites see the origin only.
  - `Permissions-Policy: camera=(), microphone=(), geolocation=(), usb=()`. Those APIs are off for the page and its embeds (a Google Maps embed loses its "your location" button).
  - `Cross-Origin-Opener-Policy: same-origin-allow-popups`. A page from another site can't reach back through `window.opener`; this site's own popups still work.
  - `Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; upgrade-insecure-requests`. This covers clickjacking, `<base>` hijacking, plugin objects and mixed content. **No `script-src`**, so inline scripts, analytics and embeds are unaffected.
  - `X-Content-Type-Options: nosniff`.
- **New function `roci_security_headers()`**: the list (name => value), through the **new filter `roci_security_headers`**. With the filter you can add a header, change a value, or blank one (`''`) so it isn't sent.
- **New constant `ROCI_SECURITY_HEADERS`** (wp-config.php, optional): undefined or true means on; `false` sends nothing and leaves X-Powered-By alone.
- **Does nothing once output has started** (`headers_sent()`).
- **No HSTS**, deliberately. It pins a domain to HTTPS for months and belongs at the server or CDN.
- **Where the headers don't reach:**
  - Static files served by Nginx or Apache.
  - Responses that answer before `send_headers`: REST, `/llms.txt` and the IndexNow key file.
  - wp-admin, which sends core's own X-Frame-Options.
  - roci-standby, a separate theme. The parent's Maintenance page does get them.
- **Design tab (A6 follow-up).**
  - Header Style and Sticky Header are read on every site (they add body classes). That section's note is now "Adds a body class on every site; the child theme decides how it looks." instead of the client-editing line.
  - Each brand colour group gains "Set in code. Used by the maintenance page and the admin colours."
  - Backgrounds, Typography and Buttons keep the client-editing line.
  - No field, key or behaviour changed.

**Deploy:** parent first, then, on any site that has it, delete the mu-plugin (above). No setting changes. Check with securityheaders.com or `curl -I` on a page and on `/wp-login.php`.

## [8.12.4] — 2026-12-10

**FIX: the theme's SEO output steps aside for an SEO plugin; the logo always saves with Theme Settings; the sanitizer file warns about new fields.**

**In plain English (2026-12-10):** If an SEO plugin is ever installed, the theme steps aside instead of doubling up, and the logo now always saves with the rest of Theme Settings.

**Child action:** none

PATCH. New `inc/seo-plugins.php` 1.0.0; `header.php` 2.11.0, `functions.php` 1.26.0, `inc/helpers.php` 1.26.0, `inc/theme-settings/settings-page.php` 1.4.0, `inc/theme-settings/settings-ajax.php` 1.2.0, `inc/theme-settings/settings-sanitize.php` 1.17.1 (docblock only).

- **SEO-plugin guard (A3).** The parent's SEO output was unconditional, so with Yoast, Rank Math, SEOPress, AIOSEO or The SEO Framework installed every tag and JSON-LD node printed twice.
  - **New function `roci_seo_plugin_active()`** (`inc/seo-plugins.php`, required from `functions.php`). True when any of `WPSEO_VERSION`, `RANK_MATH_VERSION`, `SEOPRESS_VERSION`, `AIOSEO_VERSION`, `THE_SEO_FRAMEWORK_VERSION` is defined. Asked at call time, not memoized.
  - **New filter `roci_seo_plugins`**: the list, `array( constant => plugin name )`. A non-array return is no plugins.
  - **New filter `roci_seo_plugin_active`**: the result, last word. Args: `( $active, $found )`, `$found` the matched constant => name pairs. A site forces either way here.
  - **While true:**
    - `header.php` runs and prints none of its SEO block: description, robots, canonical, hreflang, Open Graph, `article:*` times, Twitter Card, the pasted `roci_schema_json`, the site-level business node, WebSite, and the BlogPosting + Person `@graph`.
    - `jw_faq_schema()` prints no FAQPage. The visible FAQ still renders.
    - The `pre_get_document_title` override returns the title untouched, so core and the plugin build the `<title>`.
    - Core's `wp_robots` and `rel_canonical` stay hooked. They used to be unhooked at file load; now the new `roci_seo_core_head_unhook()` removes them on `wp`, and only while no SEO plugin is active.
  - **Untouched:**
    - Every non-SEO head output: hero preload, pre-paint script, loader CSS, colour-scheme meta, analytics and custom scripts, the void-tag cleanup.
    - The XML sitemap filters.
    - llms.txt and IndexNow.
    - The SEO, Schema and FAQ meta boxes (their values are not printed).
  - **Admin notice** for `manage_options` users on the Dashboard and Theme Settings while the guard is on: "An SEO plugin is active, so El Rocinante's SEO output is switched off. Theme Settings → SEO and the page SEO fields are not used while it's active." Dismissed per user (user meta `roci_seo_plugin_notice_dismissed`, nonce'd link).
  - **No SEO plugin: byte-identical to 8.12.3.** The same holds with a plugin's constant defined while `roci_seo_plugin_active` returns `false`.
- **Logo save (A4).** `custom_logo` is a theme mod, saved over AJAX. That request was fire-and-forget on every `<form>` on the screen while the page navigated to `options.php`, so the logo could silently not save.
  - Now bound to the Theme Settings form (`#roci-settings-form`) only.
  - Logo unchanged (or not the Site Identity tab): normal submit, no AJAX.
  - Logo changed: the submit is held until the AJAX save answers, then the form is submitted again with the same submitter (`requestSubmit()`, or a hidden copy of the submitter's name and value).
  - Save failed: the form still submits. An inline error shows at once, and again after the redirect (`roci_logo_error` on the form's referer): "The logo did not save. Your other settings were submitted; choose the logo again and save."
  - `roci_ajax_save_custom_logo()` answers `wp_send_json_success()` (was an empty `wp_die()`), so success and failure can be told apart.
- **Sanitizer warning (A5).** `settings-sanitize.php` opens with a loud docblock: every `roci_sanitize_{tab}()` rebuilds its row from scratch, so a field must go into its tab's sanitizer in the same commit or the first save of the tab erases it. It shows the pattern with the Design tab's `body_font`. No code change.
**Deploy:** parent only. No setting changes. To test the guard on a site without an SEO plugin: `add_filter( 'roci_seo_plugin_active', '__return_true' );`.

## [8.12.3] — 2026-12-10

**FIX: the robots meta carries `max-image-preview:large` on indexable pages, and `og:type` is `article` only where the article schema applies.**

**In plain English (2026-12-10):** Google can now show large image previews from your pages, and tour and charter pages are no longer labelled as blog articles when shared.

**Child action:** none

PATCH. `header.php` 2.10.0, `inc/metabox/metabox-seo-fields.php` 1.7.0, `inc/schema/article-schema.php` 1.2.1 (docblock only).

- **Robots (A1).** `functions.php` unhooks core's `wp_robots()`, and with it core's `max-image-preview:large`, so every site lost large image previews in Google Search and Discover.
  - New helper `roci_robots_meta_content( $post_id, $robots )`, beside `roci_effective_robots()`. `header.php` prints it in `<meta name="robots">`.
  - When the effective value is **indexable** (contains `index` and not `noindex`, case-insensitive), it appends the extra directives, each after `", "`. Otherwise it returns the value unchanged and the filter is not called.
  - **New filter `roci_robots_extra_directives`**. Args: `( $directives, $post_id, $robots )`, default `array( 'max-image-preview:large' )`. Non-string and empty entries are dropped. A directive whose name is already in the value is skipped. **`array()` prints exactly the 8.12.2 value.**
  - **`roci_effective_robots()` is unchanged**, so IndexNow's and llms.txt's `noindex` checks read the same bare value.
  - **noindex routes are byte-identical to 8.12.2:** search, 404, `blog_public` = 0, and a per-page noindex.
  - The parent's only `X-Robots-Tag` headers (llms.txt, maintenance 503) are noindex, so they are untouched.
- **og:type (A2).** It was `is_single() ? 'article' : 'website'`, so a CPT single (a tour, a charter, a case study) said `article` with no `article:*` tags and no BlogPosting.
  - Now `article` only when `roci_is_article_route()` is true. That is the same test the BlogPosting node and the `article:published_time` / `article:modified_time` tags use: singular, with the post type in `roci_article_schema_post_types()` (default `post`). So the three always appear together. Everything else is `website`.
  - **New filter `roci_og_type`**. Args: `( $type, $post_id )`, the last word. An empty or non-string return falls back to the default.
  - **The article:* tags keep their condition** (`roci_is_article_route()`), now computed once, above the Open Graph block.
- **Children:** no change needed. None overrides `header.php`, and none prints its own `og:type` or robots meta, adds `max-image-preview`, or hooks `wp_robots` or `roci_article_schema_post_types`. A child that wants its CPT treated as an article adds it to `roci_article_schema_post_types` (BlogPosting, article:* and og:type follow together). One that only wants another og:type uses `roci_og_type`.

**Deploy:** parent only. No setting changes.

## [8.12.2] — 2026-12-10

**FIX: page-cache purges work on any host (Breeze + Varnish on Cloudways), the 404 log sends its own no-cache, and IndexNow accepts a supplied key.**

**In plain English (2026-12-10):** Turning maintenance mode or dark mode on or off now clears the page cache on the new hosting, so visitors see the change right away.

**Child action:** replace any `litespeed_purge_all` / `litespeed_purge_url` call in the child with `roci_purge_page_cache()` (or hook the `roci_purge_page_cache` action).

PATCH. Every site now runs on Cloudways (Nginx, Breeze 2.6.6 + Varnish, Object Cache Pro), where every `litespeed_*` action is a silent no-op.

- **New: `roci_purge_page_cache( string $context = 'all' )`**, in the new always-loaded `inc/cache-purge.php` 1.0.0 (required from `functions.php` 1.25.1, before llms.txt and maintenance mode). It fires, in order:
  1. `litespeed_purge_all` (kept for any LiteSpeed host);
  2. `breeze_clear_all_cache`;
  3. `breeze_clear_varnish`;
  4. **new action `roci_purge_page_cache( $context )`**, so a child or a site mu-plugin can add its own purge.
  - Both Breeze action names were verified on Breeze 2.6.6 (2026-12-10).
  - The parent's context values: `'maintenance'`, `'dark-mode'`, `'llms-txt'`; `'all'` is the default.
- **The three LiteSpeed-only purges now call it:**
  - Maintenance mode switched on or off (`update_option_roci_maintenance` / `add_option_roci_maintenance`): `'maintenance'` (`inc/maintenance-mode.php` 1.3.2). A message-only change still does not purge.
  - The colour mode changed (`update_option_roci_design`): `'dark-mode'` (`inc/dark-mode.php` 1.0.1).
  - Theme Settings → SEO saved (`roci_llms_txt_purge()`): `'llms-txt'` (`inc/llms-txt.php` 1.0.1). This is now a **full** purge instead of LiteSpeed's per-URL `litespeed_purge_url`; SEO saves are rare.
  - No other `litespeed_purge_*` call remains in the parent; the only one is inside the helper.
- **404 log** (`inc/404-log/404-log.php` 1.1.1): `roci_404_log_record()` sends `nocache_headers()` (when headers are not yet sent) on every 404, before the record step, so a repeat 404 reaches PHP on any page cache. The `litespeed_control_set_nocache` call stays.
- **IndexNow key** (`inc/indexnow.php` 1.2.0). `roci_indexnow_key()` takes the first valid source:
  1. **new constant `ROCI_INDEXNOW_KEY`** (wp-config.php);
  2. **new filter `roci_indexnow_key`**, which receives the stored option value;
  3. the stored option `roci_indexnow_key`;
  4. a newly generated key (`bin2hex( random_bytes( 16 ) )`), saved to the option as before.
  - Validation is the IndexNow spec, `^[A-Za-z0-9-]{8,128}$`, everywhere (was 32 lowercase hex only). An invalid constant or filter value is ignored (the next source is tried) and never saved. A supplied key (constant or filter) is never written to the option.
  - The key file route matches `^([A-Za-z0-9-]{8,128})\.txt$` and serves only the effective key, without generating one. Any other `.txt` falls through to WordPress untouched; `/llms.txt` is unaffected.
  - A stored 32-hex key keeps working unchanged. A physical `{key}.txt` in the site root is answered by Nginx before WordPress, so a manual key file keeps working; set `ROCI_INDEXNOW_KEY` to the same key so the pings name it.
- **Wording only, no behaviour change:** LiteSpeed-specific comments made host-neutral ("page cache (Breeze/Varnish, LiteSpeed)", "server terminal (SSH)") in `functions.php` 1.25.1, `inc/404-log/404-log.php`, `inc/stats/stats.php` 1.1.1, `inc/maintenance-mode.php`, `inc/llms-txt.php`, `inc/dark-mode.php`, `inc/helpers.php` 1.25.1 and `template-parts/loader.php` 1.5.1. The three wording-only files keep their `Updated:` date (the format-only carve-out). The `X-LiteSpeed-Cache-Control` headers and `litespeed_control_set_nocache` calls stay: they are harmless and portable.
- **Children:** no change needed. A child that fires `litespeed_purge_all` itself (the tide/weather purges) can call `roci_purge_page_cache()` instead.

**Deploy:** parent only. No setting changes.

## [8.12.1] — 2026-12-10

**FIX: the Git Updater branch header is `Primary Branch: main`, not `GitHub Branch: main`.**

**In plain English (2026-12-10):** Fixes theme updates failing on some sites because the updater looked for the wrong branch.

**Child action:** If Git Updater reports 'No commit found for the ref master': change the installed wp-content/themes/el-rocinante/style.css header to `Primary Branch: main` once, then run `wp git-updater cache delete` and Refresh Cache in the browser (Settings → Git Updater) before updating (site step, no theme change).

PATCH. `style.css` header only; no code change.

- **The symptom:** every site logged `el-rocinante:master - No commit found for the ref master`. Git Updater no longer reads the `GitHub Branch:` header, so it fell back to its default branch, `master`, which this repo does not have (its branch is `main`).
- **The fix:** `GitHub Branch: main` → `Primary Branch: main`, on the same line, directly under `GitHub Theme URI`. Nothing else in the header changed except `Version`.
- **Matches roci-standby,** which has used `Primary Branch: main` since 1.0.0.
- **Children:** no change. No child `style.css` carries Git Updater headers.

**Deploy:** parent only (`style.css`). A site still stuck on the old header may need a one-time manual update (or Git Updater's "Refresh Cache") before it reads the new one.

## [8.12.0] — 2026-11-21

**FEAT: the site-level business node carries `areaServed`, from Theme Settings → Business → Areas Served.**

**In plain English (2026-11-21):** You can now tell search engines which region and country your business serves, right from Theme Settings.

**Child action:** none

MINOR (a new settings group and a new schema property; nothing changes until it is filled). `header.php` 2.9.0, `inc/theme-settings/tabs/tab-business.php` 1.11.0, `inc/theme-settings/settings-sanitize.php` 1.17.0.

- **The settings:** a new "Areas Served" group, after Business Information. Help text: "Where you serve customers. Leave empty to omit. The town is already in your address."
  - **Region** (text, e.g. "Guanacaste"), key `area_served_region`.
  - **Country** (text, e.g. "Costa Rica"), key `area_served_country`. A name, not the 2-letter code the address's Country takes.
  - **Extra regions** (textarea, one per line, optional, all in the same country), key `area_served_extra`.
  - These are separate from the address's State / Province / Region and Country. Those say where the business is; these say where it serves.
- **The sanitizer** (`roci_sanitize_business()`, which rebuilds the row from scratch) lists all three:
  - Region and Country go through `sanitize_text_field()`.
  - Extra regions are stored as a **list**. The raw textarea is split on line breaks before sanitizing (`sanitize_text_field()` on the whole string would fold the lines into one). Each line goes through `sanitize_text_field()`; empty lines are dropped. Lines are deduped case-insensitively, keeping the first spelling, and a line equal to the Region counts as a repeat. The list is capped at 20. A non-string value stores `array()`.
  - **Every existing Business key survives:** the harness ran the 8.11.3 and 8.12.0 sanitizers on the same POST (all 22 existing keys, hours, amenities, rooms, pets and a map embed), with and without the new fields. The 22 values are identical; the only change is the three new keys.
- **The schema:** `areaServed` is added to the site-level node **before `roci_schema_data`**, so a child changes or removes it there (no new filter: `roci_schema_data` is the node's filter). The order is the Region, then each extra region, then the Country:
  - each region: `{ "@type": "AdministrativeArea", "name": …, "containedInPlace": { "@type": "Country", "name": <Country> } }`, with `containedInPlace` omitted when Country is empty;
  - the Country: `{ "@type": "Country", "name": … }`.
  - It's added only when at least one field is filled. With all three empty the key is never set, and the node is **byte-identical to 8.11.3**.
  - No towns (the town is in `address.addressLocality`). A region repeated in stored data is published once (a guard for data the sanitizer didn't write).
  - It uses the same encoding and escaping as the rest of the node: the stored values, `wp_json_encode( …, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )`, and the `</` → `<\/` rewrite.
  - It's valid on every built-in `@type`: `areaServed` is an Organization property, and LocalBusiness is an Organization.
- **Children inherit it.** No child change is needed; a child fills the three fields, or adjusts the key in `roci_schema_data`.
- **Checked** (`php -l` clean on all three files; a harness running the real node block cut out of the 8.11.3 and 8.12.0 `header.php`, and the real sanitizer):
  - All empty: byte-identical to the 8.11.3 node (1,331 bytes, every other key populated).
  - Region + Country: exactly the two nodes above (Guanacaste in Costa Rica, then Costa Rica).
  - Country only: one Country node.
  - Region only: one AdministrativeArea, no `containedInPlace`.
  - Extra regions with blanks and repeats: "Puntarenas / (blank) / (spaces) / ␠Alajuela␠ / puntarenas / GUANACASTE / Alajuela" saves as `["Puntarenas","Alajuela"]`, then Guanacaste, Puntarenas, Alajuela (each in Costa Rica), then Costa Rica. 25 lines typed keeps 20.
  - A `roci_schema_data` callback unsetting `areaServed`: byte-identical to the 8.11.3 node.
  - In every case, every other key of the node is identical to 8.11.3.

CONVENTIONS: schema outputs block 2 (`areaServed`), the Business settings keys, and `roci_schema_data` as the place to adjust it.

**Deploy:** parent only (`header.php`, `inc/theme-settings/tabs/tab-business.php`, `inc/theme-settings/settings-sanitize.php`, `style.css`). Then fill Theme Settings → Business → Areas Served on each site that wants it.

## [8.11.3] — 2026-11-21

**FEAT: the Twitter Card carries the image's alt text (`twitter:image:alt`).**

**In plain English (2026-11-21):** Shared links on X (Twitter) now carry the image description, the same as on Facebook and LinkedIn.

**Child action:** none

PATCH. `<head>` only (`header.php` 2.8.1).

- **The tag:** `<meta name="twitter:image:alt" content="…">`, printed directly after `twitter:image`.
- **Same value, same escaping as `og:image:alt`:** `$roci_og_image_alt` through `esc_attr()`. That value's chain is unchanged: the typed OG Image Alt field, then the winning image's own alt text, then the meta description, then the title.
- **When:** only when `twitter:image` prints (inside the same image test) **and** the alt is non-empty after `trim()`. No image means neither tag; an image with no alt means `twitter:image` alone. Never `content=""`; the file's no-empty-content rule (2.2.1) now lists it.
- **Children inherit it.** No child prints its own `twitter:*` tags or defines `header.php` (checked: every child and the Boilerplate; every match is a comment about the parent's tags). **No child change is needed.** The only requirement is the existing rule: alt text on every OG image and featured image.
- **Checked** (a harness running the real Open Graph + Twitter Card blocks cut out of `header.php`):
  - Image + alt → `twitter:image` then `twitter:image:alt` on the next line, with a value identical to `og:image:alt` (`&`, `"` and `<` escaped the same way).
  - Image, alt only whitespace → `twitter:image` and no `:alt` tag; no `content=""` anywhere.
  - No image → `twitter:card` "summary" and neither image tag.
  - `php -l` is clean.
- Every other head tag is byte-identical.

**Deploy:** parent only (`header.php`, `style.css`). No child change is needed.

## [8.11.2] — 2026-11-19

**FIX: the XML sitemap no longer lists pages and posts set to noindex.**

**In plain English (2026-11-19):** Pages you've told search engines not to index (like a privacy policy set to "No Index") are no longer listed in your sitemap.

**Child action:** none

PATCH. Sitemap only (`inc/sitemap.php` 1.2.0).

- **The rule:** a post or page whose `roci_robots` starts with `noindex` ("noindex, follow" or "noindex, nofollow") is left out. One with no `roci_robots` row, or any other value, stays.
- **How:** `roci_sitemap_skip_noindex()` on `wp_sitemaps_posts_query_args`, priority 20.
  - It adds the meta clause `roci_robots NOT EXISTS OR roci_robots NOT REGEXP '^noindex'`.
  - **Not `NOT LIKE`:** core wraps a LIKE value in `%` on both sides, which would test "contains", not "starts with".
  - **No lost or doubled posts:** with a `NOT EXISTS` in the OR, core turns every meta JOIN into a LEFT JOIN and groups by post ID.
- **Merged, never replaced:** an existing `meta_query` (a child's own sitemap rule) is kept and ANDed with the new clause.
  - Priority 20 means a child callback at the default 10 that **sets** `meta_query` outright (one child's permission gate does) runs first and is merged too.
  - Every other query arg is untouched.
- **Pagination follows:** core uses the same filtered args for each sitemap page and for the index's page count (`get_url_list()` and `get_max_num_pages()` share `get_posts_query_args()`).
- **Which post types are listed** is unchanged: `wp_sitemaps_post_types` + `roci_sitemap_post_types`.
- **A site with no noindexed entry** gets the same URLs in the same order (core's ID ascending), so the same sitemap.
- **Checked** (a harness running the real `inc/sitemap.php` through the hook order):
  - With no `meta_query` → the clause alone.
  - A child's single clause at 10 → `AND( child, clause )`.
  - A child's own OR group → kept whole, ANDed.
  - Core's other args are identical.
  - The post-type allowlist still returns `post`, `page`.
  - `php -l` is clean.
- **On staging:** core serves no sitemap while `blog_public` is 0 (`/wp-sitemap.xml` is a 404 there), so the URL lists are checked with wp-cli. It builds core's posts provider directly, which runs the same filters.

**Deploy:** parent only. No child change is needed.

## [8.11.1] — 2026-11-19

**FIX: the PHP warning `Undefined array key "action"` on Theme Settings → Maintenance is gone. The tab looks and works exactly as before.**

**In plain English (2026-11-19):** The Maintenance tab no longer triggers a hidden PHP warning; nothing you see on it changes.

**Child action:** none

PATCH. Admin only; no front-end change.

- **The cause:** three Standby status rows had no `action` key: Default theme, Brand snapshot, and the Active theme row (shown only while roci-standby is active). The tab's `wp_list_pluck( $roci_rows, 'action' )` read the key on every row, so a normal site logged the warning twice and a site running on standby three times (Query Monitor on a staging site, 8.11.0).
- **The fix, at the source and at the reader:**
  - **Source:** `roci_standby_status()` gives every row `action` and `button`, `''` when the row has no install button (`inc/maintenance-mode.php` 1.3.1).
  - **Reader:** the tab tests for buttons with `array_column()`, which skips a row without the key instead of warning (`inc/theme-settings/tabs/tab-maintenance.php` 1.1.1).
- **Verified:** the tab was rendered with 8.11.0 and 8.11.1 in four states:
  - all set up;
  - everything missing (the Install roci-standby button shows);
  - drop-in out of date + default theme wrong + files not writable (the by-hand note shows);
  - roci-standby active (five rows).

  8.11.0 logged 2, 2, 2 and 3 warnings; 8.11.1 logs 0 in every state, and the HTML is byte-identical in all four.

## [8.11.0] — 2026-11-19

**FEAT: two schema links. Every BlogPosting now says which site it belongs to (`isPartOf` → the WebSite node), and the site-level business node points to its map (`hasMap`).**

**In plain English (2026-11-19):** Search engines now see that every blog post belongs to your site, and your business listing points to your map.

**Child action:** if a `roci_schema_data` callback sets a non-Place `@type`: unset `hasMap` there.

MINOR. JSON-LD only; no visible change. No new filter or action (the catalogue count is unchanged).

### BlogPosting `isPartOf` (`inc/schema/article-schema.php` 1.2.0, `header.php` 2.8.0)

- `"isPartOf": { "@id": "https://example.com/#website" }`, the last key of the BlogPosting, set **before** `roci_article_schema`, so a child can still change or remove it.
- **Only when the WebSite node actually printed.** `header.php` records the WebSite node's `@id` right after `roci_website_schema` runs, through the new internal `roci_website_schema_id()`; the article builder reads it.
  - `roci_website_schema` returning empty, or a node without a string `@id`: no `isPartOf`, and the article JSON is byte-identical to 8.10.0.
  - A filter that changed the WebSite `@id`: `isPartOf` follows it.
  - **The edge:** `roci_get_article_schema()` called before the WebSite block has run (a child asking before `wp_head`) gets no `isPartOf`. Unknown is treated as absent, never a reference that might not resolve.

### Business `hasMap` (`header.php` 2.8.0)

- `roci_maps_link_url()` (Business → Open in Google Maps link) when set, else `roci_maps_embed_url()` (Business → Map embed URL), else omitted. Placed right after `geo`; added before `roci_schema_data`, which can change or remove it.
- **A Place property.** Every built-in type is a Place subtype: `["LocalBusiness","Organization"]`, `["LodgingBusiness","Organization"]`, `["Restaurant","Organization"]` and `["TouristAttraction","LocalBusiness"]`. A child type mapped to a lone `Organization` never gets `hasMap`; any other non-Place child type unsets it in `roci_schema_data`, as with `openingHoursSpecification`.
- **A site with neither maps field set prints byte-identical business JSON.**

### Verified

A side-by-side render of HEAD (8.10.0) and this release, running `header.php`'s real schema section and `article-schema.php`, 22 checks:
- The post's JSON-LD differs only by `isPartOf`. The Person node is unchanged.
- The business node differs only by `hasMap` when a maps value exists, and is byte-identical without one (including a rejected `javascript:` link or a non-Google embed).

### Follow-ups

- **A child whose `maps_url` holds an embed address:** that address is an http(s) URL, so it passes `roci_maps_link_url()` and becomes its `hasMap` until its run-through moves it to `maps_embed_url` and fills a proper share link. Valid, but weaker than a place link.

### Docs (wrapper, not committed)

CONVENTIONS: schema outputs block 2 (`hasMap`), block 4 (`isPartOf` and its edge), and the `roci_schema_data` / `roci_article_schema` catalogue rows.

## [8.10.0] — 2026-11-19

**FEAT: a top-level Insights menu brings the visitor stats and the 404 log together: an Overview, a full Visitors page (7 / 30 / 90 days), and the 404 log moved out of Theme Settings with a clearer look. Two redesigned dashboard widgets: "Visitors" and a new "404s this week".**

**In plain English (2026-11-19):** Visitor numbers and missing-page reports now live together under a new Insights menu, with clearer dashboard widgets.

**Child action:** none

MINOR. Admin only; no front-end change. **No change to how anything is collected or stored:** the tables, the stats beacon and route, the 404 logger and both prune crons are untouched.

### The menu (`inc/insights/insights.php` 1.0.0, new; `functions.php` 1.25.0)

- `el_rocinante_load_insights()` (`after_setup_theme` 101) loads it when `roci-stats` **or** `roci-404-log` is declared. Neither flag: no menu, screen or widget.
- **Insights** (`dashicons-chart-area`, position 2.1, right after Dashboard), for `roci_insights_capability()`: the new filter `roci_insights_capability`, default `manage_options`.
  - **Overview** (`roci-insights`): each module's last 7 days side by side, each linking to its page.
  - **Visitors** (`roci-insights-visitors`, `roci-stats` only): 7 / 30 / 90-day links (no JS, default 30); cards for views, visitors, average views per day, and the change vs the previous period ("↑ Up +19%": a word and an arrow, never colour alone); the bar chart (views with visitors inside, day labels thinned at 30 / 90); a by-day table, newest first.
  - **404 log** (`roci-insights-404-log`, `roci-404-log` only): the existing screen, moved.
- **The old slug** `admin.php?page=roci-404-log` redirects (`wp_safe_redirect`) to the new one with every query arg kept. It runs on `admin_menu` at `PHP_INT_MAX`: core rejects an unregistered page slug before `admin_init`.

### Dashboard widgets

- **"Visitors"** replaces stats.php's widget under the **same id** (`roci_stats_widget`), so its place on the dashboard is kept: today's views and visitors as two cards, the 7-day chart, "vs last 7 days" ± %, "Open Insights → Visitors".
- **"404s this week"** (new, `roci_404_widget`): total misses, unique URLs, suppressed archives; the top 5 URLs by hits (truncated, full URL in `title`); "Open Insights → 404 log" (this week's dates). Empty: "No missing pages this week."

### The 404 log screen (`inc/404-log/404-log.php` 1.1.0, `class-roci-404-log-table.php` 1.1.0)

- Summary cards for the chosen dates: hits, unique URLs, suppressed, the most common referrer domain (by hits, `www.` folded).
- A compact filter bar (one `fieldset`, wraps).
- The table: Kind as a text badge (404 / Suppressed); the URL in `<code>`, truncated, full in `title`; the referrer as its domain, full URL in `title`; first / last seen as relative time in a `<time>`, exact date in `title`; hits right-aligned. The URL is the primary column.
- Sorting, paging, the kind / date filters and the bulk Delete are unchanged (same queries). The screen and Delete now check `roci_insights_capability()`.
- `roci_404_log_menu()` is gone; the menu is Insights'.

### Stats (`inc/stats/stats.php` 1.1.0)

- The widget's functions (`roci_stats_last_days()`, `roci_stats_chart_svg()`, `roci_stats_widget()`, `roci_stats_dashboard()`) are removed: module-internal, no caller outside the parent, replaced by Insights. Nothing else in the file changed.

### Styles

One small admin `<style id="roci-insights-css">` (`roci_insights_styles()`), printed once per request by the first Insights screen or widget that renders, so only there. WordPress-native: white cards, `1px #c3c4c7`, 4px radius; accents and focus from `var(--wp-admin-theme-color, #2271b1)`; cards wrap at narrow widths; `:focus-visible` outlines. Charts are inline SVG (`role="img"` + `<title>`) with a visually hidden data table. No Build change, no external request.

### Docs (wrapper, not committed)

CONVENTIONS: the opt-in modules table, the 404 log and stats sections, a new "Insights" section (menu, capability filter, moved slug + redirect, widgets, look); the catalogue now counts 68 extension points (59 filter rows) with the `roci_insights_capability` row; the flag rows and a helper row. CLAUDE.md §2 tree (`inc/insights/`), §4 lifecycle callbacks (seventeen).

## [8.9.1] — 2026-11-19

**FEAT: the Standby status panel can fix its two most common gaps itself, installing roci-standby and copying its fatal-error page into `wp-content/` with one click each. The Default theme row now says plainly when wp-config doesn't set it.**

**In plain English (2026-11-19):** The Maintenance tab can now install the safety-net theme and its error page for you with one click.

**Child action:** none

PATCH. Admin only; no front-end change.

### The buttons (`inc/maintenance-mode.php` 1.3.0, `inc/theme-settings/tabs/tab-maintenance.php` 1.1.0)

- **How they work:** nonce'd `admin-post.php` links (the panel sits inside the settings form, so no nested form), for `manage_options` only, with a result notice after the redirect back to the tab.
- **"Install roci-standby"** (theme row Missing):
  - Core's `Theme_Upgrader` installs `https://github.com/JotaWorks-WD/roci-standby/archive/refs/heads/main.zip`.
  - The zip extracts as `roci-standby-main`. `roci_standby_rename_source()`, on `upgrader_source_selection`, renames it to `roci-standby` for **this install's upgrader only** (any other install is untouched) and is removed right after.
  - **Never activated.** Git Updater takes over updates from its `GitHub Theme URI` header.
  - A failure shows the `WP_Error` message and removes any `roci-standby` folder it created.
- **"Install drop-in" / "Update drop-in"** (drop-in row Missing / Out of date, and the theme installed):
  - `WP_Filesystem` copies the theme's `php-error.php` to a temporary file in `wp-content/`, checks its `Version`, then moves it over `php-error.php`, so a failed copy leaves the old drop-in.
  - The `Version` header is read back to verify.
- **When file changes aren't possible:** the buttons are replaced by one note, and the manual fix lines stay. That happens when `wp_is_file_mod_allowed()` is false (`DISALLOW_FILE_MODS`) or the file system isn't `direct` (FTP credentials needed). The handlers refuse in the same cases.

### The Default theme row

- Core always defines `WP_DEFAULT_THEME`, using its own default when wp-config.php doesn't. So the row now reads `wp-config.php` itself, with comments stripped (`roci_wp_config_defines()`).
- **Not defined there:** "Not set (WordPress falls back to its built-in default)".
- **Defined as something else:** "Set to {value}". The fix line is unchanged.

### Docs (the wrapper, not in this repo)

- **New `.runbook/wp-config-reference.md`:** every constant the family reads or recommends. It has a table (constant, purpose, required / recommended / optional, which sites, the exact line), a paste-ready block, the staging / live differences, and where to paste it.
- **CONVENTIONS:** the buttons, the row wording, and two onboarding items (12 extended, 13 new, pointing to the reference).

---

## [8.9.0] — 2026-11-19

**FEAT: Maintenance mode moves to its own Theme Settings tab, with a read-only "Standby status" panel that shows whether the site's safety net (roci-standby, `WP_DEFAULT_THEME`, the fatal-error drop-in, the brand snapshot) is in place.**

**In plain English (2026-11-19):** Maintenance mode has its own tab in Theme Settings, which also shows at a glance whether the site's safety net is fully set up.

**Child action:** none

MINOR. Nothing visitors see changes.

### The tab

- **Theme Settings → Maintenance**, right after SEO. It's added through `roci_settings_tabs`, with its panel on `roci_settings_tab_maintenance` (the filter's two-part contract) and the file `inc/theme-settings/tabs/tab-maintenance.php` 1.0.0.
- **Option:** `roci_maintenance` (group `roci_maintenance_group`), rebuilt by the new `roci_sanitize_maintenance()`: `enabled` (`'1'` \| `''`) and `message` (`sanitize_text_field`).
- **The fields moved here from the SEO tab unchanged,** except the message help text: it now names the 8.8.0 heading ("shown under 'We're making a few improvements'") instead of the old "We'll be right back".
- **`tabs/tab-seo.php` 1.4.0** no longer has the section. `roci_sanitize_seo()` (`settings-sanitize.php` 1.16.0) drops the two keys; every other SEO key and value is unchanged (proved in the harness against 8.8.0).

### Maintenance mode (`inc/maintenance-mode.php` 1.2.0)

- `roci_maintenance_mode_on()` and the message reader read `roci_maintenance`.
- The purge-on-change hooks are now on `add_option_roci_maintenance` / `update_option_roci_maintenance`. They fire on on/off changes only.
- The admin-bar node and the notice link to the Maintenance tab.
- **The one-time move:** `roci_maintenance_migrate()`, on `admin_init` priority 1.
  - It copies `roci_seo[maintenance_enabled|maintenance_message]` into `roci_maintenance` and removes them from `roci_seo`.
  - It runs only when `roci_maintenance` doesn't exist yet and an old key is there, so never twice.
  - **No purge,** and the writes are not re-sanitized: re-running `roci_sanitize_seo()` would flip a stored `seo_preview` `'0'` to `'1'`.
  - A site that never used Maintenance mode gets no `roci_maintenance` until its first save.
- **The Standby status panel** (`roci_standby_status()`, read-only). Each row shows a dashicon and a word (OK / Missing / Out of date / Warning) and a fix line when it fails:
  - the roci-standby theme (installed, version);
  - `WP_DEFAULT_THEME === 'roci-standby'`;
  - `wp-content/php-error.php` present, with its `Version:` matching the theme's copy (`get_file_data()`);
  - the brand snapshot (swatches with hex values as text, plus the logo);
  - a Warning row if roci-standby is the active theme. In practice it can't appear, because the parent isn't loaded then.
- **The fallback page's logo** gets `width` / `height` from the snapshot.

### Brand snapshot (`inc/theme-settings/settings-register.php` 1.8.0)

- New keys `logo_w` / `logo_h`: the custom logo's intrinsic size (ints), omitted for an SVG or an unknown size, and re-validated after the `roci_brand_snapshot` filter. roci-standby 1.1.1 prints them on the `<img>`.
- `roci_maintenance` is registered in `roci_register_settings()`.

---

## [8.8.0] — 2026-11-19

**FEAT: the maintenance / standby page uses the site's brand. The parent saves a brand snapshot that roci-standby reads, Maintenance mode passes it live, and the parent's own fallback page matches the new look and copy.**

**In plain English (2026-11-19):** The "back soon" page now uses your site's colours and logo, with friendlier wording.

**Child action:** none

MINOR. Nothing outside the maintenance / standby page changes. Pairs with roci-standby 1.1.0. On an older roci-standby the `brand` arg is ignored and its page is unchanged.

### The snapshot (`inc/theme-settings/settings-register.php` 1.7.0)

**`roci_brand_snapshot()`** reads `roci_brand_palette()`, so each child's existing palette filter is the source:

| Key | Palette slot |
|---|---|
| `surface` | `color-white` |
| `text` | `color-black` |
| `heading` | `color-primary-darker`, else `color-black` |
| `muted` | `color-grey` |
| `accent` | `color-primary`, the action colour. Not `color-accent`, which the family uses decoratively |
| `accent_text` | `color-white` |
| `logo_url` | the custom logo, full size (an SVG's file URL) |
| `name` | Business → name, else the site name |

- **Colours:** only `#rrggbb`, lower-cased; anything else is omitted.
- **New filter** `roci_brand_snapshot( $snapshot )`, re-validated after it.
- **`roci_brand_snapshot_sync()`** writes the option `roci_brand_snapshot` (autoload off) on `admin_init` and `after_switch_theme`, only when the hashed array changed.
- **What a child can filter:** `roci_brand_palette` (as today, every slot) and `roci_brand_snapshot` (the flattened result, last word).

### Maintenance mode (`inc/maintenance-mode.php` 1.1.0)

- `roci_standby_render()` gets `'brand' => roci_brand_snapshot()`.
- **The built-in fallback page** (only when roci-standby isn't installed) now matches the standby page:
  - **Copy:** "We're making a few improvements" / "We'll be back shortly. Thanks for your patience." The custom message still replaces the line, and `roci_standby_message` filters both.
  - **Layout:** logo or name → heading → line → a contact button → a "© year name" footer.
  - **Button:** WhatsApp → phone → email, through `roci_whatsapp_url()` / `roci_tel_href()` / `roci_phone_number()`.
  - **Colours:** from `roci_brand_page_colors()` / `roci_contrast_ratio()`, the same algorithm as roci-standby's `roci_standby_colors()`. The harness shows identical results for 11 brands.

### Contrast (both copies)

- **Text on surface** must reach 4.5, else the default pair is used.
- **Heading and muted** must reach 4.5, else they use text.
- **Button label on accent** must reach 4.5, else `#000` or `#fff` (one always reaches ≥ 4.58).
- **Accent edge against surface** must reach 3, else a 2px text-colour border.
- **Hover:** 10% darker, used only while it still passes.
- **Colour scheme:** light only with a brand, the neutral light + dark without one.

### Through the snapshot, the family today (the palettes as each child fills them)

| Site | Text on surface | Button label on accent | Accent edge | What happens |
|---|---|---|---|---|
| Site A | 18.78 | 5.39 | 5.39 | as filled |
| Site B | 14.13 | white on teal is 3.48, so the label switches to `#000` (6.03) | 3.48 | label switched |
| Site D | 15.36 | 4.63 | 4.63 | as filled |
| Site E | 10.49 | 4.74 | 4.74 | as filled |
| Site C | 15.99 | 5.41 | 5.41 | as filled; a light page, though its own site is dark (`roci_brand_snapshot` can remap) |

---

## [8.7.2] — 2026-11-19

**FEAT: the social network list leads with the business listings. Google Business Profile moves to first, and Bing Places for Business is new, second.**

**In plain English (2026-11-19):** Google Business Profile is now first in the social links, and you can add your Bing Places listing.

**Child action:** none

PATCH. No output change on any site that has filled neither listing, which is every live site today.

- **The list** (`inc/schema/social-platforms.php` 1.3.0): `google_business` ("Google Business Profile") first, new `bing_places` ("Bing Places for Business") second, then `facebook`, `instagram`, `whatsapp`, `tiktok`, `youtube`, `linkedin`, `twitter`, `tripadvisor` in their old relative order.
- **Social tab** (`tabs/tab-social.php` 1.4.1): the fields follow the list, so Bing Places is the second field, with help text "Your Bing Places for Business listing link."
- **Sanitizer:** `roci_sanitize_social()` reads the list, so it picks up the new key. The harness shows every 8.7.1 key and value survives; the only addition is `bing_places`.
- **`roci_social_links()` and `sameAs`:** `bing_places` is a profile (not in `roci_schema_sameas_exclude()`), returned like the others, and `sameAs` follows the list.
  - With neither listing set, `sameAs` is byte-identical to 8.7.1 (all eight set, some set, none set).
  - With both set they lead: Google Business Profile, Bing Places, then the rest.
- **`header.php` 2.7.1:** the `sameAs` comment describes the new order. Comment only.

---

## [8.7.1] — 2026-11-19

**FIX: pasting Google's whole map embed code into Theme Settings → Business → Map embed URL no longer gets the save blocked by the firewall.**

**In plain English (2026-11-19):** You can now paste Google's full map embed code into Theme Settings without the security firewall blocking the save.

**Child action:** none

PATCH. Admin only; no front-end change.

- **The problem:** Wordfence's firewall returns a 403 ("A potentially unsafe operation…") for any POST containing `<iframe`. It runs before WordPress does, so the server-side iframe → src extraction in `roci_sanitize_maps_embed_url()` (8.6.0) never saw the paste.
- **The fix** (`inc/theme-settings/tabs/tab-business.php` 1.10.1): a small inline script right after the field. It is printed only on the Business tab of Theme Settings, the one place this file is included; there is no new file and nothing is enqueued.
  - **When:** on the field's `paste` and `change`, and on the form's `submit` before it posts.
  - **What:** an `<iframe …>` value is replaced by its `src` (single or double quotes; `&amp;` / `&#038;` decoded), so `<iframe` never leaves the browser.
  - **No `src` found:** the value is left alone, and the server rejects it with its existing notice.
  - Vanilla JS, no jQuery, no console output.
- **Accessibility:** a visually hidden `aria-live="polite"` region beside the field announces "Embed code converted to link" after each conversion.
- **Kept:** the server-side extraction stays as the fallback, for sites without a WAF or with JS off.
- **Help text:** "Paste the embed link, or the whole embed code from Google Maps → Share → Embed a map; it's converted to the link automatically."
- **Tested:** a node test ran the shipped script from the PHP file against a fake field and form. It covered double- and single-quoted iframes, `&amp;`, a plain URL (unchanged), garbage (unchanged), paste / change / submit, the announcement and no console output.

---

## [8.7.0] — 2026-11-19

**FEAT: phone and social links from one place. `roci_tel_href()`, `roci_phone_number()` and `roci_social_links()` replace the copies each site carried (bug list H2). Social gains Google Business Profile, and `sameAs` reads the same list.**

**In plain English (2026-11-19):** Phone and social links now come from one shared place, so every site builds them the same way, and you can add your Google Business Profile.

**Child action:** replace the child's own phone, social-link and reading-time code with `roci_phone_number()` + `roci_tel_href()`, `roci_social_links()` and `roci_reading_time()`.

MINOR (new helpers, a new filter, a new Social field).

- **Output that changes:**
  - a stored `#` or non-http(s) social value no longer reaches the business schema's `sameAs`;
  - a site that fills Google Business Profile gains one `sameAs` entry.
- **Unchanged:** no child calls the new helpers yet, so no page markup changes.

### Phone (`inc/helpers.php` 1.25.0)

- **`roci_tel_href( $number )`** builds `tel:`, then a `+` **only when it is the first character after trimming**, then the digits. Every other character is dropped, and fewer than 7 digits gives `''`.
  - `+506 8888-7777` → `tel:+50688887777`
  - `(+506) 2222 3333` → `tel:50622223333`
  - `8888.7777` → `tel:88887777`
  - `12345` → `''`
- **`roci_phone_number( $which = 'primary' )`** returns the display string of Business → Phone (`'primary'`) or the second phone (`'secondary'`, key `phone_secondary`), trimmed. Empty or any other `$which` gives `''`.

### Social (`inc/helpers.php` 1.25.0, `inc/schema/social-platforms.php` 1.2.0, `tabs/tab-social.php` 1.4.0, `header.php` 2.7.0)

- **`roci_social_links( $args )`** returns the Social tab as data: `{ network, label, url }` in `roci_social_platforms()` order, with the parent's labels.
  - **Skips** empty values, `#` and anything that isn't http(s). Stored values come back as saved; they were `esc_url_raw()`'d by the sanitizer.
  - **WhatsApp is left out by default** (a contact channel). With `'include' => array( 'whatsapp' )` it is added, and its url is `roci_whatsapp_url()`.
  - **Args:** `include` (only these, still in the parent's order) and `exclude`.
  - **New filter** `roci_social_links( $links, $args )`.
- **No `roci_social_links_html()`:** every child that shows social links ships its own icons, screen-reader names and classes, and the parent ships no icon set. A default list would have no consumer.
- **New Social network** `google_business`, "Google Business Profile", help text "Your Google Business Profile share link."
  - Appended **last**, so every existing `sameAs` keeps its order.
  - A profile, so it is not in `roci_schema_sameas_exclude()` and is published.
  - `roci_sanitize_social()` reads the list: every 8.6.0 key kept, plus `google_business`.
- **`sameAs`** = `roci_social_links( array( 'exclude' => roci_schema_sameas_exclude() ) )`.
  - The exclude filter is kept, so a child that adds a chat network there still keeps it out of the schema.
  - The harness ran the HEAD block and the 8.7.0 block from `header.php` and found the JSON-LD byte-identical (all set, some empty, none set, no option row). The only differences are the intended two above.
- **Read time:** no parent change. `roci_reading_time()` (8.3.0) stands.

### Child follow-ups (each in that site's run-through; nothing changes until then)

**Phone links → `roci_phone_number()` + `roci_tel_href()`:**
- **Child A:** footer and Contact info. Both build `tel:` with `[^0-9+]`, which keeps every `+`.
- **Child B:** footer (leading `+` only when the value starts with one) and Contact info (keeps every `+`, and a hardcoded fallback number). The two disagree today.
- **Child C:** footer (its own `global.phone` field) and Contact info (its own `phone_href` field). It keeps its fields and passes them to `roci_tel_href()`.
- **Child D:** its own contact-details function (Business `phone` and `phone_secondary`) → `roci_phone_number( 'primary' | 'secondary' )` + `roci_tel_href()`. Its country tag and US-number rule stay its own.

**Social links → `roci_social_links()`:**
- **Child A:** its own social-links function → `roci_social_links( array( 'include' => array( 'facebook', 'instagram' ) ) )`, keeping its icons. Its topbar WhatsApp (Social, raw) → `include` WhatsApp / `roci_whatsapp_url()`.
- **Child B:**
  - footer, topbar and Contact info lists → `roci_social_links()` with `include`;
  - WhatsApp → `include` + `roci_whatsapp_url()`;
  - fill in Google Business Profile and drop the dead `google` entry (an unregistered key that could never print);
  - the hardcoded Contact fallbacks (phone, WhatsApp URL) are its own content, for its run-through.
- **Child D:** its own social-links function → `roci_social_links()` (WhatsApp is already left out by default).

**Read time:** Child B's own read-time function (200 wpm, rounded, `false` with no words) → `roci_reading_time()`, keeping its hide-when-empty rule in its template. Child D already uses the parent's.

---

## [8.6.0] — 2026-11-19

**FEAT: client-editable settings. Theme Settings keeps the options no site reads yet, labels each one honestly, and gives children helpers to read them. WhatsApp and Maps each get one clear job.**

**In plain English (2026-11-19):** Theme Settings now explains which options are ready for client editing, and the WhatsApp and map settings each do one clear job.

**Child action:** read WhatsApp, Maps and footer text through `roci_whatsapp_url()`, `roci_maps_link_url()` / `roci_maps_embed_url()` and `roci_footer_tagline()` / `roci_footer_blurb()` / `roci_footer_logo_url()`, never a bare `roci_setting()`; if the child ships footer.php without a deviation recorded in its CLAUDE.md: move its markup into template-parts/footer/site-footer.php and delete footer.php.

MINOR (new helpers and one new setting). Nothing a live site renders changes: no child calls the new helpers yet, every stored value is read exactly as before, and the parent's own front-end output is unchanged.

### The principle (CONVENTIONS → "Client-editable settings", locked 2026-11-19)

- **Kept:** the parent keeps client-editable settings even when no site reads them yet, so a future client can be given editing access.
- **Labelled:** each one says honestly what it does today.
- **Read through a helper:** a child reads it through a parent helper, never a bare `roci_setting()`.

### Design tab (`tab-design.php` 2.1.1)

- The Backgrounds, Typography, Header and Buttons sections each open with "Used only on sites built for client editing; on other sites the theme's own styles apply."
- The settings are `background`, `background-alt`, `body_font`, `heading_font`, `base_font_size`, `header_style`, `sticky_header` and `button_style`, all kept.
- No field, key or behaviour changed.

### WhatsApp (`helpers.php` 1.24.0, `tab-business.php` 1.10.0, `tab-social.php` 1.3.1)

- **`roci_whatsapp_number()`:** Business → WhatsApp Number, else the number in Social → WhatsApp.
  - Digits only, 7–15, or `''`.
  - A link gives its `phone=` value or `wa.me/` path. A group-invite link gives no number.
- **`roci_whatsapp_url( $text = '' )`:** `https://api.whatsapp.com/send?phone={number}`, plus `&text=` URL-encoded when given; `''` with no number. Never `wa.me`, which fails DNS on some Costa Rican networks.
- **Both fields say:** "Business → WhatsApp is the main number; Social → WhatsApp is used only when it's empty."

### Maps (`tab-business.php` 1.10.0, `settings-sanitize.php` 1.15.0, `helpers.php` 1.24.0)

- **`maps_url`** is relabelled "Open in Google Maps link", with matching help text. The key and its sanitizing are unchanged.
- **New `maps_embed_url`, "Map embed URL (the iframe src)":**
  - Only `https://www.google.com/maps/embed…` is accepted.
  - A whole `<iframe>` paste keeps its src.
  - Anything else is rejected with a notice (`settings_errors( 'roci_business' )`, now printed on the tab) and the previous value is kept. The help text says why.
- **Helpers:** `roci_maps_link_url()` and `roci_maps_embed_url()`, with the internal test `roci_is_maps_embed_url()` and `roci_sanitize_maps_embed_url()`.
- **Every existing Business key survives unchanged.** In the harness, the 8.5.0 and 8.6.0 sanitizers produce 21 identical keys, plus `maps_embed_url`.

### Footer (`tab-footer.php` 1.2.1, `helpers.php` 1.24.0)

- **Tagline and Blurb:** "Shown where your site's footer places it". New helpers `roci_footer_tagline( $default )` and `roci_footer_blurb( $default )`.
- **Footer Logo:** the help text is now true. `roci_footer_logo_url()` returns the setting, else the site logo (full size; the file URL for an SVG), else `''`.
- **Credit:** `roci_footer_credit()` has built the escaped credit line since 8.0.0, and the parent's footer part already calls it, so there was nothing to refactor. The harness proves the parent footer byte-identical against the 8.5.0 helpers in all six credit / follow combinations (sha1 `25da4cd…`).

### Who reads what (checked across the parent, the Boilerplate, every child, every Build and roci-standby)

- **Unchanged readers:**
  - `whatsapp`: Child D reads Business; Children A and B read Social.
  - `maps_url`: Child A reads it as an embed, Child B as a link-out.
  - `tagline`: Children B and D. `blurb`: Children A and B.
  - `header_style` / `sticky_header`: the parent's body classes.
- **No reader anywhere:** the six Design values and `logo_url`.
- **Children C and E** read none of these keys.
- No site calls a new helper yet.

### Child follow-ups (in each site's run-through, not this release)

- **Child A** moves its embed src from `maps_url` to `maps_embed_url` and calls `roci_maps_embed_url()`. Until then its admin shows the embed under "Open in Google Maps link"; the site itself is unaffected.
- **Every child** switches to `roci_whatsapp_url()`, `roci_maps_link_url()` / `roci_maps_embed_url()` and `roci_footer_tagline()` / `roci_footer_blurb()` / `roci_footer_logo_url()`. That covers the Social WhatsApp reads of Children A and B, and Child D's own WhatsApp URL function.
- **Child E** ships its own `footer.php`. CLAUDE.md says to override the footer part (`template-parts/footer/site-footer.php`), not the file.

---

## [8.5.0] — 2026-11-19

**FEAT: Maintenance mode. A switch in Theme Settings → SEO gives visitors a "back soon" page (HTTP 503) while administrators keep working on the live site. The page is the roci-standby renderer when that theme is installed.**

**In plain English (2026-11-19):** You can now put a site into maintenance mode from Theme Settings: visitors see a "back soon" page while you keep working on the live site.

**Child action:** none

MINOR. New, inert while off. No change for a site that never turns it on, no CSS change, no Build change.

### The setting (`tabs/tab-seo.php` 1.3.0, `settings-sanitize.php` 1.14.0)

- **Theme Settings → SEO → Maintenance mode.** There is no General tab. SEO is the closest fit, because the switch is about what search engines and visitors get (503, `noindex`), and its option already holds the site-wide llms.txt switch.
- **Fields:**
  - "Turn on maintenance mode" (`roci_seo[maintenance_enabled]`, `'1'` \| `''`);
  - an optional one-line "Message" (`roci_seo[maintenance_message]`, `sanitize_text_field()`; empty = the standby default).
- **Help text:** visitors get a "back soon" page (HTTP 503), administrators see the live site, turn it off when done, and the switch purges the page cache.
- **`roci_sanitize_seo()` lists both new keys** beside the five existing ones (`default_meta_description`, `default_og_image`, `seo_preview`, `llms_enabled`, `llms_override`), which are kept unchanged.
- **Changing the on/off value fires `litespeed_purge_all`** (on `update_option_roci_seo`, and `add_option_roci_seo` for a first save). A message-only change does not purge.

### Behaviour (`inc/maintenance-mode.php` 1.0.0, new; `functions.php` 1.24.0 requires it)

- `roci_maintenance_mode_on()` reads the switch.
- **While on,** `template_redirect` priority 0 (front end only) handles anyone without the `roci_maintenance_bypass_capability` capability (new filter, default `manage_options`):
  - sends 503, `Retry-After: 3600`, `X-Robots-Tag: noindex`, `nocache_headers()` and `litespeed_control_set_nocache`;
  - renders the page, then exits.
- **The page, first that exists:**
  - (a) `roci_standby_render()`, if defined;
  - (b) `get_theme_root() . '/roci-standby/inc/standby-page.php'` (installed is enough, active is not needed);
  - (c) a built-in parent page (site name, "We'll be right back", the line, `noindex`, a tiny inline style, AA in light and dark).

  Always `array( 'context' => 'maintenance' )`.
- **The custom message** goes in as `text` through `roci_standby_message`, a callback added only on the maintenance request. The built-in page prints it directly.
- **Untouched:** wp-admin, `wp-login.php`, REST, admin-ajax and cron.
- **Still served:** `/llms.txt` and the IndexNow key file (both answer on `parse_request`, earlier).
- **The 503 page:** feeds, sitemaps and robots.txt, like every other front-end URL.
- **Administrators, while on:**
  - an admin-bar node "Maintenance mode is ON" linking to the setting, red from an inline `<style>` printed only when the node is added, on the front end and in wp-admin;
  - a warning notice without a dismiss button on the Dashboard and Theme Settings. It also names the fallback when roci-standby is not installed.

### IndexNow (`inc/indexnow.php` 1.1.0)

- While Maintenance mode is on no ping goes out. Each saved post is logged `maintenance`, after the `blog_public` check.

### Docs

- CONVENTIONS, the new section "Maintenance mode and roci-standby": the setting, behaviour, bypass filter, render order, and the three roci-standby pieces with their shared renderer.
- CONVENTIONS catalogue: the new `roci_maintenance_bypass_capability` row (now 65 extension points) and helpers-table rows for `roci_maintenance_mode_on()` and the two setting keys.
- CONVENTIONS per-site onboarding checklist, items 8–11:
  - install roci-standby with Git Updater and don't activate it;
  - `WP_DEFAULT_THEME`;
  - copy `php-error.php` into `wp-content/`;
  - delete the leftover Twenty-something theme.
- CLAUDE.md: §2 tree, the roci-standby repo under Folder Roles, and the §4 helper note.

---

## [8.4.3] — 2026-11-19

**FIX: the Pages tab strip stays on the tab you clicked.**

**In plain English (2026-11-19):** The page tabs in Theme Settings now stay on the page you picked.

**Child action:** none

PATCH. No change to any documented contract a child calls; admin markup and CSS only.

### Pages tab strip (`inc/pages/pages-register.php` 2.2.1)

- **The bug:** on Theme Settings → Pages screens, clicking a tab loaded that screen, then the active tab snapped back to "All pages". The strip used core's `nav-tab-wrapper` / `nav-tab` / `nav-tab-active` classes, which Meta Box Settings Page's own tab script also binds to; the strip prints first (on `all_admin_notices`), so that script took "All pages" for its first tab and activated it.
- **Now:** `<nav class="roci-pages-tabs" aria-label="Page settings">` inside the same `div.wrap`, links `roci-pages-tabs__link`, the current one `is-active` + `aria-current="page"`. No `nav-tab*` class anywhere in the strip.
- **Styling:** `roci_pages_tab_strip_css()` (new) returns a small admin-only `<style>`, printed with the strip and only when it prints: core-tab look (a row of links over a bottom border, the active one joined to the page), a `:focus-visible` outline in the admin colour scheme's `--wp-admin-theme-color`, every link at least 24×24px. No Build change.
- **Unchanged:** the entries and their capability check, the fewer-than-two-screens rule, "All pages" first, and each tab a plain page load.
- **Checked:** the only other `nav-tab` markup in the parent is the Theme Settings page's own tab row (`inc/theme-settings/settings-page.php`), a hand-rolled Settings API screen with no Meta Box settings page on it, so no clash. Left as is.

---

## [8.4.2] — 2026-11-18

**FIX: W3C validity — no `role="list"` (a zero-width list marker keeps Safari's list semantics instead), and no trailing slash on core's void tags in `<head>`.**

**In plain English (2026-11-18):** Pages built on El Rocinante now pass the W3C HTML validator without the "redundant role" warnings or the trailing-slash notes, and nothing on screen changes. Screen readers in Safari still announce lists as lists.

**Child action:** remove `role="list"` from the child's lists; a rule that hides markers uses `list-style: "\200B"`, never `none`.

PATCH. No change to any documented contract a child calls; the list-tag listing results lose an attribute a child may have relied on only for ARIA (none does in this network).

### Lists: a zero-width marker instead of `role="list"`

- **Why the role existed:** the parent's global `ul, ol { list-style: none }` hides every marker, and WebKit (Safari + VoiceOver) then stops announcing those lists as lists. `role="list"` put the semantics back, and the W3C validator warns on it as redundant (one warning per list).
- **Now:** the global rule is `list-style: "\200B"` (Build `base/_typography.scss` 1.2.1). A zero-width space marker draws nothing and, as an outside marker, takes no space, but WebKit keeps the list semantics. The form error list does the same (`components/_forms.scss` 1.0.1).
- **The role is gone** from the footer menu (`template-parts/footer/site-footer.php` 1.1.1), list-tag listing results (`roci_listing_results_atts()`, `inc/helpers.php` 1.23.1) and the `[roci_expect]` list (`inc/blog-shortcodes.php` 1.2.1).
- **Sass writes the escape out as the character itself**, so the compiled `dist/css/style.css` now starts with `@charset "UTF-8"`. Expected; nothing else in the sheet changes.
- ⚠ **For children:** a class rule with `list-style: none` still drops the semantics in Safari; use `"\200B"`. Where a list item opens with a block in smaller type, the marker's line box can add a few pixels; `> li::marker { font-size: 0; }` on the same rule removes that. The global rule doesn't, because it would also hide the markers of lists that restore real bullets.

### `<head>`: no trailing slash on core's void tags

- `el_rocinante_void_tag_html()` (new, `functions.php` 1.23.1) turns `<link … />` / `<meta … />` into `<link …>` / `<meta …>`. Nothing else in the tag changes.
- **Through core's filters:** `style_loader_tag` (every stylesheet link) and `site_icon_meta_tags` (the site icons and the msapplication tile).
- **Buffered:** `feed_links`, `feed_links_extra`, `wp_resource_hints` and `wp_preload_resources` print directly. `el_rocinante_void_tag_printers()` (on `template_redirect`, 100) swaps each for a buffered copy at the same priority, only while it is still hooked at core's priority, so a printer a child or plugin removed stays removed.
- Checked against a child's home page on staging, with the changes applied to its served HTML: W3C before, 36 warnings + 7 info notes; after, no messages at all.

### Docs

CONVENTIONS: "Lists that drop their markers use a zero-width marker, not `role="list"`" (replaces the 2026-10-06 rule), the panel note, the listing-results row and the accessibility checklist line. CLAUDE.md: the `el_rocinante_` list (now 16).

---

## [8.4.1] — 2026-11-18

**FIX: W3C validity — the loader's critical CSS moves from `<body>` to `<head>`.**

**In plain English (2026-11-18):** Pages with the loading screen now pass the W3C HTML validator; the loading screen looks and behaves exactly as before.

**Child action:** none

PATCH. Only sites that declare `roci-loader` (today: one child) change output.

### The loader

- Its critical CSS (a zero-specificity `:where()` copy of `components/_loader.scss`) and its `<noscript>` escape printed inside `<body>`, just above the overlay. A `<style>` element in `<body>` is invalid HTML.
- They now print in `<head>` from `el_rocinante_loader_head_css()` on `wp_head` priority 7, just before the stylesheets. The critical block is byte-identical. The overlay is styled from first paint as before.
- The `<noscript>` rule is now `html #loader.roci-loader` (1,1,1). In the head it comes before the sheet, so it wins on specificity instead of source order. Still no `!important`.
- `template-parts/loader.php` 1.5.0 prints the markup only. `functions.php` 1.23.0. Build `components/_loader.scss` 1.0.2: comments only; the compiled CSS is byte-identical.

### Checked, no change needed

- **`hentry`**: removed from front-end `post_class()` since 8.4.0 (`el_rocinante_post_classes()`; wp-admin keeps it). Safe alongside a child's identical filter: removing it twice is a no-op. **Children no longer need their own `hentry` filter.**
- **`@scope`**: none anywhere in the parent, its Build, the Boilerplate or any child (SCSS, compiled CSS, PHP or JS). A validator `@scope` error on a live site comes from a plugin or WordPress itself; find it in the page's own CSS.
- **`role="list"`**: kept on every `<ul>` / `<ol>` that has it (the `[roci_expect]` list, list-tag listing results, the footer menu). The parent sets `list-style: none` on every list outside `.entry-content`, and Safari / VoiceOver then stops announcing it as a list. The validator's "redundant role" is a warning, not an error. The house rule stands.

### Docs

CLAUDE.md: the `el_rocinante_` list (now 14) and the tree. CONVENTIONS: the no-JS escape in `<head>`.

---

## [8.4.0] — 2026-11-18

**FEAT: schema + SEO hygiene, an opt-in Updated date, llms.txt, opt-in dark mode, and four admin tools (Pages tabs, 404 log, visitor stats, IndexNow).**

**In plain English (2026-11-18):** Search engines and AI tools now get cleaner, more accurate information about every page, and sites can opt in to an "Updated" date, dark mode, a 404 report, visitor stats and instant search-engine notifications.

**Child action:** delete the child's own `hentry` filter and `html.js` script (the parent does both) and any pasted WebSite schema; if it has its own dark mode: declare `roci-dark-mode`, place `roci_theme_toggle()`, move its colours into the two contract selectors and delete its own script; if it has its own "Updated" date: move the meta to `roci_post_show_updated` / `roci_post_what_changed` and call `roci_updated_date_line()`; recheck Business → type if it is Tourism.

MINOR: new features and hooks; no breaking change to a documented contract. Everything except the schema changes, the hentry removal and the Pages tabs is off until a site switches it on.

### Schema + SEO

- `post_class()` no longer carries `hentry` on the front end (`el_rocinante_post_classes()`); the admin keeps it.
- A WebSite node (`@id` `home/#website`) prints on every page in its own script; its `publisher` points at `home/#organization` only when that node prints. Filter `roci_website_schema`.
- The BlogPosting and its author print as one `@graph`: `author` is an `@id` reference to a Person beside it. The Person's `@id` is the author URL + `#person`, else `home/#/person/{nicename}`, unless `roci_article_author` set one. New filter `roci_article_person_node`; `roci_article_schema` still gets the BlogPosting alone.
- FAQPage JSON-LD is no longer printed in `<head>`; it prints only in the body, where the FAQ renders (`jw_faq_schema()`), so a page that shows no FAQ publishes none.
- Business type Tourism / Activity now emits `[ "TouristAttraction", "LocalBusiness" ]` instead of `[ "TouristAttraction", "Organization" ]`.
- The robots chain (field → search / 404 → `blog_public`) is one helper, `roci_effective_robots( $post_id )`; `header.php` prints it, byte-identical.
- A `js` class on `<html>` from one inline pre-paint script (`wp_head` priority 1, lines in `$roci_lines`).

### Updated date

- An "Updated date" side box on every public post type except attachments (`roci_updated_date_post_types`): "Show updated date" and an optional "What changed".
- `roci_post_updated()` and `roci_updated_date_line()`; the parent prints the line in `entry-meta.php` (posts, after the published date) and `page.php` (after the `<h1>`, or before the content with no title).
- Nothing shows until the box is ticked; the date is the real last-modified date.

### llms.txt

- Theme Settings → SEO → "Serve /llms.txt", off by default: a Markdown list of published, indexable pages and posts (front page first), with the Business description and each page's meta description.
- "Custom llms.txt" replaces the whole file. Filters `roci_llms_txt`, `roci_llms_post_types`, `roci_llms_max_links` (40).
- Never served while "Discourage search engines" is on; a physical `llms.txt` wins; saving the tab purges it in LiteSpeed.

### Dark mode (opt-in: `roci-dark-mode`)

- Theme Settings → Design → Colour mode: off, auto (follow the device; default) or toggle (the device plus a visitor toggle). Changing it purges the page cache.
- `data-color-mode` on `<html>`, a `color-scheme` meta, and in toggle mode the saved choice (localStorage `roci-theme`, copied once from `jwd-theme`) applied before first paint.
- `roci_theme_toggle()` / `roci_get_theme_toggle()` print the toggle button; always defined, empty without the flag or outside toggle mode. `dist/js/theme-toggle.js` is enqueued only in toggle mode.
- The parent ships the selector contract and the toggle's styles, no colours; a child ships its dark roles inside the two contract selectors.
- Without the flag, a site's HTML is unchanged; the stylesheet only gains `:root { color-scheme: light }`, the browser's default.

### Admin tools

- **F1 — Pages tabs (every site):** a tab strip ("All pages" + one tab per page screen) across the top of the Pages landing and every page settings screen, when there are two or more screens.
- **F2 — 404 log (opt-in: `roci-404-log`):** missing URLs per day with hits, last referrer and kind (404 or suppressed archive), in Theme Settings → 404 log; 404s are not page-cached while it is on; 90-day retention (`roci_404_log_retention_days`). New action `roci_archive_suppressed`.
- **F3 — Visitor stats (opt-in: `roci-stats`):** daily views and visitors counted from the browser, without cookies or stored IPs, shown in a "Visitors" dashboard widget with a 7-day chart; bots and logged-in users are not counted (`roci_stats_retention_days`, default keep).
- **F4 — IndexNow (opt-in: `roci-indexnow`):** a published or updated indexable page is sent to IndexNow once per 5 minutes per URL, with a key file at `/{key}.txt` and the last 20 results in `roci_indexnow_log` (`roci_indexnow_urls`).

### Docs

- CONVENTIONS: the extension-point catalogue (64 points, ten new names, a helpers / flags / settings table, the `roci_schema_data` array contract and the Tourism exception), schema outputs and their order, the pre-paint script, opt-in modules (dark-mode contract, tables-in-a-theme decision, remove-for-good commands), LiteSpeed `cache-rest` OFF, a per-site onboarding checklist.
- CLAUDE.md: the `el_rocinante_` list (now 13), the file tree, FAQ and schema text, robots and llms.txt, the front-end JS rule and the stylesheet contents.
- File docblocks: `template-parts/faq.php` and `jw_faq_schema()` describe the body-only FAQPage.

### Child follow-ups (per-site run-throughs)

- **One child:** drop its own `hentry` filter (the parent does it now).
- **One child:** migrate its own updated-date meta keys to `roci_post_show_updated` and `roci_post_what_changed`, drop its own "Updated date" box, and have its `entry-meta.php` override call `roci_updated_date_line()`.
- **One child:** move to the parent dark mode — declare `roci-dark-mode`, set Colour mode to toggle, put `roci_theme_toggle()` in the nav and the mobile panel, and delete its own toggle script and the duplicate toggle-label CSS.
- **One child:** remove any pasted WebSite node (the parent prints `home/#website` now), and optionally set the Person `@id` in its `roci_article_author` callback.
- **One child:** drop its own `html.js` flag function (it adds `js` at `wp_head` priority 0, the parent's slot; the parent's pre-paint script adds it now).
- **Every site:** check Business → type (Tourism changed); check pasted schema for collisions (`#website`, FAQPage, Person); remove FAQ Items from pages that render no FAQ; check for a physical `robots.txt` / `llms.txt`; write an llms.txt override where the automatic list is not right; set LiteSpeed `cache-rest` OFF; opt into F2–F4 as wanted.

---

## [8.3.1] — 2026-11-16

**FIX: the site-level business node is multi-typed with Organization.**

**Child action:** if a `roci_schema_data` callback compares `$data['@type']` to a string with `===`: use `in_array()`.

### Why

Ahrefs' AI Discoverability check (and any tool like it) looks for a node whose `@type` is literally `"Organization"`. The site-level node is a `LocalBusiness` / `LodgingBusiness` / `Restaurant` / … — all Organization subtypes in schema.org, but a tool that does not walk the hierarchy reports the site as having no Organization.

### `header.php` 2.5.0 → 2.5.1

- The site-level JSON-LD now emits `"@type": [ "<business type>", "Organization" ]`. Same `@id` (`home/#organization`), same properties, same gates. The `publisher` reference in the BlogPosting node already points at that `@id` and needs no change.
- **A type that is already `"Organization"` stays a single string.** No `[ "Organization", "Organization" ]`.
- The array is built **before** `roci_schema_data`, so the filter still has the last word: a callback receives the array and may change it, or set a single string back to opt out.

⚠ **Contract note for `roci_schema_data` callbacks:** `$data['@type']` is now an array for every built-in type. A callback that compared it with `===` against a string must use `in_array()`. A callback that assigns `'@type'` outright still replaces it, Organization included. No child in this workspace is known to hook the filter (last checked for 7.5.0); grep a child for `roci_schema_data` before deploying to it.

No CSS change. No settings change.

---

## [8.3.0] — 2026-11-04

**FEAT: blog mechanics — single-post seams, BlogPosting schema, reading time. Content-agnostic; every child benefits.**

**Child action:** if the child forks `single.php`: move to the single-post seams (`template-parts/entry-meta.php`, `roci_before_entry_title`) and delete the fork; if it computes reading time itself: use `roci_reading_time()`.

### Why

A child with a blog had two choices: accept the bare `single.php`, or fork it and freeze every later parent fix to that route. 8.3.0 gives the single post the same "override a part, never the template" seams the listings got in 7.1.0, plus the structured data and helpers every blog needs.

### `single.php` 1.3.0 → 1.4.0 — the seams

| Seam | Where | Args |
|---|---|---|
| `roci_before_entry_title` (action) | inside `.entry-header`, immediately before the `<h1>` — the eyebrow slot. Not fired when the title mode is `'none'` | `( 'single', $post_id )` |
| `template-parts/entry-meta.php` (new part) | right after the `<h1>`, inside the header (on its own when the title mode is `'none'`) | `$args['context'] = 'single'` |
| `roci_before_entry_content` (action) | after the entry header, before `.entry-content` — a featured image, a summary | `( 'single', $post_id )` |
| `roci_after_entry_content` (action) | after `.entry-content` and `wp_link_pages()`, inside the `<article>` — a call to action, previous / next | `( 'single', $post_id )` |

**The default `entry-meta.php` is minimal:** on a `post` only, `<div class="entry-meta"><time class="entry-date published" datetime="…">…</time></div>`. No author, no category, no links (an author or category link would point at an archive the parent 404s). Other post types reaching `single.php` print nothing, exactly as before. **That date line is the only visible change for a child that hooks nothing.**

### BlogPosting JSON-LD — `inc/schema/article-schema.php` (new), `header.php` 2.4.1 → 2.5.0

On a singular route whose post type is in `roci_article_schema_post_types()` (default `array( 'post' )`), `header.php` prints a BlogPosting node after the FAQ block, under `<!-- Schema JSON-LD — Article -->`:

| Property | Source |
|---|---|
| `headline` | the title, tags stripped, entities decoded |
| `datePublished` | the post's time, ISO 8601 with offset |
| `dateModified` | **the real `post_modified`, always** — a child's "Updated" line is display only |
| `author` | a Person, the author's display name; filter `roci_article_author( $author, $post_id )` (add a `url`, or return empty to omit) |
| `publisher` | `{ "@id": home/#organization, "name" }` — a reference to the site-level node — when Theme Settings → Business → name is set (the same gate that prints that node); otherwise an Organization with the site name and home URL |
| `image` | the featured image as an ImageObject (url, width, height); omitted when there is none |
| `mainEntityOfPage` | a WebPage whose `@id` is the page's canonical |

- **`roci_article_schema( $data, $post_id )`** has the last word: extend the node, or return `false` / `array()` to print nothing.
- **A post whose own Schema JSON-LD field already declares an Article-family `@type`** (Article, BlogPosting, NewsArticle, TechArticle) gets no automatic node, so a pasted one is never doubled (`roci_schema_has_article_type()`, internal).
- Encoded script-safe (`</` → `<\/`), like every other parent schema block.
- **`article:published_time` and `article:modified_time`** meta print in the Open Graph block on the same routes (`roci_is_article_route()`, `roci_article_times()`). They stay when `roci_article_schema` switches the JSON-LD off.

### Comment-feed links removed — `inc/comment-suppression.php` 1.0.0 → 1.1.0

`feed_links_show_comments_feed` and `feed_links_extra_show_post_comments_feed` return false, so neither the site's "Comments Feed" `<link>` nor a post's comments-feed `<link>` prints. They advertised empty feeds, since comments are off everywhere. **The main RSS feed and its link are unchanged.**

### Helpers — `inc/helpers.php` 1.21.0 → 1.22.0

- **`roci_reading_time( $post = null )`** — whole minutes: words ÷ 230, rounded up; 1 minimum for any words, 0 for none or a missing post. Block comments, shortcodes and tags are stripped before counting. Filter `roci_reading_time_wpm( 230, $post_id )`; a non-positive value falls back to 230. Wording and thresholds are the child's.
- **`jw_target_external_links( $html )`** — `jw_wysiwyg_body()`'s link pass on its own (target, merged rel, the new-tab note), with no shortcode expansion. For already-rendered HTML, e.g. a child's own `the_content` callback after core's `do_shortcode`. `jw_wysiwyg_body()` now calls it; **its output is byte-identical**. The parent hooks it nowhere.

### Files

| File | Version |
|---|---|
| `single.php` | 1.3.0 → 1.4.0 |
| `template-parts/entry-meta.php` | new, 1.0.0 |
| `header.php` | 2.4.1 → 2.5.0 |
| `inc/schema/article-schema.php` | new, 1.0.0 |
| `inc/comment-suppression.php` | 1.0.0 → 1.1.0 |
| `inc/helpers.php` | 1.21.0 → 1.22.0 |
| `functions.php` | 1.20.0 → 1.21.0 (requires the schema file) |

**No CSS change** (`dist/css` untouched; no Build commit). No breaking change: every seam defaults to the 8.2.0 markup apart from the date line on posts.

---

## [8.2.0] — 2026-11-03

**FEAT: visitor confirmation emails (auto-replies), per form, off by default.**

**Child action:** none

### Why

After a successful submission the visitor gets a short confirmation. Each form decides whether to send one, and a form can send a different reply depending on a field's value, for example a platform it can't help with.

### Configuration — on the form's declaration (`roci_forms`)

Normalised in `forms-registry.php` (1.0.0 → 1.1.0):

| Key | Type | Default | Meaning |
|---|---|---|---|
| `autoreply_enabled` | bool | `false` | send the confirmation |
| `autoreply_subject` | string | `''` | the subject (merge tags allowed) |
| `autoreply_body` | string | `''` | plain text; a blank line starts a paragraph |
| `reply_window` | string | `''` → "one working day" | `{reply_window}` |
| `autoreply_variants` | list | `array()` | `{ field, values[], subject, body, success_message }`. **The first match wins**, else the default. A variant needs a field of the form and at least one value; otherwise it is dropped with a `WP_DEBUG` notice. |

A variant's `success_message` also replaces the on-page message, through `roci_form_success_message_for()`:
- on the no-JS path, the 303 carries `roci_v={index}` (no personal data) and `forms-render.php` (1.1.0 → 1.2.0) reads it;
- on the background submit, the REST reply's `message` (`forms-rest.php` 1.0.0 → 1.1.0).

### Merge tags — the only four

- `{name}`: the **first word** of the name-role field, letters only (an inner hyphen or apostrophe is allowed), **at most 40 characters**. Anything else gives "there": a URL, an address, digits or markup.
- `{site_name}`, `{form_title}`, `{reply_window}`.
- Any other `{…}` is left as typed, so no other field can be merged in.
- The subject is forced onto one line, and the HTML version escapes every paragraph.

### Abuse safety

- **Sent only from the `sent` end of `roci_process_form_submission()`** (`forms-handler.php` 1.2.0 → 1.3.0), after every check passed and the submission was stored. So it is never sent for the honeypot, a validation error, the rate limit or a failed or missing Turnstile check. **It is not sent for a held (no-JS, unverified) submission either**, which is skipped with a reason.
- **The visitor's text is never echoed:** no message, URL or free text, only the filtered `{name}`. The copy is the site's, in code.
- **At most one per address per form per 24 hours.** The key is a transient on a hash of the address and form; the address itself isn't stored there. Case and spaces don't get round it. A failed send sets no mark.

### Sending

- `wp_mail()`, so the mail module's SMTP and site sender apply, with **Reply-To the form's notification recipient**.
- The body is multipart/alternative: a plain HTML version (the site name, the paragraphs, no images, no links) with the plain text as `AltBody`, set on `phpmailer_init` for that send only.

### Recorded

Stored on the submission (`forms-cpt.php` 1.1.0 → 1.2.0):
- `_roci_autoreply_status`: `sent` | `failed` | `skipped`;
- `_roci_autoreply_reason`: the error, or why it was skipped (off / held / no valid email / no copy / 24h);
- `_roci_autoreply_variant`: -1 for the default.

The Submissions **Mail** column shows "Notification: … / Auto-reply: …", and the details box repeats it.

### Preview

- **Theme Settings → Mail** gains an "Auto-replies" section (`tab-mail.php` 1.0.0 → 1.1.0 fires the new `roci_mail_tab_extra` action). Per form it shows on / off, the reply window, and each reply's subject, body and on-page message, read-only with `{name}` shown as "Ana".
- **"Send me a preview"** sends the default and every variant to the form's notification recipient, with "[Preview]" in the subject. There's no 24h limit and nothing is stored. It is checked with a nonce and `manage_options`.
- **`wp roci mail-preview <form> [<to>]`** does the same from the server.

### Files

New `inc/forms/forms-autoreply.php` 1.0.0, required by `forms-loader.php` (1.1.0 → 1.2.0).

### Breaking changes

None. Auto-replies are off unless a form sets `autoreply_enabled`. A child on an older parent can declare the keys; they are ignored there.

---

## [8.1.0] — 2026-11-03

**FEAT: the mail module — authenticated SMTP for every `wp_mail()`, with no plugin. Each site's sender is set in Theme Settings → Mail.**

**Child action:** none

### Why

Form notifications (and every other `wp_mail()`) went out through the server's PHP mail or depended on a per-site SMTP plugin. Every El Rocinante site now sends through an authenticated provider. Brevo comes first, but nothing is Brevo-specific. Credentials stay out of the database.

### The module — `inc/mail/mail.php` (new 1.0.0, required from `functions.php` 1.19.2 → 1.20.0 under a "MAIL" banner)

- **Credentials: `wp-config.php` constants only**, per site, never stored: `ROCI_SMTP_HOST`, `ROCI_SMTP_PORT` (default 587, or 465 with ssl), `ROCI_SMTP_USER`, `ROCI_SMTP_PASS`, `ROCI_SMTP_SECURE` (`tls` | `ssl` | `''`), and the optional `ROCI_SMTP_DISABLED`.
- **State** (`roci_mail_state()`), checked in this order. Only `active` changes anything:
  - `plugin` — Post SMTP, WP Mail SMTP (and Pro) or FluentSMTP is active. It is read from the active-plugin lists; filter **`roci_mail_smtp_plugins`**.
  - `disabled` — `ROCI_SMTP_DISABLED` is set.
  - `off` — HOST, USER or PASS is missing.
  - `active`.
- **Sending:** `phpmailer_init` → `isSMTP()`, `SMTPAuth`, host / port / secure, `Timeout` 15 (filter **`roci_mail_timeout`**), `SMTPDebug` 0.
- **Sender:** `wp_mail_from` / `wp_mail_from_name` (priority 20) put Theme Settings → Mail's From email / name in place of **WordPress's default only** (`wordpress@{site}` / "WordPress"). A caller that set its own From keeps it, and an invalid setting leaves the default.
- **Recipient** (`roci_mail_recipient()`): Mail → Form notifications to, then the 8.0.x Integrations → Forms → Send Submissions To (kept so no site changes silently), then Business → Email, then `admin_email`.
- **`roci_mail_send_capturing()`:** `wp_mail()` plus the `wp_mail_failed` (PHPMailer) error text. The listener is removed after the send.
- **Secrets:** the password is never output, stored or logged. `roci_mail_scrub()` removes it (and the unmasked user) from any provider message, and `roci_mail_mask()` masks the user everywhere it is shown.
- **WP-CLI:** `wp roci mail-test [<to>]` and `wp roci mail-status`.

### Theme Settings → Mail (new tab; `tabs/tab-mail.php` 1.0.0; `settings-page.php` 1.2.1 → 1.3.0, `settings-register.php` 1.5.3 → 1.6.0, `settings-sanitize.php` 1.11.0 → 1.12.0)

- **Option row `roci_mail`:**
  - `from_name`;
  - `from_email`, which must be valid and is dropped with a notice otherwise. A warning shows when its domain is not the site's: verify SPF / DKIM for it;
  - `recipient`, valid or dropped.
- **A read-only status line:**
  - active, with host:port, TLS / SSL and the masked user;
  - off (constants missing);
  - disabled;
  - handed to the named plugin.
- **"Send test email":** sends to the recipient, or to an address typed beside it, through `wp_mail()`. It shows success or the PHPMailer error. It is checked with a nonce and `manage_options`, and posts to `admin-post.php?action=roci_mail_test`. It sends with the saved settings.

### Forms (`forms-handler.php` 1.1.0 → 1.2.0, `forms-cpt.php` 1.0.0 → 1.1.0, `forms-loader.php` 1.0.1 → 1.1.0)

- **Addresses:** Reply-To is the visitor's name and email when the form has a valid email field; From stays the site's sender. The recipient resolves through `roci_mail_recipient()` after a form's own `recipient`.
- **Delivery recorded on each submission:**
  - `_roci_mail_status` is `sent` or `failed`;
  - on failure, `_roci_mail_error` holds the `wp_mail_failed` text with credentials scrubbed, or "No valid recipient".
- **Submissions screens:**
  - a new **Mail** column (Sent / Failed + the error);
  - the details box shows the error;
  - 8.0.x rows fall back to `_roci_form_mailed`;
  - a notice appears when mail is still the server's default.
- **Integrations → Forms:** the recipient field moved to the Mail tab, and this section links there. A value saved here in 8.0.x is still honoured and kept on save.
- **Unchanged:** submissions are always stored before mail runs.

### Docs

The parent README gains **"Setting up mail on a site"**; CONVENTIONS.md gains a Mail section.

### Breaking changes

None.
- A site **without** the constants sends mail exactly as before, with the same sender and the same recipient chain.
- A site with Post SMTP / WP Mail SMTP / FluentSMTP active is untouched.
- No CSS change.

---

## [8.0.2] — 2026-11-03

**FIX (forms.js 1.1.0 → 1.1.1): the success scroll lands on the form's section, and every scroll clears the sticky header.**

**Child action:** none

### Why

On a staging site's contact page, after a background submit succeeded, the page scrolled so the success message sat right under the sticky header. The section's prompt and heading ("> send_a_message" / "Send me a message") ended up off screen, so the message read as out of context.

### What changed

- **Success target.** The view lands on the start of the form's containing section, so the prompt, heading and intro stay above the message. In priority order:
  1. the nearest ancestor with **`data-roci-form-anchor`**, so a child can choose another anchor;
  2. else `closest( 'section' )`;
  3. else the message itself.

  If the section is so tall that the message would still be below the fold, the message is used instead.
- **Scroll only when needed:** when the anchor's top is above the viewport or under the header, or the message (or the summary) runs off the bottom. Otherwise nothing moves.
- **The header offset, on every scroll** (success and the error summary):
  - `html`'s computed `scroll-padding-top` when the site sets one. That is the offset its anchor jumps and focus already use, and on one child it includes the admin bar.
  - Otherwise it is **measured**: the header when it is `fixed` or `sticky`, plus a fixed `#wpadminbar`.
  - Then **+24px** of breathing room.
  - The header is found through `rociForms.headerSelector`: the new filter **`roci_forms_header_selector`**, default `#site-header, .site-header` (`functions.php` 1.19.1 → 1.19.2).
- **One scroll:** focus still uses `preventScroll`, and the scroll is a single `window.scrollTo()`. It is smooth unless reduced motion is on (then instant, as before), and never above the page top.
- **Error path:** it still scrolls to the error summary, now clear of the header.

### Not changed, on purpose

**The parent still sets no `html { scroll-padding-top }`, and adds no header-height property.**
- Scroll padding on `html` and scroll margin on a target **add up**.
- The parent already offsets `#main-content` with `scroll-margin-top: var(--site-header-h, 12rem)`.
- Children offset their own sections and bands with `scroll-margin-top`. One child documents this choice; another does it on its anchor nav and form band.
- A parent rule would double those offsets.

So the no-JS `#roci-form-{id}` fragment landing stays the site's own header offset. One child already sets `html { scroll-padding-top: var(--site-header-h) }` (+ admin bar), so it lands clear of its header, and forms.js reads that same value. `--site-header-h`, published by each child, stays the network's one header-height property.

### Breaking changes

None. No CSS change (dist/css unchanged), no markup change, and no child change needed.

---

## [8.0.1] — 2026-11-03

**FEAT/FIX (forms): with JavaScript, a form submits in the background, so the page never reloads.**

**Child action:** if the child overrides `template-parts/form.php`: keep the form root id and the `roci_form_id` input, or forms send by page reload.

### Why

On a staging site, a valid submit looked jumpy: the POST reload, then the 303 redirect, plus a child's cross-document page transition, gave two visible reloads. The no-JS path was fine and is kept exactly as it was.

### What changed

- **New endpoint, `POST /wp-json/roci/v1/form/{id}`** (`inc/forms/forms-rest.php`, new 1.0.0; registered only when the child opted in to `roci-forms`). The body is the form itself as `multipart/form-data`, with the same field names as the page POST plus `roci_source` (the page URL; kept only when it is on this site, else the referer, else the home URL).
  - **200** `{ ok: true, form, message, classes: { success } }`. The honeypot gets the same reply, so a bot can't tell.
  - **422** `{ ok: false, form, errors: { field: message }, notes: [ … ], summary }`.
  - **404** `{ ok: false, code: "roci_form_unknown" }`.
  - Public, with no nonce (decision D4), and **never cached**: `nocache_headers()`, `Cache-Control: no-store`, `X-LiteSpeed-Cache-Control: no-cache` and `litespeed_control_set_nocache` on every reply.
- **One pipeline:** the checks moved out of `roci_handle_form_post()` into **`roci_process_form_submission()`** (`forms-handler.php` 1.0.0 → 1.1.0), unchanged: honeypot, fields, rate limit, Turnstile, store, mail, `roci_form_submitted`. The page POST and the endpoint both call it, so they can't drift. On the endpoint the browser ran JavaScript by definition, so a missing Turnstile token is "complete the check", never "held".
- **`dist/js/forms.js` 1.0.0 → 1.1.0:** the submit is sent with `fetch()`, and the result is drawn **in place** using the part's own classes and ids.
  - **Errors:** the summary is drawn first in the form and focused. Each field's message goes above its control. `aria-invalid` and `aria-describedby` (help + error) are set, and cleared from fields that are now fixed. The values stay as typed, and Turnstile is reset.
  - **Success:** the form is replaced by the success message (the part's "sent" markup), which is focused.
  - **Focus without the browser's jump:** the target is scrolled into view only when it is off screen, and not smoothly under reduced motion.
  - **While sending:** the button is disabled and `aria-disabled`, and its label reads "Sending…". The form is `aria-busy`, a polite status line says "Sending…", and a second submit is ignored.
  - **Fallback to the page POST, unchanged:** this happens with no `fetch` / `FormData` / endpoint, a form without its root id or `roci_form_id` input, a network failure, a reply that isn't JSON (a 5xx, a firewall page), or a 404.
- **`roci_form_errors_title()`** (`forms-render.php` 1.0.0 → 1.1.0): the summary heading, shared by the part and the endpoint.
- `template-parts/form.php` 1.0.0 → 1.0.1: uses the helper (same output) and documents which ids a child override must keep for the in-place rendering.
- `functions.php` 1.19.0 → 1.19.1: `wp_localize_script( 'el-rocinante-forms', 'rociForms', { endpoint, sending, errorPrefix } )`. `forms-loader.php` 1.0.0 → 1.0.1: requires the new file.

### Breaking changes

None. The page POST, its fragment landing, the 303 and `?roci_sent=` are as in 8.0.0. No style change (dist/css unchanged), and no child change is needed. A child that overrides `template-parts/form.php` keeps working: without the root id or `roci_form_id` input forms.js uses the page POST, and without a control's `roci-form-{id}-{field}` id that field's error shows in the summary only.

---

## [8.0.0] — 2026-11-03

**FEAT: the parent's forms module, `roci-forms` — plus a footer credit setting and two text fixes.**

**Child action:** if the child overrides `template-parts/footer/site-footer.php`: echo `roci_footer_credit()` after the copyright line.

**Major as a declared milestone (owner decision), not for a breaking change. There are NO breaking changes for existing children:** every new feature is off until a child opts in (`add_theme_support( 'roci-forms' )`) or an admin sets the footer credit (default None). No template, filter, setting key or class a child already uses changed. The only output change on an untouched site is the compiled stylesheet, which gains rules under `:where(.roci-form)` that match nothing until a form renders.

### Why

Owner decision: forms live in the parent, not a per-site plugin, so every El Rocinante site can use them. This replaces the plan for a separate forms plugin (never built).

### The forms module — `inc/forms/` (all new, 1.0.0)

- **Opt-in gate** (`forms-loader.php`): `roci_forms_enabled()` reads `current_theme_supports( 'roci-forms' )`. Every hook checks it **at run time**, because the parent's `functions.php` loads before the child's `after_setup_theme`. Off → no CPT, no shortcode, no scripts, no cron, no settings section, no privacy hooks. Required from `functions.php` (1.18.0 → 1.19.0) under a new "FORMS (roci-forms)" banner.
- **Forms in code** (`forms-registry.php`): the child declares them on the **`roci_forms`** filter (id ⇒ label, fields, submit_label, success_message, recipient, subject). Field types: text, email, url, select, textarea. Each field: id, label, required, help, options (select), autocomplete, `role` (name / email / site — the admin columns, the privacy match and Reply-To), maxlength. Normalised once per request by `roci_get_forms()` / `roci_get_form()`; an invalid field is dropped with a `WP_DEBUG` comment. The parent ships no forms (§12.4).
- **Embedding** (`forms-render.php` + the new part `template-parts/form.php`): **`[roci_form id="…"]`**. Markup in the part, so a child overrides the part. BEM classes (`.roci-form`, `__field`, `__label`, `__required`, `__help`, `__error`, `__errors`, `__submit`, `__success` …); class slots through the new **`roci_form_classes`** filter.
- **Accessibility:**
  - `<label for>` on every control, with "(required)" **in text** plus `aria-required`;
  - help and error joined in `aria-describedby`, with `aria-invalid`;
  - an error summary at the top, linking to each field;
  - focus on the summary or the success message **without JS** (`autofocus` + `tabindex="-1"`, the action's `#roci-form-{id}` fragment);
  - `novalidate`, so every message is the server's.
- **Submission** (`forms-handler.php`, on `template_redirect`): the form posts to its own page.
  - Order of checks: honeypot (silent fake success), then field validation and sanitising, then the rate limit, then Turnstile.
  - **Errors render in the POST response**; success stores, mails, fires **`roci_form_submitted`**, then **303** to `?roci_sent={id}`.
  - Field names are namespaced (`roci_fields[…]`), because WordPress reads public query vars from POST.
- **No nonce** (owner decision D4): the GET markup is identical for every visitor, so **a page with a form needs no page-cache exclusion**. The POST response sends `nocache_headers()` plus LiteSpeed's `litespeed_control_set_nocache`.
- **Spam:**
  - **Cloudflare Turnstile**, using `ROCI_TURNSTILE_SITE_KEY` / `ROCI_TURNSTILE_SECRET_KEY` from `wp-config.php` only, verified server-side with the token and secret (no `remoteip`).
  - **No-JS submissions are held**: stored as `held` and mailed "[Unverified]" (D2).
  - **Keys missing:** honeypot + rate limit only, with an admin notice (D3). An unreachable Cloudflare counts as a failed check.
  - **Rate limit:** 5 sent submissions per form per 10 minutes per client, keyed by a hash in a transient (never the IP). Filterable with **`roci_form_rate_limit`**. `ROCI_FORMS_TRUST_CF_IP` opts a proxied site into `CF-Connecting-IP`.
- **Email:**
  - **Recipient:** the form's `recipient`, then Integrations → Forms → Send Submissions To, then the Business email; last word **`roci_form_recipient`**.
  - **Headers:** Reply-To is the visitor (CR/LF stripped, re-validated). From is left to WordPress / SMTP.
  - **Content:** a plain-text body. The subject is "[Site] New {label} from {name}", filterable with **`roci_form_email_subject`**.
- **Storage** (`forms-cpt.php`): private CPT **`roci_submission`**.
  - No front end, no REST; every capability maps to `manage_options`, and there's no "Add new".
  - **Admin list:** a Submissions menu with columns Date · Form · Name · Email · Site · Status, a Form filter, sortable columns, and Mark as read (row and bulk). A read-only detail box; opening a submission marks it read.
  - **What's stored:** the values, as one meta array — **an approved exception to §12.3 (D12)** — with name, email and site also as their own keys. No IP, no user agent.
- **Privacy** (`forms-privacy.php`):
  - a daily `roci_forms_cleanup` cron deletes submissions older than the retention period (**default 730 days**, 0 keeps them forever);
  - personal-data exporter and eraser for Tools → Export / Erase Personal Data, matched on the email;
  - a suggested paragraph in the privacy-policy guide.
- **Settings:** a **Forms section in Theme Settings → Integrations**, added on `roci_integrations_extra` and shown only when enabled. It shows Turnstile configured / not configured (never the keys), the recipient override and retention days. `roci_sanitize_integrations()` keeps those values when the section is absent.
- **Assets:**
  - `dist/js/forms.js` (new, enhancement only: marks JS as present, repeats focus, focuses a field from the error summary, stops a double submit);
  - Cloudflare's Turnstile `api.js` (external, deferred — D13).

  Both are registered in `el_rocinante_enqueue_assets()` only when enabled, and enqueued only by the form part. Turnstile loads only with keys configured.
- **Styles:** `Build/scss/components/_forms.scss` (new) — structure only, every rule under `:where(.roci-form)`: stacking, full-width controls, the off-screen honeypot, error text in `--color-danger`, and 65px reserved for the Turnstile widget. `main.scss` 1.2.0 → 1.3.0.

### Footer credit — Theme Settings → Footer

- **Settings:** the Footer tab (`tab-footer.php` 1.1.2 → 1.2.0) gains **Credit** (None / Built by Jota Works / Powered by Jota Works, default **None**) and **Followed link**. When Followed link is off, the credit carries `rel="nofollow"`.
- **Helpers:** new `roci_footer_credit_options()` and `roci_footer_credit()` (`inc/helpers.php` 1.20.1 → 1.21.0) link to the theme author's site. `nofollow` is merged into the **one** `rel` with `noopener noreferrer`. On that site itself the link is internal, with no new tab and no nofollow.
- **Output:** the parent's footer part (`template-parts/footer/site-footer.php` 1.0.1 → 1.1.0) prints the credit after the copyright line. A child that overrides that part calls `roci_footer_credit()` itself. Byte-identical while the setting is None.
- **Sanitiser:** `roci_sanitize_footer()` (`settings-sanitize.php` 1.10.0 → 1.11.0) whitelists `credit` against the options list and stores `credit_follow` as `'1'` / `''`.

### Text fixes

- The Footer Tagline note no longer says "Uses Apalu font if set" (a leftover from another site).
- "JotaWorks" → "Jota Works" where it is the brand in text: the `style.css` Description, the `comment-suppression.php` docblock (a comment-only edit, so that file's version and date stay put per §3), and the Build repo's `package.json` description.
- **Kept on purpose:** `Author: JotaWorks` (the network-wide field, decision D5), the `JotaWorks-WD` org in URLs, and this changelog's historical entry (D6).
- `faq-accordion.js` and `functions.php` comments no longer call the FAQ script the parent's only front-end script (comment-only in the JS file).

### Unchanged

`header.php`, every existing template and part except the footer part, every existing filter and setting key, and the page bundles.

---

## [7.9.0] — 2026-10-31

**FEAT: an optional secondary phone in Theme Settings → Business.**

**Child action:** if the site shows a second phone number: read the Secondary Phone field (Theme Settings → Business) and print it only when non-empty.

Minor: one new optional field. Every child gets it on deploy; nothing changes on a site until the field is filled, and the parent itself renders it nowhere.

### Why

Some businesses publish two numbers (an office line and a mobile, say). The second needs a home in settings so a child's contact display can read it, without disturbing the single `telephone` the structured data publishes.

### The Business tab — `inc/theme-settings/tabs/tab-business.php` (1.8.0 → 1.9.0)

- **New field "Secondary Phone"** directly under the existing number, stored as `roci_business['phone_secondary']`, with the note "Optional. Shown alongside the primary number where the theme displays contact details."
- **The existing field is relabelled "Primary Phone".** Label only: its stored key stays `phone`, so every saved value and every `roci_setting( 'business', 'phone' )` read is untouched.

### The sanitiser — `inc/theme-settings/settings-sanitize.php` (1.9.0 → 1.10.0)

- `roci_sanitize_business()` returns `phone_secondary`, sanitised exactly like `phone` (`sanitize_text_field()`, `''` when absent). Tab and sanitiser stay in sync, so saving the tab never wipes the new key.

### Reading it

- `roci_setting( 'business', 'phone_secondary' )`, the same reader the primary uses. No new helper.
- **A display shows the secondary only when it is non-empty.** The parent ships no front-end phone output, so that rule is the child's to apply.

### Unchanged

The LocalBusiness JSON-LD: `telephone` is still the primary `phone` alone, and the secondary is never published as structured data. `header.php`, `dist/css` and `dist/js`.

---

## [7.8.1] — 2026-10-26

**FIX: a 404 page is `noindex`. It printed `<meta name="robots" content="index, follow">`.**

**Child action:** none

Patch: one condition in `header.php`. Every child gets it on deploy with no change on its side; no child hook, template or setting is involved.

### Why

The theme unhooks core's `wp_robots()` (`functions.php`), and `header.php`'s ROBOTS block re-applies what the site needs from it. Search results were covered (v6.40.4); a 404 was not. A 404 owns no post (v7.0.0), so it took the `index, follow` default. The HTTP 404 status already keeps the URL out of search engines, so this makes the tag agree with the status rather than contradict it.

### The head — `header.php` (2.4.0 → 2.4.1)

- The search branch of the ROBOTS block is now `is_search() || is_404()` → `noindex, follow` ("follow" keeps link discovery, as on search).
- **Order unchanged:** per-page field → search / 404 → `blog_public`. "Discourage search engines" still wins last.

### Unchanged

The HTTP 404 status (core's), the 404 and search templates and parts, canonical / OG handling on both routes, `dist/css` and `dist/js`.

---

## [7.8.0] — 2026-10-21

**FEAT: the FAQPage JSON-LD is printed in `<head>`, with the page-level and site-level schema, instead of after the FAQ section in the body.**

**Child action:** none

Minor: one new output block in `header.php`. Every child gets it on deploy. A page whose template renders the FAQ still publishes exactly one FAQPage with the same content; it simply moves from the body to the head.

### Why

Owner decision: all of a page's structured data is printed in one place, the `<head>`.

### The head — `header.php` (2.3.0 → 2.4.0)

- **New block after the site-level LocalBusiness block**, under a `<!-- Schema JSON-LD — FAQ -->` banner: on a singular route, when `roci_get_faq_items( get_queried_object_id() )` returns items, it calls `jw_faq_schema( get_queried_object_id() )`. The FAQPage covers every item, every section included.
- The output is buffered, so the banner prints only when a block does (`jw_faq_schema()` can still print nothing, for instance when an item decodes to blank).
- Not on a listing route: no post owns its `<head>`.

### No duplicate

- **`jw_faq_schema()` prints once per post per request** (since 7.6.0), so the FAQ part's call after the accordion prints nothing for the post the head covered. **The call stays in the part as the fallback** for what the head does not cover: a non-singular route, or a part rendered with another post's `post_id`.
- **The same guard covers a child's own FAQ part.** One that calls `jw_faq_schema()` with no argument resolves to the queried post on a singular route, which is the post the head just printed, so that call is a no-op as well.

### ⚠ Published whenever the post has items

The head prints the FAQPage whenever the queried post has complete FAQ Items, **whether or not its template renders the FAQ part.** Before 7.8.0 a post whose template rendered no FAQ published nothing. A template that does not show the questions must not have FAQ Items saved, or the page publishes questions it does not show.

### Docs only

- `inc/helpers.php` (1.20.0 → 1.20.1): `jw_faq_schema()`'s docblock names its two callers.
- `template-parts/faq.php` (1.1.0 → 1.1.1): the summary line and THE SCHEMA describe the head and the fallback.

### Unchanged

`jw_faq_schema()`'s code and output, `roci_get_faq_items()`, the part's markup, `dist/css` and `dist/js`.

---

## [7.7.0] — 2026-10-21

**FEAT: grouped FAQ sections. One page can show its FAQ as several accordions, each under its own H2, while one FAQPage still covers every question.**

**Child action:** if the child re-sets the `.roci-faq` band padding: add its own rule for consecutive FAQ bands.

Minor and additive: an optional sub-field, an optional helper parameter, a new helper, a new part argument and a new `source` value. **A render without `section` is byte-identical to 7.6.0**, and rows saved before 7.7.0 read as unsectioned, so no child's output changes on deploy.

### Why

A FAQ page with many questions reads better grouped ("Before You Book", "On the Tour", …). The part rendered one accordion per post, and the FAQ Heading field beat the `heading` arg, so several renders on one page printed the same questions under the same H2.

### The field — `inc/metabox/metabox-faq-fields.php` (1.3.0 → 1.4.0)

- **New optional sub-field `faq_section`** ("Section", text, no default), last in each `jw_faq_items` row so existing rows look unchanged. Items that share a section are grouped under it.
- The FAQ Heading field's description now says it heads the page's main (unsectioned) questions, which is what it does under the new chain.
- Storage is unchanged in kind: one post-meta row, `jw_faq_items`, a serialized list keyed `faq_question` / `faq_answer` / `faq_section`.

### The data — `inc/helpers.php` (1.19.0 → 1.20.0)

- **`roci_get_faq_items( $post_id = 0, $section = null )`.** Every item now carries `'section'` (trimmed, `''` when blank or absent). `$section` filters after the complete-pair test: `null` returns every pair (7.6.0's set), `''` only the unsectioned, a name only that section. Names match trimmed and case-insensitively (multibyte with mbstring, ASCII otherwise; core shims no `mb_strtolower()`, so this never fatals without it). Re-indexed from 0.
- **New `roci_get_faq_sections( $post_id = 0 )`:** the named sections in order of first appearance among the complete pairs, first spelling kept, `''` never listed. Its docblock carries the canonical loop.
- **`jw_faq_schema()` is unchanged** and still reads every pair, so one FAQPage covers every section, once per post per request.

### The part — `template-parts/faq.php` (1.0.0 → 1.1.0)

- **New `section` arg**, tested with `array_key_exists()`: absent = every item (7.6.0, byte-identical); `''` = unsectioned only; a name = that section.
- **A named section's heading:** default → **the section's name** (as its first item stores it; `source` `'section'`) → `heading` arg → `roci_faq_heading`. **The FAQ Heading field is not consulted**, or one page-level value would head every section. An absent or `''` section keeps 7.6.0's chain, field included.
- **The parity contract:** the FAQPage publishes every item, so a page that renders by section must render every section and then the unsectioned remainder:

  ```php
  foreach ( roci_get_faq_sections() as $section ) {
      get_template_part( 'template-parts/faq', null, array( 'section' => $section, 'id' => sanitize_title( $section ) ) );
  }
  get_template_part( 'template-parts/faq', null, array( 'section' => '' ) );
  ```

- A section with no complete items renders nothing (no section, no enqueue). The first render that prints anything publishes the FAQPage.
- Unchanged: the ARIA contract, the per-render ids (`faq-…`, `faq-2-…`), the enqueue (WordPress prints the script once however many renders call it). A section anchor without the `faq-` prefix cannot collide with the generated ids.

### The styles — Build `scss/components/_faq.scss` (1.0.0 → 1.1.0)

- **Consecutive FAQ bands share one gap:** `:where(.roci-faq) + :where(.roci-faq) { padding-top: 0; }`. Zero specificity, so a child skin that re-sets the band's padding overrides it and needs its own adjacent rule.
- `dist/css/style.css` grows from 9,077 to 9,127 bytes. `!important` count unchanged (5).

### Unchanged

`dist/js/faq-accordion.js` (already one accordion per container), `el_rocinante_enqueue_assets()`, the `jw_faq_heading` meta key, the once-per-post schema guard.

---

## [7.6.0] — 2026-10-17

**FEAT: the FAQ display (markup, accordion script, styles) moves into the parent. FIX: `jw_faq_schema()` prints once per post per request.**

**Child action:** If the child ships its own FAQ accordion (template-parts/faq.php, script, styles): decide at the catch-up whether to switch to the parent's FAQ part (cleanup item 10). If it has a jw_faq_heading injector: delete it. Deploy the parent first.

Minor: a new template part, helper, filter, field and script. **No child's output changes on deploy:** the parent's styles and script reach only markup carrying `.roci-faq`, which only the new parent part prints, and a child's own `template-parts/faq.php` still overrides the part child-first. Children switch in their own follow-up commits.

### Why

Two children carried their own copy of the same accordion: the markup, the script and the styles, differing in colours and details. The parent already owned the data (`jw_faq_items`) and the schema (`jw_faq_schema()`). The display now joins them, so every child gets it from one call.

### The part — `template-parts/faq.php` (new, 1.0.0)

- **One call:** `get_template_part( 'template-parts/faq' )`, with optional `$args`: `heading`, `id` (an id on the `<section>`, for an anchor) and `post_id` (default: the queried page on a singular route).
- **Renders nothing** unless the page has at least one item with both a question and an answer: no section, no heading, no script, no schema.
- **The ARIA contract** is the children's, unchanged: `button[aria-expanded][aria-controls]` inside an `h3`, a `div[role="region"][aria-labelledby][hidden]` panel. The section is named by its `h2` (`aria-labelledby`). Ids are unique per render (`faq-…`, then `faq-2-…`).
- **`.roci-faq` on the section** is the scope of the parent's styles and script.
- **Answers** go through `wpautop()` then `wp_kses_post()`.
- **The heading** resolves default → `heading` arg → the page's FAQ Heading field → **`roci_faq_heading( $heading, $context )`**, the last word. `$context` carries `post_id` and `source` (`default` / `arg` / `field`), so a callback can set a site default without overriding a page's own heading. Default "Frequently Asked Questions", translatable.
- **The schema** is printed after the markup, from the same rows.

### The data and the schema — `inc/helpers.php` (1.18.0 → 1.19.0)

- **New `roci_get_faq_items( $post_id = 0 )`:** a post's complete pairs, trimmed, as stored. One source for the part, `jw_faq_schema()` and any child that gates an anchor or wrapper on "this page has a FAQ".
- **FIX — `jw_faq_schema()` prints once per post per request.** Two renders of the part on one page used to print two FAQPage blocks. A different post still gets its own. Signature unchanged.
- **Changed default:** with no `$post_id`, `jw_faq_schema()` now reads the queried page on a singular route (was `get_the_ID()`, which a secondary loop can move). Off singular routes it still uses `get_the_ID()`.

### The heading field — `inc/metabox/metabox-faq-fields.php` (1.2.2 → 1.3.0)

- **New `roci_faq_heading_field()`** adds an optional "FAQ Heading" text field (post meta `jw_faq_heading`, no default) to the top of the FAQ Items box, on `rwmb_meta_boxes` **priority 30**.
- **It is skipped when the box already has a `jw_faq_heading` field.** A child that injects its own at a lower priority keeps its field and sees no duplicate. When the child drops its injector, the parent's field reads the same meta key, so saved headings survive.

### The script — `dist/js/faq-accordion.js` (new, 1.0.0)

- **The parent's first front-end script file.** Registered in `el_rocinante_enqueue_assets()` (`functions.php` 1.17.0 → 1.18.0) as `el-rocinante-faq-accordion`, footer, `filemtime()`. **Enqueued only by the part**, so a page without an accordion never requests it.
- Binds only `.roci-faq .faq-accordion`. One panel open per container; height animates 0 ↔ `scrollHeight` and is released to `auto`.
- `TRANSITION_FALLBACK_MS = 400` stays above the panel's `--t-250` transition; under reduced motion the timer does the cleanup.
- **Rule amended:** the parent still enqueues no front-end JavaScript unconditionally. A component may ship one script, registered by the parent and enqueued only by the part that renders it.

### The styles — Build `scss/components/_faq.scss` (new, 1.0.0)

- **Every rule is under `:where(.roci-faq)`.** That matches only the parent part's markup and adds no specificity, so any child rule on the BEM classes wins.
- **Roles only.** No palette value, and no colour in a data URI:
  - the band is `--color-surface`;
  - the h2 and the question are `--color-heading`, closed and open;
  - the open item's background is `var(--color-surface-tint, var(--color-surface-alt))`;
  - the chevron is a `mask-image` shape painted `--color-action-hover`;
  - the answer text is `--color-text`;
  - answer links are `--color-action-hover`, `--color-heading` on hover;
  - the item border is `--color-border`.
- **Forced colors:** the masked chevron is repainted `ButtonText` (the UA would otherwise paint it Canvas on Canvas).
- **Structure:** an 82rem column; padding 5.6rem → 7rem (sm) → `--gutter-v` / `--gutter-h` (md); h2 `--fs-7`; button `min-height: var(--target-min)`.
- **New optional token slot `--color-surface-tint`** (`base/_tokens.scss` 1.5.0 → 1.5.1, comment only; the parent emits no value). A child sets it to a pale palette step on `:root`.
- `main.scss` 1.1.0 → 1.2.0 loads it after the loader.
- `dist/css/style.css` grows from 5,514 to 9,077 bytes. `!important` count unchanged (5). Autoprefixer emits `-webkit-mask-*` beside each `mask-*`.

### Also

- `template-parts/loader.php` and two `functions.php` comments no longer say the parent ships no front-end JavaScript. The loader comment is comment-only, so that file keeps its version.

### Children

- **Children with their own FAQ:** unchanged by this release. Each keeps its own part, script and styles until its migration commit (delete the copy, keep or switch the call, set `--color-surface-tint`). **Deploy the parent first.** A child that switches before 7.6.0 is on its server renders no FAQ.
- **Other children:** not checked. Before deploying, grep each for `template-parts/faq`, `faq-accordion`, `jw_faq_schema` and `jw_faq_heading`.

---

## [7.5.0] — 2026-10-17

**FEAT: business hours, emitted as `openingHoursSpecification`. FIX: WhatsApp no longer published in `sameAs`; an empty `sameAs` is omitted.**

**Child action:** if a `roci_schema_data` callback sets a non-Place `@type`: unset `openingHoursSpecification` there; if the child registers a chat-type social platform: add its key to `roci_schema_sameas_exclude`.

PHP only. **No CSS change** (`dist/css` untouched, byte-identical), **no JavaScript change** (`theme-settings.js` untouched). Minor: new fields, helpers and two filters.

### Business hours

- **Business tab → new "Business Hours" table** (`tab-business.php` v1.7.0 → v1.8.0), after Business Information. One row per day, Monday first. Each row has a state select (**Not set / Open / Closed / Open 24 hours**) and two `type="time"` inputs.
  - Universal: it sits outside every per-type group, so it renders and saves on every business type.
  - The times stay enabled at every state. The sanitiser ignores them unless the day is Open.
  - A note under the table explains the save rules below.
- **Storage:** `roci_business['hours']`, nested like `amenities`. Always all seven day keys (`mon` … `sun`), each `array( 'state', 'opens', 'closes' )`. Times are `''` unless the state is `open`.
- **Save rules** (`roci_sanitize_business()`, `settings-sanitize.php` v1.8.1 → v1.9.0):
  - the state is whitelisted (`''`, `open`, `closed`, `24h`); anything else becomes `''`;
  - times are normalised to 24-hour `HH:MM` (`9:00` → `09:00`, seconds dropped); `24:00` and non-times are rejected;
  - an Open day with a missing or invalid time, or the same opening and closing time, is **discarded to Not set**. This is a quiet discard, matching coordinates and rooms;
  - a closing time earlier than the opening time is **accepted as overnight** (e.g. Fri 18:00 → 02:00);
  - every pre-existing `roci_business` key is still saved unchanged.
- **Output** (`header.php` v2.2.4 → v2.3.0), inside the existing Business → Name gate, after `description` and before the type-specific properties:
  - consecutive days with identical hours share one `OpeningHoursSpecification`; there is **no Sunday → Monday wrap**;
  - `dayOfWeek` is always a list of schema.org `DayOfWeek` URLs (`https://schema.org/Monday` …), even for one day;
  - Open 24 hours emits `00:00`–`23:59`; overnight emits as stored, on the opening day;
  - Closed and Not set days are omitted. With no open day the key is **omitted**, never `[]`;
  - not gated by type: all four built-in types are schema.org Places. A child mapping a non-Place `@type` unsets the key in `roci_schema_data` (noted in `business-types.php`, v1.0.1 → v1.0.2).
- **New file `inc/schema/business-hours.php`** (v1.0.0), required from `functions.php` (v1.16.4 → v1.17.0) beside the other schema files:
  - `roci_business_days()` — the day map (key ⇒ label + schema URL). The one source for the tab, the sanitiser and the reader. Not filterable.
  - `roci_business_hours_states()` — the state map (`''` / `open` / `closed` / `24h` ⇒ label). The one source for the tab's select, the sanitiser's whitelist and the reader's. Not filterable.
  - `roci_get_business_hours()` — the normalised week, seven rows of `state` / `opens` / `closes` / `label` / `overnight`.
  - `roci_group_business_hours( $hours )` — the consecutive runs, for the spec and for any later display.
  - `roci_business_hours_spec( $hours )` — the node list, or `array()`.
  - `roci_sanitize_business_time( $raw )` — `'HH:MM'` or `''`. Internal.
- **New filter `roci_business_hours`** (dispatched in `roci_get_business_hours()`): receives the stored day rows **before** normalisation, so hours a child supplies in code pass the same rules. It reaches the schema and any later display at once. Not memoized.
- **No front-end display** is shipped: no shortcode, template part or CSS.

### sameAs

- **WhatsApp is no longer published in `sameAs`.** `sameAs` asserts "this URL is the same entity"; a chat link is a contact channel, not a profile.
- **New `roci_schema_sameas_exclude()`** (`social-platforms.php` v1.0.0 → v1.1.0), filterable through **`roci_schema_sameas_exclude`**. Default `array( 'whatsapp' )`. Matching is by platform key, not by URL host. A child that registers another chat-type platform adds its key; returning `array()` restores the 7.4.1 output.
- **Social tab** (`tab-social.php` v1.2.0 → v1.3.0): each excluded platform shows a note that it is used by the site's contact links and not published in the structured data. The note reads the same getter.
- **An empty `sameAs` is omitted.** A site with no profile URL used to emit `"sameAs": []`. When it has values, the key order is unchanged.
- **Nothing else that reads WhatsApp changes.** The platform stays in `roci_social_platforms()`, is still saved, still renders in the Social tab, and `roci_setting( 'social', 'whatsapp' )` returns the same value. Business → WhatsApp Number is untouched and was never in `sameAs`.

### Output changes (intended)

- Every site with Social → WhatsApp filled **loses that URL from `sameAs`** on deploy.
- A site whose only social value was WhatsApp, or that had none, **no longer emits a `sameAs` key**.
- `openingHoursSpecification` appears only after hours are saved on the Business tab. A site that never sets them is otherwise unchanged.

### Rollback note

After hours are saved on 7.5.0, rolling back to 7.4.1 **and then saving the Business tab** erases `hours`: the old sanitiser rebuilds the row without it. Rolling back without saving is harmless.

### Children

Two children were checked: neither hooks `roci_schema_data` or `roci_social_platforms`, neither emits its own `openingHoursSpecification`, and both read WhatsApp only through `roci_setting( 'social', 'whatsapp' )`. Nothing to change. Sites outside this workspace were not checked. Before deploying to one, grep it for `roci_schema_data`, `openingHoursSpecification`, `sameAs` and `roci_social_platforms`.

---

## [7.4.1] — 2026-10-09

**FIX: `twitter:url` attribute spacing. DOCS: header docblock corrections from the docs-drift sweep.**

**Child action:** none

PHP markup fix plus comments. **No CSS change**: every `dist/css` file rebuilds byte-identical (SHA256). No JavaScript behaviour change.

### Fix

- **`header.php`** (v2.2.3 → v2.2.4): the 7.3.1 `property=` → `name=` edit on the `twitter:url` tag dropped the space before `content=`. The tag rendered as `<meta name="twitter:url"content="…">`, an HTML parse error ("missing whitespace between attributes"). The space is restored. A sweep of the parent's PHP for any other attribute run against its neighbour found none.

### Header docblock corrections

Comment-only, so these files keep their own versions under the format-only rule:

- **`inc/folders/move.php`** lists `roci_folder_type_slug()`.
- **`inc/folders/folders.php`** lists its asset helpers, `roci_asset_version()` and `roci_register_folders_toast()`.
- **`inc/folders/counts.php`** lists `roci_maybe_recount_folder_terms()`.
- **`inc/folders/order.php`** lists `roci_assign_default_folder_order()`.
- **`inc/folders/filters.php`**:
  - the dropdowns cover every registered folder post type;
  - the file also enqueues `folders-bulk.js`.
- **`inc/folders/sidebar.php`** and **`dist/js/folders/admin-folders.js`**: they run on the list screen of every registered folder type, not only Pages.
- **`inc/metabox/metabox-readers.php`**:
  - `roci_get_field()` lives in `functions.php`;
  - this file holds `roci_page_option_prefix()`, `roci_get_setting()` and `roci_get_setting_raw()`.
- **`inc/theme-settings/settings-register.php`** lists `roci_migrate_design_keys()`.
- **`dist/js/folders/folders-sidebar.js`**:
  - lists `rociHandleAttachmentUploaded`;
  - names every caller of the count helpers;
  - storage keys are per screenKey.
- **`dist/js/folders/folders-dragdrop.js`** lists `rociWatchForReAdd` and `rociIsBulkSelectMode`.
- **`dist/js/folders/wp-media-refresh-shim.js`**:
  - lists `rociCancelAllReAddGuards()`;
  - **version corrected to 2.10.10**. 7.4.0 shipped it as 2.9.10, below its own 2.10.x history.
- **Build `scss/admin/_admin-folders-dragdrop.scss`** and **`_folders-sidebar.scss`**: the PHP / JS references and screen lists match the code.

### Also

The `style.css` rolling changelog's closing `*/` had been joined to its last entry again by the 7.4.0 trim. It is back on its own line.

---

## [7.4.0] — 2026-10-09

**FEAT: a filterable, neutral blog icon set (`roci_blog_icons`). FIX: drag handles for post types with an underscore.**

**Child action:** if the child's `roci_blog_config()` names the `anchor`, `helm-wheel` or `wave` icon: register it through `roci_blog_icons`.

PHP only. **No CSS change**, no JavaScript change. Minor: a new extension point, and a changed default (below).

**This release also ships everything in [7.3.1]**, which was never deployed to the sites. Deploying 7.4.0 delivers both. Those items:
- `twitter:url` uses `name=`;
- the footer copyright is one translatable string;
- dead code removed: `.roci-sidebar-divider`, `defaultOgImg`, `rociForceLibraryRefresh()` and `wp-color-picker`;
- the shared drag-handle class and body class;
- the Build page docblocks.

The 7.3.1 entry below has the detail.

### Why

The blog shortcode icons included a nautical set (`anchor`, `helm-wheel`, `wave`). That breaks the content-agnostic rule (§12.4): the parent shipped one vertical's vocabulary to every site. The drift recon flagged it (5.15).

The drag-handle markup built its class and data attribute from the raw post type. The JS config was built from the hyphenated one. For a type with an underscore they never matched, so its handles could not be dragged.

### Changes

- **`roci_blog_icons( $icons )`** (`inc/blog-shortcodes.php`, dispatched in `roci_blog_icon()`): name ⇒ SVG markup.
  - A child adds or replaces icons, keeping `aria-hidden="true" focusable="false"`.
  - Not memoized.
  - A non-array return is ignored. A non-string value counts as an unknown name.
- **The parent set is neutral:** `check` (new), `external-link` and `info`. **`anchor`, `helm-wheel` and `wave` are removed** from the parent. A child that uses them registers them through the filter.
- **Changed default:** `[roci_expect]` without a configured icon now shows **`check`** (it was `anchor`). `[roci_notes]` still defaults to `info`.
- **Fallback is unchanged:** an empty or unknown configured name renders the shortcode's default icon. A raw SVG config value still passes straight through.
- **`roci_folder_type_slug( $post_type )`** (`inc/folders/move.php`, internal) is the one normalisation: underscores become hyphens. Both of these now use it:
  - the handle's class and `data-*-id` attribute (`roci_folder_drag_column_render()`);
  - the JS config (`roci_enqueue_dragdrop_assets()`).
  - `my_cpt` now renders `.roci-my-cpt-drag-handle` with `data-my-cpt-id`, which the script reads as `dataset.myCptId`. `page` and `post` output is unchanged.

### For children

A child whose `roci_blog_config()` names `anchor`, `helm-wheel` or `wave` must register those icons through `roci_blog_icons`, or the shortcode falls back to its default icon. One child does this, with the former markup byte for byte. A child on this parent with no icon config sees `check` instead of `anchor` on `[roci_expect]`.

### Files

| File | Version |
|---|---|
| `inc/blog-shortcodes.php` | v1.1.2 → v1.2.0 |
| `inc/folders/move.php` | v1.5.1 → v1.6.0 |

---

## [7.3.1] — 2026-10-09

**CHORE: the parent drift recon's leftover items (5.10, 5.5, 4.2, 4.5, 4.4, 4.7, 4.3, 1.6). No design change.**

Each item was re-verified against 7.3.0 source before it was changed. `style.css` and all eight `page-*.css` compile **byte-identical**. `admin-folders.css` changes only in the rules named below.

### Changes

- **5.10 — `twitter:url` uses `name=`** (`header.php`), like every other Twitter tag. It was the only `property=` among them. Nothing else in `<head>` changed.
- **5.5 — the footer copyright is one translatable string** (`template-parts/footer/site-footer.php`).
  - It is `'&copy; %1$s %2$s. All rights reserved.'` through `esc_html__()` + `sprintf()`, so a translation can reorder the year and the name.
  - The year comes from `wp_date( 'Y' )` (the site's timezone, not the server's).
  - The name comes from `get_bloginfo( 'name', 'display' )`, which is what `bloginfo()` printed.
  - Both values are escaped. The rendered English text is unchanged.
- **4.2 — dead SCSS removed:** `.roci-sidebar-divider` (`_folders-sidebar.scss`). It had zero PHP or JS references.
- **4.5 — dead local removed:** `defaultOgImg` in `metabox-seo-health.php`'s inline JS was never read.
  - `roci_seo_health_html( $default_og_image )` therefore no longer uses its parameter.
  - **The signature is kept:** `metabox-seo-fields.php` passes the same value to the preview panel, which does use it.
- **4.4 — `rociForceLibraryRefresh()` removed** (`wp-media-refresh-shim.js`). It had been an empty no-op since v2.9.7.
  - Removed with it: its export, its call inside the uploader patch, and its three guarded callers (`folders-dragdrop.js` ×1, `folders-sidebar.js` ×2).
  - The shim keeps the uploader patch, `rociWatchForReAdd()`, `rociCancelAllReAddGuards()` and `rociAddUploadToLibrary()`.
- **4.7 — `wp-color-picker` dropped** from `roci_settings_enqueue()`, both the style enqueue and the script dependency.
  - Nothing in the parent initialises a picker. The Design tab's colours are locked displays.
  - `theme-settings.js` had called the dependency deliberate, for fear of breaking the media/logo uploader. That uploader depends on `wp_enqueue_media()`, which stays. The comment is updated.
- **4.3 — shared drag-handle hooks:**
  - `move.php` adds `roci-drag-handle` beside `roci-{post_type}-drag-handle` on every handle.
  - `folders-list-dragdrop.js` adds `roci-dragging-list-item` to `<body>` beside the per-type class.
  - `_admin-folders-dragdrop.scss` targets the shared pair instead of `.roci-page-drag-handle` / `body.roci-dragging-page`.
  - Pages render as before. Posts and CPTs now get the same handle styling.
- **1.6 — docblocks:** the eight `Build/scss/pages/page-*.scss` entries gain the house `File:` / `Version:` / `Updated:` header. Their content is unchanged, and they still compile to 0 bytes.
- **`style.css` rolling block:** the 7.3.0 edit had left the block's closing `*/` on the last entry's line. It is back on its own line.

### Files

| File | Version |
|---|---|
| `header.php` | v2.2.2 → v2.2.3 |
| `template-parts/footer/site-footer.php` | v1.0.0 → v1.0.1 |
| `inc/metabox/metabox-seo-health.php` | v1.2.2 → v1.2.3 |
| `inc/theme-settings/settings-register.php` | v1.5.2 → v1.5.3 |
| `inc/folders/move.php` | v1.5.0 → v1.5.1 |
| `dist/js/folders/wp-media-refresh-shim.js` | v2.9.9 → v2.9.10 |
| `dist/js/folders/folders-dragdrop.js` | v1.7.0 → v1.7.1 |
| `dist/js/folders/folders-sidebar.js` | v2.8.1 → v2.8.2 |
| `dist/js/folders/folders-list-dragdrop.js` | v1.1.0 → v1.1.1 |
| `dist/js/theme-settings.js` | v1.4.0 → v1.4.1 |
| `dist/css/admin-folders.css` | regenerated |
| Build: `scss/admin/_folders-sidebar.scss` | v1.8.5 → v1.8.6 |
| Build: `scss/admin/_admin-folders-dragdrop.scss` | v1.4.1 → v1.4.2 |
| Build: `scss/pages/page-*.scss` (8) | docblock added, v1.0.0 |

---

## [7.3.0] — 2026-10-09

**FEAT (G2a, G1d): `roci_get_page_url()`, and `focusable="false"` on the blog icons.**

PHP only. **No CSS change**, no JavaScript. Minor: a new child-facing helper, no contract removed.

### Why

The "Internal page links — resolve, don't hardcode" convention had no implementation in the parent. Three children each carried their own template-then-slug lookup, and the copies had drifted: one was uncached and would link a draft page found by its slug. The family DRY recon (G2a) promoted the most correct copy.

The blog icons were the parent's only decorative SVGs without `focusable="false"` (G1d). The icon-markup convention written alongside this release (CONVENTIONS, under the accessibility conventions) requires it.

### Changes

- **`roci_get_page_url( $template, $slug = '' )`** (`inc/helpers.php`, new "Internal page links" section):
  1. The newest **published** page whose `_wp_page_template` is `$template`.
  2. Otherwise the page at `$slug`, **published only**.
  3. Otherwise `''`, never a guessed URL.
  - Per-request static cache keyed on both arguments; misses are cached too.
  - An empty `$template` skips step 1. Without that guard the meta query drops its value test and matches any page with a template assigned.
- **`roci_blog_icon()`** (`inc/blog-shortcodes.php`): each of the five SVGs gains `focusable="false"` after its existing `aria-hidden="true"`. Nothing else in the output changes. It reaches the `[roci_notes]` and `[roci_expect]` icons.

### For children

**Nothing breaks, and nothing has to move.** A child's own resolver keeps working. Migrate it opportunistically, the next time its file is touched:

- an alias becomes `return roci_get_page_url( $template, $slug );`;
- a single-target helper becomes one call with its template and slug.

A child that calls `roci_get_page_url()` needs parent 7.3.0 or later.

### Files

| File | Version |
|---|---|
| `inc/helpers.php` | v1.17.0 → v1.18.0 |
| `inc/blog-shortcodes.php` | v1.1.1 → v1.1.2 |

---

## [7.2.0] — 2026-10-09

**FEAT (S1–S6): listing seams to retire the children's listing templates.**

PHP only. **No CSS change**, no JavaScript. Minor: new extension points, no contract removed. **Every default prints the v7.1.0 markup byte for byte**: each new element or attribute is emitted only when a filter asks for it.

### Why

A seam gap map against the two live children found their `search.php`, `archive.php` and `404.php` overrides could not be reproduced on 7.1.0:

- the `<h1>` text and classes had no seam;
- neither did nested wrappers, list-shaped results, a pagination wrapper, a visible search label, or a search form that appears only when there are no results.

These six seams close every gap. A child can now drop those templates for filters plus, at most, item and empty-state part overrides.

### New seams

- **S1 — `roci_listing_classes` gains three slots** (`inc/helpers.php`):
  - `inner` (`[]`): when non-empty, a `<div>` directly inside the wrapper, around the header, search form, results, pagination, empty state and `roci_after_loop`.
  - `pagination` (`[]`): when non-empty, a `<div>` around `the_posts_pagination()`.
  - `results_tag` (`'div'`): `'ul'` or `'ol'` makes the results container a list with `role="list"`, and the item part must then emit `<li>`. It is ignored on 404, where the results container holds the empty state.
- **S2 — `roci_listing_title( null, $context )`** (`template-parts/listing-header.php`): a string replaces the `<h1>`'s contents, through `wp_kses_post()`. `null` runs the per-context logic unchanged.
- **S3 — `roci_listing_header_classes( $classes, $context )`** (`roci_get_listing_header_classes()`): `header`, `title` and `description` class slots, defaulting to `{ctx}-header`, `entry-title` and `archive-description`. An explicit `'header' => []` omits the `<header>` element. An empty `title` or `description` prints no `class` attribute. `roci_entry_title_mode()` is unchanged.
- **S4 — `roci_listing_search_form( true, $context )`** (`roci_listing_shows_search_form()`): returning `false` makes `search.php` skip its top form, and `content-none.php` then prints the form in the search empty state.
- **S5 — `roci_search_form_classes` gains `label` (`screen-reader-text`) and `row` (`[]`)** (`searchform.php`). `row`, when non-empty, wraps the input and the button in a `<div>`. An empty `label` prints no `class` attribute.
- **S6 — `roci_empty_state_copy( null, $context )`** (`template-parts/content-none.php`): a string replaces just the copy paragraph's text, through `wp_kses_post()`. The form, the home link and the markup stay.

### Files

| File | Version |
|---|---|
| `inc/helpers.php` | v1.16.0 → v1.17.0 |
| `index.php` | v1.3.0 → v1.4.0 |
| `archive.php` | v1.2.0 → v1.3.0 |
| `search.php` | v1.2.0 → v1.3.0 |
| `404.php` | v1.1.0 → v1.2.0 |
| `template-parts/listing-header.php` | v1.0.0 → v1.1.0 |
| `template-parts/content-none.php` | v1.0.0 → v1.1.0 |
| `searchform.php` | v1.2.0 → v1.3.0 |

New helpers in `inc/helpers.php`: `roci_get_listing_header_classes()` and `roci_listing_shows_search_form()`. Internal helpers: `roci_listing_results_atts()`, `roci_listing_inner_open()` / `roci_listing_inner_close()`, `roci_listing_pagination()` and `roci_class_attribute()`.

---

## [7.1.0] — 2026-10-09

**FEAT (G3): listing templates split into overridable template parts, with a unified class contract.**

PHP only. **No CSS change**, no JavaScript. Minor: new extension points, no contract removed.

### Why

A child that wanted to change one thing on a parent listing route (the loop item, the heading, the empty state) had to copy the whole template, `<main>` landmark included. The copy then froze every later parent fix to that route: the child-template diff recon found one child's `archive.php` still missing #32 and another's `index.php` still missing #27. Now a child overrides a part, or hooks a filter, and the template stays the parent's.

### New template parts (all v1.0.0)

- **`template-parts/listing-header.php`** — the listing `<h1>` for index, archive, search and 404, with each template's title logic moved here unchanged. That covers archive's full #32 chain (taxonomy terms, date by granularity with `esc_html()`, `the_archive_title()` as the last resort), search's "Search Results for: %s" with the query span, 404's heading, and index's Posts-page title / site name. It also keeps archive's description.
  - It applies `roci_entry_title_mode()` with the new contexts `'archive'`, `'search'` and `'404'`. `'hidden'` adds `.screen-reader-text`. `'none'` drops the `<h1>` and skips the eyebrow action; the `<header>` is omitted unless an archive description fills it.
- **`template-parts/content.php`** — the shared loop item: `<article post_class()>`, `h2.entry-title > a`, the date, the excerpt, and Read More with the 6.37 SR-only " about {title}".
- **`template-parts/content-index.php`, `content-archive.php`, `content-search.php`** — the per-context items. Each loads `content.php`, so a child overrides one context or all three.
- **`template-parts/content-none.php`** — the empty state for 404 and every no-results branch: the context's copy, `get_search_form()` (not on search, which already prints one above the results) and a link home.
- **`template-parts/footer/site-footer.php`** — the visible footer markup, moved out of `footer.php` byte-for-byte.

### New extension points

- **`roci_listing_classes( $classes, $context )`** — `array( 'wrapper' => [], 'results' => [] )` for the listing wrapper and the results container. The defaults keep every existing class: `archive-posts` and `search-results` are still there, and `error-404` moves from an inner div to the 404 results container.
- **`roci_pagination_args( $args, $context )`** — passed to `the_posts_pagination()`. The default is `array()`, so output is unchanged. Core prints the `<nav>`, so a child wraps it in a `<div>` if anything.
- **`roci_search_form_classes( $classes )`** — `array( 'form', 'input', 'button' )` on `searchform.php`. The defaults are today's classes, so output is unchanged when nothing hooks it.
- **`roci_before_listing_title`** (action, `$context`) — fires immediately before the listing `<h1>`. This is the eyebrow slot.
- **`roci_after_loop`** (action, `$context`) — fires after the results and pagination, or the empty state, in index, archive and search, and after the content in 404.

### Template changes

- **`index.php` v1.2.1 → v1.3.0** — the listing branch uses the parts and is wrapped in `.u-container`.
  - **The posts index now lists excerpts with a date and Read More, instead of full `the_content()`.** No live child reaches this branch.
  - It gains an empty state.
  - The defensive singular branch is unchanged.
- **`archive.php` v1.1.1 → v1.2.0** — uses the parts. The `<h1>` and item `<h2>` gain `.entry-title`, and the date is escaped.
- **`search.php` v1.1.0 → v1.2.0** — uses the parts. The `<h1>` and item `<h2>` gain `.entry-title`, and the empty state gains a link home.
- **`404.php` v1.0.0 → v1.1.0** — uses the parts. The `<h1>` gains `.entry-title` and a `<header>`, and the page gains the search form.
- **`page.php` v1.2.0 → v1.3.0** and **`single.php` v1.2.0 → v1.3.0** — the entry is wrapped in `<article id="post-N" post_class()>`, and `wp_link_pages()` follows `the_content()`. `single.php` gains an `if ( have_posts() )` guard. The header and content markup are otherwise unchanged.
- **`footer.php` v1.1.1 → v1.2.0** — loads `template-parts/footer/site-footer.php`, then `wp_footer()` and the close. Output is byte-identical when no child overrides the part.
- **`searchform.php` v1.1.0 → v1.2.0** — `roci_search_form_classes`.
- **`inc/helpers.php` v1.15.1 → v1.16.0**
  - New: `roci_get_listing_classes()` and `roci_get_pagination_args()`.
  - New internal helpers: `roci_listing_context()`, `roci_resolve_class_slots()` and `roci_class_attr()`.
  - `roci_entry_title_mode()`'s docblock now covers the listing contexts. Its body is unchanged.

### Class contract (now uniform)

- `.u-container` on every listing wrapper. This is new on index.
- `<article post_class()>` on every listing item, and around the entry in `page.php` and `single.php`.
- `.entry-title` on every listing `<h1>`, every item `<h2>` and the singular `<h1>`. On archive, search and 404 this is new.

---

## [7.0.10] — 2026-10-09

**REFACTOR: obsolete `!important` removed from the admin folder styles.**

Admin CSS only (`dist/css/admin-folders.css`). No PHP, no JavaScript, no front-end change. **No intended visual change.** `style.css` and every `page-*.css` compile byte-identical.

### Why

The drag-drop partial justified its `!important` with a child-theme pattern: each child would compile its own `admin-folders.css` with its brand colour and enqueue it after the parent's. That pattern is gone. `--folders-highlight` now arrives as an inline token from the folders branding bridge, so no sheet has to out-rank another to recolour. A recon checked each `!important` against the rule it competes with. This release removes only the ones that already win without it.

### What changed

- **`_admin-folders-dragdrop.scss` v1.4.0 → v1.4.1**
  - `.roci-folder-item.is-drop-target`: `!important` removed from `background-color` and `outline`. No rule competes with them.
  - Uploader suppression: the redundant `pointer-events: none` is deleted. `display: none !important` stays, because it beats the inline display that `UploaderWindow.show()` writes.
  - `.column-roci_drag_handle`: `!important` removed from `width`, which no desktop rule competes with. The `padding` `!important` stays, against core's `.widefat td` / `.widefat th`.
  - Header comment rewritten. The obsolete child-theme rationale is replaced by the core rule or inline style that each remaining `!important` beats.
- **`_admin-folders-reorder.scss` v1.2.0 → v1.2.1**
  - `.roci-action-toggle[aria-pressed="true"]`, the organize-mode hover border and `.roci-drop-indicator`: `!important` removed. Each already wins on specificity or source order.
  - `.roci-action-toggle:focus`: `!important` removed and the rule moved after `[aria-pressed="true"]`. The two have equal specificity, so source order keeps a pressed-and-focused toggle shadow-free, as before.
- **`_folders-sidebar.scss` v1.8.4 → v1.8.5**
  - Active, parent-direct-hover and active-plus-hover row backgrounds: `!important` removed from all three together. The active-plus-hover rule (0,4,0) now beats the hover rule (0,3,0) on specificity, and its comment says so.

### Not changed

- The draggable focus suppression, the uploader `display`, the drag-handle padding and `.is-active-filter` keep their `!important`, because each competes with a core rule or an inline style.
- The five button classes keep theirs for the same reason; all five carry core's `.button`. They are `.roci-bulk-organize-btn`, `.roci-sidebar-new-folder-btn`, `.roci-bulk-move-btn`, `.roci-bulk-delete-btn` and `.roci-modal-destructive`.
- `_admin-folders-bulk.scss` is untouched, including the sanctioned `.select-mode-toggle-button` suppression.

The compiled `!important` count in `admin-folders.css` goes from 47 to 34.

---

## [7.0.9] — 2026-10-08

**FIX (#35): Meta Box field data and folder term IDs are gated in REST post responses.**

PHP only. **No CSS change**, no JavaScript. No front-end rendering change. Writes are untouched.

### Root cause

- **`meta_box` was readable by anyone.** Meta Box's REST extension adds every field of every box to post responses under a `meta_box` key through `register_rest_field()`, with no permission check and no `post_password` check on read. An anonymous caller could read every field value, including internal ones (the SEO focus keyword, raw robots and canonical values, popup IDs), and every field of a **password-protected** post, whose content core itself withholds.
- **The #12 gate stopped at the taxonomy routes.** It gated `/wp/v2/{folder taxonomy}`, but core still embeds each post's folder term IDs in post, page, attachment and CPT responses, plus a `wp:term` link naming the folder route. Folder membership stayed readable anonymously.

### What changed

New file **`inc/rest-gate.php` v1.0.0**, required from `functions.php` (**v1.16.3 → v1.16.4**) under a new `REST GATE` banner after the folder system.

- On `rest_api_init` priority 99, `roci_gate_rest_register()` hooks `roci_gate_rest_post_fields()` onto `rest_prepare_{type}` (priority 99) for every `show_in_rest` post type, attachment included.
- `roci_gate_rest_post_fields()`:
  - removes `meta_box` unless `current_user_can( 'edit_post', $post->ID )`;
  - unless `current_user_can( 'upload_files' )` (the #12 gate's capability), removes each folder taxonomy's key (from `roci_get_folder_taxonomies()`, keyed by `rest_base` falling back to the name, as core keys it) and its `https://api.w.org/term` link, matched by the link's `taxonomy` attribute.

**Registry-driven:** child CPTs and child fields are covered with no child code. Editors' own requests carry the REST nonce, pass both checks and get the full response.

---

## [7.0.8] — 2026-10-08

**FIX (#32, latent): `archive.php` titles custom-taxonomy and date archives correctly.**

PHP only. **No CSS change**, no JavaScript. Markup, classes, the loop and pagination are unchanged.

### Root cause

The `<h1>` title chain was category → tag → author → date (`get_the_date( 'F Y' )`, unescaped) → `post_type_archive_title()`.

- **Custom-taxonomy term archives were never matched.** `archive-suppression.php` 404s only category, tag, author and date archives, so a child-registered taxonomy's term archive reaches this template. It fell through to `post_type_archive_title()`, which prints nothing unless `is_post_type_archive()`, so the page's `<h1>` was **empty**.
- **Every date archive was labelled "F Y"** from the first post's date, so a year archive read "March 2026" and a day archive lost its day. (Date archives are suppressed by default; this applies only when a child re-enables them.)

**Latent:** no current site renders a custom-taxonomy or date archive through the parent template.

### What changed

`archive.php` **v1.1.0 → v1.1.1**, the title chain only:

- **Date archives split by granularity:**
  - `is_year()` → `get_the_date( 'Y' )`;
  - `is_month()` → `get_the_date( 'F Y' )`;
  - otherwise (a day archive) → `get_the_date()` in the site's date format.

  All three are escaped with `esc_html()`.
- **`is_tax()` → `single_term_title()`**, a new branch before the post-type case.
- **`post_type_archive_title()`** now runs only when `is_post_type_archive()`.
- **`the_archive_title()`** is the last-resort fallback, so the `<h1>` is never empty.

Category (`single_cat_title()`), tag (`single_tag_title()`), author (`esc_html( get_the_author() )`) and post-type archive titles are **byte-identical**. Core's "Category:" / "Tag:" prefixes are deliberately not introduced; `the_archive_title()` is reached only where the old chain printed nothing.

---

## [7.0.7] — 2026-10-08

**FIX (#31, latent): `jw_faq_schema()` reads through `roci_get_field()`.**

PHP only. **No CSS change**, no JavaScript. **Output is identical while Meta Box is active.**

### Root cause

`jw_faq_schema()` read its field with a direct `rwmb_meta( 'jw_faq_items', array(), $post_id )`. There was no `function_exists( 'rwmb_meta' )` guard, so a page that renders the FAQ partial would **fatal** if Meta Box were deactivated. It also bypassed the parent's `roci_get_field()` wrapper, which CLAUDE.md §7 and §12.1 require for every postmeta read.

**Latent:** Meta Box is active on every site.

### What changed

`inc/helpers.php` **v1.15.0 → v1.15.1**: the read is `roci_get_field( 'jw_faq_items', $post_id )`. The value passed to Meta Box is unchanged:

- **Field:** `jw_faq_items` (same).
- **Args:** `roci_get_field()` always passes `array()`, the same empty args as before.
- **Post ID:** `jw_faq_schema()` already resolves an empty `$post_id` to `get_the_ID()` before the read, so `roci_get_field()` receives that same value and forwards it as-is. Its own null-to-`get_the_ID()` fallback never triggers here.

With Meta Box absent, `roci_get_field()` returns `''`, and the existing `empty( $items )` check emits nothing.

---

## [7.0.6] — 2026-10-08

**FIX (#30, latent): the site-level JSON-LD escapes `</`.**

PHP only. **No CSS change**, no JavaScript. **Byte-identical for any data that contains no `</`**, which is every site today.

### Root cause

The theme prints JSON-LD in three places, and only two of them were script-safe:

- **Page-level schema** (the `roci_schema_json` field) goes through `roci_schema_json_for_output()`. That function decodes HTML entities per string value, re-encodes, rewrites every `</` to `<\/`, and re-validates.
- **FAQ schema**: `jw_faq_schema()` rewrites `</` to `<\/` after `wp_json_encode()`.
- **Site-level LocalBusiness schema** (`header.php`) was printed straight from `wp_json_encode( …, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )`. With `JSON_UNESCAPED_SLASHES`, a `</` in any value survives as-is. The data comes from Theme Settings and the child-filterable `roci_schema_data`, so a value containing `</script>` would close the script element early.

**Latent:** no current site has such a value.

### What changed

`header.php` **v2.2.1 → v2.2.2**: `str_replace( '</', '<\/', … )` wraps the existing `wp_json_encode()` call, in the same form `jw_faq_schema()` uses. `<\/` is a valid JSON escape that parses back to the same string.

Nothing else changed: same flags, same position, same `if ( $roci_biz_name )` gate. There is no entity decoding, and the call is not routed through `roci_schema_json_for_output()`.

---

## [7.0.5] — 2026-10-08

**FIX (#34): the SEO Health panel no longer recurses on the new-post screen.**

Inline admin JS only. **No CSS change**, and no change to the panel's checks or markup.

### Root cause

On `post-new.php` the URL has no `post` parameter, so `postId` is null. `fetchSlug()` then took its early return and invoked the callback **without setting `slugFetched`**. The callback runs `rociUpdateHealth()`, which, seeing `slugFetched` still false, calls `fetchSlug()` again. The two recursed synchronously until the browser threw a stack overflow, and the panel never rendered.

That was the only path with the flaw. Every other exit already set `slugFetched = true` before calling back:
- the no-REST-route skip;
- a successful fetch with or without a slug;
- a non-OK response, which yields `null`;
- a network or JSON failure, through `.catch`.

### What changed

`inc/metabox/metabox-seo-health.php` **v1.2.1 → v1.2.2**: the no-`postId` early return sets `slugFetched = true` before invoking the callback, so the panel degrades to "Could not read slug", exactly like a failed fetch.

**The post-save refetch is unchanged and still works.** It resets `slugFetched` and `slugFetching` to false itself, then calls `fetchSlug()` directly, so every save still triggers a fresh read. On the new-post screen the saved post's ID is still not in the URL the script read at load, so that refetch also degrades to "no slug" instead of looping.

---

## [7.0.4] — 2026-10-08

**FIX (#29): the SEO Health panel's REST fetch uses the real REST root, the post type's own route and a nonce.** The panel reads the edited post's slug over the REST API to run its slug checks.

PHP and inline admin JS only. **No CSS change**, and no change to the panel's checks or markup.

### Root cause

The inline JS fetched `"/wp-json/wp/v2/pages/" + postId`, then on failure `"/wp-json/wp/v2/posts/" + postId`, with no `X-WP-Nonce`. That broke in four ways:

- **A hardcoded root** fails on subdirectory installs and on plain permalinks (`?rest_route=`).
- **Hardcoded `pages` / `posts`** never matched a custom post type opted into the SEO meta box through `roci_seo_post_types`, so CPTs always showed "Could not read slug".
- **No nonce** means the request is anonymous, so a draft, pending or private post returns 401, and its slug could not be read.
- Each failure cost a wasted second request.

### What changed

`inc/metabox/metabox-seo-health.php` **v1.2.0 → v1.2.1**:

- **The route is built server-side** in `roci_seo_health_html()`, from the edited post's type (read from the edit screen's `?post=` ID, the same value the JS uses as `postId`): `rest_url( rest_namespace . '/' . rest_base . '/' )`. `rest_namespace` defaults to `wp/v2`; `rest_base` falls back to the type name when it is empty or `true`. The route is printed into the JS through `wp_json_encode( esc_url_raw( … ) )`, so there is no literal `/wp-json/` anywhere.
- **The nonce:** `wp_create_nonce( 'wp_rest' )` is printed through `wp_json_encode()` and sent as the `X-WP-Nonce` header.
- **`show_in_rest` false:** no route is printed, and the JS skips the fetch and marks the slug as unavailable. That is exactly how a failed fetch already degrades ("Could not read slug").
- **One request**, on the right route, replaces the `pages` → `posts` guess.
- **No `?context=edit`:** the panel reads only `slug`, which is in the default `view` context, and an authenticated request already returns drafts the user may edit.

The meta box is built while meta boxes register, before any post is loaded. That is why the type comes from `?post=` rather than from a global post. On the new-post screen there is no ID, and the fetch is skipped as before.

---

## [7.0.3] — 2026-10-08

**FIX (#28, latent): the SEO preview tab buttons no longer submit the edit form.** The four tabs in the SEO preview meta box (Google, Facebook, Twitter, SEO Health) were `<button>` elements with no `type`. Inside the post edit form a button's default type is `submit`, and the tab click handler does not cancel it, so a tab click could submit the post form.

**Latent:** it affects the classic editor only. It is not reproducible in the block editor.

PHP markup only. **No CSS change**, and no JavaScript or handler change.

### What changed

`inc/metabox/metabox-seo-preview.php` **v1.2.0 → v1.2.1**: `type="button"` on each of the four tab buttons. No other markup, class or handler changed; `preventDefault()` is deliberately not added, because `type="button"` is the fix.

`inc/metabox/metabox-seo-health.php` was checked and has no `<button>` elements, so it is unchanged.

---

## [7.0.2] — 2026-10-08

**FIX (#27): `index.php` paginates.** The parent's listing fallback had no pagination call, so a posts index it served (the posts page on a child with no `home.php`, or a front page showing latest posts) reached only the first `posts_per_page` posts. Every older post was unreachable from the listing.

PHP only. **No CSS change**, no JavaScript.

### What changed

`index.php` **v1.2.0 → v1.2.1**: `the_posts_pagination()` is added after the loop, inside `if ( have_posts() )`. That is the same placement, with the same call and no arguments, as `archive.php` and `search.php`. Nothing else in the template changed: the listing still prints `the_content()`, and the markup and classes are untouched. On a one-page listing core prints nothing, so those pages are byte-identical.

### Child impact

A child that ships its own `index.php` or `home.php` is unaffected; those routes never reach the parent's file.

---

## [7.0.1] — 2026-10-08

**FIX: no more empty `content=""` tags in the `<head>`, and no large-image Twitter card without an image.** Observed on a live child (7.0.0): `/?s=fishing` printed `<meta name="description" content="">`.

PHP only. **No CSS change**, no JavaScript. **Byte-identical wherever a value is non-empty and wherever an OG image exists.**

### Root cause

7.0.0 made listing routes take the **site-default** description instead of the first search result's. On a site with no default meta description set, that value is empty, and `header.php` printed the description tag (and its OG/Twitter twins) **unconditionally**, so the empty value reached the page as `content=""`. The same unconditional printing applied to every other tag whose value can come out empty.

### What changed

`header.php` **v2.2.0 → v2.2.1**. These tags now print **only when their value is non-empty after `trim()`**:

| Tag | Value | When it can be empty |
|---|---|---|
| `<meta name="description">` | per-page field → site default | no field and no site default (the observed case) |
| `og:description`, `twitter:description` | per-page OG field → the description above | same |
| `og:title`, `twitter:title` | OG field → meta title → post title / document title | an untitled post with no meta title |
| `og:site_name` | Business name → Site Title | both blank |
| `og:image:alt` | typed alt → attachment alt → description → title | every link in the chain empty |

The guards sit at **column 0**, so the `<?php if … ?>` / `<?php endif; ?>` lines print nothing. Wherever a value is non-empty, the output is byte-identical to 7.0.0.

**Left unguarded, because they cannot be empty:**
- `robots`, which always has a default;
- `og:type`, which is a constant;
- `og:locale`, because `get_locale()` always returns a value.

**Already guarded since 7.0.0:**
- `og:url`, `twitter:url` and the canonical, on a non-empty canonical;
- `og:image:width`/`height`/`type`;
- `og:image` and `twitter:image`, inside the image-URL check.

### `twitter:card` follows the image

`twitter:card` was hardcoded `summary_large_image`, so a page with no OG image announced a large-image card with nothing to show. It is now:

- `summary_large_image` when there is an image, decided by the same test that prints `twitter:image`, so it is **byte-identical** there;
- `summary` when there is not.

---

## [7.0.0] — 2026-10-08

**Milestone: the accessibility programme is complete and the bug board is clear.**

- **Accessibility (WCAG 2.2 AA), 6.32.0–6.40.1:**
  - the skip link (6.32.0);
  - the `:focus-visible` baseline and `--color-focus` (6.33.0);
  - the global reduced-motion reset (6.34.0);
  - the `.entry-content` prose contract (6.35.0);
  - the footer nav landmark, SR-only "Read More" titles, the loader's `<noscript>` escape and `--target-min` (6.37.0);
  - helper alt/title hardening (6.38.0);
  - `roci_current_atts()` nav state (6.39.0);
  - `role="list"` on marker-less lists (6.39.1);
  - new-tab announcements (6.40.0);
  - the loader failsafe (6.40.1).
- **Fixes, 6.40.2–6.41.0:**
  - SVG uploads that sniff as another type (6.40.2);
  - "Discourage search engines" forcing `noindex, nofollow` (6.40.3);
  - search results `noindex, follow` (6.40.4);
  - SVG-aware image helpers (6.41.0).
- **This release** closes the last four open findings, below.

**MAJOR because it is a declared milestone (`CLAUDE.md` §3, amended), and because it carries one child-facing contract change** (`roci_hreflang_alternates`, below).

PHP only. **No CSS change**, no JavaScript.

**Byte-identical:**
- every singular route's `<head>` (pages, posts, CPT singles, the static front page);
- the posts page at page 1;
- all jpg/png/gif/webp image and preload output.

The **only** exceptions are the `og:image:*` lines (Bug 3), which now describe the real image.

**Files:**

| File | Version |
|---|---|
| `header.php` | 2.1.3 → 2.2.0 |
| `functions.php` | 1.16.2 → 1.16.3 |
| `inc/helpers.php` | 1.14.0 → 1.15.0 |
| `inc/lcp-preload.php` | 1.0.1 → 1.0.2 |
| `inc/theme-settings/tabs/tab-identity.php` | 1.1.2 → 1.1.3 |

### Bug 1 — listing routes no longer borrow the first post's `<head>`

**Observed on a live child (6.41.0):** `/?s=fishing` rendered the **first result's** description, canonical, hreflang, `og:*`, `twitter:*` and pasted page schema as its own. The `<title>` took that result's meta title too.

**Root cause.** "WHICH POST OWNS THIS `<head>`" in `header.php`, and its twin in the `pre_get_document_title` filter in `functions.php`, fell through to `get_the_ID()` on every non-singular route. On a listing route WordPress has already set the global post to the **first post in the main query**. The affected routes were search, CPT and term archives, 404 (including the suppressed category/tag/author/date archives), and a front page that lists posts.

**Fix.**
- **No post owns a listing route.** `$roci_post_id` / `$post_id` is `0` there, and **every per-post read is skipped** behind `$roci_post_id ? … : ''`: meta title, description, OG title/description, canonical, robots, OG image, OG image alt, page schema, title and featured image. Passing `0` alone would not do it, because `roci_get_field()`, `get_the_title()`, `get_permalink()` and `has_post_thumbnail()` all fall back to the global post for an empty ID.
- **Title.** A listing route uses core's document title ("Search Results for …", the archive title). The `<title>` filter returns core's title untouched.
- **Description, OG and Twitter** fall to the site defaults: `seo.default_meta_description` and `seo.default_og_image`.
- **Canonical per route:**

  | Route | Canonical |
  |---|---|
  | search, 404 | **none** |
  | CPT archive | `get_post_type_archive_link()` |
  | term archive | `get_term_link()` |
  | front page that lists posts | `home_url( '/' )` |
  | anything else | none |
  | page 2+ of an archive **or of the posts page** | self-canonicalises (`get_pagenum_link()`) |

  Page 1 of the posts page is unchanged.
- **Omitted when there is no canonical:** `<link rel="canonical">`, `og:url`, `twitter:url` and the default hreflang pair. This also ends the invalid `<link rel="canonical" href="">` a real 404 used to print.
- **Robots:** unchanged in effect. A listing route takes the `index, follow` default; search is still `noindex, follow`, and `blog_public = 0` still wins last.
- **Site-level LocalBusiness JSON-LD:** unchanged on every route.

### Bug 2 — only real WebP is labelled WebP

**Root cause.** The image path treated "extension swap left the URL unchanged" as "already WebP". Any non-jpg/png/gif original (AVIF, BMP, HEIC) was handed out as the WebP URL and rendered under `<source type="image/webp">`. A browser that supports WebP but not AVIF picks that `<source>` and cannot decode it. The same logic ran in three places: `jw_get_webp_url()` and both srcset loops (`jw_picture_sources()`, `jw_hero_picture_sources()`).

**Fix** (`inc/helpers.php`): an unchanged URL counts as WebP **only if it ends in `.webp`**. `jw_get_webp_url()` returns `null` otherwise, and the loops drop such candidates. jpg/png/gif (the swap changes the URL) and `.webp` originals are byte-identical.

**And the hero `<source>`.** `jw_hero_picture()` printed the desktop `<source>` with a **literal** `type="image/webp"`, even when it fell back to a non-WebP desktop URL. That type is now conditional on a new `desktop_is_webp` source key. The srcset line ends in a PHP closing tag, which swallows the newline after it, so the echo carries its own `"\n"`. A WebP desktop crop renders **byte-identically** (srcset, sizes, ` type="image/webp"`, newline); a non-WebP one drops the false type. `inc/lcp-preload.php` gets the same gate on the art-directed preload's fallback branch, so the preload still mirrors the markup. That file was not in the recon's list; it was added because the preload must never disagree with the `<source>`.

### Bug 3 — `og:image:type` / width / height from the real image

**Root cause.** `header.php` printed `og:image:width` 1200, `og:image:height` 630 and `og:image:type` `image/webp` for **every** OG image, so a JPEG featured image was declared a 1200×630 WebP.

**Fix.**
- **An attachment** (OG field or featured image): its stored mime type, plus the width/height of its `full` file from attachment metadata. A `-scaled` copy *is* `full`, so the dimensions match the URL.
- **The site default** (a bare URL): the mime type from the file extension (`wp_check_filetype()`) and **no** width/height. No `attachment_url_to_postid()`.
- **A tag whose value cannot be determined is omitted**, never guessed.

Output is byte-identical only where the real image is a 1200×630 WebP; everything else now tells the truth.

### Bug 4 — SVG URL fallbacks outside the helpers (latent / defensive)

**Latent:** on the network's confirmed environment, core returns the bare `.svg` URL for an SVG, so none of these was broken there. The fallback only matters where core returns `false` for SVG (another core version, or an SVG plugin that filters the image-src pipeline). That is the case `template-parts/loader.php` already defends against.

**Fix:** the loader's two-step, where `wp_get_attachment_image_url()` falls back to `wp_get_attachment_url()` **only when it returns false**, now applies at three more sites:
- the Theme Settings logo and icon previews (`tab-identity.php`);
- the schema `logo` (`header.php`);
- the `jw_bunny_video()` poster (`inc/helpers.php`).

Every resolvable image is unchanged. It was **not exercised** in this release: the fallback can only be attempted on an environment where core returns `false`.

### Contract change — `roci_hreflang_alternates` may receive `[]`

On routes with no canonical (search, 404), the default hreflang set is now **empty**, because an alternate needs a URL. `roci_hreflang_alternates` therefore receives `array()` there instead of two self-referential entries, which before 7.0.0 pointed at the first search result. The filter is still called, so an opted-in (`roci-i18n`) child can supply its own alternates. **No child currently declares `roci-i18n`**, so the seam is dormant and nothing changes in production today.

---

## [6.41.0] — 2026-10-08

**SVG-aware image helpers.** An SVG attachment passed to `jw_picture()` used to come out as a `<picture>` whose `<source type="image/webp">` pointed at the SVG, with no width or height. The hero preload described it as WebP too. It now renders as a plain, sized `<img>` and preloads by its real URL.

PHP only. **No CSS change**, no JavaScript. **Raster output is byte-identical.** Every new branch is keyed on the attachment being an SVG, and no template line was touched.

### Root cause

Confirmed on a live child: for an SVG attachment, core's `wp_get_attachment_image_url()` returns **the bare `.svg` URL**, with zero dimensions and no generated sizes. Every helper in the image path starts from that call.

- `jw_get_webp_url()` swaps only `.jpe?g|png|gif` for `.webp`. An `.svg` URL comes back **unchanged**, and an unchanged URL is read as "already WebP", so it returned the SVG as the WebP URL.
- `jw_picture_sources()` therefore set `webp_src` to the SVG. `jw_picture()` printed `<source type="image/webp" srcset="….svg">`, and `roci_hero_preload()` printed `type="image/webp" href="….svg"`. Both are mislabelled. Browsers fetched the file anyway, so it worked by accident rather than by design.
- WordPress stores no `width`/`height` for an SVG, so `jw_picture()`'s metadata read found nothing and the `<img>` rendered **unsized** (a layout shift, and an "unsized images" audit failure).
- `jw_hero_picture()` had the same flaw, with the desktop `<source>`'s `type="image/webp"` hard-coded in the template.

### What changed

`inc/helpers.php` **v1.13.0 → v1.14.0**:

- **`roci_is_svg_attachment( $id )`** (new, internal): `'image/svg+xml' === get_post_mime_type()`, the mime type `inc/media/svg-support.php` assigns on upload. It is the one SVG test, run **before** the image-size pipeline is touched.
- **`jw_get_webp_url()`** returns `null` for an SVG.
- **`jw_picture_sources()`** has an SVG early return. The URL comes from `wp_get_attachment_url()`; `webp_src` is `null`, `srcset`/`sizes` are `false`, `webp_srcset` is `''`, and a new `'svg' => true` flag is set. `$size` is moot for a vector.
- **`jw_picture()`**: when the sources carry `'svg'`, width/height come from **`jw_logo_dimensions()`**, reused rather than duplicated: metadata, then the SVG's own `width`/`height`, then its `viewBox`. The template is untouched. With no `webp_src` it already skips the `<source>`, and with no `srcset` it prints no `srcset`/`sizes`. An SVG renders as `<picture><img src="….svg" … width height></picture>`. The wrapper is kept, so child CSS sees one DOM shape for every image.
- **`jw_hero_picture()` / `jw_hero_picture_sources()` decline SVG crops.** The sources function returns `[]`. The picture function returns `jw_debug_comment( 'jw_hero_picture: SVG crops are not supported — render the SVG with jw_picture().' )`, which is `''` in production. The desktop `<source>`'s literal `type="image/webp"` sits on a line laid out around the PHP closing-tag newline trap, so it is not made conditional, and every raster hero stays byte-identical.

`inc/lcp-preload.php` **v1.0.0 → v1.0.1**: **docblock only.** No code changed. With `webp_src` null and no `srcset`, the standard branch already falls through to `<link rel="preload" as="image" fetchpriority="high" href="….svg">`, the exact URL the `<img>` requests. **No `type` attribute**, because every browser decodes SVG and the non-WebP raster path sets none either. An art-directed SVG descriptor emits nothing.

### What a child can do now

Render an SVG hero or content image through `jw_picture()`, and preload it through `roci_lcp_image` with `array( 'id' => $id, 'size' => 'full' )`. `[roci_image]` / `[roci_pair]` accept SVG attachments.

### Not in this release

- **AVIF** (and any other non-jpg/png/gif original) is still read as "already WebP" by the same unchanged-URL rule.
- **`og:image:type`** is hard-coded to `image/webp`.
- **The Theme Settings logo/icon previews, the schema `logo` and the Bunny poster** read `wp_get_attachment_image_url()` with no `wp_get_attachment_url()` fallback.

---

## [6.40.4] — 2026-10-08

**SEO: search results are never indexed.** These are the two follow-ups to 6.40.3.

PHP only. **No CSS change**, no JavaScript. On a public site only the search-results route changes; every other route is byte-identical.

### What changed

`header.php` **v2.1.2 → v2.1.3**, under the `// ROBOTS` sub-banner, between the per-page default and the `blog_public` check:

```php
if ( is_search() ) {
    $roci_robots = 'noindex, follow';
}
```

The order is fixed: **per-page field → search → `blog_public`**. The site-wide switch stays last, so a discouraged site still gets `noindex, nofollow` on its search page too.

`functions.php` **v1.16.1 → v1.16.2**: the line `remove_filter( 'wp_robots', 'wp_robots_max_image_preview', 9 );` is deleted.

### Root cause

**Search.** Core noindexes search results through `wp_robots_noindex_search()`, part of the `wp_robots()` chain the theme unhooks. Without it, `header.php` resolved the search page's `$roci_post_id` with `get_the_ID()`, which on a results page is the **first result**. The results page therefore published that post's own robots value, usually `index, follow`. `follow` is kept so crawlers still discover the linked posts.

**The dead line.** It named a callback core does not register under that name. Core's is `wp_robots_max_image_preview_large`, at the default priority 10, not 9. So it removed nothing. With core's printer unhooked it could not matter either way. It claimed to do something it did not, so it is gone.

| `blog_public` | Route | `<meta name="robots">` |
|---|---|---|
| `1` | search results | `noindex, follow` (was: the first result's field) |
| `1` | anything else | the per-page field / `index, follow`, as before |
| `0` | any route | `noindex, nofollow` (6.40.3) |

---

## [6.40.3] — 2026-10-08

**FIX (staging safety): "Discourage search engines" now wins over every page's own robots setting.** Observed on a live child: with Settings → Reading → "Discourage search engines from indexing this site" ticked (`blog_public = 0`), a page whose SEO Robots field said `index, follow` still rendered as indexable.

PHP only. **No CSS change**, no JavaScript. **Public sites are byte-identical**: the new branch runs only when `blog_public` is falsy.

### What changed

`header.php` **v2.1.1 → v2.1.2**, under the `// ROBOTS` sub-banner, immediately after the `index, follow` default:

```php
if ( ! get_option( 'blog_public' ) ) {
    $roci_robots = 'noindex, nofollow';
}
```

`functions.php` **v1.16.0 → v1.16.1**: a one-line comment beside `remove_action( 'wp_head', 'wp_robots', 1 )` pointing at the check, so neither is removed without the other.

### Precedence

| `blog_public` | `<meta name="robots">` |
|---|---|
| `0` (discouraged) | `noindex, nofollow` on every route through `header.php`, whatever `roci_robots` says |
| `1` (public) | the per-page `roci_robots` field, defaulting to `index, follow`, as before |

`! get_option( 'blog_public' )` and `noindex, nofollow` are exactly the test and the value of core's own `wp_robots_noindex()` → `wp_robots_no_robots()`, so the theme and core agree on what "discouraged" means.

### Root cause

**The theme removed WordPress's only "discourage" signal and never replaced it.** `functions.php` unhooks core's `wp_robots()` from `wp_head` (the theme prints its own robots tag in `header.php` instead). Core implements "Discourage search engines" **only** through that function's `wp_robots` filter chain. Since WordPress 5.3 it no longer writes `Disallow: /` to robots.txt, so the robots meta tag is the whole mechanism. `header.php` built its tag from the per-page field and a hardcoded `index, follow` default, and **nothing in the theme read `blog_public`**. Every discouraged site on the network therefore published `index` on every page whose field was not set to `noindex`.

XML sitemaps were never affected: core disables them on its own when `blog_public` is `0`.

### Not in this release

- **Search results** still print the first result's robots value, inherited through `get_the_ID()`. Core would have noindexed them; this is a separate decision because it changes output on public sites.
- **The `remove_filter( 'wp_robots', 'wp_robots_max_image_preview', 9 )` line** in `functions.php` names a callback core does not register under that name or priority, so it removes nothing. It is untouched here.

---

## [6.40.2] — 2026-10-08

**FIX: SVG uploads that WordPress sniffs as another type were refused.** Confirmed live on a child: a valid SVG with no `<?xml` prolog sniffs as `text/plain`, and the upload failed even for an administrator with SVG uploads enabled.

PHP only. **No CSS change**, no JavaScript, no change for an SVG that already sniffed correctly.

### What changed

`inc/media/svg-support.php` **v1.0.0 → v1.0.1**, in the `wp_check_filetype_and_ext` filter:

```php
// before
if ( '' === $ext ) {
// after
if ( empty( $ext ) ) {
```

### Why it failed

When WordPress's own content sniff rejects a file, it returns `ext` as **`false`**, not as an empty string. `isset( $data['ext'] )` is true for `false`, so `$ext` became `false`, and the strict `'' === $ext` test did not match it. The filename-extension fallback was skipped, `$ext` never equalled `'svg'`, and the filter returned WordPress's rejection unchanged. `empty()` covers `false`, `''` and an unset key alike.

An SVG that sniffed as `image/svg+xml` never reached the fallback, which is why a site whose SVGs carry an XML prolog never saw the bug.

### What did not change

The gate is the same: `manage_options` plus the `roci_allow_svg_uploads` filter. Uploaded SVGs are still **not sanitized** (`CLAUDE.md` §13.2). This fix lets an admin-uploaded `.svg` through when the sniff disagrees, which was always the filter's intent; it does not widen who can upload.

---

## [6.40.1] — 2026-10-07

**A11Y / RESILIENCE: CSS-only loader failsafe.** The opt-in loader overlay (`roci-loader`) used to disappear only when the child's dismissal JavaScript ran. If that script was slow or blocked, the overlay stayed up; it was seen once on a live child, for ~30s on a cold cache. The overlay now hides itself after a fixed delay, whatever the JavaScript does.

CSS plus the inline critical copy. **No `!important`**, no JavaScript, and no change for a child that does not use the loader.

### What changed

`components/_loader.scss` **v1.0.0 → v1.0.1**:

```scss
#loader.roci-loader {
  …
  animation: roci-loader-failsafe 0.4s ease 8s forwards;
}

@keyframes roci-loader-failsafe {
  to { opacity: 0; visibility: hidden; pointer-events: none; }
}
```

`template-parts/loader.php` **v1.4.0 → v1.4.1**: the same declaration and `@keyframes` are added to the inline `:where()` critical CSS. That block is a hand copy of `_loader.scss`, so the two must stay identical.

### Why it is safe

- **8s, above the children's 5s dismissal ceiling.** On a working page the JavaScript always dismisses first, so the failsafe never shows. It only matters when the script has not run at all.
- **`forwards`, not `both`:** nothing is applied during the 8s delay, so the overlay paints and dismisses exactly as before.
- **It cannot bring back a dismissed overlay.** `.is-dismissed` is already `opacity: 0`, and the end state is `opacity: 0` too. `[hidden]` is `display: none`, which cancels the animation.
- **It survives reduced motion.** The global reduced-motion reset shortens `animation-duration` and pins `animation-iteration-count`; it never touches `animation-delay`. Under reduced motion the overlay cuts out at 8s instead of fading. The loader's own reduced-motion block still sets only `transition: none` on the overlay; it must never add `animation: none` there.
- **Together with the `<noscript>` escape (6.37.0) it covers every case.** With no JavaScript the overlay never shows; when the JavaScript never arrives, the overlay leaves on its own.

### Child impact

**A child's dismissal JavaScript that runs after the failsafe has fired should not re-inert the page.** If the script sets `inert` on the page behind the overlay when it starts, it should first check `getComputedStyle( loader ).visibility === 'hidden'`. If the overlay is already gone, skip the inert step, or the visitor's already-usable page goes dead until the dismissal completes. A child that sets `inert` adopts this in a later patch. No child markup or CSS change is required.

---

## [6.40.0] — 2026-10-06

**A11Y (AAA 3.2.5, technique G201):** links that open a new tab now say so — `jw_new_tab_note()`, appended automatically by `jw_wysiwyg_body()`; one shared external-link test behind every link helper.

PHP only. **No CSS change** (`dist/css/style.css` byte-identical), no JavaScript.

### What was added

`inc/helpers.php` **v1.12.0 → v1.13.0**:

- **`jw_new_tab_note( $url )`** — returns `<span class="screen-reader-text"> (opens in a new tab)</span>` (gettext, `'rocinante'` domain, escaped) for a link that opens a new tab, `''` otherwise. Echo it **inside the link, right before `</a>`**, so it becomes part of the link's accessible name:

  ```php
  <a href="<?php echo esc_url( $url ); ?>"<?php echo jw_link_atts( $url ); ?>>Label<?php echo jw_new_tab_note( $url ); ?></a>
  ```

- **`jw_wysiwyg_body()` appends the note automatically** inside every anchor it adds `target="_blank"` to, right before its `</a>`. Anchors it leaves alone — an existing `target`, same-host, non-http — get no note. An anchor that already contains the note text is not given a second one, so running a field through it twice is harmless. (An unclosed anchor is still targeted, as before, but gets no note — there is no `</a>` to put it in front of.)
- **One internal predicate, `roci_is_external_link( $url )`**, now behind `jw_link_atts()`, `jw_new_tab_note()` and `jw_wysiwyg_body()`, so a link opens a new tab — and is announced as doing so — everywhere or nowhere. Previously `jw_link_atts()` and `jw_wysiwyg_body()` carried two slightly different tests.

### Behaviour change (edge only)

The predicate matches WhatsApp links on the **host** `wa.me` (or a subdomain of it), with or without a scheme, where `jw_link_atts()` used to test the **substring** `"wa.me"` anywhere in the URL. That substring test opened a new tab for any URL that merely contained those letters. `jw_link_atts()` output changes **only** for such inputs:

| Input | Before | After |
|---|---|---|
| `https://example.com/kiwa.menu/` (same-host path containing "wa.me") | `target="_blank"` | `''` |
| `/kiwa.menu/` (relative) | `target="_blank"` | `''` |
| `mailto:x@wa.me`, `tel:wa.me` | `target="_blank"` | `''` |
| `WA.ME/…` (scheme-less, uppercase — the old test was case-sensitive) | `''` | `target="_blank"` |

**Unchanged:** `https://wa.me/…`, `//wa.me/…` and scheme-less `wa.me/…` (still external — the host is `wa.me`); `https://api.whatsapp.com/…` and every other cross-host `http(s)` URL; same-host, relative, `mailto:`, `tel:` and `#fragment` links. **No live URL is affected** — no child uses `wa.me` (the last one moved to `api.whatsapp.com`), and `jw_wysiwyg_body()`'s decisions are identical (it only ever considered `http(s)` hrefs, where a real `wa.me` link is cross-host either way).

### Child impact

- **A live child** — every external link inside a wysiwyg field it echoes through `jw_wysiwyg_body()` (page copy and similar) **gains the screen-reader-only note**. No visual change; a screen reader now hears "Facebook, link, (opens in a new tab)".
- **That child's template links are a later child batch** — the external links it writes with `jw_link_atts()` (footer socials, top bar links, CTAs, ~70 call sites in all, most internal) each need `<?php echo jw_new_tab_note( $url ); ?>` before `</a>`. `jw_link_atts()` itself is unchanged for all of them.
- **Another child** — the same applies to its `jw_link_atts()` call sites, when in scope.
- **The other children and the Boilerplate** — no call sites yet.

**A visible indicator is optional.** The note is screen-reader-only by design (3.2.5 is satisfied by announcing the change of context). A site may also show an icon — that is per-site design; keep the note alongside it, because an icon alone is not announced.

## [6.39.1] — 2026-10-06

**A11Y:** `role="list"` on the parent's lists that drop their markers (CONVENTIONS → *Lists that drop their markers keep `role="list"`*).

Markup only. **No CSS change** (`dist/css/style.css` byte-identical), no JavaScript.

### Why

The parent's global `ul, ol { list-style: none }` strips markers from every list outside `.entry-content`, and WebKit (Safari + VoiceOver) then drops the element's list semantics — a nav menu or feature list stops being announced as "list, N items". An explicit `role="list"` restores it; it is harmless elsewhere.

### What changed

- **`footer.php` v1.1.0 → v1.1.1** — the footer menu's `wp_nav_menu()` call passes `'items_wrap' => '<ul id="%1$s" class="%2$s" role="list">%3$s</ul>'` (WordPress's default wrap plus the role), so the `<ul class="footer-nav …">` inside `<nav aria-label="Footer">` keeps its list semantics. Printed only when a menu is assigned, as before.
- **`inc/blog-shortcodes.php` v1.1.0 → v1.1.1** — `[roci_expect]`'s `<ul class="roci-expect__list">` gains `role="list"`.

**Checked and not changed:** the parent's only other list-like front-end output is `the_posts_pagination()` in `archive.php` / `search.php`, which with core's default `type => plain` renders a `<nav>` + `div.nav-links` of links — no `<ul>`. Prose lists keep their markers (and semantics) inside `.entry-content`.

### Child impact

- **A child that renders `[roci_expect]` in posts** — its list is now announced as a list in VoiceOver; no visual change. It overrides `footer.php`, so the footer change is inert there.
- **Another child** — overrides `footer.php`; does not register the blog shortcodes. No change.
- **The other children and the Boilerplate** — inherit the parent footer; the role appears if a menu is ever assigned to "Footer Navigation".

## [6.39.0] — 2026-10-06

**NETWORK-WIDE, ADDITIVE A11Y:** `roci_current_atts()` — current-page indication via `aria-current` (#10; WCAG 1.3.1 where styled, 2.4.8).

PHP only. **No CSS change** (`dist/css/style.css` byte-identical), no front-end JavaScript, no filter. **Zero callers** until children adopt it — no rendered output changes anywhere in this release.

### The helper

`inc/helpers.php` **v1.11.0 → v1.12.0** adds, beside `jw_link_atts()`:

```php
roci_current_atts( $url, $scope = 'page' )   // ' aria-current="page"', ' aria-current="true"', or ''
```

Same shape as `jw_link_atts()`: one URL in, an attribute string with a leading space (or `''`) out, dropped inline into the `<a>`. Two internal functions support it — `roci_current_path()` (the current page's path, resolved once per request) and `roci_normalize_url_path()` — documented as internal, not part of the child-facing contract.

### Matching rules

**"Current" is resolved once per request from WordPress's query**, not the raw request URI — so query strings, trailing slashes, `/page/N/` and casing in the request make no difference:

| Route | The current page is |
|---|---|
| Front page (static page or latest posts) | `home_url( '/' )` |
| Posts page | the Posts page's permalink |
| Any singular (page, post, CPT single, attachment) | its permalink |
| CPT archive | the post type's archive link |
| Category / tag / custom taxonomy archive | the term link |
| Author archive | the author posts URL |
| **Search, 404, date archives** | **none — nothing is ever current** |
| Called before the main query has run | none (and not cached, so a later call still resolves) |

A paged archive (`/blog/page/2/`) is still its archive, so its link stays current.

**The link side:** only the **path** is compared — scheme ignored, trailing slash normalised, percent-encoding decoded, case preserved. A link to **another host**, a **non-root-relative or opaque** URL (`mailto:`, `tel:`, `contact/`, `#top`), or a link carrying a **query string or fragment** is never current.

- **Exact match → `aria-current="page"`** (default scope).
- **`'section'` scope (opt-in) → `aria-current="true"`** when the current page sits *below* the link's path — for a link that stands for a whole section, such as a disclosure trigger ("Charters" while viewing a charter). An exact match still returns `"page"`; the home link never section-matches; matching is on whole path segments (`/tours/` does not match `/tours-extra/…`). Opt-in because it assumes a section's pages live under its landing page's path — where they don't, it simply never matches.

Called 60–70 times on a page with mega menus, it costs one `wp_parse_url()` and string normalisation per call; the current path is computed once.

### Call-site pattern

`jw_link_atts()` answers only for external links and `roci_current_atts()` only for same-host links, so their outputs never overlap and they can be concatenated on one anchor with no duplicate attributes:

```php
<a href="<?php echo esc_url( $url ); ?>"<?php echo jw_link_atts( $url ) . roci_current_atts( $url ); ?>>
```

### Styling convention — the parent ships no CSS

The parent ships no nav design, so it ships no `[aria-current]` rule (any rule would land in every child's nav and fight its design). **A child that shows the current page visually must style it from `[aria-current]`, never a parallel class** — the same "the ARIA attribute is the single state source" rule CONVENTIONS locks for `aria-expanded`. That makes the visual and announced states impossible to separate: a visually-marked current link without `aria-current` fails 1.3.1; `aria-current` without a visual style is not a failure (it serves 2.4.8 for AT users).

### Why no filter

No child has a route the query-based resolution cannot name (no virtual pages, no custom endpoints rendering as another page). A `roci_current_url` filter would be an extension point with zero consumers; a child with a special case simply doesn't call the helper on that link. Add the seam when a real consumer appears.

### Child adoption scope (later child batches)

- **One child — ~70 call sites**, all hand-written `home_url()` literals: ~30 in the desktop nav (including its mega panels and a dropdown), ~30 duplicated in the off-canvas mobile nav, ~9 in the footer navs, plus the topbar CTA. Consolidate the duplicated desktop/mobile lists into one shared array looped twice in that batch — it removes the "edit it in two places" cost at the same time. `'section'` fits the three disclosure-trigger links.
- **Another child — 3 loop sites** (one `$links` array looped for desktop and off-canvas; one footer loop).
- **A third child and the Boilerplate — 1 loop site each** (`$TODO_nav_links`); adopting it in the Boilerplate makes every future clone current-aware.

### Docs follow-up (not in this release)

- Parent `CLAUDE.md` §4 (another `roci_` function lives in `inc/helpers.php` — the "two `roci_` functions" note there is already stale) and §5 (usage); `CONVENTIONS.md` → *Helpers*, plus a one-line nav-state convention ("style current state from `[aria-current]`").
- No extension-point catalogue change — no filter or action added.

## [6.38.0] — 2026-10-06

**NETWORK-WIDE, ADDITIVE A11Y:** helper hardening — named video frames, flagged missing alt text, shortcode semantics.

PHP only. **No CSS change** (`dist/css/style.css` byte-identical), no front-end JavaScript, no `!important`.

### `jw_bunny_video()` — the iframe is always named (#6, WCAG 4.1.2)

`inc/helpers.php` **v1.10.0 → v1.11.0**. New fifth parameter, appended so every existing call is unchanged:

```php
jw_bunny_video( $library_id, $video_id, $poster_id = 0, $class = '', $title = '' )
```

The iframe now always carries `title`. **Pass a description of the video** ("Sunset cruise highlights"), not of the page. Omitted, it falls back to "Embedded video" **only so the frame is never nameless** — a weak name, flagged under `WP_DEBUG` (below). The helper has no callers anywhere today.

### Missing alt text is flagged, and the hero fallback widened (#7, WCAG 1.1.1)

- **New `jw_debug_comment( $message )`** — returns `<!-- message -->` when `WP_DEBUG` is on, `''` otherwise. Invisible on the page and absent in production: the parent's way of flagging a *content* problem on staging without a PHP notice that could print into the layout. Not `_doing_it_wrong()` (it can display under `WP_DEBUG_DISPLAY`), no `error_log()`.
- **`jw_picture()`** — `$alt` passed as `''` is intentional decorative and is never flagged. `null` (omitted) with no Media Library alt is **missing**: it still renders `alt=""` (no visual change) and, under `WP_DEBUG`, is followed by `<!-- jw_picture: attachment N has no alt text… -->`. The comment is echoed from the PHP block that already followed the picture, so **with `WP_DEBUG` off the output is byte-identical to 6.37.0**.
- **`jw_hero_picture()`** — falls back to the **mobile** crop's alt, then (new) the **desktop** crop's, since both crops are the same image. Missing on both is flagged the same way.
- **Whitespace-only alt correction.** A Media Library alt of only spaces used to render `alt=" "` (a non-empty, meaningless alt). It is now trimmed and treated as missing — `alt=""` plus the debug flag. Any non-whitespace alt renders exactly as before.
- **`[roci_image alt=""]`, `[roci_pair alt1="" alt2=""]`** (`inc/blog-shortcodes.php` **v1.0.1 → v1.1.0**). **Omitted** → the image's Media Library alt (and the missing-alt flag). **Present, even empty** → used exactly as written; `alt=""` marks the image decorative. A caption is never reused as alt — it would be read twice.

### Shortcode semantics (#18, WCAG 1.3.1 / 2.4.4)

- **`[roci_stats]` is a description list.** `div.roci-stats > div.roci-stats__cell > span + span` → `dl.roci-stats > div.roci-stats__cell > dt.roci-stats__label + dd.roci-stats__value`. `<div>` grouping inside `<dl>` is valid HTML; a screen reader now announces the label/value relationship. Both elements are always emitted, so a cell with an empty label or value stays well-formed.
- **`[roci_notes]` is `role="note"`**, named by its own label (`aria-labelledby`, id from `wp_unique_id( 'roci-notes-' )`). The label stays a non-heading: a callout is parenthetic, not a section, and a heading would put every callout into the post's outline. Not `<aside>`: inside an article an unnamed one is generic, and a named one becomes a complementary landmark per callout.
- **`[roci_expect level=""]` / `[roci_related level=""]`** — heading level 2–6, **default 3** (the historical level, so existing content renders the same `<h3>`). Anything else falls back to 3; `1` is refused because the page title is the `<h1>`. Validated by a new internal `roci_blog_heading_level()`.
- **`[roci_related]` card thumbnails get `alt=""`**, so each card link's accessible name is exactly "{Type} {Title}" instead of the image alt followed by the same title again.

### Child impact

**One child is the only live consumer** — the only child that calls `roci_register_blog_shortcodes()`, and the only caller of `jw_picture()` / `jw_hero_picture()` besides one other child (`jw_picture()` only). **Expected visual change: none.**

- **`[roci_stats]` checked against that child's styles.** Every rule there targets classes (`.roci-stats`, `__cell`, `__label`, `__value`) plus `:nth-child` / `:last-child` on the cells — still `<div>`s, still the container's only children, same order. The UA's `dd` indent and `dl` margins are zeroed by the parent's global `*, *::before, *::after { margin: 0; padding: 0 }`; `dt` carries no UA bold; the value moves from an inline `<span>` to a block `<dd>`, but the label is already `display: block`, so it was already on its own line. Grid/flex on the `<dl>` behave as on the `<div>`. Worth a look on one live post.
- **Notes, related thumbs, expect/related headings** — attributes and `alt` only; headings stay `<h3>` by default.
- **The hero** — That child's one `jw_hero_picture()` hero changes only if its mobile crop has no alt and its desktop crop has one (it now picks that up).
- **`WP_DEBUG` on (staging)** — view-source shows the missing-alt comments; nothing appears on screen.

⚠ **Known child issue, not fixed here.** That child's `.single-post__body h2` / `h3` rules (specificity 0,1,1) outrank the shortcode heading classes `.roci-expect__heading` / `.roci-related__heading` (0,1,0), so inside its posts those headings already render with the post body's heading font, size, weight, colour and margin — only the uppercase and letter-spacing survive. Unchanged by this release at the default level; setting `level="2"` would switch them to the body's `h2` rule. A child-batch fix.

### Docs follow-up (not in this release)

- Parent `CLAUDE.md` §4 / §5 and `CONVENTIONS.md` → *Helpers*: `jw_bunny_video()` now takes **five** parameters (`$title`); add `jw_debug_comment()` to the `jw_` set; note `jw_picture()` / `jw_hero_picture()`'s missing-alt flag and the hero's desktop-alt fallback.
- No new filter or action — the extension-point catalogue is unchanged by this release.
- Future: an SEO Health panel item "Featured image has alt text".

## [6.37.0] — 2026-10-06

**NETWORK-WIDE, ADDITIVE A11Y:** footer menu landmark; unique "Read More" names; loader logo `alt=""` + `<noscript>` escape; new `--target-min` token.

Markup + one token. **No front-end JavaScript**, no `!important` added.

### Footer menu in a `<nav>` (#13 — WCAG 1.3.1, 2.4.1)

`footer.php` **v1.0.0 → v1.1.0**. The `footer` menu location was printed as a bare `<ul>` (`'container' => false`) — no landmark. It is now wrapped in `<nav class="footer-navigation" aria-label="Footer">`, **printed only when a menu is assigned**, so there is never an empty landmark. The label names the nav, not its role ("Footer, navigation"). The `<nav>` carries no `u-` class and the `<ul>` keeps every class it had, so layout is unchanged.

### "Read More" gets a unique name (#12 — WCAG 2.4.4, 2.4.9)

`archive.php` and `search.php` (**→ v1.1.0**). Each post printed an `<h2>` link and a "Read More" link to the same URL, and a links list read "Read More, Read More, Read More…". "Read More" now ends with a screen-reader-only span:

```php
<?php esc_html_e( 'Read More', 'rocinante' ); ?><span class="screen-reader-text"> <?php
    printf( esc_html__( 'about %s', 'rocinante' ), esc_html( get_the_title() ) );
?></span>
```

Visually identical; the link keeps its place in the design. Reuses the parent's `.screen-reader-text`.

### Loader: decorative logo, and a no-JS escape (#16 — WCAG 2.4.11 groundwork)

The loader partial **v1.3.0 → v1.4.0**:

- **The logo's `alt` is now `""`.** Inside the `role="status"` overlay the logo is decorative — the site's name is conveyed by the `<title>` and by the header logo. With the name as the alt, a screen reader reading from the top heard it twice ("{name} Loading…", then the header logo); the status now says only "Loading…". Visually identical.
- **`<noscript><style>#loader.roci-loader{display:none}</style></noscript>`**, right after the inline critical CSS. Dismissal is the child's JavaScript; with scripts disabled or failed, nothing ever dismissed the overlay and the page stayed covered. ⚠ The selector is `#loader.roci-loader` (1,1,0) on purpose: it ties the external sheet's `#loader.roci-loader { display: flex }` and wins on source order (the block is in the body, after every head stylesheet). A bare `#loader` (1,0,0) would lose. No `!important`.

Both live **only on sites that declare `roci-loader`**. The overlay's `inert` handling (focus must not reach the obscured page) is the child's dismissal JS — recorded for a later convention + child batch, not shipped here.

### New token: `--target-min` (#17 — WCAG 2.5.8)

`base/_tokens.scss` **v1.4.0 → v1.5.0** adds, in the Layout group:

```css
--target-min: 2.4rem;   /* 24px at the 62.5% root — WCAG 2.5.8 AA */
```

**Token-only — no utility class.** A child applies it in its own component rules (icon buttons, pagination, tag lists): `min-width: var(--target-min); min-height: var(--target-min)`. A child aiming for 2.5.5 AAA / platform guidance redeclares it at `4.4rem` (44px). The parent consumes it nowhere, so **nothing renders differently**. `:root` goes from **52 to 53** custom properties.

### Child impact

- **Two children** override `footer.php`, `archive.php` and `search.php` — #13 and #12 are **inert there** (both already label their footer `<nav>`s; one's own `archive.php` still carries the duplicate "Read More" — a child batch). The **loader `alt` and the `<noscript>` escape are live on the child that declares `roci-loader`**; the change is screen-reader-only and no-JS-only. The token is present but unconsumed.
- **A third child** and **the Boilerplate** inherit `footer.php` — the `<nav>` appears if a menu is ever assigned to "Footer Navigation". Their own `archive.php` / `search.php` are copies of the old parent markup and still carry the duplicate "Read More" — fix in their code batch by copying the new pattern.

### Purely additive

The compiled `dist/css/style.css` is the 6.36.0 output plus exactly one insertion: `--target-min:2.4rem;` in `:root`, after `--gutter-h`. `!important` count unchanged (5); the reduced-motion `0.01ms` still appears twice.

### Open items (not in this release)

- **#11 — new-tab links unannounced (3.2.5, AAA).** Deferred. If built: a `jw_new_tab_note()` helper beside `jw_link_atts()`, `jw_wysiwyg_body()` appending the note centrally, and a child adoption batch.
- **The `footer` menu location.** `el_rocinante_setup()` registers it and only the parent's `footer.php` consumes it; no child renders a menu there (two children override the footer; a third and the Boilerplate forbid `wp_nav_menu()`). Removal is an owner call.
- **Docs follow-up:** `CONVENTIONS.md` → *Design tokens* and the stylesheet contents list, and parent `CLAUDE.md` §8, state **52** custom properties — now **53**.

## [6.36.0] — 2026-10-06

**NETWORK-WIDE, ADDITIVE A11Y:** entry title `<h1>` in the parent's content templates (#3, WCAG 1.3.1 / 2.4.6); `index.php` becomes a listing; new filter `roci_entry_title_mode`.

PHP only. **No CSS change** (`dist/css/style.css` byte-identical), and no front-end JavaScript.

### Why

`page.php`, `single.php` and `index.php` printed no title at all, so every route they served had **no `<h1>`**. The heading outline started at whatever the editor typed, and a screen-reader user navigating by headings got no page heading. `archive.php`, `search.php` and `404.php` already had one each. These three were the gap.

### Per route

| Template | Now prints |
|---|---|
| `page.php` (**v1.1.0 → v1.2.0**) | One `<header class="entry-header"><h1 class="entry-title">` with the page title, inside the loop, immediately before `div.entry-content`. A static front page left on the default template gets its page title. |
| `single.php` (**v1.1.0 → v1.2.0**) | The same, for any post type with no more specific template. |
| `index.php` (**v1.1.0 → v1.2.0**) | **A listing.** One `<header class="archive-header"><h1 class="entry-title">`: the **Posts page's own title** when `page_for_posts` is set, otherwise the **site name** (latest posts on the front page). Then each post as `<article id="post-N" class="…post_class…">` with `<h2 class="entry-title"><a href="permalink">title</a></h2>` and its `div.entry-content`. A defensive singular branch prints one `<h1>`, as `page.php` does. |

The post title prints through `the_title()`, matching core and the neighbouring templates. Titles are author-controlled filtered HTML, and wrapping them in `esc_html()` would strip intentional inline markup. The listing heading is not a loop title and is escaped with `esc_html()`. Permalinks use `esc_url()`.

### The filter: `roci_entry_title_mode`

`inc/helpers.php` **v1.9.0 → v1.10.0** adds `roci_entry_title_mode( $template, $post_id = 0 )`, which dispatches:

```php
apply_filters( 'roci_entry_title_mode', 'visible', array( 'template' => $template, 'post_id' => (int) $post_id ) );
```

- **`'visible'`** (the default): a normal `<h1>`.
- **`'hidden'`**: `<h1 class="entry-title screen-reader-text">`. It stays in the heading outline, but nothing shows. Use it for a design with no visible title. It reuses the parent's existing `.screen-reader-text` utility. The 6.32.0 focus reveal never triggers on a non-focusable heading.
- **`'none'`**: no parent title. Use it when the child renders its own `<h1>`.
- **An unknown value falls back to `'visible'`**, so a typo fails toward a correct outline, not away from it.
- `$context['template']` is `'page'`, `'single'` or `'index'`. `$context['post_id']` is the current post. For the `index` listing heading it is the Posts page ID, or `0` for latest-posts-on-front.
- **It is not memoized:** the filter runs on every call, so per-post logic works and a late `add_filter()` still takes effect. Register it at file scope anyway, like every parent filter.
- In a listing, the per-post `<h2>` links are **always** rendered (they are the link targets). The mode governs only the `<h1>`.

```php
// A child whose design shows no visible title on parent-template routes:
add_filter( 'roci_entry_title_mode', fn() => 'hidden' );
```

**On by default, no theme-support flag.** Flags in this parent gate opt-in *features* (`roci-loader`, `roci-i18n`, `roci-tour-layout`). A page heading is a correctness baseline, like the 6.32.0 skip link, the 6.33.0 focus ring, the 6.34.0 reduced-motion reset and the 6.35.0 prose contract, all on by default.

### The `index.php` / `page.php` mirror is broken, deliberately

The two files used to be byte-identical after their docblocks, so that terminating an unassigned Page's fallthrough at `page.php` changed no output. That no longer holds: `page.php` is the **singular** template (one `<h1>`) and `index.php` is the **listing** template (one listing `<h1>` + per-post `<h2>`). Both docblocks are rewritten to say so. Do not "restore" the mirror.

### Child impact

**No template route produces a double `<h1>`.** Every child hero `<h1>` lives in a child template that never reaches the parent's content templates. Every parent-template route had zero `<h1>` until now.

- **A child with its own singles:** only **Pages left on the default template** gain a title. Posts and its custom post types (its own singles), the blog index (`home.php`) and every named page keep their own hero `<h1>`, unchanged.
- **A child without `single.php`:** **unassigned Pages** gain a title, and so does any stray **post or attachment single**. Its four named pages and its own `index.php` are unchanged.
- **A third child and the Boilerplate:** **every Page** gains a title (their `pages/` folder is empty, so all Pages use the parent's `page.php`). Their **posts index** (no `index.php` or `home.php`) gains the listing structure. Their own `single.php` already has a `header.entry-header > <h1>`, which is the same convention the parent now uses.
- A visible title renders at the parent's base `h1` (`--font-display`, `--fs-h1`). `page.php` and `single.php` have no `.u-container`, so it sits flush with `main`, as their content always has. Spacing and containment are the child's.

⚠ **The one remaining double-`<h1>` source is editor content.** A Heading block set to H1, or the classic editor's Heading 1, inside the content of a post that renders through a parent template. Find them per site with:

```
wp db query "SELECT ID, post_type, post_status, post_title FROM $(wp db prefix)posts WHERE post_status = 'publish' AND post_type NOT IN ('revision','nav_menu_item','attachment','wp_block','wp_template','wp_template_part','wp_global_styles','wp_navigation') AND post_content LIKE '%<h1%' ORDER BY post_type, ID"
```

Fix a hit by changing that heading to H2 in the editor, or by returning `'none'` (or `'hidden'`) for that post from the filter. Hits on posts or pages that render through a child's own template are unaffected.

### Docs follow-up (not in this release)

`CONVENTIONS.md` → *Parent extension points — the complete catalogue* needs a row for `roci_entry_title_mode`. That takes the extension-point count from **23 to 24** (filters 21 to 22). The catalogue's own rule is "add its row in the same change", but wrapper docs are out of scope for theme builds, so it belongs in the next docs pass. Parent `CLAUDE.md` §4/§5 should list the new helper there too.

## [6.35.0] — 2026-10-06

**NETWORK-WIDE, ADDITIVE A11Y:** `.entry-content` prose contract — prose lists regain markers (#2, WCAG 1.3.1) and prose links regain underlines (#1, WCAG 1.4.1).

HTML + CSS only. **No front-end JavaScript**, and no `!important`.

### The wrapper

`page.php`, `index.php` and `single.php` (each **v1.0.0 → v1.1.0**) now wrap `the_content()` in `<div class="entry-content">`, **inside the loop**, so a multi-post `index.php` route gets one wrapper per post. These are the only three parent templates that print `the_content()`. Archive and search print excerpts, and 404 prints none. The `<div>` carries no box styling, so it changes nothing visually until the prose rules below match. Each docblock now names the contract.

### The prose rules

`base/_typography.scss` **v1.1.0 → v1.2.0** appends them **below** the `a` and `ul, ol` globals they counter:

```css
:where(.entry-content) :is(ul,ol):where(:not([class]),.wp-block-list) { padding-inline-start: 1.5em }
:where(.entry-content) ul:where(:not([class]),.wp-block-list)        { list-style-type: disc }
:where(.entry-content) ol:where(:not([class]),.wp-block-list)        { list-style-type: decimal }
:where(.entry-content) a:where(:not([class])) {
  text-decoration-line: underline;
  text-decoration-thickness: max(1px, .0625em);
  text-underline-offset: .15em;
}
:where(.entry-content) a:where(:not([class])):hover,
:where(.entry-content) a:where(:not([class])):focus-visible { text-decoration-thickness: max(2px, .125em) }
```

- **Lists:** markers come back (`disc` / `decimal`), with `1.5em` of inline-start room after the global `* { padding: 0 }`. It is em-based, so it scales with a child's prose size, and it is a logical property, so RTL is correct. Nested-list markers, list margins and `li` spacing are design and are left to children.
- **Links:** an underline at rest. On hover **and** keyboard focus the underline **thickens**, a cue that doesn't rely on colour. The rules never touch `outline`, so the 6.33.0 `:focus-visible` ring still draws, and the thicker underline adds to it. In forced-colours mode the underline is preserved and recoloured by the system.

### Why zero specificity, and classless only

Every selector is **(0,0,1)**, and the `:hover` / `:focus-visible` variants are **(0,1,1)**. Everything except the type selector sits in `:where()`. The `:is(ul,ol)` contributes a single type selector. So these rules beat the (0,0,1) globals **only on source order** (same file, below them) and **lose to any class-based rule** a child or component writes.

Classed elements are **not matched at all**, so they need no override. The `:not([class])` filter excludes:

- the block editor's **Buttons** links (`wp-block-button__link`) and the File block's download button;
- the parent's **`[roci_related]` card links** (`a.roci-related__card`);
- any classed component list or link a child places inside content.

**`.wp-block-list` is admitted explicitly.** Recent WordPress versions put that class on every list-block `<ul>`/`<ol>`, so a pure `:not([class])` filter would have skipped exactly the prose lists this is meant to fix. Classic-editor and older lists are classless and match anyway. Links inside editor content in `[roci_quote]` and `[roci_notes]` are prose, so they are underlined deliberately.

⚠ **Keep the prose block below the globals.** Moving it above them, or into a partial that compiles earlier, makes the globals win the tie and silently undoes it. The file says so in place.

### `[roci_expect]` gains a list class

`inc/blog-shortcodes.php` **v1.0.0 → v1.0.1**: `roci_sc_expect()` now prints `<ul class="roci-expect__list">`. It was the one classless component list in the parent's shortcodes, so the prose rule would have put a disc beside its icons on any child that registers the shortcodes without styling them. It is now excluded by the classless filter. This is backwards-compatible: a child rule written as `.roci-expect ul` still matches.

### Child impact

- **A child with its own `single.php`:** its blog posts are **unaffected**, because they render through that `single.php` (`.single-post__body`), not the parent's. Only a Page left on the default template changes. ⚠ Its post lists have no markers today: its own body rule restores padding but not `list-style`. That is fixed child-side in a later child batch, preferably by adding `entry-content` to its body wrapper so this contract applies.
- **Another child:** only unassigned Pages, or a stray post or attachment single. Its own `index.php` is unchanged.
- **A third child and the Boilerplate:** their existing `.entry-content` rule (disc/decimal, `padding-left: var(--space-20)`, `li + li` spacing) **now applies on Pages too**, because the parent's `page.php` carries the class. Previously only their own `single.php` did. The values agree with the parent's, and their (0,1,1) rule outranks the parent's (0,0,1), so their padding and spacing win where both apply. Their "no page template carries it yet" naming TODO is answered.
- **Header, footer and nav** sit outside `.entry-content` and are untouched.

### Purely additive

The compiled `dist/css/style.css` is the 6.34.0 output plus exactly one insertion: the prose rules, directly after `ol,ul{list-style:none}`. Removing them gives back the previous file byte for byte. The `!important` count is unchanged (5), and the reduced-motion `0.01ms` still appears twice.

## [6.34.0] — 2026-10-06

**NETWORK-WIDE, ADDITIVE A11Y:** global `prefers-reduced-motion` reset, parent-owned.

CSS only. **No front-end JavaScript.**

### What was added

`base/_animations.scss` goes from **0 bytes to v1.0.0**. It was one of the parent's declared empty slots and was already `@use`d by `main.scss`, so `main.scss` is unchanged. The reset compiles into `dist/css/style.css` only. The page bundles load abstracts alone, and the admin sheets are separate entries.

```css
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
    scroll-behavior: auto !important;
  }
}
```

It covers durations only. It never sets `transition-property` or `animation-name`, so a component's own `transition: none` / `animation: none` guard still means exactly that. `animation-iteration-count: 1` stops an infinite animation from becoming a 0.01ms strobe. `scroll-behavior: auto` stops a child's smooth scrolling (the skip-link jump included) for a user who asked for no motion. Delays are deliberately left alone.

### Why `!important` is sanctioned here

This is **sanctioned use 1** in `CONVENTIONS.md` → *`!important` — banned by default, two sanctioned uses*. A universal selector has specificity 0, and the reset must beat every component transition and animation it knows nothing about. The user asked for less motion, so their preference wins. It is not a specificity patch, and it is one of only two front-end exceptions network-wide.

### 0.01ms, never 0

At `0.01ms` the transition or animation still runs, so `transitionend` / `animationend` still fire and JS waiting on them completes. At `0` they do not. **JS must still never wait on an end event alone:** a component that sets `transition: none` under reduced motion has no transition at all, and the event never fires. Always race a `setTimeout`.

### The minifier finding, and the fix

**clean-css (the Build pipeline's minifier, 4.2.3) rewrites `0.01ms` to `0s`.** Its time-unit optimisation converts `ms` to `s` when shorter and rounds `0.00001s` down to zero. (`.01ms` is worse: it becomes `NaNs`, which browsers drop.) Left alone, the parent reset would have shipped the exact value the rule forbids. The v6.31.1 `zeroUnits: false` option does not cover it.

**The fix is scoped, not global.** The `@media` block is wrapped in `/* clean-css ignore:start */` … `/* clean-css ignore:end */`. Sass keeps those comments, clean-css passes the block through untouched and strips the markers, and `0.01ms` survives into `dist`. The block ships unminified, which is a deliberate trade. The gulpfile is unchanged; turning off time-unit rewriting globally would have changed bytes elsewhere (the loader's `.4s` to `400ms`, and two values in `admin-folders.css`). **Do not remove the wrapper**, and after any build-tooling change grep the compiled `style.css` for `0.01ms` (expect 2). The file header says so in place.

### Loader interaction: no conflict

Under reduced motion the loader's own guard sets `#loader.roci-loader { transition: none }` and `.roci-loader__spinner { animation: none }`, in both the stylesheet and the inline `:where()` critical CSS. Because the reset is durations-only, the two agree: no transition, no animation. The loader still dismisses. The parent ships no front-end JS, and dismissal is the child's. The loader child's dismissal is timer- and readiness-based (hero ready, then a load fallback, then a 5s ceiling), never waits on `transitionend`, and hides the overlay immediately under reduced motion.

### Child impact

- **Children must not redeclare this reset.** A child copy shadows the parent's and stops tracking it (the engine/skin contract).
- **The existing child resets are now redundant** and will be removed in a later child-cleanup batch. They are one child's (with `!important`, in its animations partial), and the Boilerplate's and another child's (plain, in their base partial).
- ⚠ **The child copies are compiled by the same minifier, so they ship `0s`.** That child's live compiled reset reads `animation-duration:0s!important … transition-duration:0s!important`. Until the cleanup, **its copy shadows the parent reset on source order**: it is equally `!important` with equal specificity, in a later-loaded sheet. So on that child the effective durations stay `0s` until its copy is removed. Nothing breaks meanwhile, because its end-event JS already has timer fallbacks. The other two copies are plain, so the parent's `!important` wins there.
- **That child's `.reveal` guard stays.** It is a component rule forcing its own scroll-reveal visible, not a copy of the reset.

### Purely additive

The compiled `dist/css/style.css` is the 6.33.0 output plus exactly one insertion: the block above, after base typography and before the utilities. Removing it gives back the previous file byte for byte. The `!important` count goes from 1 to 5.

## [6.33.0] — 2026-10-05

**NETWORK-WIDE, ADDITIVE A11Y:** focus-visible baseline with `--color-focus` token; forced-colors/high-contrast support.

CSS only. **No front-end JavaScript**, and no outline removal anywhere.

### The token

`base/_tokens.scss` **v1.3.0 → v1.4.0** adds an **optional** semantic slot:

```css
--color-focus: currentColor;
```

It is **not** one of the twelve required semantic slots, and a child that never declares it is correct. `currentColor` is the default because it is right on every surface: an unregistered custom property substitutes the keyword where it is used, so each element's ring takes that element's own text colour, which already has to contrast with its background. A child sets a brand focus colour by redeclaring the token on `:root`, and should check it against every surface it lands on.

### The focus ring

`base/_base.scss` **v1.1.0 → v1.2.0**:

```css
:focus-visible { outline: 2px solid var(--color-focus); outline-offset: 2px; }
```

Before this, every site relied on browser-default rings. `:focus-visible` matches keyboard focus (and text inputs), not a mouse click on a link or button.

**A child's own focus rule wins.** The selector is specificity (0,1,0) in the sheet that loads first, so any child rule naming a class outranks it, and an equal-weight child rule wins on load order. It fills the gap where a child has no rule; it overrides nothing.

### Forced colors (Windows High Contrast)

```css
@media (forced-colors: active) {
  :focus-visible { outline-color: Highlight; }
  button, input:where(:not([type=checkbox],[type=radio],[type=range],[type=image])), select, textarea {
    border: 1px solid ButtonText;
  }
}
```

The ring is repainted in the system's focus colour, and native controls keep a visible border, since this mode drops box-shadows and author backgrounds. The control rule is element weight (the `:where()` keeps the type exclusions from adding specificity), so a child's class-level `border: none` still wins. A child that wants borderless buttons to survive this mode uses `border: 1px solid transparent` instead.

### The convention

**Never `outline: 0` or `outline: none`.** To replace the ring with a custom one, write `outline-color: transparent` and add a visible replacement. A transparent outline is redrawn in forced-colors mode; `none` and `0` are not, so a box-shadow-only focus state disappears entirely for a high-contrast user. Documented in place in `base/_base.scss`.

### Purely additive

The compiled `dist/css/style.css` is the 6.32.0 output plus exactly two insertions: `--color-focus:currentColor;` in the `:root` block, and the new rules after `body`. Removing those two strings gives back the previous file byte for byte.

## [6.32.0] — 2026-10-05

**NETWORK-WIDE, ADDITIVE A11Y:** skip-to-content link; fix screen-reader-text focus reveal to sit above fixed header; scroll-margin on #main-content.

HTML + CSS only. **No front-end JavaScript** — the parent's zero-front-end-JS rule stands.

### The skip link

New **`el_rocinante_render_skip_link()`** (`functions.php` **v1.15.0 → v1.16.0**), on `wp_body_open` at **priority 1**:

```html
<a class="screen-reader-text" href="#main-content">Skip to content</a>
```

The label is gettext-wrapped (`'rocinante'`). `#main-content` is the id every `<main>` in the parent and its children already carries, so every child gets a working skip link with no change of its own.

**Why a priority-1 hook, not inline markup after `wp_body_open()`:** the loader attaches *inside* that call (priority 5), so inline markup written after it would follow the loader and any focusable plugin output hooked at 10 (a consent banner, say). Priority 1 makes the link the first focusable element on the page. It is visually hidden and out of flow until focused, so sitting ahead of the overlay changes nothing about how the loader paints. `header.php` **v2.1.0 → v2.1.1** documents this beside the call (comment only).

### The focus-reveal fix (latent bug)

`base/_utilities.scss` **v1.3.0 → v1.4.0**. `.screen-reader-text:focus` used `position: static`, meant to keep the reveal out from under the fixed header. It did the opposite: a static link at the top of the body sits in flow *behind* a `position: fixed` child header, and `z-index` has no effect on a static element, so the rule's `z-index: 100000` was inert. The rule had no consumer until now, which is why it never showed.

It is now `position: fixed; top: 0; left: 0`, so the z-index applies and the link paints above the child's header, the loader (700) and the admin bar (99999). It also gains a **minimal** opaque box — `background-color: var(--color-surface)`, `color: var(--color-heading)` and the existing padding — so it is never transparent text over a hero. Those are semantic roles each child fills from its own palette; **children style the colours.**

**The visually-hidden base rule is unchanged**, byte for byte in the compiled output. Its other consumers (the loader's "Loading…" text, the search-form label, core's pagination heading) are not focusable, never match `:focus`, and still hide.

### scroll-margin on #main-content

```css
#main-content { scroll-margin-top: var(--site-header-h, 12rem); }
```

So the skip jump does not park the top of `<main>` under a fixed header. `--site-header-h` is used when a child publishes its measured header height (one child does). The parent ships no header styles, so it has no height of its own; the **12rem** fallback is deliberately generous, because the error is one-sided: `<main>` follows the header directly, so an oversized margin only stops the scroll at the page top, while an undersized one leaves content under the header.

## [6.31.1] — 2026-09-27

**BUILD TOOLING — no visible change.**

cleanCSS zeroUnits fix — admin-folders.css zero-unit restored (0 → 0px); render-identical, admin-only, no visible change.

The Build repo gulpfile now passes `compatibility: { properties: { zeroUnits: false } }` to `cleanCSS()`. clean-css's default rewrites every zero-with-unit to a bare `0`, which is invalid for %-required descriptors such as `line-gap-override:0%` — the browser drops the declaration silently. Rebuilding with the option changed one declaration in the compiled output, `top:var(--wp-admin--admin-bar--height,0)` → `…,0px)` in `dist/css/admin-folders.css`; `style.css` and the page bundles recompile byte-identical.

## [6.31.0] — 2026-09-23

**NETWORK-WIDE:** the LCP hero image is now preloaded in `<head>`.

### The problem

Lighthouse (mobile homepage) put **~870 ms of resource load delay** on the hero `<img>`. It carried `fetchpriority="high"` and was eager, but the browser couldn't discover it until it had parsed the head, the loader and the nav markup above it.

### The change

New **`inc/lcp-preload.php`**. **`roci_hero_preload()`**, on `wp_head` priority 0, emits:

```html
<link rel="preload" as="image" fetchpriority="high" type="image/webp" imagesrcset="…" imagesizes="…">
```

for the current page's hero, so the fetch starts with the first bytes of HTML.

**Which hero:** new filter **`roci_lcp_image`**:

```php
apply_filters( 'roci_lcp_image', null, array( 'object_id' => get_queried_object_id() ) );
```

A child returns `array( 'id' => …, 'size' => … )` for a `jw_picture()` hero, `array( 'id' => …, 'mobile_id' => … )` for a `jw_hero_picture()` hero, or `null`. The parent renders no hero itself, so its default is `null`, and **a child that doesn't hook the filter emits nothing.**

### Byte-identical by construction

`inc/helpers.php` (**v1.8.0 → v1.9.0**) extracts two new functions:

- **`jw_picture_sources()`**
- **`jw_hero_picture_sources()`**

The URL, `srcset`, `sizes` and WebP-candidate code moved **verbatim** out of `jw_picture()` and `jw_hero_picture()`, which now call them, so their output is unchanged. The preload is built from the same two functions and escaped the same way. That matters because an `imagesrcset` differing by one byte counts as a different resource, and the browser would download the hero twice.

### Three things that are decisions, not defaults

- **Which variant is preloaded.** When `jw_picture()` renders a `<source type="image/webp">`, as it does for native-WebP originals, a WebP-capable browser uses the source. So the preload mirrors it, with `type="image/webp"`. With native WebP, its `srcset` is the same string as the `<img>`'s. Otherwise the preload mirrors the `<img>`.
- **The art-directed hero emits two preloads.** `jw_hero_picture()` gets one link gated by `media="(min-width: 768px)"` for the desktop source, and one gated by its exact complement `not all and (min-width: 768px)` for the mobile `<img>`. Only one ever downloads.
- **No `href` beside `imagesrcset`.** A browser without `imagesrcset` support would fetch the `href`, then pick a different `srcset` candidate for the image: two downloads. Without an `href` it ignores the preload and loads the image normally.

**Priority 0, not 1:** a child's `functions.php` loads before the parent's. At the same priority the parent hook would run after, and land below, a child's font preload.

`functions.php` **v1.14.0 → v1.15.0** requires the new file.

---

## [6.30.0] — 2026-09-23

**NETWORK-WIDE (roci-loader sites only):** the loader's critical CSS is now inlined, so the first paint no longer waits for the stylesheet.

### The problem

Under LiteSpeed Guest Optimization, the external stylesheet can arrive after first paint. Since 6.27.0 the logo carries its real `width`/`height` (2508 × 2100 on one child). It therefore painted at intrinsic size until `max-width: 18rem` arrived, then snapped. Lighthouse mobile attributed **CLS 0.067** to `.roci-loader__logo`.

### The change

`template-parts/loader.php` (**v1.2.0 → v1.3.0**) now emits `<style id="roci-loader-critical">` immediately before the `#loader` markup. It contains the compiled loader rules from `dist/css/style.css`, with **identical values**:

- the fixed full-screen cover, `z-index`, background (`var(--color-surface,#fff)`) and flex centring;
- the `[hidden]` and `.is-dismissed` states, and the opacity transition;
- `.roci-loader__logo` `max-width` / `height`;
- the spinner and `@keyframes roci-loader-spin`;
- the `prefers-reduced-motion` rule.

It's minified with no comments inside the `<style>`. The SCSS source is unchanged and still ships in the external sheet.

### Two things that are decisions, not defaults

- ⚠ **Every selector is wrapped in `:where()`, which has zero specificity.** The block sits in the body, after the head stylesheets, so at equal specificity it would beat them, including any child theme's loader override. `:where()` makes it a first-paint fallback only: once the external rules load (same values), they and any override win. A browser without `:where()` drops the rules and behaves exactly as before.
- ⚠ **`:where(html){font-size:62.5%}` is included on purpose.** The loader sizes are in rem, and the 10px root also comes from the external sheet. Without it, `18rem` is 288px on first paint and 180px after, which is still a shift. It's the parent's own root value, at zero specificity.

### Worth knowing

- **This is a hand-maintained copy** of `components/_loader.scss` (plus the root size from `base/_base.scss`), and nothing warns when they drift. The partial says so in place.
- **A `<style>` element in `<body>` isn't strictly valid HTML** (the spec expects it in `<head>`), though every browser applies it. The loader renders on `wp_body_open`, so this is the earliest point the partial can reach without moving it into `<head>`.
- **Sites without `add_theme_support( 'roci-loader' )`** never render the partial and are unaffected.

---

## [6.29.0] — 2026-09-23

**NETWORK-WIDE (API only):** `jw_picture()` accepts a caller-supplied `sizes`.

### The change

`inc/helpers.php` (**v1.7.1 → v1.8.0**): `jw_picture()` gains an optional 6th parameter, **`$sizes = null`**, appended last so every existing call is unchanged.

```php
jw_picture( $attachment_id, $size, $alt, $class, $loading, $sizes = null )
```

- A non-empty string is used for **both** the `<img>` `sizes` and the WebP `<source>` `sizes`, so the two can never disagree.
- `null` or `''` falls through to the computed default exactly as 6.28.0 did: `100vw` for eager, WordPress's default for lazy. **Every existing call renders byte-identical markup.**
- `jw_hero_picture()` is unchanged.

### Why

WordPress's default `sizes` for a lazy image assumes it renders at its full intrinsic width. For `'large'` that's `(max-width: 1024px) 100vw, 1024px`, which is wrong for any card in a grid, so browsers pick an oversized `srcset` candidate. Only the template knows the grid the image sits in, so the caller now supplies it.

**No output changes until a child passes the new argument.**

---

## [6.28.0] — 2026-09-23

**NETWORK-WIDE:** per-page JSON-LD now carries a literal `&`, not `&amp;`.

### Where the `&amp;` came from

**It's stored in post meta, not introduced at output.** `roci_schema_json` is a Meta Box `textarea`, and Meta Box sanitises textareas with `wp_kses_post()` on save. kses normalises entities, so every bare `&` an author types is **saved** as `&amp;`. `header.php` echoed the field raw, so live pages shipped `"Charters &amp; Tours"`. The echo never escaped anything, and the only token (`{{home}}`) is a URL, so neither of those is the cause. JSON-LD is read literally, so the entity is simply wrong data.

### The fix: output only, in the parent

New **`roci_schema_json_for_output()`** in `inc/schema/schema-tokens.php` (**v1.0.0 → v1.1.0**). It runs after the existing expand and validate steps:

1. `json_decode()` the expanded string, keeping objects as objects so an empty `{}` stays `{}`;
2. `html_entity_decode( …, ENT_QUOTES | ENT_HTML5, 'UTF-8' )` on **every string value**;
3. re-encode with `wp_json_encode()` (pretty-printed, slashes and Unicode unescaped);
4. rewrite every `</` to `<\/`, so a decoded `</script>` can never close the tag (`<\/` is a valid JSON escape);
5. `json_decode()` the final string as a last check.

Any failure returns `''`. `header.php` (**v2.0.0 → v2.1.0**) then skips the block with the same `<!-- schema-json invalid, skipped -->` comment an invalid paste gets.

### Two things that are decisions, not defaults

- ⚠ **Entities are decoded per value, not across the raw text.** Decoding the whole string would turn an `&quot;` inside a JSON string into a bare `"` and break a paste that is valid today. Decoding each value and letting the encoder re-escape avoids that.
- **Nothing an editor sees changes.** The stored field is untouched, and so are the validity rules. The SEO Health panel still mirrors expand + validate; the new step has no client-side mirror because it never changes whether a paste is valid.

The re-encode normalises the block's formatting. Keys, order and values are otherwise identical.

### Checked and unchanged

- **Site-level LocalBusiness block:** already clean. Its values are saved with `sanitize_text_field()` / `sanitize_textarea_field()`, which don't encode `&` and do strip tags, and it's emitted with `wp_json_encode()`.
### FAQPage JSON-LD: the same decode

`jw_faq_schema()` in `inc/helpers.php` (**v1.7.0 → v1.7.1**) had the same problem. `faq_answer` is also a Meta Box `textarea`, so an `&` in an answer was published as `&amp;`.

- Each question and answer string is now `html_entity_decode()`d **before** it's placed in the array, so `wp_json_encode()` escapes whatever the decode produces. The structure and output path are unchanged.
- The encoded output also gets `</` → `<\/`, because a decoded answer could now contain a literal `</script>` and `JSON_UNESCAPED_SLASHES` would otherwise leave it as-is.
- A failed encode now emits nothing, rather than an empty script tag.

### The posts page resolves its own ID

`header.php` and the `pre_get_document_title` filter (`functions.php` **v1.13.0 → v1.14.0**) both used `get_the_ID()`. On the posts page that's the **first post in the loop**, so the archive published that post's `<title>`, title, canonical, robots, OG and schema as its own. Both now resolve the ID as follows:

| Route | ID used |
|---|---|
| Posts page (`is_home() && ! is_front_page()`, `page_for_posts` set) | `get_option( 'page_for_posts' )` |
| Singular, including a static front page | `get_queried_object_id()` |
| Everything else (term / date / author archives, search, 404, a posts-on-front homepage) | `get_the_ID()`, **unchanged** |

- The unchanged branch matters: on those routes the queried object can be a term, and a term ID must never reach a post-meta lookup.
- The `get_the_title()` and `get_permalink()` fallbacks in `header.php` now take the resolved ID. On every route except the posts page they resolve to the same post as before (passing `false` falls back to the global exactly as no argument did).
- **Singular pages and a static front page are unaffected:** the queried object and the global post are the same post there.
- ⚠ The branch logic is written out in both files, with a note in each to keep them in step. A shared helper would remove the duplicate, but it would be a new function name, which needs sign-off.
- **Paginated posts pages:** `/blog-archive/page/2/` and later pages now canonicalise to the posts page itself, not to an unrelated post. The page stays noindexed by the child's own noindex filter.

---

## [6.27.0] — 2026-09-23

**NETWORK-WIDE:** the loader logo is now sized and eager, backed by a new helper, **`jw_logo_dimensions()`**.

### The problem

The site logo on the network's sites is an **SVG**, and WordPress stores width/height metadata for raster images only. The `.roci-loader__logo` `<img>` therefore rendered with no `width`/`height`, which caused three problems:
- Lighthouse flagged it as an unsized image.
- It popped in after the spinner had painted and pushed the spinner down.
- LiteSpeed lazy-loaded it (`data-src`), even though it's the only image visible until the loader is dismissed.

### The helper

`inc/helpers.php` (**v1.6.0 → v1.7.0**) adds **`jw_logo_dimensions( $attachment_id )`**, the eighth `jw_` helper. It returns `[ width, height ]` as ints:

1. `wp_get_attachment_metadata()` `width`/`height`, when both are present (raster logos);
2. for a `.svg`: the root `<svg>` element's `width` and `height` attributes, when both are plain numbers (unitless or `px`);
3. otherwise that element's `viewBox`, using its 3rd and 4th values.

- Values are rounded to ints.
- **Any failure returns `[]`** (no attachment, unreadable file, `.svgz`, no usable attribute), so callers print no `width`/`height` rather than a wrong one.
- Only the first 8 KB of an SVG is read, since the root tag is at the top.
- Results are cached per request in a static.
- The `width` and `height` regexes require a leading space, so `stroke-width` and the like can't match.

### The loader

`template-parts/loader.php` (**v1.1.0 → v1.2.0**): the logo `<img>` now carries `width`/`height` from the helper, plus `data-no-lazy="1" loading="eager" decoding="async"`. It deliberately has **no `fetchpriority`**, because the page's hero image keeps that slot.

- **Why this reserves the box:** `.roci-loader__logo` sets `max-width: 18rem; height: auto` but no CSS `width`. The `width` attribute therefore becomes the used width (still capped by `max-width`), and the height follows the ratio before the file has loaded. The spinner no longer moves.
- **Rendered size is unchanged**, with one edge case: an SVG with **no** `width`/`height` attributes whose `viewBox` is narrower than 18rem now renders at the `viewBox` width instead of the browser's 300px default capped to 18rem.
- The new attributes follow the `alt` value on the same line, which ends in a literal quote, so no closing-tag newline is swallowed. No `//` comment contains a literal closing tag.
- **Sites without `add_theme_support( 'roci-loader' )`** never render this partial and are unaffected.

---

## [6.26.0] — 2026-09-23

**NETWORK-WIDE: responsive images.** Mobile stops downloading full-size heroes.

`inc/helpers.php` (**v1.5.1 → v1.6.0**). No signature change and no call-site change, but **every image `jw_picture()` or `jw_hero_picture()` renders, on every child, changes output on deploy.**

### The change

- **`<img>`** gains `srcset` and `sizes`, built from the sizes WordPress generated: `wp_get_attachment_image_srcset( $id, $size )` and, for lazy images, `wp_get_attachment_image_sizes( $id, $size )`.
- **`sizes` is `100vw` for eager images** (heroes span the viewport) and **WordPress's default for lazy ones**.
- **WebP `<source>`** gains the matching candidates, **kept only where the `.webp` sibling exists**. It uses the same extension-swap and `file_exists()` test `jw_get_webp_url()` applies to the single URL. If no candidates survive, the `<source>` keeps today's single WebP URL.
- **Unchanged:** `src`, `width`, `height`, `alt`, `class`, `loading`, `fetchpriority` and `data-no-lazy`. A browser that ignores `srcset` behaves exactly as before. When WordPress has nothing to offer (a single size, an SVG), no `srcset` / `sizes` attribute is emitted at all.

`jw_hero_picture()` applies the same rules per crop:
- the mobile `<img>` takes the **mobile** attachment's candidates;
- the desktop `<source media="(min-width: 768px)">` takes the **desktop** attachment's WebP candidates.

### Three things that are decisions, not defaults

- ⚠ **The WebP list is built only when the requested size's `.webp` exists.** That is the same condition that renders the `<source>` at all, so the list always contains that size. It can never offer the browser only small candidates, which would render blurry on desktop. The hero's desktop `<source>` follows the same rule against the full-size desktop `.webp`, and otherwise keeps today's single URL.
- ⚠ **`sizes` is repeated on the `<source>`.** A `<source>` with width descriptors and no `sizes` of its own defaults to `100vw`. Without it, lazy images would choose from the WebP list as if they were full-width and undo the saving. A single-URL fallback carries no descriptor and takes no `sizes`.
- **The upload-path mapping is scheme-agnostic.** `srcset` URLs can be forced to `https` while the upload `baseurl` is not, and a mismatch would silently drop every WebP candidate.

⚠ **The v6.25.0 trap was avoided deliberately.** Every new attribute is echoed on a line that ends in a literal character, or on a line that already ended in a closing tag. No `//` comment contains a literal closing tag. The hero `<source>` puts `type="image/webp"` on the `srcset` line for exactly this reason, and says so in place.

### Worth knowing

- **Lazy cards still size against the requested image.** WordPress's default `sizes` for `'large'` is `(max-width: 1024px) 100vw, 1024px`. A card rendered around 350px wide on desktop will therefore still pick a ~1024px candidate there. Per-call `sizes` would need a new parameter; this release keeps the signatures unchanged.
- **Hero mobile crops that are JPEG with WebP siblings** now get a right-sized JPEG from the `<img>` `srcset` rather than the full-size WebP they got as `src` before. That is usually far smaller, but it is no longer WebP. Mobile crops uploaded as WebP (the documented convention) are unaffected.

---

## [6.25.1] — 2026-09-23

**Fix undefined `$priority` in `jw_picture()` (6.25.0 regression).** Hotfix, network-wide.

`inc/helpers.php` (**v1.5.0 → v1.5.1**). Comment-only change: no code line was touched.

### Symptom

Production logged `Warning: Undefined variable $priority` in `jw_picture()`, and eager heroes rendered with no `fetchpriority` / `data-no-lazy`.

### Root cause

The explanatory `//` comment above the `$priority` assignment contained a **literal PHP closing tag written as prose** (describing the `$dims` line). ⚠ **A single-line `//` comment ends at a closing tag as well as at a newline.** PHP left code mode partway through the comment. Everything up to the next opening tag (the rest of the comment, the `$priority` assignment and `ob_start()`) was then printed as raw text on **every** `jw_picture()` call, lazy images included. So:

- `$priority` was never assigned, hence the warning, and the attributes never rendered;
- with no `ob_start()`, the markup was echoed directly, and `return ob_get_clean()` ran against no buffer of its own;
- stray comment and code text leaked into the page before every image.

**The file parsed cleanly.** `php -l` cannot catch this; it fails only at runtime. `jw_hero_picture()` was never affected, because its comment carried no closing tag.

### The fix

The comment now says "closing tag" in words, and carries a standing warning never to write a literal one inside a `//` comment in that function. `$priority` is assigned from each function's own resolved `$loading`, before `ob_start()`, in both `jw_picture()` and `jw_hero_picture()`. It is referenced only in its own function scope.

With this in place, 6.25.0's intent holds: **lazy output is byte-identical to v6.24.0**, and eager images gain `fetchpriority="high" data-no-lazy="1"`.

⚠ **Every site on 6.25.0 should take this immediately.**

---

## [6.25.0] — 2026-09-23

**Network-wide:** eager images now carry `fetchpriority="high"` and `data-no-lazy="1"`.

### The change

`inc/helpers.php` (**v1.4.0 → v1.5.0**). In both `jw_picture()` and `jw_hero_picture()`, when the resolved `$loading` is `'eager'`, the `<img>` gains two attributes:

```php
$priority = ( 'eager' === $loading ) ? ' fetchpriority="high" data-no-lazy="1"' : '';
// …
<?php echo $dims . $priority; ?>
```

**No signature change and no call-site change.** Every child that already passes `'eager'` for its hero picks this up on deploy.

### Lazy output is byte-identical

For `'lazy'`, `$priority` is `''`, so the `$dims` echo emits exactly what it did before. The attribute string is a literal with no dynamic input, so it needs no escaping, the same way `$dims` and `$class` are prebuilt and echoed.

⚠ **It rides on the `$dims` echo deliberately, not after `loading="…"`.** The `$dims` line already ends in `?>`, and PHP swallows the newline after a closing tag either way, so appending `''` there cannot move a byte. The obvious placement, `loading="…"<?php echo $priority; ?>`, puts a new `?>` where a literal `"` used to end the line. PHP then eats that newline and the `>` jumps up onto the `loading` line, a rendered diff on every lazy image in the network. That placement was written first and caught in review. The same trap is documented under v6.24.0 for the hreflang `foreach`. The docblock in `jw_picture()` says so in place.

### Why the helpers, not a filter

Both helpers build their `<img>` by hand. Core's automatic `fetchpriority` (`wp_get_loading_optimization_attributes`, applied through `wp_get_attachment_image()` and content filtering) never sees them. Plugin lazy-loaders such as LiteSpeed can also still rewrite an eager hero to a `data-src` placeholder. `fetchpriority="high"` moves the LCP image to the front of the fetch queue, and `data-no-lazy` is the opt-out marker lazy-load plugins honour. Only the helpers can emit both, because only the helpers write the tag.

### Two things worth knowing

- ⚠ **`'eager'` now means "the LCP image", not merely "not lazy".** Several `fetchpriority="high"` images on one page compete with each other and cancel the benefit. Pass `'eager'` for the single above-the-fold image per page. The `jw_picture()` docblock says so in place.
- **`jw_hero_picture()` defaults to `'eager'`**, so a call that omits `$loading` also gets both attributes. That is intended: the function exists for heroes.

**Parent-side only.** The parent itself makes no eager call. `[roci_image]` and the two-up shortcode use the `'lazy'` default and are unchanged.

---

## [6.24.0] — 2026-09-19

The first multilingual seam in the parent: a new **`roci-i18n`** opt-in flag and a new **`roci_hreflang_alternates`** filter, both in `header.php` (**v1.14.0 → v2.0.0**).

*Backfilled 2026-09-23 from commit `decf5e1`. The release shipped without a `CHANGELOG.md` entry. This entry records only what that commit's message and diff state.*

### The bug

The hreflang block was a self-referential stub: two `<link rel="alternate">` tags, the current locale and `x-default`, **both pointing at the same `$roci_canonical`**. That is correct on a single-language site. It goes wrong the moment a multilingual plugin is installed: Polylang emits its own alternate set through `wp_head()`, and this block contradicts it by claiming `x-default` for every translated URL.

### The change

The scalar `$roci_hreflang` is gone. It is replaced by `$roci_hreflang_default`, an array of two `{ hreflang, href }` rows carrying the same values in the same order, emitted through one `foreach`:

```php
if ( current_theme_supports( 'roci-i18n' ) ) {
    $roci_hreflang_alternates = apply_filters( 'roci_hreflang_alternates', $roci_hreflang_default );
} else {
    $roci_hreflang_alternates = $roci_hreflang_default;
}
```

An opted-in child hooks `roci_hreflang_alternates` and returns the real per-language rows. It should guard on the plugin actually being loaded (e.g. `function_exists( 'pll_the_languages' )`), so a misconfigured opt-in with the plugin absent falls back to the self-referential stub rather than emitting nothing. **Returning an empty array defers hreflang wholly to the plugin.**

### Two things worth knowing

- ⚠ **The gate is the flag, never plugin-presence.** Installing a multilingual plugin for an unrelated reason must never alter a non-opted child's `<head>`. A child that does not call `add_theme_support( 'roci-i18n' )` never reaches the filter and renders **byte-identical output to v6.23.0**.
- ⚠ **The `foreach` / `endforeach` control tags sit at column 0 and must stay there.** Indented, they emit their own leading whitespace as inline HTML. PHP's closing tag eats the following newline, not the next line's indentation, so indenting would double-indent both `<link>` tags and leave trailing spaces on the blank line: a rendered diff on every non-opted site.

This mirrors `roci_schema_data`: a child gets its own hreflang without overriding `header.php` and silently dropping the whole `<head>` with it (CLAUDE.md §5b).

**Parent-side only.** There is no `functions.php` change, no child is touched, and there is no `/languages` directory yet. `load_theme_textdomain()` still points at a path that does not exist, and no child calls `load_child_theme_textdomain()`, so nothing is translated yet. This opens the seam; it does not fill it.

---

## [6.23.0] — 2026-09-13

The XML sitemap's post-type allowlist is now **filterable** instead of hardcoded.

### The bug

`inc/sitemap.php` has always narrowed `wp_sitemaps_post_types` to a hardcoded `array( 'post', 'page' )`, `unset()`ing every other key. That is network-wide code with a per-client symptom: on one child, its three public custom post types were stripped from `/wp-sitemap.xml` despite all three being `public => true` and `show_in_rest => true`. The site's money pages were absent from the sitemap submitted to Google Search Console.

⚠ **The child could not fix this on its own.** The filter is registered as an **anonymous closure**, so there is no callable reference to `remove_filter()` and no way to re-add a post type after the fact — the only reachable fix was parent-side.

### The change

`inc/sitemap.php` (**v1.1.0**):

```php
$allowed = apply_filters( 'roci_sitemap_post_types', array( 'post', 'page' ) );
```

Everything else in the filter is unchanged. **The default stays `array( 'post', 'page' )`, so no site that does not hook the new filter changes behaviour.**

A child declares its own:

```php
add_filter( 'roci_sitemap_post_types', function( $types ) {
    return array_merge( $types, array( 'charter', 'tour' ) );
} );
```

### Two things worth knowing

- **This filter can only narrow, never widen.** Core builds the provider list from `get_post_types( array( 'public' => true ) )` before our filter runs, so a post type that is not public cannot be added back by naming it here — it is a silent no-op, not an error.
- **Nothing here is statically cached**, which is the one deliberate difference from the `roci_get_seo_post_types()` / `roci_get_schema_post_types()` / `roci_get_faq_post_types()` family this otherwise mirrors. Those cache in a `static $types` and fire once per request, so a late `add_filter()` on them is a silent no-op. This filter fires on each sitemap request, so the register-early rule does **not** apply.

⚠ **Do not hardcode a client's CPTs into the default array.** It ships to every site on the network; that is the bug this release fixes, not a pattern to repeat. The docblock says so in place.

**Parent-side only.** That child's three CPTs ship in its own `functions.php` and must deploy **after** this — the child hooks a filter the parent has to expose first.

---

## [6.22.0] — 2026-09-11

A **parent-level positioning backstop** for child mega-menu panels, defeating a third-party rule that collapses them.

### The collision

Popup Maker's `style.min.css` ships a blanket `[role=region]{position:relative}`. A child mega panel's own `.mega-menu{position:absolute}` has **identical specificity — both `(0,1,0)`** — so the two **tie**, and the plugin wins on **source order** because its sheet loads after both theme sheets.

The panel computes to `position:relative` and drops out of its anchored position. Dramatic with the admin bar present, barely visible without it — which is why this read as an admin-bar bug across two recon passes before the real cause surfaced.

⚠ **Discover-style dropdowns carry `role="list"` and were never affected.** That asymmetry was the tell: the two panels are positioned by byte-identical CSS off the same offset parent, so the discriminator was never the positioning — it was the `role` attribute.

### The rule

`Build/scss/layout/_navigation.scss` (**v1.0.0**):

```scss
#site-header .mega-menu[role="region"] {
  position: absolute;
}
```

Specificity **`(1,2,0)`** against Popup Maker's `(0,1,0)`. It wins on **weight, not order** — the only thing that works against a later-loading sheet. **No `!important`.**

`#site-header` is the parent's own id (`header.php:475`), so the scoping adds no coupling the parent did not already own. `.mega-menu` is a child-defined class the parent references but does not style — the same engine/skin split `searchform.php` already carries.

⚠ **Scoped to `.mega-menu` deliberately.** A blanket `#site-header [role="region"]` would force absolute positioning onto any future child region inside the header. Narrow is correct.

### ⚠ Contract change: one of the seven empty slots is no longer empty

`layout/_navigation.scss` was one of the **seven 0-byte child-override slots** described in §8 — *"structural reminders of where a child is expected to supply its own layer, not dead code."* **Six remain.** Anyone auditing that list should know this one has graduated.

**What did not change: the parent still ships zero nav design.** No layout, no colour, no typography, no component. Every visual decision about a navigation is still the child's. What lives here is one defensive declaration re-asserting a child's *own* positioning against a plugin rule that defeats it. If this file ever grows a rule deciding how a nav *looks*, that is the line being crossed.

### Children should still fix their markup

`role="group"` removes the collision at source — `[role=region]` cannot match it — and is the better a11y choice for a hover-revealed panel, which should not be a landmark. See `CONVENTIONS.md`. **This rule protects the children that have not made that change yet**, including any new site built before its nav markup is corrected.

---

## [6.21.0] — 2026-09-11

The Fauxlders **upload picker** ("Upload to fauxlder") now renders parent/child hierarchy.

### ⚠ A deliberate reversal, not a drift

`roci_get_upload_picker_folders()` was **flat by design**, and its previous docblock said so. Hierarchy is reintroduced per owner decision (**bug #16**): parent folders **are** valid assignment targets, so the picker has to show which folder sits under which. This reverses the flattening half of archive **#R4/#5** — do not "restore" the flat form later as a consistency fix.

### What changed — `inc/folders/upload.php` (**v2.10.0**)

The projection at the old `:110-113` copied `{ id, name }` and dropped `->parent`. It now:

1. Buckets terms by `$term->parent`
2. Sorts each sibling bucket A-Z on the **decoded** name via `roci_sort_folder_children_alphabetically()`
3. Walks depth-first, prefixing `str_repeat( "\u{2014} ", $depth )`

This is the recipe already proven twice on this site — `roci_render_folder_select_dropdown()` (`filters.php:56`) and `roci_get_folder_terms_for_js()` (`filters.php:392`). **The prefix expression is byte-identical to all three existing builders.** The one departure: those call `roci_format_folder_option_label()` and append a `" (N)"` count, which this picker has never shown and does not gain here.

### Nesting only — the A-Z sort is retained

That is precisely why this does **not** adopt `roci_get_folder_terms_with_depth()` (`filters.php:517`), which would otherwise look like the obvious consolidation. That helper carries `roci_get_folder_order_query_args()`, so it orders by the sidebar's hand-sorted **drag order** — adopting it would silently undo v5.8.0. It also keys on `term_id` where this array's consumer reads `f.id`. Consolidating the two is a separate decision.

### Four constraints, and how each is met

| Constraint | How |
|---|---|
| No `<optgroup>` | Its labels are not selectable; parents must stay selectable. Flat `<option>` list with an indent prefix is the only native form that keeps every row a valid target. |
| Literal U+2014, never `&mdash;` | The chain is `roci_folder_display_name()` decode → `escapeHtml()` in JS → `innerHTML`. An entity would survive PHP, then be escaped into visible literal text, **and** re-break archive #R1's `&`-decode. `str_repeat()` is applied **after** the decode for the same reason. |
| Parents at depth 0, no prefix | Free — `str_repeat( …, 0 )` returns `''`, no special-casing. |
| A-Z siblings preserved | The sort runs per bucket, not over the flat list. Sorting the flat list would scatter children away from their parents once the walk imposes depth-first order. |

### No JavaScript change

`dist/js/folders/upload-picker.js` is **untouched**. The prefix arrives inside the `name` it already renders, `escapeHtml()` leaves a non-ASCII em-dash alone, and `create.php:322`'s post-create AJAX refresh picks up the new shape automatically because it calls the same function. `"— No fauxlder —"` is still first.

### Known, and shared with both reference dropdowns

A term whose `parent` names a **missing** term is unreachable by the walk and will not render. Both reference builders have the identical exposure, so this matches them rather than diverging; WordPress reparents children on term delete, so it should not arise in practice.

---

## [6.20.0] — 2026-09-11

`searchform.php` is **promoted from a child to the parent** (child v1.0.0 → parent **v1.1.0**), and the child copy is deleted in the same cutover.

### Why it belongs here

WordPress resolves `get_search_form()` through the template hierarchy, so one file in the parent serves every child *and* the parent itself. That last part is the real gap this closes: **the parent's own `search.php:30` was falling through to core's default markup**, which carries none of the theme's classes. Both of that child's call sites (`404.php:39`, `search.php:78`) resolve to the parent's copy now with no child-side change — nothing references the file by path, only through `get_search_form()`.

### ⚠ The markup moved; the styling did not

`.form__input`, `.btn`, `.btn--secondary` are named for kits **children** build. The parent ships no form styling and no button component by design (§8), and a grep confirms `.form__*` exists only in that child's own Build — nowhere in the parent.

So on a child with neither kit this renders as **semantically correct but unstyled** markup. That is still an improvement on core's form, which is unstyled *and* unclassed — but do not read those class names as a promise the parent keeps.

`.screen-reader-text` is the exception: it **is** the parent's (`base/_utilities.scss`, v6.16.0), so the label hides correctly everywhere with no child CSS at all.

### Three things changed on promotion, all forced by parent rules

| Change | Rule |
|---|---|
| Text domain: the child's → `rocinante` | The file is parent-owned now. |
| The child-prefixed search-id variable → `$roci_search_id` | §4 — theme-local template variables take `$roci_`. |
| Placeholder "Search boats, tours, species…" → "Search this site…" | §12.4 — **zero content-specific identifiers in the parent**, no business verticals, with a pre-commit grep that expects no matches. "boats, tours, species" is exactly what that grep exists to catch. |

### New filter: `roci_search_placeholder`

The placeholder change would otherwise be a silent regression on a live site, so the template dispatches a filter rather than hardcoding:

```php
add_filter( 'roci_search_placeholder', function () {
    return __( 'Search the site…', 'child-textdomain' );
} );
```

⚠ **That child loses its tailored placeholder until it registers that filter.** The one-line `add_filter` is **not** shipped in this release — it is a child-side change, and it currently renders the generic default.

---

## [6.19.0] — 2026-09-11

New helper: **`jw_wysiwyg_body( $html )`** in `inc/helpers.php` (**v1.4.0**) — the seventh `jw_` helper.

### What it does

Prepares a stored wysiwyg field for output, in two steps:

1. `do_shortcode()`
2. `target="_blank" rel="noopener noreferrer"` on **external** anchors inside the markup

### It is the companion to `jw_link_atts()`, for the case that helper cannot reach

`jw_link_atts()` takes **one URL the theme owns** and returns attributes for **one anchor the theme is writing**. This takes a blob of **author-written HTML** and fixes the anchors *inside* it — which is the only way to reach a link an editor pasted into a wysiwyg field.

Same external test (`wp_parse_url` host vs `home_url()`), same output attributes. That symmetry is the point: **a hand-written link and a pasted one now behave identically.** Before, a venue's H3 link opened in a new tab while a link in its body copy opened in the same one.

### ⚠ Not a global filter, and it must not become one

No `the_content` hook. No `wp_targeted_link_rel` hook. It is called explicitly at the output site, like every other `jw_` helper. Hooking either would change **every link on every site the parent touches** — a blast radius wildly out of proportion to the field this was written for.

Core's `wp_targeted_link_rel()` is not usable here: it only adds `rel` to anchors that **already carry a target**, which is the opposite problem. The links this fixes have neither attribute.

### What passes through untouched

| Case | Why |
|---|---|
| Anchor already declares a `target` | The author made a choice; don't second-guess it, and don't double-apply. |
| Non-`http(s)` href — relative, fragment, `mailto:`, `tel:` | Same reasoning `jw_link_atts()` documents: these open a client, not a navigable page. |
| Same-host `http(s)` link | Internal navigation stays in-tab. |

### Two details that are decisions, not defaults

**An existing `rel` is MERGED, not replaced.** `rel="nofollow"` becomes `rel="nofollow noopener noreferrer"`. Emitting a second `rel` attribute instead would leave a duplicate that the browser resolves by taking the first — silently dropping whichever one mattered.

**No `wpautop()`.** The field is a wysiwyg, so TinyMCE already stores `<p>` tags and `wpautop()` would find paragraphs in place and change nothing. ⚠ This is **not** a general rule about body copy: a **textarea** field is the opposite case, and the `wpautop( esc_html() )` pairing in one child's textarea templates is load-bearing in both halves. Do not carry this omission across to one of those.

Regex over opening `<a>` tags rather than `DOMDocument` — it rewrites tags without reading structure, `DOMDocument` would need fragment-mangling guards, and it is the approach core itself takes in `wp_targeted_link_rel()`.

### Scope

**Parent-side only, and nothing in the parent calls it yet.** No existing output changes. One child's four templates are the first consumers, shipping separately in the child.

---

## [6.18.1] — 2026-09-11

Extends the v6.18.0 entity-decode guard to **`roci_og_description`**, the identical sibling textarea.

### Same defect, same file

`roci_og_description` was declared alongside `roci_meta_description` in v6.13.0 as the same field type with the same shape, so it inherited the same MB Pro encoding defect — and the same consequence: four characters per ampersand per save, compounding, against the field's own character budget. v6.18.0 fixed only the field named in the report; this closes the pair.

`metabox-seo-fields.php` (**v1.5.1**) registers the same three hooks against the new field id:

| Hook | Covers |
|---|---|
| `rwmb_roci_og_description_field_meta` | Admin form; heals existing DB rows on read |
| `rwmb_roci_og_description_get_value` | Data layer, single accepted arg |
| `rwmb_roci_og_description_value` | Save path — decode **then** `sanitize_text_field()`, with the `is_string()` config-array guard |

### `roci_seo_decode_entities()` is unchanged

The helper was written field-agnostic and stays that way — **no change to its logic and no change to the ten-pass cap.** This release adds registrations, not behaviour.

The two trios are written out separately rather than looped over a list of field ids. That is deliberate: it matches how the slug guards in this file read, and it keeps a grep for a field name landing on that field's guard. A third textarea added to this meta box later wants the same three lines.

### No output change

`header.php:147` already escaped `og:description` with `esc_attr()`, and `twitter:description` inherits the resolved OG value — so, exactly as with v6.18.0, **nothing rendered was ever wrong.** This is a storage fix; the character-budget pressure it relieves was the only visible symptom.

### Scope, now closed

Both description textareas on the SEO Settings meta box are covered. `roci_meta_title` and `roci_og_title` are `text` fields, not textareas, and do not carry this defect.

---

## [6.18.0] — 2026-09-11

The SEO meta description now **stores raw and escapes on output**, which is the pattern it should always have followed.

### The defect

Every save added four characters per ampersand, and the growth compounded:

```
typed:      Rods & Reels          (12 chars)
1st save:   Rods &amp; Reels      (16)
2nd save:   Rods &amp;amp; Reels  (20)
```

A description written near the **160-character cap therefore crept over it**, and the field stopped accepting a re-save. That was the whole of the damage — and it is a storage defect, not a rendering one.

### There was never a front-end symptom, and the output path is untouched

`header.php:136` escapes with `esc_attr()` and the browser decodes the entity back, so the rendered `<meta name="description">` read correctly the entire time the stored value was drifting. **The escape-on-output half of the pattern was never broken**, so nothing in `header.php` changed. Anyone looking for the bug in view-source would not have found it.

### The encoding was never ours

Worth stating plainly, because the obvious first suspect is our own save handler:

- **Zero** hits for `esc_html()`, `htmlentities()` or `htmlspecialchars()` across every `.php` in the parent and both children.
- The field carries **no `sanitize_callback`**.
- **No `rwmb_*_value` filter** touched it before this release.

The encoding happens inside **MB Pro's own textarea pipeline**. That is third-party source we do not patch (CLAUDE.md §14.3), so the fix compensates on our side of the boundary — the same shape as §13.1's slug guard, which lives in the same file.

### The fix — `metabox-seo-fields.php` (**v1.5.0**)

New `roci_seo_decode_entities()` decodes to a **fixed point**, not once. ⚠ **One pass is not enough:** `html_entity_decode()` turns `&amp;amp;` into `&amp;`, *not* into `&`. Rows in the wild carry one layer of encoding per save, so only a loop collapses them. The ten-pass cap is a runaway guard; the loop exits on the first unchanged pass in every real case.

It is wired at three moments, because no one of them covers the others:

| Hook | What it fixes |
|---|---|
| `rwmb_roci_meta_description_field_meta` | The admin form. **This is the one that unblocks the reported symptom** — the textarea shows a raw `&`, the health panel's 160-char counter counts what was actually typed, and the next save writes the collapsed value back. It also **heals rows already in the database on read**, with no migration required. |
| `rwmb_roci_meta_description_get_value` | The data layer, so `roci_get_field()` hands `header.php` (and any future consumer) the raw string. |
| `rwmb_roci_meta_description_value` | The save path, so the raw `&` reaches `wp_postmeta`. |

**Decode first, sanitize second.** `sanitize_text_field()` leaves a bare `&` alone — that is precisely what the fix depends on. Reversing the order would sanitize an already-encoded string and store the encoding.

The `is_string()` guard on the save filter mirrors the slug field's: on REST/Gutenberg saves with no input, MB Pro passes the `$field` config array as the value.

### Scope

`roci_og_description` is the **identical sibling textarea** and carries the same defect. It is deliberately **not** included here pending a scope call.

---

## [6.17.0] — 2026-09-04

A loading overlay, **opt-in and inert by default**. The parent owns the markup and the appearance; the child owns dismissal.

### `wp_body_open()` was missing, and now exists

`header.php` (**v1.14.0**) went straight from `<body>` to `<header>`. **The standard core hook was absent entirely** — a defect independent of this feature, since plugins and children expect `wp_body_open` as the first thing inside the body. It is now called immediately after `<body>`.

### The gate

```php
add_theme_support( 'roci-loader' );
```

Declared by a child in its own `after_setup_theme` callback. `el_rocinante_render_loader()` (`functions.php` **v1.13.0**) checks `current_theme_supports()` and returns early otherwise, so **a site that does not opt in carries no trace of the feature** — no markup, nothing. This mirrors the `roci-tour-layout` bundle gate, which is the precedent for feature opt-in in this theme.

It attaches at **priority 5, not the default 10**, so `#loader` is the first element in the body. The `#site-header` is `position: fixed`; anything rendering ahead of the overlay would paint over it.

### The partial, rewritten

`template-parts/loader.php` (**v1.1.0**):

- **The logo source was broken and is fixed.** It read `get_theme_mod( 'loader_logo' )` — a theme mod **no control anywhere registers**, so the value was always empty and the partial rendered `<img src="">`. It now resolves the Site Identity `custom_logo` (with the `wp_get_attachment_url()` fallback for SVG, same two-step as the schema logo), and **omits the `<img>` entirely when no logo is set** rather than emitting a broken one.
- A CSS-animated spinner replaces the hardcoded "LOADING..." text.
- `alt` is escaped properly, and a `screen-reader-text` label carries the announcement — which works because v6.16.0 defined that class.
- `role="status"` / `aria-live="polite"`.

### Why the CSS is in the parent

`components/_loader.scss` (**v1.0.0**) fills one of the seven 0-byte override slots. **This had to be parent-side.** The overlay is real markup at the very top of `<body>`; styled from a child sheet that loads later, the first frames would show the loading text as ordinary flow content above the header — a flash of unstyled content where none existed before. The parent's `dist/css/style.css` is enqueued first by every child, so styling it here is what makes the overlay safe.

The palette is neutral and tokenised (`--color-surface`, `--color-action`, `--color-border`, `--z-tooltip`), every `var()` carrying a literal fallback, so the parent stays undesigned and a child's fills flow through.

⚠ **`#loader[hidden] { display: none }` is load-bearing.** The dismissal sets `el.hidden = true`, but `[hidden]`'s default `display: none` **loses** to the rule's `display: flex` — same specificity, later wins. Without it the overlay would sit invisible at `opacity: 0` and swallow every click on the page.

### ⚠ The parent ships no dismissal, and that is a real contract

The parent has **zero front-end JavaScript by design** (§8), and this feature does not break that rule. So **a child that opts in without shipping dismissal JS gets an overlay that never goes away.** That is stated in `functions.php` at the gate and in the partial's docblock. The first child to opt in keeps its dismissal in its own script.

### Also in this release

`functions.php` gains a sixth `el_rocinante_`-prefixed callback, `el_rocinante_render_loader()`. CLAUDE.md §4 currently states there are "exactly five"; that count is now stale and wants updating.

---

## [6.16.0] — 2026-09-04

`.screen-reader-text` is now defined in the parent, so every child inherits it at runtime.

### This fixes a live defect, not a hypothetical one

**Nothing in the parent or in any child defined this class** — verified by grep across the parent's SCSS and confirmed against the compiled artifact, where the string was absent from all 2,911 bytes of `dist/css/style.css`.

Meanwhile **the parent itself emits it.** `archive.php:59` and `search.php:50` both call `the_posts_pagination()`, and WordPress core wraps that output in:

```html
<h2 class="screen-reader-text">Posts navigation</h2>
```

An undefined visually-hidden class does nothing, so **that heading has been rendering as a visible stray "Posts navigation" line on every paginated archive and search page, on every child.** Core emits the same class from search-form and comment-form markup too.

### Where it lives, and why it keeps its name

Appended to `base/_utilities.scss` (**v1.3.0**) under its own `ACCESSIBILITY` banner, after the fourteen `u-` classes. It is counted separately from them and **carries no `u-` prefix on purpose**: `screen-reader-text` is a **contract name** WordPress core writes into markup, so it must match core rather than our prefix scheme. The file header now says so.

The propagation path is the one `_utilities.scss` already documents for its own classes — `main.scss` → the parent's `dist/css/style.css` → enqueued by every child as `el-rocinante-style` and named as a dependency of the child's own sheet. **Nothing is copied into a child.**

### The rule, and two deliberate departures from core

Canonical WP recipe: `position: absolute`, 1px box, `overflow: hidden`, **both** `clip` (legacy) and `clip-path` (modern), `word-wrap: normal !important`. Plus the `:focus` reveal, for a hidden element that can take focus — a skip link being the canonical case, and a skip link that stays invisible when focused is the classic accessibility failure that half prevents.

| Departure | Why |
|---|---|
| `:focus` uses `position: static`, not core's `absolute; top: 5px; left: 5px` | The site header is `position: fixed`. An absolute reveal pinned to the viewport top would land **underneath the nav** — reintroducing precisely the hidden-behind-the-header failure this class exists to avoid. |
| No `background-color`, `color` or `font-size` | Core hardcodes `#eee` / `#444` / `1em`. The parent is deliberately undesigned and its palette slots are placeholders, so baking greys in would be a brand decision the parent has no business making. The revealed element inherits the child's palette and type. |

⚠ **Never substitute `display: none` or `visibility: hidden`.** Both remove the text from the accessibility tree as well as from view, which defeats the entire purpose. The in-file comment says so at the declaration.

**The `:focus` half has no consumer today** — neither the parent nor either child ships a skip link. It is included because it is half of the canonical rule, and because whoever eventually adds a skip link will assume the class already works rather than think to add it.

### Follow-up, deliberately not in this release — ✅ since completed

One child carried a local copy of this rule, added during its 404/search build before the parent had one. It was redundant once this shipped. **Removing it was a separate child-side change**, sequenced after this deployed — parent first, so the class was never undefined mid-cutover. Until then the two definitions coexisted harmlessly: they were equivalent, and the child's sheet loads after the parent's.

⚠ **That removal has since happened, and this entry is kept only as the record of why it was deferred.** Verified 2026-09-11: a recursive grep of that child's Build SCSS returns exactly one `screen-reader-text` hit — in one section partial, a Gravity Forms combinator (`.ginput_container_date .screen-reader-text + label`), not a declaration — and its compiled `dist/css/style.css` contains **zero** `.screen-reader-text{` rules. **`base/_utilities.scss` is now the only definition network-wide.**

---

## [6.15.0] — 2026-09-04

The per-page schema field gains a **`{{home}}` authoring token** and **two validation layers**. Both rest on the same order of operations, and getting it backwards is the one way to break this feature.

### The new file — one source, two consumers

`inc/schema/schema-tokens.php` (**v1.0.0**), required from `functions.php` under the existing `// BUSINESS SCHEMA SYSTEM` banner alongside `business-types.php` and `social-platforms.php`.

| Function | Does |
|---|---|
| `roci_expand_schema_tokens( $json )` | `{{home}}` → `untrailingslashit( home_url() )` |
| `roci_schema_json_is_valid( $json )` | Expands **first**, then `json_decode` + `json_last_error()` |

Per the one-source-multi-consumer rule, `header.php` and the SEO Health panel both read these rather than keeping private copies. The panel's copy is client-side by necessity and carries an in-place comment saying so.

### Why a token

`roci_schema_json` is author-pasted free text echoed raw, with **no URL rewriting anywhere in the path**. A hardcoded domain therefore freezes into `wp_postmeta` and survives a launch. `{{home}}` resolves at render time instead, so one paste is correct on staging and on the live domain with no search-replace dependency. The trailing slash is stripped so `{{home}}/#organization` composes to `https://example.com/#organization` rather than doubling the slash.

### ⚠ Expand before you validate — everywhere

**`{{home}}` is not valid JSON on its own.** Validating the raw field would reject every correctly tokenized paste — punishing exactly the form the token exists to encourage. So the order is **read → expand → validate → emit**, in all three places that touch the value: the render path, the PHP validator, and the client-side check. `roci_schema_json_is_valid()` enforces it internally so a caller cannot get it wrong.

### Two layers, and why there is no third

**Primary — live, client-side, in the panel.** `metabox-seo-health.php` (**v1.2.0**) gains a `Schema JSON-LD valid` line: it expands the token, runs `JSON.parse`, and reports pass/fail with the parser's own message. It renders **inside the meta box**, so it behaves identically in Gutenberg and the classic editor, and it reports **as you type — before the save**, which is where an author can actually act on it.

**Backstop — render-time failsafe.** `header.php` (**v1.13.0**) emits the **expanded** JSON when valid, and `<!-- schema-json invalid, skipped -->` when not. Unvalidated JSON can no longer reach a live page.

**No save-time block, deliberately.** A field-isolated "reject this value, show an error, keep the paste" cycle is not cleanly available: WordPress's post-save path has no validation-error return channel the way the Settings API does, so refusing the value via `rwmb_{$field_id}_value` can only return `$old` — silently reverting the author's work. Keeping the paste visible would need a second holding meta key, and the error would be announced through `admin_notices`, **which Gutenberg suppresses** — returning the paste with no visible reason. A live check that fires before the save is strictly better UX than a block that cannot explain itself.

### BEHAVIOUR CHANGE

**A page whose stored schema is invalid JSON now emits nothing where it previously emitted broken markup.** Intended, and the reason the failsafe exists. Confirmed against live content before shipping: no page currently carries valid per-page schema, so this affects zero real pages.

### What did NOT change

`metabox-schema-fields.php` (**v1.3.0**) is a **description-only** edit documenting the token — no value filter, no `field_meta` filter, no notices, no holding key. The global `$roci_local_schema` block, `jw_faq_schema()` and the FAQ block are untouched. Per-page schema remains its own independent `<script>`: **no merge, no `@graph`.**

### Also in this release

`functions.php` → **v1.12.0** (one `require_once`).

---

## [6.14.0] — 2026-09-04

The site-level business JSON-LD now carries a **`logo`** property.

### Additive — `image` is untouched

`image` and `logo` emit **side by side** and assert different things:

| Key | Means | Source |
|---|---|---|
| `image` | The business photo | Business tab → Schema Image (`roci_business['schema_image']`) |
| `logo` | The brand mark | Site Identity → Site Icon (`get_option('site_icon')`) |

The existing `image` block is unchanged in both source and behaviour. Nothing was replaced.

### Why the Site Icon and not the Site Logo

**The obvious source is the wrong one here.** Theme Settings → Site Identity offers two media fields, and this reads the *second* of them:

- **`custom_logo`** (the "Site Logo" theme mod) holds an **SVG** on every site in this network — confirmed on staging. Two problems: a vector mark is the weaker choice for a `logo` a crawler has to rely on, and an SVG resolves unreliably through `wp_get_attachment_image_url()` because it carries no dimension metadata.
- **`site_icon`** (the "Site Icon (Favicon)") is a **PNG**, and across this network the favicon and the logo are always the same mark. It is the dependable copy of the asset we actually want.

So the source is `get_option( 'site_icon' )` — an attachment ID, resolved to an absolute URL with `wp_get_attachment_image_url( $id, 'full' )`.

⚠ **A third logo field exists and is not this one.** Theme Settings → Footer has `roci_setting( 'footer', 'logo_url' )`, which stores a URL rather than an ID. Different tab, different storage, unrelated.

### Guarded, per the file's existing idiom

No Site Icon set → the id is `0` → **the key is omitted entirely.** It is never emitted empty or half-resolved, matching how `image`, `priceRange`, `address` and `description` already behave in this block. A site with no favicon emits byte-identical JSON-LD to before.

Inserted **before** the `roci_schema_data` dispatch, so a child can still override the value or drop the key without forking `header.php`.

### One schema note, recorded rather than acted on

`logo` is an `Organization` property. `LocalBusiness`, `LodgingBusiness` and `Restaurant` all inherit from Organization; **`TouristAttraction` does not** — it descends from `Place` alone. The key therefore emits on a type that does not strictly declare it for the tourism vertical. This is **deliberate and matches existing precedent in the same block**: `priceRange` is likewise a LocalBusiness property emitted on every type, the node is already `@id → #organization`, and consumers read it without complaint. It is *not* gated the way `numberOfRooms` / `petsAllowed` are, because that gate is driven by each vertical's `fields` array — which also decides what the Business tab renders as an input, and `logo` is not a Business-tab field.

### Also in this release

`header.php` → **v1.12.0**. `inc/schema/business-types.php` is **not** touched — the type map is read, not changed.

---

## [6.13.0] — 2026-09-04

Optional **per-page OpenGraph overrides**. Two new fields let a page state a social-share title and description that differ from its search-result title and description, without introducing a second place to maintain the common case.

### The two fields

Both appended to the existing `roci_seo_fields` meta box in `inc/metabox/metabox-seo-fields.php`, after `roci_og_image_alt` so the OG cluster stays contiguous:

| id | type | label |
|---|---|---|
| `roci_og_title` | `text`, size 80 | OG Title |
| `roci_og_description` | `textarea`, rows 3 | OG Description |

**Both are blank by default and hide-when-blank** — a page with nothing set inherits the SEO title and description silently, which is the intended state for almost every page. Neither carries an `rwmb_*_value` filter; the two filters in that file are specific to `roci_slug`'s config-array corruption (§13.1) and are not a general convention.

### The resolution chains

`header.php` resolves both immediately after the meta-description block, then feeds all four social tags:

```
og:title            → roci_og_title       → roci_meta_title       → get_the_title()
og:description      → roci_og_description → roci_meta_description → roci_setting('seo','default_meta_description')
twitter:title       → the resolved og:title       (same value)
twitter:description → the resolved og:description (same value)
```

**There are no separate Twitter fields, deliberately.** Both Twitter tags already read the same variables as their OG counterparts, so pointing the OG pair at the new variables gives Twitter inheritance for free. A separate Twitter pair would be two more fields that are blank on every page and drift the day one is filled.

### No behaviour change where the fields are blank

Every existing page emits **byte-identical `<head>` output** — an empty field falls straight through to the value that was already being emitted.

**`$roci_title` and `$roci_description` are untouched**, and that is load-bearing rather than incidental: they are also consumed by the `pre_get_document_title` filter (`functions.php:118-123`), by `<meta name="description">`, and by the OG-image-alt fallback chain (`header.php:96-101`). The override is a **new pair of variables**, not a mutation of the existing two, so all three of those consumers resolve exactly as before.

Deliberately **not** changed, each considered and declined:

- **No excerpt fallback.** The description chain ends at the site default, as it always has.
- **`roci_og_image_alt` still falls back to `$roci_description` / `$roci_title`**, not to the OG-resolved values.
- **No SEO Health rule for either field.** Blank means inherit, which is correct — flagging it would report the normal case as a defect.

### The preview panel had to move with it

`inc/metabox/metabox-seo-preview.php` renders four tabs, and its **Facebook and Twitter tabs read the meta title/description inputs directly**. Left alone, they would have shown the SEO values while the live page emitted the OG override — the panel would have been actively wrong about the feature it exists to preview.

Both social tabs now mirror the header's chain (OG field first, falling back to what the Google tab resolved). **The Google tab is unchanged** and still reads `roci_meta_title` / `roci_meta_description` directly, because that is what a search result actually shows.

### Reaches every child with no child-side work

Both mechanisms are parent-owned. `header.php` is the sole emitter of these four tags family-wide and a child may not ship one (§5b); the meta box attaches through `roci_get_seo_post_types()`, which each child already extends by filter for its CPTs. Both fields and the new resolution appear everywhere on the next parent deploy.

### Also in this release

`inc/metabox/metabox-seo-fields.php` → **v1.4.0** · `header.php` → **v1.11.0** · `inc/metabox/metabox-seo-preview.php` → **v1.2.0**.

---

## [6.12.0] — 2026-08-18

Comments are now disabled network-wide from the parent. This **graduates the standalone "Disable Comments Clean" plugin (v3.14, JotaWorks)** — which ran on one site only — into the parent theme, so every child inherits the behaviour without a per-site plugin install.

### The new file

`inc/comment-suppression.php` (**v1.0.0**), required from `functions.php` under a new `// COMMENT SUPPRESSION` banner, placed immediately after `// ARCHIVE SUPPRESSION` — the two are the same class of module and now sit as siblings at `inc/` root.

### Five mechanisms, and why no subset would do

| # | Mechanism | Hook | Covers |
|---|---|---|---|
| 1 | `remove_post_type_support()` for `comments` + `trackbacks` on every registered post type | `admin_init` | Discussion meta box, Comments column |
| 2 | `comments_open` / `pings_open` → `false` | filters, priority 20 | Front end, regardless of stored `comment_status` |
| 3 | `comments_array` → empty | filter, priority 20 | Comments **already in the database** |
| 4 | `wp_dequeue_script` + `wp_deregister_script` on `comment-reply` | `wp_enqueue_scripts` @100 | The core reply script |
| 5 | `cancel_comment_reply_link` → empty string | filter, priority 20 | The "cancel reply" link |

⚠ **(1) and (2) are not redundant.** `comment_status` is stored per post and is **not** consulted against post type support on the front end, so stripping support alone leaves every existing post open. Conversely, closing comments stops new ones but renders the old ones — which is what (3) is for. All three are load-bearing.

⚠ **(4) dequeues *and* deregisters.** `wp_deregister_script()` removes the handle from the registry but does **not** pull an already-queued handle out of the queue. A single call would still print the script if something enqueued it earlier in the request.

⚠ **(5) is a filter, not a `remove_action()`.** `cancel_comment_reply_link` exists in core only as a filter (`wp-includes/comment-template.php`); core registers **no action** of that name. A `remove_action()` call against it would be a silent no-op. The source plugin's behaviour is preserved; only the mechanism is stated correctly.

### BEHAVIORAL/CONTRACT CHANGE — no opt-out filter, deliberately

This ships to every child with **no filter seam**, which is an intentional departure from `inc/archive-suppression.php`, whose three suppressions each dispatch a `roci_suppress_*` filter. Every site in the family wants comments gone — **including the only one with a blog.** If per-site re-enable is ever wanted, add the filter at that point; it was not added speculatively.

### Blast radius

**Front-end rendered output is unchanged on every site.** A pre-flight crawl of the parent and all three children (2026-08-18) found **zero** comment-handling code family-wide: no `comments_template()`, no `wp_list_comments()`, no `comment_form()`, and no `comments.php` in any theme. Nothing in the family rendered comments before this release, so nothing stops rendering them now.

**No CPT opts back in.** All six `register_post_type()` calls in the family (one child's three CPTs, plus another child's two unhooked scaffolds) declare the identical `array( 'title', 'editor', 'thumbnail', 'excerpt' )` — `comments` appears in none of them.

| Site | Effect |
|---|---|
| The child with the plugin | **None.** Already had the plugin. ⚠ Deactivate + delete it post-deploy — see below. |
| A child without it | Loses comment UI in `wp-admin`. Front end unchanged. |
| Another child without it | Loses comment UI in `wp-admin`. Front end unchanged. |

### What did NOT change

`add_theme_support( 'html5', … )` in `functions.php` still lists `'comment-form'` and `'comment-list'`. Those select **markup format** for output that no longer happens — inert, and left in place rather than churned.

### Also in this release

`functions.php` → **v1.11.0** (new `require_once` + banner).

---

## [6.11.0] — 2026-08-09
Refactor — **no behavioural change on any surface.** The toast/notification block was duplicated across two Fauxlders scripts; it is now one shared utility that both depend on.

### The new file

`dist/js/folders/folders-toast.js` (**v1.0.0**) exports a single global, `window.rociShowToast( opts )`. It is the **first shared utility** in `dist/js/folders/` — every other file there is a self-contained feature script.

The global is deliberate and unavoidable: both consumers wrap themselves in an IIFE, so a private function cannot cross the file boundary.

```js
rociShowToast( {
    message:      String,        // required
    duration:     Number,        // optional, default 8000
    undoCallback: Function,      // optional — presence renders the Undo button
    undoLabel:    String         // optional — falls back to 'Undo'
} );
```

### What was actually duplicated, and what diverged

The two copies were **73 and 76 lines and character-identical apart from three hunks**: the function name (`rociShowBulkToast` vs `rociShowToast`), two explanatory comments, and one real difference — where the Undo label was read from.

| | `folders-bulk.js` | `folders-list-dragdrop.js` |
|---|---|---|
| Undo label source | `rociFoldersBulk.i18n.undo` | `config.i18n.undo` (`= rociDragDrop`) |

Each consumer receives its own `wp_localize_script` payload, so a shared function can read **neither**. That one line became the `undoLabel` parameter. **Everything else unified with no flag, because nothing else differed** — same 8000 ms default, same 220 ms hide delay, same classes, same ARIA, same `document.body` mount, same double-`requestAnimationFrame` entrance.

⚠ **Per-scenario durations are preserved, not collapsed.** `3000` for undo-confirmations, `success ? 5000 : 8000` for bulk delete, default `8000` for moves. Those live at the call sites and were never drift — they track which operations each surface has.

### Consumers

| File | Version | Change |
|---|---|---|
| `dist/js/folders/folders-bulk.js` | 1.5.1 → **1.6.0** | local block removed (76 lines); 3 call sites repointed; `:705` gains `undoLabel` |
| `dist/js/folders/folders-list-dragdrop.js` | 1.0.0 → **1.1.0** | local block removed (79 lines); `:434` gains `undoLabel` |

### Load order is guaranteed by WordPress, not by call order

`roci_register_folders_toast()` (`inc/folders/folders.php` **2.15.0 → 2.16.0**) registers the handle `roci-folders-toast`; it **registers, never enqueues**, and is idempotent behind a `wp_script_is()` guard. Both consumers declare it as a script **dependency**, so WP enqueues it for them and prints it first:

| Context | Enqueue | Dependencies |
|---|---|---|
| `upload.php` | `inc/folders/filters.php` **2.6.5 → 2.7.0** | `array( 'media-views', 'roci-folders-toast' )` |
| `edit.php` | `inc/folders/move.php` **1.4.1 → 1.5.0** | `array( 'roci-folders-toast' )` |

Cache-busting is `filemtime()` via `roci_asset_version()`, matching every sibling. These files are hand-authored — there is no build step for `dist/js/`.

**One semantic change worth knowing:** `currentToast` / `currentTimeout` are now a single shared pair rather than two independent ones. Harmless in practice — the two consumers gate on mutually exclusive screens (`upload.php` vs `edit.php`) and never co-occur — and the replace-in-flight guard keeps it correct even if they ever did.

Net: **−170 / +56** across five files, plus 129 in the new one.

## [6.10.3] — 2026-08-09
Comment-only — **no behavioural change on any surface.** Six drifted line references in the Fauxlders subsystem, all surfaced by the 2026-08-09 deadcode/DRY/drift audit and re-verified against source before editing.

| File | The reference | Was | Is |
|---|---|---|---|
| `dist/js/folders/folders-bulk.js` (v1.5.0 → v1.5.1) | the `position: fixed` Move-panel note, cited at `:29` and `:301` | `_admin-folders-bulk.scss:165` | `:232-257` |
| `dist/js/folders/folders-bulk.js` | the duplicated toast's source, cited at `:31` and `:978` | `folders-page-dragdrop.js` | `folders-list-dragdrop.js` |
| `inc/folders/branding.php` (v1.0.1 → v1.0.2) | where `--folders-highlight` is declared, at `:8` | `_folder-tokens.scss:19` | `:29` |
| `inc/folders/branding.php` | `roci_enqueue_media_folder_js()`, at `:41` | `filters.php:417` | `:467` |
| `inc/folders/filters.php` (v2.6.4 → v2.6.5) | the self-gating idiom it borrows, at `:446` | `branding.php:66` | `:69` |

**`folders-page-dragdrop.js` does not exist.** The per-post-type dragdrop files were consolidated into `folders-list-dragdrop.js` and the toast went with them; both references had been dangling since. Of the others: `_admin-folders-bulk.scss:165` is `flex-wrap: wrap` inside `.roci-bulk-action-bar`, `branding.php:66` is a docblock's closing `*/`, and `filters.php:417` is a `foreach` in an unrelated function.

Also retensed `folders-bulk.js`'s toast-consolidation note. It read *"deferred to the audit phase (flagged)"*; that audit has since run and did not rule on the duplication, so the note now reads as still open. **The duplication itself is untouched** — consolidating it is a code change and is not part of this release.

**Checked and deliberately left alone, because they are correct:** `branding.php`'s `sidebar.php:435`, `filters.php`'s `sidebar.php:463`, `folders.php`'s five inlined-merge citations, `upload.php:72` → `create.php:56`, and `theme-settings.js` → `settings-register.php:67, :72`.

**No code was touched.** Every changed line is inside a docblock or a comment.

## [6.10.2] — 2026-08-09
Comment-only — **no behavioural change on any surface.**

`inc/theme-settings/settings-sanitize.php` (v1.8.0 → v1.8.1) — retensed a stale comment in `roci_sanitize_business()`.

The TYPE block described the `roci_social_platforms` hardcoding bug as **live "below"**, where the tab dispatched a filter the sanitiser never consulted. That bug was **fixed in v6.9.0**, and the file's own note on `roci_sanitize_social()` (`:199-211`) already described it in the past tense as something this file had fixed. The file therefore carried two comments about one defect, 135 lines apart, in opposite tenses — and a reader hitting the first was told a working extension point was broken.

The comment now states the correction and points at that note. **The reasoning it carried was kept:** a hardcoded list in a sanitiser is worse than one in a renderer, because the sanitiser rebuilds the option row wholesale and *erases* an unlisted key rather than merely failing to render it. That is precisely why the TYPE block cites it as the anti-pattern `roci_business_types()` exists to avoid.

**No code was touched.** Every changed line sits inside the file's header docblock or the `/* */` block at `:58-71`.

## [6.10.1] — 2026-08-09
Housekeeping only — **no behavioural change on any surface.** Two mechanical fixes from the 2026-08-09 deadcode/DRY/drift audit.

### Removed dead localized data

`inc/folders/create.php` (v1.10.0 → v1.10.1) — dropped the `newFolderLabel` key from the `rociAdminFolders.i18n` payload in `roci_enqueue_admin_folders_js()`.

**Confirmed unread before deletion:** zero occurrences of `newFolderLabel` in any `.js` file in the theme. Its consumer was a Backbone create button removed earlier; the payload was left behind. The stale doc-comment at `admin-folders.js:40-42` describing that button is a known separate item and is **not** addressed here.

Every other key in the array — `nonce`, `ajaxUrl`, `taxonomy`, `filterSelectId`, and the four surviving `i18n` strings — **is** consumed and was left untouched.

### Added missing docblock versions

Three files violated the §3 per-file versioning convention:

| File | Before | After |
|---|---|---|
| `index.php` | no docblock at all | v1.0.0 |
| `single.php` | no docblock at all | v1.0.0 |
| `dist/js/folders/upload-picker.js` | `@version 2.9.0` (JSDoc form) | `Version: 2.9.0` (house form) |

⚠ **`upload-picker.js` was never missing a version** — the audit finding that said so was a false positive from a shallow header scan. It carried `@version 2.9.0` at line 12 in JSDoc syntax while 9 of the parent's 10 JS files use `Version:`. **This was a format normalization; the existing 2.9.0 was preserved, not chosen**, and its `Updated:` date was deliberately left at 2026-07-30 because the file's behaviour did not change.

`index.php` and `single.php` genuinely had no header and start at **v1.0.0** — a baseline, not a reconstruction. Both predate the convention and no changelog history was invented for them. `index.php`'s docblock records that `page.php` mirrors its structure deliberately, matching what `page.php` already states in the other direction.

**Still outstanding, noted not fixed:** `upload-picker.js` carries `@package El_Rocinante` where the PHP files use `ElRocinante`, and its sibling `admin-folders.js` carries no `@package` line at all.

## [6.10.0] — 2026-08-08
Business schema now emits **site-wide, not homepage-only**. Removed the `is_front_page()` gate wrapping the site-level business JSON-LD in `header.php`; the inner `$roci_biz_name` guard is retained, so a site with no business name configured still emits nothing.

⚠ **BEHAVIOURAL / CONTRACT CHANGE, INVISIBLE IN THE DIFF:** the `roci_schema_data` filter now fires on **every page load** where a business name is set, not once per homepage — child callbacks registered on it run per-request. **No child currently registers it.** Interior pages with a populated `roci_schema_json` field now emit **two** JSON-LD blocks (page-level + site-level), which is valid.

### What changed, exactly

Two lines. The gate was a single `is_front_page()` conditional in alternative syntax, opening at old `:150` and closing at old `:404`, wrapping 253 lines.

⚠ **The opening line was `<?php if ( is_front_page() ) :` — a PHP opening tag *and* a conditional.** Only the conditional was removed; the bare `<?php` remains. Deleting the whole line drops every statement below it into raw HTML context, where PHP source prints to the page as literal text. This was caught mid-edit by a tag-balance check (`<?php` 33 / `?>` 34) and corrected. Anyone revisiting this should know the line was never a pure conditional.

The closing line was a self-contained `<?php endif; ?>` and was removed whole.

### What was deliberately kept

**The inner `if ( $roci_biz_name ) :` guard and its `endif`.** It was one level deeper inside the gate and closes at what is now `:403`. It is what still prevents empty output on an unconfigured site, and confusing it for the gate's own `endif` would have left the file structurally broken — the two closers sat adjacent and differed only by indentation.

**The per-page `roci_schema_json` block** (`:143-148`) is untouched. It was never gated by route, sits above the former gate, and describes a different entity. It is the reason interior pages can now carry two JSON-LD blocks.

### Why this is safe on the entity level

The node's `@id` is `home_url( '/#organization' )` and its `url` is `home_url( '/' )` — both route-invariant. It identifies the business, not the page, so emitting it on every page asserts the same entity consistently rather than duplicating a page-specific one. That is the normal shape for an organization node.

### The cost, stated plainly

The gate wrapped the **whole build**, not just the echo. Roughly eighteen `roci_setting()` reads plus the `roci_business_types()` and `roci_social_platforms()` filter dispatches now run on every request rather than on one route. All read autoloaded options, so the cost is small — but it is not nothing, and it is the reason to reconsider if a future field ever needs an expensive lookup.

### Files

`header.php` 1.9.0 → 1.10.0, and nothing else. The bulk of the raw diff is a whitespace-only reindent of the unwrapped block; `git diff --ignore-all-space` reduces it to three hunks — the version bump, the conditional removal, and the `endif` removal.

**MINOR** — additive in reach (schema appears where it previously did not), no change to what a homepage emits, and no child affected today.

---

## [6.9.0] — 2026-08-08
Fix `roci_social_platforms` filterable-in-name-only bug. Extracted the platform list into a single filterable getter `roci_social_platforms()` (new `inc/schema/social-platforms.php`); the Social tab render, `roci_sanitize_social()`, and `header.php` sameAs now all read that one source. Child-registered platforms now persist on save AND reach `sameAs` (previously wiped on save, absent from schema). Removed dead `roci_social[custom]` sanitizer block. **One-source-three-consumers, mirroring `roci_business_types()`.**

**Output is unchanged for every current site.** No child in the network registers a platform, and the getter's defaults are the same eight keys in the same order, so `sameAs` emits byte-identically.

### What was actually broken

The filter existed, the tab dispatched it, and the tab's own help text told admins it worked. It did not.

**Three independent copies of the platform list existed, and only one read the filter:**

| Site | Form | Read the filter? |
|---|---|---|
| `tabs/tab-social.php:19` | `apply_filters()` + `key => Label` | ✅ the only one |
| `settings-sanitize.php:198` | hardcoded flat array of keys | ❌ |
| `header.php:210` | eight literal `roci_setting()` calls | ❌ |

The structural cause was that the filter was dispatched **inline inside a template**, so no other file could reach the filtered result even if it wanted to.

⚠ **The sanitizer's copy did not merely ignore a child platform — it erased it.** `roci_sanitize_social()` builds a fresh array and returns it wholesale, replacing the stored option row, so a key absent from its local list has its stored value dropped on every save of the tab. The sequence was: child registers a platform → tab renders a working input → admin types a URL → saves → field is blank on reload, with no error, no warning and no notice.

And `header.php`'s copy meant that even once saving was fixed, a child platform would still never have reached the structured data — which is the entire reason to add a social profile.

### The fix

`inc/schema/social-platforms.php` (new, 1.0.0) holds `roci_social_platforms()`, returning `apply_filters( 'roci_social_platforms', $defaults )`. All three consumers now call it:

- **Tab** — `$platforms = roci_social_platforms();`, render loop unchanged (still `key => Label`).
- **Sanitizer** — `$platforms = array_keys( roci_social_platforms() );`, keys only; it whitelists by key and has no use for labels.
- **`header.php`** — `sameAs` is now a `foreach` over `array_keys( roci_social_platforms() )` calling `roci_setting( 'social', $key )` per key, still wrapped in `array_values( array_filter( … ) )`. This was the real edit rather than a source swap: the previous code was eight literals, not a loop.

**Declaration order in the getter is the emission order in `sameAs`.** The defaults are declared `facebook → tripadvisor`, matching the literals they replaced, which is what makes the output byte-identical for an unmigrated site. Reordering the map reorders the JSON-LD.

**Keys are the stored contract and must not be renamed** — a key change orphans every URL already saved under the old one. Note `twitter` deliberately keeps its key while its label reads `X (Twitter)`; the label moved when the platform rebranded, the key did not, and it must stay that way.

Labels are now translated (`__()`), matching the rest of the settings UI and what `business-types.php` does. Keys are not — they are storage identifiers.

### The dead `custom` block is gone

`roci_sanitize_social()` carried a nested `$input['custom']` handler that **nothing ever rendered** — no `roci_social[custom]` input exists anywhere in the parent. It was the unbuilt half of an earlier attempt at the same extensibility this release delivers properly. Deleted rather than left in place, so there is one extension path rather than one working and one half-built.

### Files

`inc/schema/social-platforms.php` 1.0.0 (new) · `functions.php` 1.9.0 → 1.10.0 (require + banner) · `tabs/tab-social.php` 1.1.2 → 1.2.0 · `settings-sanitize.php` 1.7.0 → 1.8.0 · `header.php` 1.8.0 → 1.9.0.

PHP only — no SCSS, no JavaScript, no `dist/` rebuild, no Build-repo counterpart.

**MINOR** — a filter that was advertised but non-functional now works, plus one new file on the child-theme API surface. No behaviour change on any site that has not registered a platform.

---

## [6.8.0] — 2026-08-08
Business Schema: repeatable amenities field (`amenityFeature[]` of `LocationFeatureSpecification`). Settings-driven rows of `{name, value}`; blank value publishes as `true` (2nd field after `petsAllowed` where blank ≠ omit). Emit gated on business-type map membership; `array_values()` guarantees a JSON list. **First repeatable field in the codebase.**

### The field

Inside the lodging group, gated on `in_array( 'amenities', $roci_type_def['fields'], true )` — the map's declaration, not the selected type, so the rows always render and always submit.

One PHP loop renders **both the saved rows and the hidden prototype**, by appending a `null` sentinel to the saved array and branching on it. That is the design decision the whole feature turns on: **the row markup exists once, in PHP.** The alternative — building row HTML from a string inside `theme-settings.js` — puts the same markup in two languages, and every failure mode this feature could have traces back to those two copies drifting.

The prototype carries `__INDEX__` in place of a row index and **`disabled` on both inputs**. A disabled input is not submitted, so the template never posts a literal `__INDEX__` row into the option. JS strips the attribute on the clone. This is load-bearing, not defensive.

### The JS — net-new, and the first of its kind here

There was no add-row, remove-row or row-template machinery anywhere in the parent before this. The single `cloneNode` in `dist/js/folders/` is a text-extraction trick, not a template.

Both handlers are delegated on `$(document)`, matching the file's existing media and type-sync idiom — which is what makes a cloned row's Remove button work with no rebinding. The index counter is **monotonic and never reused**: a removed index is retired rather than backfilled, because two rows sharing an index would silently overwrite each other when PHP parses the POST. The server reindexes on save regardless, so gaps are harmless; the counter only has to stay unique within one page load.

### The sanitizer — two properties from one line

`$roci_amenities[] = array( … )` gives both of these for free:

- **Nameless rows are dropped.** Clearing the name is the admin's second way to delete a row. It also means the prototype is harmless even if it ever did submit — its name is empty, so it is skipped. That is a backstop, **not** a substitute for `disabled`.
- **Rows renumber from zero.** Submitted indexes arrive with gaps wherever a row was removed; appending to a fresh array discards them.

`'amenities' => $roci_amenities` is in the rebuilt return array — without it the field would be wiped on the first save, per the whitelist contract this file has carried since 6.5.0.

### Emit

Built first, assigned only if non-empty — the `address` idiom, for the same reason: an empty `"amenityFeature": []` is worse than an absent key.

**Blank value emits `true`, not `""`.** schema.org types `PropertyValue`'s `value` as `Boolean|Number|Text`, so both are valid, and `true` is the conventional encoding for "this feature is present". An empty string would read as "the value of this feature is the empty string", which is not what a blank field means. This makes amenities the second field after `petsAllowed` where blank does not mean omit — now a small pattern rather than a one-off.

⚠ **`array_values()` is not decorative.** `wp_json_encode()` emits a PHP array as a JSON list only when its keys are sequential from zero; any gap makes it an object — `{"0":…,"2":…}` instead of `[…]` — which is invalid for a schema.org repeated property. The sanitizer already renumbers on save, so this guards stored data that predates it or was written by something else.

### Files

`tabs/tab-business.php` 1.6.0 → 1.7.0 · `settings-sanitize.php` 1.6.0 → 1.7.0 · `header.php` 1.7.0 → 1.8.0 · `dist/js/theme-settings.js` 1.3.0 → 1.4.0.

All four move together — the tab, the sanitizer and the JS are mutually dependent, and a rendered field with no sanitizer entry is wiped on save. `theme-settings.js` is hand-written under `dist/js/`, not compiled, so there is no Build-repo counterpart and no gulp step.

**MINOR** — new settings field and new schema property, additive, with no change to any existing emission.

---

## [6.7.0] — 2026-08-08
Fill the lodging field group with its two flat fields — **`numberOfRooms`** and **`petsAllowed`** — and emit both into the site-level JSON-LD. Phase 3 of the business schema system. Amenities remains a placeholder; it is a repeatable structure the flat pattern cannot carry, and it is Phase 4.

**No output changes until an admin selects Lodging / Rental and fills the fields.** Every other vertical emits exactly what it did at 6.6.0.

### The fields

**`numberOfRooms`** — `<input type="number" min="0" step="1">`. Blank stores `''` and omits the key; a value stores `(string) intval()` and emits `(int)`, so the JSON carries `"numberOfRooms": 12` rather than a quoted string. Non-numeric input and negatives are **discarded, not clamped** — the same choice the coordinates make, because clamping `-5` to `0` asserts a number the admin never typed. `min="0"` on the input is a client-side courtesy, not a guarantee.

**`petsAllowed`** — a checkbox, and **the only field in this file that emits unconditionally** once its type declares it.

⚠ **An unchecked checkbox submits nothing at all.** There is no `petsAllowed` key in `$_POST` when the box is clear, so the usual "`isset()` means the user provided a value" reading is exactly backwards: *absence is the answer, and the answer is no*. The sanitizer therefore reads `isset( $input['petsAllowed'] ) ? '1' : '0'` and stores a definite `'1'` or `'0'`, never `''`. There is no blank state to represent — a checkbox cannot express "unknown" — which is why this field has no omit-when-empty branch. It emits a real JSON boolean (`true` / `false`), not `"1"` / `"0"`.

### Emit is gated on map field-membership, not on a hardcoded type string

Both properties emit only when the **saved** type declares them, resolved through `$roci_type_fields` — `roci_business_types()[ $type ]['fields']` — rather than a literal `'lodging'` comparison.

**This gate is load-bearing, and the case it prevents is one this system creates by design.** 6.6.0 deliberately keeps hidden field groups in the DOM and submitting, so their values survive a type switch. That means a site that was Lodging, entered 12 rooms, then switched to Restaurant **still has `numberOfRooms = '12'` in storage**. Ungated, it would keep publishing — and `numberOfRooms` and `petsAllowed` are `LodgingBusiness` / `Accommodation` properties that are not valid on `Restaurant`, `TouristAttraction` or plain `LocalBusiness`. The gate makes the saved type authoritative: stale values from a previous vertical stay in storage, ready if the admin switches back, and publish nothing meanwhile.

Reading the map rather than hardcoding the slug also keeps the one-source rule from 6.4.0 intact — a literal `'lodging'` in `header.php` would be the fourth copy of a list that is supposed to exist once. A child vertical declaring `numberOfRooms` now gets both the admin input and the emission with no edit to either file.

### The same variable, opposite roles — worth understanding before Phase 4

`$roci_biz_type` (the saved selection) **must** gate emission in `header.php`, and **must never** gate rendering in `tabs/tab-business.php`. On the front end the saved type is exactly what decides what publishes; in the admin, gating render on it would stop a field submitting and let the next save blank it.

The tab's field gates therefore read `$roci_type_def['fields']` — the **loop's** map entry, a static property that evaluates identically on every request whatever the dropdown says — never `$roci_biz_type`. That distinction is the difference between a correct implementation and silent data loss, and both files carry comments saying so at the point of use.

### Files

`tabs/tab-business.php` 1.5.0 → 1.6.0 · `settings-sanitize.php` 1.5.0 → 1.6.0 · `header.php` 1.6.0 → 1.7.0. All three move together: a field without its sanitizer entry is wiped on the first save. PHP only — no SCSS, no JavaScript, no `dist/` rebuild, no Build-repo counterpart.

**MINOR** — new settings fields and new schema properties, additive, with no change to any existing emission.

---

## [6.6.0] — 2026-08-08
Add the show/hide mechanism for per-type field groups on the Business tab. **Admin UI only — no schema output changes, on any site.** Phase 2 of the business schema system; the groups are still empty placeholders, and Phase 3 fills them.

### The safety property is the whole point of this release

The obvious implementation — render only the selected type's fields in PHP — **destroys data**, and it does so silently.

`roci_sanitize_business()` rebuilds the option row from `$_POST` and its return replaces the stored row wholesale. A field that is not rendered is not submitted, so it arrives at the sanitizer as absent and is stored as `''`. Render only the active type's group, and the sequence *switch to Restaurant → Save → switch back to Lodging* returns to a set of empty fields. No error, no warning, no way to tell it happened from the code.

So the rule this release establishes, and which Phase 3 must not relax:

- **Every group is rendered on every request** and submits on every save. The only thing that varies is CSS visibility.
- **`.is-hidden` is added by JavaScript and nowhere else.** No PHP path emits it.
- **The default state is visible.** If the script fails to load, every group shows. The admin sees fields that do not apply to their business type — mildly untidy, and strictly better than losing values they could not see. A `display: none` on the base class would invert this into the dangerous direction.

Note the neighbouring `.roci-media-preview` rule uses the opposite pattern (hidden on the base class, shown by a state class). That is right for a preview image with nothing to show, and wrong here; the CSS comment says so in place so the two are not "made consistent" later.

### What ships

**`tabs/tab-business.php`** — after the Business Information table, a `foreach` over `roci_business_types()` renders one `<div class="roci-type-group" data-type="{slug}">` per type **that declares a non-empty `fields` array**. The skip is on the map's shape, never on the admin's selection. Today only `lodging` qualifies; `general`, `tourism` and `restaurant` declare no fields and correctly render no group at all.

Each group currently holds a placeholder paragraph that names the keys it will hold, built with `implode()` from the map rather than hand-typed, so it cannot drift. It is marked **PHASE 2 PLACEHOLDER — REPLACE, DO NOT EXTEND**, with the reminder that every field Phase 3 adds needs a `roci_sanitize_business()` entry in the same commit.

**`dist/js/theme-settings.js`** (1.2.0 → 1.3.0) — `rociSyncTypeGroups()` reads `#roci_biz_type` and, for each group, calls `toggleClass( "is-hidden", $group.attr("data-type") !== selected )`. The explicit boolean makes this a *set*, not a flip: the matching group has the class actively removed, so reselecting a previously hidden group reliably restores it. Bound to `change` via the delegated `$(document).on()` the file already uses for its media handlers, and called once on ready so the saved type's group is correct on page load. Guarded on the select existing, since the script loads on all seven tabs.

`.attr("data-type")` rather than `.data("type")` — jQuery's `data()` type-coerces and caches its first read, which is harmless for today's alphabetic slugs but would misbehave on a numeric-looking one a child might register.

**`settings-page.php`** (1.2.0 → 1.2.1) — one rule added to the page's inline `<style>` block, where every other Theme Settings admin rule lives:

```css
.roci-settings-wrap .roci-type-group.is-hidden { display: none; }
```

### Files

`tabs/tab-business.php` 1.4.0 → 1.5.0 · `dist/js/theme-settings.js` 1.2.0 → 1.3.0 · `settings-page.php` 1.2.0 → 1.2.1.

`theme-settings.js` lives under `dist/js/` but is hand-written, not compiled (§8), so this is a theme-repo edit with no Build-repo counterpart and no gulp step.

**MINOR** — new admin capability, no front-end or schema behaviour change. The manifest bump is what carries it to children through Git Updater.

---

## [6.5.0] — 2026-08-08
Wire the type taxonomy shipped inert in 6.4.0 to its three consumers, and add the first universal schema fields. The Business tab gains a **Business Type** selector that resolves the site-level `@type`, plus **latitude / longitude** and **description**. Phase 1 of the business schema system.

**Output is unchanged on a site that never opens the Business tab** — an unset type resolves to `general` → `LocalBusiness`, exactly what was hardcoded before, and the three new fields emit nothing while blank.

### `@type` is no longer hardcoded

`header.php:181` was `'@type' => 'LocalBusiness'`. It now reads `$roci_schema_type`, resolved at `:175-179` from `roci_business_types()` keyed by the saved `roci_business['type']`, with `LocalBusiness` as the fallback for an unset or unrecognised slug. A site is one dropdown away from `LodgingBusiness`, `TouristAttraction` or `Restaurant`, with no code and no child filter.

### Three consumers, one map — the rule 6.4.0 set up

`roci_business_types()` is now read in all three places, and **none of them carries a copy of the list**:

| Consumer | Site | Uses |
|---|---|---|
| Business tab | `tabs/tab-business.php:35` | builds the `<select>` |
| Sanitizer | `settings-sanitize.php:71` | `array_keys()` → strict `in_array()` whitelist |
| Schema assembly | `header.php:176` | resolves `@type` |

That is what makes a child's `roci_business_types` filter actually work. Had the sanitizer duplicated the list, a child-added vertical would render in the selector and then be rejected on save, silently resetting to `general` — the `roci_social_platforms` failure exactly, where `tab-social.php:19` dispatches a filter `roci_sanitize_social()` never consults.

### Geo — three deliberate departures from the `address` pattern

`address` emits when **any** part is set, guards on truthiness, and stores strings. `geo` does none of those, and each difference is load-bearing:

1. **Both coordinates or neither.** `2 === count( $roci_geo_parts )`. A `GeoCoordinates` node carrying one coordinate is not partial data — it points at a real place that is not this one.
2. **The guard is `'' !==`, not truthiness.** Latitude `0` is the equator and longitude `0` is Greenwich: both valid, both falsy. Every previous field here was a non-empty string, so `if ( $v )` had always been safe; for these two it is not. This is why the sanitizer stores a numeric **string** rather than a float — `''` and `0` must stay distinguishable all the way to the guard.
3. **The cast to float happens inside the guard.** Only a value that has already passed `'' !==` is cast, so `''` never becomes `0.0`. Casting first would silently place every un-geocoded site at Null Island. The cast exists so the JSON-LD carries unquoted numbers — `"latitude": 12.3456`, the conventional form; schema.org accepts Number or Text.

The sanitizer **discards** out-of-range and non-numeric input rather than clamping it: clamping a typo to `90` would assert a coordinate nobody entered. Bounds are `abs() <= 90` / `<= 180`.

### The sync hazard, now documented in place

`roci_sanitize_business()` rebuilds the option array from `$input` and the return replaces the stored row wholesale — so **a field rendered by the tab but missing from the sanitizer is wiped on the first save**, and a key listed in the sanitizer but not rendered is blanked on every save. The Business tab had no warning about this; `tab-design.php` has carried one for releases. Both files now state the contract at the top. All four new keys (`type`, `description`, `latitude`, `longitude`) were added to both in this commit, and the twelve existing keys are untouched.

**This is also why Phase 2's per-type field groups must be JS show/hide rather than PHP-conditional rendering** — a field not rendered submits nothing, so hiding lodging fields in PHP and saving would destroy their values.

### i18n

The four type labels are wrapped in `__()`; the four `schema` values are not, and must never be — they are schema.org identifiers, and a translated one is invalid. Safe because the map is only ever built at call time (admin render, schema assembly), long after the text domain loads. `business-types.php`'s docblock records both halves, including the warning never to call the function at file scope.

### Files

`header.php` 1.5.0 → 1.6.0 · `tabs/tab-business.php` 1.3.0 → 1.4.0 · `settings-sanitize.php` 1.4.0 → 1.5.0 · `inc/schema/business-types.php` 1.0.0 → 1.0.1. PHP only: no SCSS, no JavaScript, no `dist/` rebuild, no Build-repo counterpart.

**MINOR** — new settings fields and new schema behaviour, additive, with no output change on any current site until an admin sets a type.

---

## [6.4.0] — 2026-08-08
Add `inc/schema/business-types.php` and the filterable `roci_business_types()` map — the type taxonomy that will drive the Business tab's field groups, the settings sanitizer's key whitelist, and the schema `@type`. **Phase 0: inert scaffolding. Nothing consumes it, and output is unchanged on every site.**

### The map

Four generic verticals, each a slug carrying three things:

| Slug | Label | `schema` | `fields` |
|---|---|---|---|
| `general` | General Business | `LocalBusiness` | — |
| `lodging` | Lodging / Rental | `LodgingBusiness` | `numberOfRooms`, `petsAllowed`, `amenities` |
| `tourism` | Tourism / Activity | `TouristAttraction` | — |
| `restaurant` | Restaurant | `Restaurant` | — |

**The slug is deliberately not the schema type.** It decouples the admin vocabulary from schema.org's, so a mapping can be corrected later without touching a single stored value. An empty `fields` array means the vertical contributes no extra fields and differs from the others only by `@type` — a real state, not a placeholder.

Verticals are generic by construction; §12.4 forbids client names or client vocabulary in the parent.

### One source, three consumers — and why that matters

The map exists as a **function rather than a literal** because three places will need to agree on it: the Business tab (renders the selector, decides which field groups exist), `roci_sanitize_business()` (whitelists which keys persist), and `header.php`'s schema assembly (resolves `@type`, emits type-specific fields).

⚠ **Every consumer that lists types must read `roci_business_types()`, never a copy.** `roci_sanitize_business()` rebuilds the option array from scratch and returns it wholesale, so a key it does not list is silently discarded on the first save — no error, no warning. A sanitizer carrying its own hardcoded type list would therefore render a child-added type's fields and then wipe their values.

That is not hypothetical. `roci_social_platforms` (`tabs/tab-social.php:19`) is filterable at the render site, but `roci_sanitize_social()` hardcodes the same eight platforms and never consults the filter — so a child-added platform renders an input whose value is discarded on save, while the tab's own help text at `:31` promises otherwise. This map is built as a function specifically so the same bug cannot be reproduced here.

### Loading

Required from `functions.php` under a new `// BUSINESS SCHEMA SYSTEM` banner, placed first in the require block — above `theme-settings/settings-loader.php`, which pulls in two of the three future consumers. Every `require_once` in `functions.php` completes before any admin screen is built or any template renders, so the ordering is presentational rather than load-bearing; it puts the definition above its consumers, which is how it reads.

### Inert

Verified by grep: `roci_business_types()` has **no call sites**. `header.php:183` still reads `'@type' => 'LocalBusiness'`, hardcoded. `tabs/tab-business.php` and `settings-sanitize.php` are untouched. Defining a function and requiring a file emits nothing, and `apply_filters()` does not dispatch until the function is called — so a child hooking `roci_business_types` today changes nothing either.

### Files

`inc/schema/business-types.php` 1.0.0 (new, new directory) — `functions.php` 1.8.0 → 1.9.0 (require + banner). PHP only: no SCSS, no JavaScript, no `dist/` rebuild, no Build-repo counterpart.

**MINOR** — new additive API on the child-theme surface, with no behaviour change anywhere.

---

## [6.3.0] — 2026-08-08
Expose `roci_schema_data` — a filter applied to the assembled site-level LocalBusiness schema array immediately before `wp_json_encode()`, so a child can modify, extend, or replace its own structured data without forking `<head>`. **Additive and transparent: with no listener the emitted JSON-LD is byte-identical to 6.2.0.**

**The problem.** `header.php` assembled `$roci_local_schema` and encoded it inline, with no `apply_filters()` anywhere before the encode. A child whose business is not a generic walk-in `LocalBusiness` — a luxury rental, a charter operator — had no way to change `@type`, add `openingHoursSpecification` / `geo` / `aggregateRating`, or override a value the Business tab cannot express. The only route was defining its own `header.php`, which under WordPress's template resolution **replaces** the parent's rather than extending it, silently dropping the entire `<head>` layer with it: meta description, robots, canonical, hreflang, the full Open Graph and Twitter Card blocks, per-page JSON-LD, and the `do_action( 'roci_nav' )` dispatch that is the only nav injection point the parent provides. CLAUDE.md §5b already forbids that override; this release removes the reason anyone would want it.

### The dispatch site

One statement, at the end of the existing `if ( $roci_biz_name )` block, immediately before the `?>` that closes into the `<script type="application/ld+json">` wrapper:

```php
$roci_local_schema = apply_filters( 'roci_schema_data', $roci_local_schema );
```

It receives the **fully assembled** array — the eight base keys (`@context`, `@type`, `@id`, `name`, `url`, `telephone`, `email`, `sameAs`) plus whichever of `image`, `priceRange` and `address` survived their own gates. Filtering after those conditionals rather than before is deliberate: a child sees the array as it would actually have been emitted, and can remove a key the settings produced as readily as add one. Nothing downstream re-reads the Business or Social settings, so the filter is the last word before encode.

**No listener exists anywhere in the network today**, so this release changes no rendered output on any site.

### Two boundaries worth knowing

**Both gates still apply, and the filter sits inside them.** `is_front_page()` and a non-empty `roci_setting( 'business', 'name' )` still bound the whole block, so `roci_schema_data` does not fire on interior routes or when the Business name is blank. That is what makes the release byte-identical by default, but it means the filter **cannot be used to add site-level schema to a site that has no business name set** — it extends the existing emission, it does not create one. If that becomes a real need, the gate is the thing to revisit, not the filter.

**Per-page schema is deliberately NOT filtered.** `$roci_schema` (the `roci_schema_json` field) is a different animal: an admin-authored `textarea` read via `roci_get_field()`, stored and echoed as a **raw string** with no `wp_json_encode()` and no escaping — the field's own help text instructs the admin to paste complete JSON-LD without `<script>` tags. It is therefore already fully controllable by whoever can edit the post, so a filter would add no extensibility a child does not already have; and because the value is echoed unescaped into `<head>`, a filter there would hand arbitrary markup a direct injection path with nothing to gain. The asymmetry is intentional: the site-level filter inherits the safety of `wp_json_encode()`, and a per-page one would not.

### Files

`header.php` 1.4.0 → 1.5.0 — one filter dispatch, its docblock, and a line in the file header noting the new hook alongside `roci_nav`. No other file touched: PHP only, no SCSS, no JavaScript, no `dist/` rebuild, and no Build-repo counterpart.

**MINOR** — new extension point on the child-theme API surface, additive, with no behaviour change on any current site.

---

## [6.2.0] — 2026-08-07
Add a page-identifier registry — the `roci_registered_pages` filter — and reader-side validation that reports a read against an identifier nobody registered. **Parent-only, additive, and completely inert until a child opts in.** No current read changes behaviour.

**The problem.** The page identifier is the first argument to `roci_get_setting()` / `roci_get_setting_raw()` — the string that completes `{prefix}{page}` to name a `wp_options` row. It has always been a bare hand-typed literal at every call site with **no validation of any kind**: no whitelist, no known-set check, no error on unknown. A typo therefore names an option row that does not exist, `get_option()` returns its default, and the reader returns `$default` — so **every field on that page blanks out silently**, one call at a time, with no notice, no log entry and no PHP error. The readers could not distinguish *"wrong page name"* from *"the editor hasn't filled this field yet."* This release makes the first case say so.

### `roci_registered_pages` — the filter

`inc/pages/page-registry.php` (new, 1.0.0). Merge-style, matching the three existing append-filters (`roci_seo_post_types` and siblings), and memoized in a `static` the same way. A child contributes its identifiers:

```php
function mychild_register_pages( $pages ) {
    return array_merge( $pages, array( 'home', 'about', 'contact' ) );
}
add_filter( 'roci_registered_pages', 'mychild_register_pages' );
```

**The default is an empty array, and that is load-bearing.** The parent is content-agnostic and owns no pages (CLAUDE.md §12.4), so every value comes from a child. An empty registry means *"this child has not opted in"* and disables validation entirely, rather than flagging every read on the site. Without that, merely shipping this file would make an unmigrated child report on every page.

**The registry holds resolved identifier strings**, not the names of constants that hold them. A child defining `const MYCHILD_PAGE_HOME = 'home'` registers the constant, which PHP evaluates to `'home'` before the filter ever sees it — the reader receives `'home'`, so that is what the registry must contain.

⚠ **Register at load time.** The filter dispatches once per request on first call and caches in a `static`; an `add_filter()` running after that is a silent no-op. A bare `add_filter()` in the child's `functions.php` is always early enough, since WordPress includes the child's `functions.php` before the parent's. This is the same trap §12.5 documents for the post-type filters, and it fails the same quiet way.

### `roci_strict_pages_enabled()` — the gate, and the seam

Returns `defined( 'WP_DEBUG' ) && WP_DEBUG` and nothing more. It exists as a **named predicate rather than an inline check** so that everything which might later change about *when* validation runs changes in one function without touching a caller — an explicit `ROCI_STRICT_PAGES` constant for staging installs where `WP_DEBUG` is off, a filter, or a hard-fail mode. **None of those exist yet and none should be added speculatively**; the point is that adding one later is a change to this function alone.

The `defined()` guard is mandatory, not defensive noise: `WP_DEBUG` is declared in `wp-config.php` and is not guaranteed to exist, and a bare reference to an undefined constant is an `E_WARNING` evaluating to its own name on PHP 7 and a fatal `Error` on PHP 8. Neither is acceptable in a diagnostic whose job is to not disturb the page it watches.

### `roci_validate_page_identifier()` — reports, never acts

**This is the most important property of the release.** The function has nothing to return: its only two `return` statements are bare, and callers invoke it and then proceed to their normal lookup unconditionally. They do not branch on it, cannot branch on it, and **both readers' return paths are byte-identical to before** — verified by diffing the executable lines against the previous commit, where the entire delta is two added call lines and zero modifications.

Do not convert it to a bool-returning early-bail. That would turn a diagnostic into a behaviour change, and would break every site whose child has not opted in — the failure mode being a whole page of blank fields, which is precisely the silent breakage this exists to expose.

It is silent in three cases, in order: strict mode off; registry empty; identifier registered. Otherwise it calls `_doing_it_wrong()` with the calling reader's `__FUNCTION__`, the offending identifier, and `6.2.0`. Comparison is `in_array( …, true )` — strict, because the registry holds strings and a loose match would let `0 == 'home'` pass on some PHP versions.

`_doing_it_wrong()` is the deliberate vehicle: it emits an `E_USER_NOTICE` through core's own `wp_doing_it_wrong_trigger_error` filter, so it respects `WP_DEBUG` a second time, appears in a debug log, and **cannot be fatal**. A diagnostic that could white-screen a client site would be worse than the silent bug it replaces. This is the parent's first `_doing_it_wrong()` call — it previously contained zero `_doing_it_wrong`, `WP_DEBUG`, `trigger_error` and `error_log` references.

### Both readers, and the guard order

`inc/metabox/metabox-readers.php` goes 1.1.1 to 1.2.0. `roci_get_setting_raw()` calls the validator before building `$option_name`. `roci_get_setting()` calls it **after** the MB Pro `function_exists( 'rwmb_meta' )` guard, which stays first and untouched — a missing plugin is an environment condition rather than a coding error, so it must not be reported as one, and there is no point validating an identifier on a request already returning `$default`.

`roci_get_setting()` has no live call sites in the network today, but leaving it unvalidated would let the siblings drift — the exact class of defect the v6.1.0 docblock fix corrected.

`functions.php` goes 1.7.0 to 1.8.0 and requires the new file under a `// PAGE IDENTIFIER REGISTRY` banner, ahead of the per-page asset loader and well ahead of `metabox-loader.php`. Load order is not actually constrained — every `require_once` completes during `functions.php` load, long before any template reads a setting — but the ordering costs nothing.

**Blast radius: none.** Neither child registers anything yet, so both registries are empty and validation short-circuits on every call. PHP only: no SCSS, no JavaScript, no `dist` rebuild and no Build-repo counterpart. MINOR: new public API (`roci_registered_pages` filter plus three `roci_` functions), additive, with no signature change and no front-end rendering change on any site.

## [6.1.1] — 2026-08-07
Rename the per-page bundle stylesheet handle from `roci-page-{slug}` to `roci-{slug}`. Cosmetic; no behaviour or API change.

The slug produced by `roci_page_asset_slug()` **already carries the `page-` prefix** — it is derived from the template filename with only the directory and extension stripped, so `pages/page-contact.php` yields `page-contact`. Prefixing that with `roci-page-` doubled the segment and emitted `roci-page-page-contact`. The handle is now `roci-` plus the slug, giving `roci-page-contact`.

**Nothing referenced the old handle.** Confirmed by grepping the parent and both children for `roci-page` across `.php` and `.js`, and separately for every style-handle consumer (`wp_add_inline_style`, `wp_style_add_data`, `wp_style_is`, `wp_dequeue_style`, `wp_deregister_style`). The only occurrence of the enqueue handle was its own definition site. The other matches are unrelated strings that merely look similar: `roci-pages` is the admin submenu slug for the Pages grouping, `roci-page-drag-handle` is a Fauxlders CSS class, and `text/x-roci-page` is a drag-payload MIME type. The style-handle consumers that do exist name `roci-admin-folders` (parent, admin-only) and one child's own style handle; the other child has none.

A comment at the call site now states that the handle is `roci-` plus a slug that already includes `page-`, so the prefix is not re-added by someone reading it as missing.

`inc/pages/page-assets.php` goes 1.0.0 to 1.0.1. One string changed; the slug, path, both guards, the `roci_page_asset_dependency` filter and the `filemtime()` version are untouched. PHP only: no SCSS, no JavaScript, no `dist` rebuild and no Build-repo counterpart. PATCH: internal handle naming only, no new API, and no front-end rendering change on any site.

## [6.1.0] — 2026-08-07
Add `page.php` and a convention-based per-page CSS loader: **the parent owns the mechanism, the child owns the bundle files.** Also fixes the D9 docblock defect in `metabox-readers.php`, which asserted a hyphen-stripping rule the code never performed.

**`page.php` — terminates the unassigned-Page fallthrough.** Until now the parent shipped no `page.php`, so a Page left on Template = "Default" fell all the way through the hierarchy to `index.php`. That is the deploy footgun recorded in a child's post-deploy checklist: a Home page set as the static front page but never assigned its template renders through the catch-all with body class `page-template-default`, `<main>` empty, and every stylesheet loading correctly the whole time. The new file does not fix a missing assignment — it gives the route a real, structured template instead of the catch-all. Its body mirrors `index.php` exactly (same `<main id="main-content" class="site-main">` wrapper, same loop), so the rendered output for an unassigned Page is unchanged; only which file produced it moves. A child that wants a designed default overrides it; a child shipping one template per real page never reaches it. New file at 1.0.0.

**The per-page CSS loader — `inc/pages/page-assets.php`, new file at 1.0.0.** Two functions. `roci_page_asset_slug()` resolves the current route to a bundle basename: on a singular route it reads the assigned template via `get_page_template_slug( get_queried_object_id() )` and derives the slug from the filename, keeping the `page-` prefix so the derived name matches the bundles already compiled in every repo in the network with **no renaming required**. `roci_enqueue_page_bundle()` then enqueues `dist/css/{slug}.css` on `wp_enqueue_scripts` **priority 20**, guarded on `file_exists()` **and** `filesize() > 0`, with handle `roci-page-{slug}` and a dependency on the child's base sheet.

**Why parent-side.** `get_stylesheet_directory()` resolves to the active **child** even when called from parent code, so a parent function can reach child assets; the inverse buys nothing, and a child-side loader would have to be written once per child and would be absent by default in the next one. The path is therefore built from `get_stylesheet_directory()` / `_uri()`, **not** the template variants — the same rule `inc/admin/brand-scheme.php:162-164` states for the inverse case: pick the directory function by where the *file* ships, never by where the *code* lives. A parent-dir lookup here would resolve to the parent and find nothing on exactly the sites that have a bundle.

Five details in the resolver are decisions rather than defaults, and each is commented in place:

- **`sanitize_file_name()` is security-critical.** `_wp_page_template` is post meta, editable through the REST API by anyone who can edit the page, and this function turns it into a filesystem path. Without sanitising, a crafted value containing `../` is a local file inclusion.
- **The front page is NOT excluded.** The common form of this pattern early-returns on `is_front_page()`, assuming the homepage has a dedicated bundle outside the convention. That does not hold here: this network routes its homepage through a named template rather than `front-page.php` precisely so it behaves like every other page. It resolves to `page-home` and loads like any other route. Restoring the exclusion would silently disable the homepage bundle on any child that ships one.
- **Fallbacks are route-named, not `post-{ID}`.** `page-single`, `page-404`, `page-search`, `page-archive` — matching the bundles already on disk. A per-ID bundle would key a stylesheet to a database ID that does not survive a content migration.
- **`is_home()` returns no bundle, explicitly.** The posts-page route is the noindexed deep-pagination archive, not a designed page; the indexed blog landing is a named template and resolves normally. Checked before `is_archive()` so the specific condition wins.
- **The `is_singular()` block deliberately has no terminal return.** It is a wrapper, not an early-return guard: a singular route with no assigned template must fall through to the route-named fallbacks. Adding `return false;` there — the "obvious" tidy-up — would make every branch below it dead code silently, with no error and no warning. Commented at the closing brace for exactly that reason.

**Cascade correctness** comes from the declared dependency, resolved through the new filter `roci_page_asset_dependency` and defaulting to `get_stylesheet() . '-style'`. Both current children name their base handle that way, so the default resolves; the filter exists so a child that names it differently corrects it in one line instead of silently losing its page styles. Priority 20 places the loader after every existing enqueue in the parent and both children (all at 10), which guarantees the dependency handle is registered when it resolves.

**`filesize() > 0` is not defensive padding.** The per-page SCSS entry points are stubs on most sites, so their compiled output is zero bytes while the file itself exists. Guarding on existence alone would request and serve every stub as an empty 200 — a real round trip and a render-blocking stylesheet containing nothing.

**Blast radius today: none.** No child file was touched and no reader signature changed. The loader adds exactly one guarded `wp_enqueue_style()` call, writes no state, runs no query, and dequeues nothing. On both live children every current route bails at one of the two guards, so nothing new is enqueued anywhere until the corresponding SCSS stubs are filled — a Build-repo change, not this one. One child is the site this unlocks: its four page bundles are real, non-empty, correctly named, and have never reached a browser.

**D9 — `inc/metabox/metabox-readers.php` 1.1.0 → 1.1.1, docblock only.** The `@param $page` description claimed that for multi-word templates "hyphens are dropped and lowercased," and cited CLAUDE.md §12.6 as its authority. Both halves were wrong: the code performs a bare concatenation and strips nothing, and §12.6 states the opposite — hyphens are **kept**. The claim was harmless only because nobody had implemented it; it was precisely the kind of statement a future normalisation helper would be written against, and following it would have produced option names that read nothing, silently, for every multi-word page. The sibling `roci_get_setting_raw()` docblock had always described the parameter correctly. Corrected to state that hyphens are preserved, with `pages/page-tide-weather.php` → `tide-weather` → `{prefix}_page_tide-weather` as the worked example. No executable line in the file changed.

PHP only: no SCSS, no JavaScript, no `dist` rebuild and no Build-repo counterpart. MINOR: additive — one new template, one new include, two new `roci_` functions and one new filter, with no change to any existing signature and no front-end rendering change on any site.

## [6.0.0] — 2026-08-02
Flip `respond()` to **mobile-first** and **rename its tiers to the network standard `sm`/`md`/`lg`/`xl`**: all four tiers are now `min-width`, `phone`/`tab-port`/`tab-land`/`big-desktop` become `sm`/`md`/`lg`/`xl`, and the parent's four `u-` utility call sites are inverted to mobile-base/desktop-enhanced. `abstracts/_mixins.scss` goes 1.0.0 to 2.0.0.

**MAJOR because `respond()` is part of the child-theme API surface and its meaning has inverted.** A block that previously *narrowed* a desktop base now *widens* a mobile base, which is close to the opposite. Read the next paragraph before planning any child work.

**The break is inert downstream. No child is affected by this release.** No child `@use`s the parent's Sass — each child Build repo is a separate compilation unit with no `loadPaths`, no `includePaths` and no symlink, so Sass constructs cannot cross the repo boundary at all. (CSS classes can and do, via the enqueued stylesheet; Sass cannot.) Two children each carry their own physical copy of `_mixins.scss` and keep compiling exactly as before. A third has no copy, never calls `respond()`, and already writes mobile-first raw media queries.

A network crawl before this change counted **238 `respond()` occurrences: 234 call sites in one child, 4 in this theme, 0 in the other two.** One child's 9 hits are all inside comments and a placeholder mixin whose breakpoint names and values had already diverged completely from this one. So a major bump here touches **zero child sites**, and each child migrates on its own schedule.

**The one rule that cannot be relaxed:** within any repo, the mixin and its call sites must flip in the same commit. A flipped mixin with unflipped callers inverts every breakpoint on that site at once — there is no safe intermediate state.

### What changed

**Before** — `phone` / `tab-port` / `tab-land` were `max-width` 36/48/64em and only `big-desktop` was `min-width` 90em. The mixin **mixed directions inside itself**, the classic overlap-bug generator, and it was why any "from tablet up" rule had to be written as declare-then-reset: no upward tier existed below 90em. The two `-md` utilities did exactly that, and their own comment apologised for it.

**After** — `min-width` 36/48/64/90em as `sm`/`md`/`lg`/`xl`. Same `@if`/`@else if` structure, same `@error` on unknown names. The `xl` tier's value and direction are unchanged; it was already `min-width: 90em`.

### Why the rename shipped with the flip rather than after it

Device names were survivable under `max-width`, where `respond(phone)` genuinely meant "on phones". Under `min-width` the identical call means **"576px and up"** — nearly the opposite of how it reads, and a trap that gets more expensive with every call site added. `sm`/`md`/`lg`/`xl` carry no device claim and cannot be misread that way.

Doing it in the same release also converts a silent-wrong-behaviour failure into a build failure: every old tier name is now an unknown breakpoint, so a stale `respond(tab-port)` left anywhere hits the `@error` instead of quietly compiling against a flipped direction.

**The rename changes no CSS.** Values and directions are untouched — only the labels moved. Verified by diffing the pre-rename and post-rename compiles: byte-identical.

⚠ **Name collision to know about.** One child's placeholder mixin already uses `lg`/`md`/`sm`, and they mean the opposite — `max-width`, in px, at 1199.98 / 991.98 / 767.98. So `respond(md)` now compiles in both repos and means "768px and up" here versus "991.98px and down" there. That file documents itself as an unverified guess made when the parent was unreachable, and it has zero real call sites, so replacing it wholesale is cheap today and gets more dangerous the longer the collision stands.

The four call sites in `base/_utilities.scss` all invert cleanly:

| Class | Before | After |
|---|---|---|
| `.u-row` | base `row` · `column` ≤48em | base `column` · `row` ≥48em |
| `.u-col-half` | base `50%` · `100%` ≤48em | base `100%` · `50%` ≥48em |
| `.u-justify-end-md` | base `flex-end` · `flex-start` ≤48em | base `flex-start` · `flex-end` ≥48em |
| `.u-text-right-md` | base `right` · `left` ≤48em | base `left` · `right` ≥48em |

**Rendered output is identical at every width except exactly 48em/768px.** Both the old `max-width` and the new `min-width` tiers are inclusive, so a viewport at precisely that width matched the small branch before and matches the large branch now — a one-pixel shift at one breakpoint, accepted deliberately. It is the same class of divergence already documented in `CLAUDE.md` §18.2 for the old mixin. Preserving it byte-exactly would need `min-width: 48.0625em`, which would put an off-number into every child migration that follows.

The base values on the two `-md` utilities are stated **explicitly** rather than left to their initial values, because `text-align` inherits and the old code explicitly forced `left` below the breakpoint — dropping it would let an ancestor's `center` leak through where it previously could not.

**Consequence for the child migrations.** With the names moved too, a child's migration is no longer a name-for-name mapping but a two-part rewrite per repo — invert the base/override relationship **and** rename the tier, in one commit. One child is the bulk of it at 234 call sites: 130 `phone` → `sm`, 73 `tab-port` → `md`, 27 `tab-land` → `lg`, 4 `big-desktop` → `xl`. The compensation is that a half-done migration cannot ship silently — an un-renamed call is an unknown breakpoint and fails the build.

Compiled `dist/css/style.css` goes from 2,892 to 2,911 bytes, the growth being `.u-row`'s now-explicit `flex-direction: column` base. The four `@media (max-width: 48em)` blocks it previously emitted are now `@media (min-width: 48em)`, and **no `max-width` query remains anywhere in the parent's stylesheet**. `html { font-size: 62.5% }` is untouched and still flat, so the v4.0.0 root flatten is unaffected and children inheriting the root see no change.

SCSS only: no PHP, no JavaScript. Companion Build-repo commit carries the two SCSS sources. MAJOR: breaking change to a child-theme API surface, with a verified blast radius of zero on all three current children.

## [5.11.2] — 2026-07-31
Fix stale line reference in `roci_brand_palette()` docblock (`_variables.scss` :65 → :84); no behavior change.

`inc/theme-settings/settings-register.php` cited `abstracts/_variables.scss:65` as the declaration site of `$color-primary` — the value `roci_admin_brand_accent()` falls back to when the palette's PRIMARY slot is unfilled. The actual declaration is at `_variables.scss:84`; line 65 sits inside the Phase 6 retirement prose above it. The surrounding claim was correct and is unchanged — that variable does compile into both `--folders-highlight` (admin) and `--color-action` (front end) — only the line number had drifted. Comment-only: no code, no signature, no behaviour change, and nothing recompiled. `settings-register.php` goes 1.5.1 to 1.5.2.

Companion Build-repo commit (no version here) corrects the same class of drift in three SCSS docblocks that described a per-child Sass override of `--folders-highlight`. That mechanism was never viable — Sass does not cross the repo boundary, each child Build repo being a separate compilation unit with no `loadPaths` — and it is superseded by the PHP inline-style bridge in `inc/folders/branding.php`, which overrides the token at runtime from `get_option('roci_design')['color-primary']` on `admin_enqueue_scripts` priority 20. `$palette-gray-700` and `$palette-black` were annotated as reserved rather than removed. `gulp build` confirmed `admin-folders.css` and `style.css` byte-identical, so no `dist` rebuild ships with this release. PATCH: documentation only, no new API, and no front-end rendering change on any site.

## [5.11.1] — 2026-07-30
Fix #12 REST gate that never fired in 5.11.0 (handler-methods shape mismatch); anonymous folder-taxonomy reads are now actually blocked.

**State of things during 5.11.0: the gate that release shipped did nothing at all.** Anonymous callers could still read the full folder tree at `/wp-json/wp/v2/roci_media_folder`, and the page and post trees with it, for the entire time 5.11.0 was live. Verified by `curl` before and after. The exposure itself is older than that release — it has existed since the three taxonomies were first registered with `show_in_rest => true`, because `public => false` does not restrict the REST API — so the honest summary is that **the hole was open continuously from the taxonomies' original registration through 5.11.0 inclusive**, and 5.11.1 is the first release that actually closes it.

The defect was one line, in the guard that decides whether a route handler is a read. It tested `empty( $handler['methods']['GET'] )`, which is only correct once WordPress has normalised a handler's methods into `array( 'GET' => true )`. At the `rest_endpoints` stage the value can still be the raw argument passed to `register_rest_route()` — the `WP_REST_Server::READABLE` constant, a plain string such as `'GET'`, or a comma string such as `'GET, POST'`. Indexing a string by `'GET'` does not evaluate the way the array form does, so the guard's `continue` fired for every handler on every route, nothing was ever wrapped, and the original permission callbacks were left exactly as core registered them.

What makes this worth recording rather than just fixing is **how** it failed: silently, and in the direction of appearing to work. Nothing errored, nothing warned, nothing logged. The filter ran, the loops ran, the routes matched, the function returned a complete endpoint array, and every visible sign said the gate was installed. Only the thing it was supposed to prevent still worked. That is the same failure shape as v5.10.3's overlay, where stripping a pseudo-element's colour left a transparent box still generating and still painting a band — source that reads correct, runtime that is not. The lesson both share: **a change whose whole purpose is to stop something must be verified by attempting the thing, not by reading the diff.**

5.11.1 normalises the detection across all three shapes: `stripos` for the string forms, and for arrays a check that accepts both `array( 'GET' => true )` and a plain list `array( 'GET', 'POST' )`, with anything else treated as not-a-read. Everything else in the gate is byte-identical and deliberately so — the capability is still checked before delegating to the original callback so single-term reads cannot leak term existence, writes are still untouched because only GET handlers are wrapped, the route boundary guard is unchanged, and `rest_base` is still derived from the taxonomy object rather than assumed from the slug. `show_in_rest` remains true; the route stays available to authenticated callers and to the block editor.

`taxonomies.php` goes 1.7.0 to 1.7.1. `folders.php` is untouched at 2.15.0 — the #6 remnant fix it carried in 5.11.0 was correct and unaffected, since that one changes registration args rather than filter behaviour and needed no runtime wrapping to take effect. PHP only: no JavaScript, no SCSS, no `dist` rebuild and no Build-repo counterpart. Closes bug #12, for real this time, and the acceptance test is the **anonymous single-term read** returning 401 rather than the collection route alone. PATCH: one guard normalised, no new API, no signature change, and no front-end rendering change on any site.

## [5.11.0] — 2026-07-30
Gate folder taxonomy REST reads behind `upload_files` (closes anonymous folder-tree exposure); child CPT folder taxonomies now register `public => false`. All three folder taxonomies register `show_in_rest => true` alongside `public => false`, and the second of those does not restrict the first. `public` governs front-end query and archive behaviour; REST read access is decided by `WP_REST_Terms_Controller`, which applies a capability test only when the request asks for `context=edit` and returns true for the default `context=view`. The practical effect was that anyone at all could read the entire folder tree at `/wp-json/wp/v2/roci_media_folder` without authenticating, along with the page and post folder trees. Confirmed live. `show_in_rest` stays TRUE and that is deliberate: withdrawing the route would also withdraw it from authenticated callers and from the block editor, which is a larger change than the problem needs. Instead a `rest_endpoints` filter in `inc/folders/taxonomies.php` wraps the READ permission callbacks on those routes to require `upload_files`, which is the honest question here — may this user touch media at all — covering administrators today and any future editor or author with media access while excluding subscribers. Four details in that filter are load-bearing rather than stylistic. The capability is checked BEFORE delegating to the original callback, because on the single-term route the original check can distinguish a nonexistent term from an existing one, so running it first would leak term existence to a caller not allowed to know. Only handlers whose methods include `GET` are wrapped, so create, update and delete keep the `manage_terms` and `edit_terms` checks core already applies — writes are untouched by construction rather than by intention. The route prefix is derived from the taxonomy object's `rest_base` rather than assumed from the slug, because `roci_register_folder_type()` merges arbitrary taxonomy args and a child could set one, which a hardcoded slug would silently fail to gate. And routes are matched by prefix with a boundary guard rather than by exact key, so the id route is covered without hardcoding core's ID regex while `/wp/v2/roci_post_folder` still cannot match a hypothetical `/wp/v2/roci_post_folders`. Two alternatives were rejected on evidence. The `rest_{$taxonomy}_query` filter runs after the permission check, so the best it could return is a 200 with an empty array, and it never fires for single-term reads — an anonymous caller could have walked the tree by ID while the collection route looked fixed, which is worse than not fixing it. Subclassing through `rest_controller_class` is the most idiomatic layer and remains the escalation path, but it means a new class and three registration edits for what one filter achieves, and it couples the theme to a core class signature that moves between releases. The gate is driven by a new public helper, `roci_get_folder_taxonomies()` in `inc/folders/folders.php`, which returns `roci_media_folder` plus every registry-registered CPT folder taxonomy — so any CPT a child opts in through `roci_register_folder_type()` is gated automatically with no per-taxonomy edit. That same merge expression is currently inlined at five other call sites in `counts.php`, `create.php` and `order.php`; those are deliberately left alone, and converging them is its own change. Nothing in this theme consumes these terms over REST — every folder data path is either `wp_localize_script()` or `admin-ajax.php`, and a nine-pattern grep across `inc/folders/` finds no REST touchpoint at all — so blocking anonymous reads removes no functionality the theme depends on.

Also in this release, the surviving half of bug #6: `roci_register_folder_type()`'s taxonomy defaults omitted `'public'` entirely, and `register_taxonomy()` defaults it to TRUE, so a CPT folder taxonomy registered through that path got a live front-end archive at its query var — strictly worse than the three explicit registrations, which were corrected to `public => false` in `taxonomies.php` v1.6.1 when this path was missed. `'public' => false` is now in those defaults.

**BEHAVIOUR CHANGE — read twice before deploying to a site with child folder CPTs.** Any child CPT folder taxonomy already registered through `roci_register_folder_type()` **loses its front-end archive** when this deploys. That is the intended #6 remnant fix rather than a side effect, and it is a change to the default args of a **public API**, not an internal one. Blast radius is **zero today** — neither current child registers a folder CPT, so nothing on any live site changes. A future child that wants the archive back must pass `'public' => true` explicitly through `$taxonomy_args`, which the merge already supports.

`taxonomies.php` goes 1.6.1 to 1.7.0, `folders.php` 2.14.0 to 2.15.0. PHP only: no JavaScript, no SCSS, no `dist` rebuild and no Build-repo counterpart. Closes bug #12 and the #6 remnant. MINOR: adds the public helper `roci_get_folder_taxonomies()` and changes the default args of `roci_register_folder_type()`; admin and API scope only, with no front-end rendering change on any site.

## [5.10.4] — 2026-07-30
Remove leftover full-tile overlay on media thumbnails in bulk select mode; selected items show a brand-color frame. v5.10.3 moved the selected indicator onto the image and stripped the wash and the border off the `.attachment::after` overlay, leaving that pseudo-element with a transparent border and no fill on the assumption it would then draw nothing. It did not. A transparent border still generates a box, and in select mode that box rendered as a visible full-cover band across every tile — the "giant checkbox" the bug was originally reported as, surviving the release meant to remove it. Confirmed live, and the compiled rule was checked for the `display:none` byte after recompiling rather than trusted to have shipped, because a transparent-but-live rule is exactly the kind of thing that looks fixed in source and is not fixed on screen. The overlay is now `display: none`. Its declarations stay in place rather than being deleted: the geometry is the reserved hook for any future full-tile state such as hover, drag-over or disabled, the transparent border reserves the space so adding a colour later cannot shift layout, and the transition is already declared there — so re-enabling is a one-line delete, and the whole rule can go if no such state is ever wanted. Nothing depended on the layer it removes: the `z-index: 2` overlay sat above the thumbnail in stacking order, but the corner badge is drawn on `::before` at `z-index: 3` and the selected frame is core's own `.thumbnail::after`, so neither is affected, and no other rule in the sheet and no line of the folder JS referenced it. The selected state is now exactly two marks and nothing else — a frame on the image and a tick in the corner. The frame also goes from 2px to 3px in `--folders-highlight`, which reads more clearly against busy photography and remains layout-neutral because it is an inset box-shadow painted inside core's existing box rather than a border that would add to it. The `::before` badge, the `.check` `display:none` from v5.10.2 and the `select-mode-toggle-button` suppression that open bug #3 tracks are all untouched and verified byte-identical in the compiled output. Compiled `admin-folders.css` goes from 16,694 to 16,707 bytes; `style.css`, `admin-brand-scheme.css` and all eight page bundles recompiled byte-identical. `_admin-folders-bulk.scss` goes 1.4.0 to 1.4.1 in the Build repo (companion commit). No JavaScript, no PHP. Closes bug #13, which took three releases because each earlier reading identified a different element as the culprit — the full-width core `.check` band in v5.10.2, the full-tile wash in v5.10.3, and this overlay box, which was the last thing still painting across the tile. PATCH: admin-only, one declaration added and one value changed, no new API, and no front-end rendering change on any site.

## [5.10.3] — 2026-07-30
Selected media thumbnails now show a brand-color frame around the image instead of a full-tile color wash. Selecting an item in bulk mode painted an 18% brand-colour wash across the entire tile, plus a 2px brand border at the tile's outer bounds, both drawn by the parent's `.attachment::after` full-cover overlay. Reading it back against what the control is meant to say: a wash over the whole tile states "this tile is a control that is currently on" rather than "this image is selected", and it was the visual that made the selection affordance ambiguous in the first place — the same confusion that ran through the earlier readings of this bug, where a full-tile treatment kept being described as the checkbox. The indicator moves to the image itself. Selected items now recolour core's own thumbnail frame — `.wp-core-ui .attachment .thumbnail::after`, the 1px inset box-shadow WordPress already draws tight around every thumbnail image — to a 2px inset shadow in `--folders-highlight`. That is the primary brand token, declared in `_folder-tokens.scss` and filled per site at runtime by `inc/folders/branding.php` from the PRIMARY slot of `roci_brand_palette()`, so the frame matches the corner badge, the sidebar active state and the rest of the Fauxlders UI on every child without a recompile. Overriding with inset `box-shadow` rather than switching to `border` is deliberate and load-bearing: core draws that frame as an inset shadow, and a border on the same element would add 2px to its box and nudge the image inside its tile, so a state change would move layout. An inset shadow paints inside the existing box and cannot. No `!important` is used or needed — core's selector is (0,3,1) and this one is (0,5,2), so it wins on specificity whichever sheet the browser loads last, which matters because there is no ordering guarantee between `admin-folders.css` and core's `media-views.css`. The `.roci-is-selected ::after` block is removed rather than trimmed. Dropping only the `background-color` would have left the brand border at the tile's outer bounds, which is the same outer-frame look this release is moving away from, so the `border-color` went with it. The base `.attachment::after` rule is deliberately KEPT even though it now draws nothing: its border is transparent and it has no fill, and it is the reserved hook for any future full-tile state such as hover, drag-over or disabled. The transparent border reserves the space so adding a colour later cannot shift layout, and the transition is already declared on it. It is documented in place as removable if no such state is ever wanted. The corner checkmark badge is untouched, so selection still reads as two marks rather than one: a frame on the image and a tick in the corner. Also untouched and verified byte-identical in the compiled output: the `.check` `display:none` from v5.10.2, and the `select-mode-toggle-button` suppression that open bug #3 tracks. The new rule is scoped inside `body.roci-bulk-mode` like everything else in that block, so it inherits the three gates that keep these styles off other screens — the body class, `folders-bulk.js`'s `upload.php` self-exit, and the grid-only toolbar view — which matters because `admin-folders.css` has loaded on every screen with a `wp.media` modal since v5.7.1. Compiled `admin-folders.css` goes from 16,746 to 16,694 bytes; `style.css`, `admin-brand-scheme.css` and all eight page bundles recompiled byte-identical. `_admin-folders-bulk.scss` goes 1.3.1 to 1.4.0 in the Build repo (companion commit). No JavaScript, no PHP. Completes bug #13. PATCH: admin-only, selected-state styling only, no new API, and no front-end rendering change on any site.

## [5.10.2] — 2026-07-30
Hide redundant full-width core checkbox band on media thumbnails in bulk select mode. In Fauxlders select mode on `upload.php`, WP core's per-item `.check` button rendered as an unstyled full-width band across the top edge of every thumbnail. Nothing in this theme sized it: an exhaustive sweep of the compiled parent CSS found seven `.attachment` rules in total and not one touching `.check`, `.media-modal-icon` or any `input`, and the parent alters no grid-item markup — `folders-bulk.js` only toggles a class and an attribute, and `folders-dragdrop.js` overrides `attributes()` and `events` but neither `template` nor `render`, so the item's inner HTML is entirely core's. The band is core's own control left in its default state, because Fauxlders never enters core's select mode and therefore never triggers the conditions core styles that button for. The button is redundant rather than merely misplaced, which is why it is hidden rather than resized. Fauxlders makes the whole `<li>` the control: core's `wp.media.view.Attachment` attributes give the li `role="checkbox"` and `tabindex="0"`, `toggleAttachment()` maintains `aria-checked` on it, and selection is drawn by the `::after` ring and tint plus the `::before` corner badge — so the button communicates nothing that is not already on screen and offers no interaction the item does not already provide. One declaration, `display: none`, scoped inside the existing `body.roci-bulk-mode .attachments .attachment` block. Nothing breaks by hiding it, and both paths were verified rather than assumed. Pointer selection runs through a capture-phase listener matching `e.target.closest( '.attachment' )`, so a click anywhere on the item — including the area the band occupied — still toggles. Keyboard selection is Space against `document.activeElement.closest( '.attachment' )`, which resolves to the li whether or not a descendant holds focus. There is no accessibility regression: the role, the state and the focusability all live on the li, so this removes only the button's own redundant `screen-reader-text`, and taking it out of the tab order drops a duplicate stop rather than a route to anything. Worth recording as an invisible dependency: that li `role` and `tabindex` survive only because `folders-dragdrop.js` merges core's `attributes()` rather than replacing it, so if that override ever stops merging, hiding this button would become a real accessibility regression. The rule is deliberately scoped inside `body.roci-bulk-mode` rather than written against `.check` directly — `admin-folders.css` has loaded on every screen with a `wp.media` modal since v5.7.1, and an unscoped `.check` rule would reach all of them, which is the same class of defect already tracked against the unscoped `select-mode-toggle-button` suppression in this file. The `::after` tint, the `::before` badge and that suppression rule are all untouched and verified byte-identical in the compiled output. Compiled `admin-folders.css` goes from 16,681 to 16,746 bytes; `style.css`, `admin-brand-scheme.css` and all eight page bundles recompiled byte-identical. `_admin-folders-bulk.scss` goes 1.3.0 to 1.3.1 in the Build repo (companion commit). No JavaScript changed. Closes bug #13 in the standing log. PATCH: one CSS declaration, admin-only, no new API, and no front-end rendering change on any site.

## [5.10.1] — 2026-07-30
Bulk Move panel now uses fixed positioning so it's no longer hidden behind the upload dropzone; dismisses on scroll/resize. With the upload dropzone open on `upload.php`, entering bulk-select mode and clicking Move opened the destination panel upward and behind the dropzone. Two mechanisms were stacked and only one was a bug. The upward flip was correct: `openMoveDropdown()` measures the space below the button and flips when there is not enough, and an open dropzone pushes the action bar far enough down the page to trip that test. The occlusion was the real defect, and it was not a z-index that lost a fair fight. The panel was `position: absolute` against `.roci-bulk-move-wrap`, which sits inside `.attachments-browser` in WP core's media-frame chain, so its `z-index: 10000` was resolved INSIDE an ancestor stacking context and never competed with the dropzone at all — a capped z-index cannot beat a sibling of the element that caps it, whatever value it carries. Devtools confirmed the panel rendering at its full 321px, painted underneath rather than clipped, which is what ruled out the overflow-ancestor explanation and selected this fix over the alternatives. The panel moves to `position: fixed`, which takes it out of that chain and resolves its z-index against the viewport, where 10000 wins. z-index is deliberately UNCHANGED rather than inflated: it has to clear core's dropzone layer and it has to stay below `.roci-modal-backdrop` at `100010`, or an open Move panel could paint over the bulk-delete confirmation dialog the Delete button in this same action bar raises. The node is NOT portaled to the document body — it stays inside the action bar, so the outside-click, Escape, Cancel and toggle handlers keep working untouched, since all of them test `moveDropdown.contains( e.target )`, which positioning does not affect. Because fixed offsets are viewport-relative, the static `top`/`right`/`bottom` in the SCSS are removed and `openMoveDropdown()` writes `top` and `left` inline on every open, computed from the button's `getBoundingClientRect()` with no scroll offset added, right-aligned to the button as `right: 0` previously achieved, and clamped so neither axis can run off screen. The `--above` modifier loses its CSS rule because a static offset would override the inline coordinate and re-break the upward case; the JS still toggles the class as a state marker and it stays useful in devtools, but nothing keys off it. Three latent defects in the flip logic are fixed as a consequence rather than separately. The threshold was a hardcoded `320` duplicating `max-height` from the SCSS with nothing linking the two, and being the maximum it flipped short panels that would have fitted; it now measures the panel's real `offsetHeight`. `window.innerHeight` was the wrong reference frame for an absolute panel inside the media frame's own scroll region and is the correct one now that the panel is fixed. And when neither side has room the panel now takes the roomier side instead of blindly flipping up into a space just as inadequate. Fixed panels do not travel with their button, so the panel dismisses on scroll and resize rather than repositioning — standard dropdown behaviour and cheaper than a reposition loop. The scroll listener is CAPTURED on `document`, because the media frame scrolls an inner container and scroll events do not bubble from an element to `window`, so a bubble-phase window listener would never fire. It explicitly ignores scrolls originating inside the panel: `.roci-bulk-move-list` is `overflow-y: auto` and a capturing listener sees its events too, so without that guard scrolling the folder list would have dismissed the panel — a worse bug than the one being fixed. Both listeners attach on open and detach on close with the capture flag matched, and `closeMoveDropdown()` clears the inline coordinates so no stale position can flash before the next open recomputes them. `.roci-bulk-move-wrap` keeps `position: relative`: it is no longer the positioning context but removing it is unrelated scope. Compiled `admin-folders.css` goes from 16,778 to 16,681 bytes; `style.css`, `admin-brand-scheme.css` and all eight page bundles recompiled byte-identical. `_admin-folders-bulk.scss` goes 1.2.0 to 1.3.0 in the Build repo (companion commit), `folders-bulk.js` 1.4.4 to 1.5.0. Closes bug #2 in the standing log, whose "renders behind photos" report was this same rule observed without the dropzone precondition recorded. PATCH: admin-only, one positioning strategy changed, no new API, and no front-end rendering change on any site.

## [5.10.0] — 2026-07-30
Upload picker's Fauxlder dropdown now refreshes when a new folder is created, instead of staying stale until page reload. The "Upload to fauxlder" `<select>` in the upload dropzone is built once by `dist/js/folders/upload-picker.js` from the `rociUploadPicker.folders` array `wp_localize_script()` hands it at page load, and nothing ever re-read that array. The create path already broadcasts `roci:folderCreated` and already refreshed four other surfaces off it — the Backbone modal filter, the list-view and CPT filter selects, the New Fauxlder modal's own parent picker, and the sidebar tree — but this picker subscribed to nothing, so it alone stayed stale until the screen was reloaded. Worth separating from v5.9.0, because the two read as the same defect and are not: that release added a `render()` to `RociMediaFolderFilter`, which repaints `#roci-media-folder-filter`, a Backbone `AttachmentFilters` subclass fed by `rociMediaFolders.terms`. This is a different DOM control, in a different file, reading a different global, for a different purpose — assignment rather than filtering — and `render()` writes only into its own view's element, so it never reached this one. On the PHP side the inline list builder inside `roci_upload_picker_enqueue()` is extracted into `roci_get_upload_picker_folders()` in `inc/folders/upload.php`, now the single source for that list, and `roci_ajax_create_folder()` ships it on the create response under a new `picker_folders` key. A separate key rather than a reuse of what the response already carried, for two independent reasons. The existing `options` value bakes `" (n)"` counts and em-dash depth indentation into its labels because it feeds the tree-shaped choosers, and this picker is flat, countless and un-indented. And `term => name` is deliberately the RAW ENCODED column value — it is not a display path and its only consumer reads the parent id — so handing it to `upload-picker.js`, which escapes what it receives with its own `escapeHtml()` before an `innerHTML` write, would have rendered `&amp;amp;` and re-opened the v5.7.0 defect class. `roci_get_upload_picker_folders()` decodes through `roci_folder_display_name()`, which is the whole reason the picker reads this key and neither of those. The key is added only when the created taxonomy is `roci_media_folder`: the picker does not exist on CPT list screens, so a page or post folder creation ships no picker payload and pays for no term query, and the listener no-ops on the absent key. On the JS side `admin-folders.js` builds the `roci:folderCreated` detail explicitly rather than forwarding the whole response, so `picker_folders` had to be added to it — a one-key addition with nothing else in that handler moved. `upload-picker.js` gains `rebuildPickers()`, which repopulates every rendered select from the new list, and two details there are load-bearing. It reassigns the module's CLOSURE `folders` variable rather than `window.rociUploadPicker.folders`, because the module captured a copy of that array at the top of its IIFE and every builder reads the capture, so writing the global alone would have changed nothing on screen. And it rebuilds the option list IN PLACE rather than calling `injectPickers()`, which early-returns on any dropzone already holding a `.roci-upload-picker` and would therefore have left the stale select exactly as it found it. The option markup moves into `buildPickerOptionsHTML()`, shared by first paint and the rebuild so the two cannot drift. The current selection is preserved across the rebuild, and the restore is guarded on the option still existing rather than copying `rebuildSelect()` in `admin-folders.js` unconditionally: assigning a `<select>` a value with no matching option sets `selectedIndex` to `-1` and renders the control blank, so a miss falls back to the "— No fauxlder —" sentinel instead, and the match is found by iterating `sel.options` rather than through a `querySelector` so the stored value is never interpolated into a selector. If a selection ever does fail to survive, `updateAllUploaders( 0 )` clears `roci_target_folder` from the Plupload params, because setting `.value` programmatically fires no `change` event and the visible control would otherwise reset while the uploader still targeted the old folder — the shape of open bug #8. That path is unreachable on a create, where the list only grows, and is held for the case where it is not. Deliberately NOT addressed: the bulk Move panel carries the identical stale-on-create gap in its own `rociFoldersBulk.terms` snapshot, and `folders-bulk.js` is untouched by this release. `upload.php` goes 2.8.17 to 2.9.0, `create.php` 1.9.2 to 1.10.0, `upload-picker.js` 2.8.8 to 2.9.0, `admin-folders.js` 1.2.5 to 1.3.0. No SCSS and no Build-repo counterpart — these `dist/js` files are hand-authored rather than compiled, and `roci_asset_version()`'s `filemtime()` cache-bust fires on the save. Closes bug #7 in the standing log. MINOR: adds the public helper `roci_get_upload_picker_folders()` and one new AJAX response field, admin-only, with no front-end rendering change on any site.

## [5.9.3] — 2026-07-30
Bulk delete now decrements folder counts (All Files + per-folder/Unassigned) instead of leaving them stale until a manual refresh. Deleting twelve files out of Unassigned left the sidebar reading All Files 110 and Unassigned 13 until the screen was reloaded, at which point both corrected to 98 and 1. The cause was a mismatch between two Backbone operations rather than anything in the counts themselves. There is already a working delete-count path: `folders-sidebar.js` patches `wp.media.model.Attachment.prototype.destroy`, captures the attachment's `roci_media_folder` terms before the original runs, and decrements All Files plus each captured folder in `handleAttachmentDeleted()` once the request resolves. `performBulkDelete()` in `dist/js/folders/folders-bulk.js` never enters it, because it posts to `roci_bulk_delete_attachments` directly and then clears the grid with `delLibrary.remove()` — a collection remove, which detaches the model and fires no `destroy` — so the patch was bypassed and every badge kept its page-load value. Worth being precise about the scope this narrows to: the defect was never delete-wide. Single-item delete through the attachment-details "Delete permanently" link goes through `model.destroy()`, hits the patch, and has always updated correctly; only the bulk path was silent, and the distinguishing factor is `Collection#remove` versus `Model#destroy` rather than delete versus move. The fix adds `captureAttachmentFolders()`, which reads the `roci_media_folder` int array that `roci_expose_attachment_folder()` (`inc/folders/taxonomies.php:143-148`) puts on every attachment model through `wp_prepare_attachment_for_js` for exactly this purpose, and `performBulkDelete()` now builds an `id => terms` map from it BEFORE `xhr.send()` rather than inside `onload`. Capturing up front is load-bearing twice over: the response carries no term data at all, since `roci_ajax_bulk_delete_attachments()` returns only `deleted` and `failed`, and the success handler detaches those same models from the library a few lines further down, so membership has to be resolved while it is still guaranteed readable. It also mirrors the pre-mutation capture the `destroy` patch itself performs, keeping the two delete paths reasoning the same way. The decrement block sits in the success handler between `deletedIds` and the existing grid removal, and mirrors the bulk-move block at `folders-bulk.js:559-581` with one addition: `rociDecrementSidebarCount( '__all__' )` fires once per deleted item, which is the half a move correctly omits, because a move changes which folder holds a file and a delete changes how many files exist. Each captured term is then decremented, or Unassigned when the item carried none. It iterates `deletedIds` rather than the submitted `ids`, so a partial failure cannot decrement a file that survived — the endpoint allows partial success by design and returns both arrays. Every call stays behind a `typeof === 'function'` guard, matching how the move path reaches these same exported helpers. Two things are deliberately NOT done. `rociForceLibraryRefresh()` is not called: it has been an empty function since v2.9.7 and its two existing call sites in `handleAttachmentDeleted()` are already dead. And no server recount is requested, because none exists — every count in this subsystem is optimistic DOM arithmetic on the rendered `(n)` string, and `roci_maybe_recount_folder_terms()` is a one-shot option-gated migration rather than a callable endpoint. One limitation is accepted rather than overlooked: an un-hydrated model reads as an empty term array and therefore decrements Unassigned instead of its real folder. The URL and `library.props` fallback that `handleAttachmentDeleted()` carries for that case was not copied here, because in the grid the models always arrive hydrated from `query-attachments` and a filter-context fallback would guess wrong on a mixed selection deleted from All Files view — trading a case that does not occur for one that does. `decrementSidebarCount()` floors at zero, so any miscount degrades quietly rather than rendering a negative, which is a safety net and not a strategy. Also still open and unchanged: the filter dropdown's option counts stay stale after a bulk delete AND after a bulk move, because `decrementDropdownOption()` is module-private in `folders-sidebar.js` and only the sidebar-badge helpers are exported; widening that export is deferred rather than smuggled into a fix for the badges. The grid removal loop and `exitSelectionMode()` are untouched — thumbnails already disappeared correctly and only the counts were missing. `folders-bulk.js` goes 1.4.3 to 1.4.4. No PHP, no SCSS, and no Build-repo counterpart: this `dist/js` file is hand-authored rather than compiled, and `roci_asset_version()`'s `filemtime()` cache-bust fires on the save. Closes bug #14 in the standing log. PATCH: additive to one handler, admin-only, no new API, and no front-end rendering change on any site.

## [5.9.2] — 2026-07-28
Sort the Add Media upload picker by the folder name the user actually sees, closing the last chooser still ordering on the raw database column. `roci_upload_picker_enqueue()` in `inc/folders/upload.php` passed `orderby => 'name'` and `order => 'ASC'` to `get_terms()`, which sorts `wp_terms.name` — and per v5.7.0 that column stores names HTML-encoded, so a folder an admin named "Logo & Branding" is written as "Logo &amp; Branding" and MySQL ordered it by the literal characters of `&amp;`, filing it under "a" rather than beside the `&` on screen. The sort args are dropped and a flat `usort()` over `roci_folder_display_name()` with `strnatcasecmp` runs between `get_terms()` and the existing build loop, inside the `is_wp_error()` guard that was already there. The comparison is byte-identical to `roci_sort_folder_children_alphabetically()` (`inc/folders/folders.php:117-127`) so the two sorts cannot drift: same helper, same comparator, case-insensitive, and "Fauxlder 2" ahead of "Fauxlder 10". That shared helper is deliberately NOT called here, and the reason is its signature rather than its criterion — it takes a `parent_id => WP_Term[]` map by reference and mutates buckets in place, so reusing it would have forced this picker to bucket by parent and then walk the map depth-first to flatten it again. This picker is flat by design: `dist/js/folders/upload-picker.js` iterates the localized array and emits one `<option>` per entry with no depth, no em-dash indent, and no hierarchy signal, so a depth-first walk would have regrouped children under their parents and changed the rendered order well beyond alphabetizing it. It would also have inherited that walk's documented silent-drop of terms whose parent is absent from the result set (`inc/folders/filters.php:328-329`), where the current flat loop drops nothing. Sorting the term list directly keeps the output shape, the folder set, and the count exactly as they were — only the order moves. Unlike the three builders v5.8.0 corrected, this one never merged `roci_get_folder_order_query_args()`, so it carried no `meta_key` and therefore no INNER JOIN on `termmeta`: the hidden-folder defect that release fixed did not exist here, and removing the sort args removes a plain `ORDER BY` and nothing else. No folder appears or disappears as a result of this change. The build loop and its decode comment are untouched, which matters because the single-decode invariant runs through them — the sort reads names through `roci_folder_display_name()` but assigns nothing back, so `$term->name` still reaches the array build encoded and is decoded exactly once on the way into `wp_localize_script()`. No JavaScript changed: `upload-picker.js` escapes what it receives with its own `escapeHtml()` before an `innerHTML` write, and that contract depends on the value arriving decoded once, which is unchanged. No SCSS, no `dist` rebuild, and no Build-repo counterpart. `upload.php` goes 2.8.16 to 2.8.17. Closes bug #5 in the standing log. PATCH: ordering only, admin-only, no new API, and no front-end rendering change on any site.

## [5.9.1] — 2026-07-27
Move the Bulk Organize toolbar button from priority `-70` to `-65`, resolving a latent ordering collision in the media grid toolbar. Three views were claiming `-70` at once: WP core's own Bulk Select toggle, which `admin-folders.css` suppresses so Bulk Organize is the single bulk-mode entry point; the Fauxlder filter in `media-folder-filter.js`; and the Bulk Organize button in `folders-bulk.js`. Equal priorities are not ordered by anything declared. Core's `PriorityList.set()` walks the existing views and inserts before the first one of STRICTLY GREATER priority, so a tie falls through to the end of the list and the winner is whichever script called `set()` last — which in turn is whichever script wrapped `AttachmentsBrowser.createToolbar` last, since both files patch it by extending. That makes the rendered order a function of enqueue order rather than of intent, and it would flip silently the first time a dependency or a hook priority moved. `-65` is the smallest change that fixes it: greater than `-70` so the button lands to the right of the filter, which is the intended reading order of `[type -80] [date -75] [Fauxlder -70] [Bulk Organize]`, and still negative so it stays in the secondary toolbar list rather than jumping to the primary section on the right, which a positive value would have done. Worth being plain about what this does NOT do: nothing looks different on any screen today, because the two views never actually coexisted. On `upload.php` the Fauxlder filter is instantiated but never added to the toolbar — `media-folder-filter.js` suppresses it when the sidebar is present, since the sidebar already provides the filtering UI — and off `upload.php` `folders-bulk.js` is not enqueued at all, being scoped to that one screen. The collision was latent with a precise trigger: remove the sidebar from `upload.php`, or widen the bulk enqueue past it, and the two would land in the same toolbar with undefined relative order. This release closes that before it opens rather than after. One tie is deliberately left in place: the Fauxlder filter still shares `-70` with core's Bulk Select toggle, which is harmless by construction because that toggle is hidden by a `display: none` rule in `_admin-folders-bulk.scss`, so a tie against an invisible element has no visible outcome whichever way it resolves. Separating them would mean churning the `-70` slot the filter's own comments document in two places for no rendered gain; if that suppression is ever lifted, the layout needs revisiting anyway. `media-folder-filter.js` is untouched, and note that the per-option `filter.priority` added in v5.9.0 is a DIFFERENT priority system in a different file — that one orders `<option>` elements inside the select via Underscore's `sortBy`, this one orders views inside a toolbar via `PriorityList`. Same word, unrelated machinery; do not consolidate them. `folders-bulk.js` goes 1.4.2 to 1.4.3. No PHP, no SCSS, no build step — this `dist/js` file is hand-authored rather than compiled from the Build repo, whose Gulp pipeline outputs CSS only. The `style.css` bump is the delivery mechanism rather than ceremony here: Git Updater reads only that header to decide an update exists, and `roci_asset_version()`'s `filemtime()` cache-bust cannot fire until the file has actually reached the server. PATCH: one constant changed, no new API, and no rendering change on any screen that already worked.

## [5.9.0] — 2026-07-27
Render the `wp.media` modal Fauxlder filter alphabetically, matching the PHP sort v5.8.0 introduced, with "All Fauxlders" back at the top. v5.8.0 sorted the terms correctly and the two server-rendered choosers — the list-view filter and the New Fauxlder parent select — picked that up immediately, but the modal dropdown did not move at all. The cause was in `dist/js/folders/media-folder-filter.js` rather than in the sort. `buildFolderFilters()` re-keys the term array into a plain object keyed by numeric `term_id`, and core's `AttachmentFilters` builds its option list by mapping over that object (`wp-includes/js/media-views.js`). JavaScript enumerates integer-like own keys in ascending numeric order before any string key, so the PHP order was discarded before it ever reached the DOM: folders rendered in ascending `term_id`, which is creation order, and the `''` sentinel, being a string key, rendered LAST rather than first. Worth recording because it rewrites an earlier assumption — the order everyone had read as a deliberate drag arrangement was never `roci_folder_order` at all on this surface, it was creation order, and the PHP sort was being thrown away rather than never applied. The fix uses the ordering channel core already provides rather than fighting the key enumeration: `buildFolderFilters()` now stamps an incrementing `priority` on each entry as the PHP-sorted array is walked — the sentinel takes `1` so it pins to the top, folders take `2`, `3`, `4` and so on — and core's `sortBy('priority')` reproduces that sequence regardless of how the keys enumerate, because Underscore's `sortBy` is stable and ties break on original index. The counter starts at `1` and must never start at `0`: core reads `filter.priority || 50`, so a falsy `0` would silently become `50` and drop the sentinel into the middle of the folder list. Keys and `props` are deliberately untouched — `change()` looks up `this.filters` by the option value, which is the object key, and `select()` compares `filter.props` against the model with strict `===`, so `term_id` has to stay numeric and the sentinel has to stay keyed to the empty string for both round trips to keep working. Also adds a `render()` method to `RociMediaFolderFilter`, fixing a latent no-op found while tracing the above. Core's `AttachmentFilters` builds its option elements ONLY inside `initialize()` and defines no `render()` of its own, so the inherited `wp.Backbone.View.render()` did nothing here — there is no `template` for it to fill and the options were never registered as subviews for `views.detach()` to see — which made the `activeFilter.render()` call inside `rebuildFolderFilterSelect()` silent: `this.filters` was correctly refreshed after a folder was created or reordered and the visible select never repainted. The new method mirrors core's option-build block so the two paths cannot drift, builds its options with `document.createElement` rather than jQuery because this file's IIFE receives only `wp.media` and WP admin runs `jQuery.noConflict()` so there is no `$` in scope, and uses `textContent` rather than core's `.html()` because folder names arrive decoded from PHP per v5.7.0. It ends by calling `select()` to re-derive the active option from the model: replacing a `<select>`'s options resets it to the first entry, which would otherwise leave the control reading "All Fauxlders" while the model still held a folder filter and the grid stayed filtered on it. It deliberately does NOT re-run `listenTo()` — that model binding is made once in `initialize()`, and repeating it would fire `select()` twice on every change. One consequence worth knowing: because the reorder path now genuinely repaints, dragging folders in the sidebar re-renders the modal dropdown, still alphabetically since the payload is sorted, so the sidebar reorders and the dropdown does not follow it. That is the v5.8.0 split now actually enforced on both paths rather than only on first paint. The sidebar itself is untouched and keeps its `roci_folder_order` drag order. No PHP changed. Single theme-repo change with no build step: this `dist/js` file is hand-authored rather than compiled from the Build repo, whose Gulp pipeline outputs CSS only, and `roci_asset_version()` busts on `filemtime()` so the edit invalidates its own cache. `media-folder-filter.js` goes 1.7.5 to 1.8.0. MINOR: adds a `render()` method to the filter view; admin-only, with no front-end rendering change on any site.

## [5.8.0] — 2026-07-27
Sort the Fauxlder chooser dropdowns A-Z by the folder name the user actually sees, and leave the sidebar tree on its hand-sorted drag order. Three builders change — `roci_get_folder_terms_for_js()` and `roci_render_folder_select_dropdown()` in `inc/folders/filters.php`, `roci_build_folder_options_for_select()` in `inc/folders/create.php` — and between them they feed every folder `<select>` in the system: the `wp.media` modal filter, the Media Library and CPT list-view filters, the New Fauxlder modal's parent picker, and the AJAX rebuild of all of those after a create or a reorder. The split is deliberate rather than incidental. A sidebar is navigated, so a curated order earns its keep there; a select is used to find a folder whose name you already know, and hunting alphabetically through a hand-sorted list of forty folders is the case this release fixes. Adds `roci_sort_folder_children_alphabetically( &$children )` to `inc/folders/folders.php`, which `usort`s the contents of each sibling bucket in a `parent_id => WP_Term[]` map. Sorting happens in PHP and not through `get_terms( orderby => 'name' )`, because of the encoding v5.7.0 documented: WordPress stores term names HTML-encoded, so MySQL would sort `Logo &amp; Branding` by the literal characters of `&amp;` — filed under "a", nowhere near the `&` on screen. Only a PHP sort over `roci_folder_display_name()` orders by what is rendered. It is applied to the children map after bucketing and before the depth-first walk, not inside the walk, for two separate reasons: `roci_walk_folder_terms_depth_first()` is shared with `roci_get_folder_terms_with_depth()`, which feeds the bulk-organize Move dropdown and is out of scope for this release, and that walk emits each bucket in whatever order it is handed, so the map is the only place the order can be decided once. Hierarchy is preserved by construction — the sort reorders the CONTENTS of a bucket and never moves a term between buckets, so parents still nest their children and the depth and em-dash indentation are computed from the unchanged parent map exactly as before. Only sibling order within each level changes. The three builders also stop merging `roci_get_folder_order_query_args()` into their `get_terms()` call, which fixes a real defect rather than merely tidying: that helper sets a `meta_key`, and `meta_key` forces an INNER JOIN on `termmeta`, so any folder missing `roci_folder_order` was silently absent from all three choosers. Nothing guaranteed the meta existed, either — the lazy backfill `roci_maybe_initialize_folder_order()` is called only from `roci_get_folder_tree_html()`, never from the chooser path. Consequence worth knowing before upgrading: a folder that was invisible in these dropdowns will now appear in them. The helper itself is UNCHANGED and still serves the sidebar tree, the bulk Move dropdown and the new-term sibling lookup in `order.php`; only these three callers stop using it. The sidebar is untouched by construction and not merely by intent: it runs its own `get_terms()` and its own renderer, `roci_render_sidebar_tree_level()`, and after an AJAX create its refresh travels on the separate `tree_html` key produced by `roci_get_folder_tree_html()` — so the very response that resorts the selects alphabetically hands the sidebar back in drag order. `create.php`'s builder had to move in lockstep with the select renderer rather than being deferred, because it feeds the AJAX refresh of the same selects that renderer paints at page load: changing only one would have left a dropdown that visibly resorted itself the moment anyone created or reordered a folder. Comparison is `strnatcasecmp`, so case is ignored and "Fauxlder 2" precedes "Fauxlder 10" rather than following it. No JavaScript changed — `media-folder-filter.js` and `admin-folders.js` both iterate the array in the order they are given and neither sorts, so ordering the data server-side is sufficient, and no SCSS or `dist` rebuild is involved. `filters.php`'s walker docblock is corrected for its own accuracy: it asserted that the walk preserved a sort "already applied by get_terms (meta_value_num)", which this release makes false for one of its two callers. MINOR: adds the public helper `roci_sort_folder_children_alphabetically()`; admin-only, PHP-only, with no front-end rendering change on any site.

## [5.7.2] — 2026-07-27
Sit the Fauxlder media filter inline with core's type and date filters in the `wp.media` modal. v5.7.1 made the filter appear in every modal — a Meta Box media or image field on a Theme Settings page, the Insert Media dialog — but it rendered on its own second row and clipped under the modal scroll. All three selects were already siblings: WP's `Toolbar` routes any item with a negative priority into the secondary `PriorityList`, and core's type filter (`-80`), core's date filter (`-75`) and the Fauxlder filter (`-70`, `media-folder-filter.js:168`) therefore share one `.media-toolbar-secondary` container. Nothing was in the wrong place — the container simply had no inline layout outside the Media Library, because the rule that supplies it was written as `.upload-php .media-toolbar-secondary` when `upload.php` was the only screen that could reach it. Adds `.media-frame .media-toolbar-secondary { display: inline-flex; align-items: center }` to `Build/scss/admin/_folder-filter.scss`, above the existing block. `.media-frame` wraps every `wp.media` frame, the modal and the `upload.php` grid alike, so one rule covers both. Two details are load-bearing. The selector carries specificity 0,2,0, identical to the `.upload-php` rule it generalises: un-scoping to a bare `.media-toolbar-secondary` would have dropped it to 0,1,0, and any core rule sitting between those two weights would then have started winning on the one screen that already rendered correctly — a regression on the working case in the name of fixing the broken one. And `inline-flex` rather than `flex` because `flex-wrap` defaults to `nowrap` either way, which is what stops the third select dropping to a second row. The `.upload-php` block is left byte-identical and is now strictly redundant for grid mode; it is kept rather than folded in so this release cannot alter the Media Library, and can be collapsed later once the modal is confirmed. Media Library LIST mode is untouched by construction: it has no `wp.media` frame at all, its dropdown is rendered server-side by `roci_media_folder_filter_dropdown()` on `restrict_manage_posts` into `.wp-filter .alignleft.actions`, and no `.media-frame` ancestor exists for the new selector to match. Compiled `admin-folders.css` goes from 16,701 to 16,778 bytes; `style.css`, `admin-brand-scheme.css` and all eight page bundles recompiled byte-identical. PATCH: one CSS rule, no PHP, no JavaScript, no API change, and no rendering change on any screen that already looked right.

## [5.7.1] — 2026-07-27
The Fauxlder media-library folder filter now appears in every `wp.media` modal, including a Meta Box media or image field on a Theme Settings page, rather than only in the standard Media Library. The enqueue in `inc/folders/filters.php` tested `$hook_suffix` against a hardcoded array of `post.php`, `post-new.php` and `upload.php`, and that list could never cover the case it needed to: a Settings Page opens the same modal but its hook suffix is a generated `{parent}_page_{slug}` string, and because child themes register those pages under their own slugs there is no list the parent can maintain that would enumerate them. The gate is now `wp_script_is( 'media-views', 'enqueued' )`, which is true on exactly the screens where a media modal can be opened, whoever opened it, and needs no per-screen maintenance as children add pages. `media-views` is also this script's declared dependency, so the test doubles as a guarantee the dependency is genuinely present on the screen rather than being dragged in by us — the reason the gate is a test rather than a broad unconditional enqueue, which would have pulled `media-views` onto every admin screen through that same dependency. The `admin_enqueue_scripts` hook moves from the default priority to 15. The test can only read true after whoever owns the screen has called `wp_enqueue_media()`, which for both core and Meta Box happens at the default priority 10, so the previous registration was racing it; 15 clears that while staying below `branding.php`'s priority-20 callback, which gates on this same `roci-admin-folders` handle being enqueued. Priority 20 was rejected rather than overlooked — at equal priority the order would fall back to the `require` order in `folders.php`, an implicit dependency of exactly the kind this codebase documents against. Localize data, the `media-views` dependency and the style handle are unchanged; only the gate and the priority moved. `branding.php` is touched for its docblock alone, no executable line, because it asserted both the old screen list and "both enqueue callbacks run at the default priority 10" — a load-bearing ordering comment that this release makes false. Two consequences worth knowing: `admin-folders.css` now rides the same widened gate and loads on any screen with a media modal, harmless because its rules are scoped to `.upload-php` and to bulk and sidebar classes absent there, but a real payload increase; and the filter renders with core's toolbar styling rather than the theme's in a Settings-page modal, because `Build/scss/admin/_folder-filter.scss` scopes its layout rules to the `.upload-php` body class. That SCSS scope widening is deliberately deferred — it is a Build-repo change and this release is PHP-only. Also still tracked separately: the `priority: -70` ordering collision between the folder filter and the Bulk Organize button, and the bulk Move panel z-index. PATCH: enqueue condition widened, no new public API, and no behaviour change on any screen that already had the filter.

## [5.7.0] — 2026-07-27
Fix Fauxlders folder names rendering their ampersands as `&amp;amp;` wherever a folder name reached the screen. The cause was not in this theme's escaping but in an assumption about what `get_term()` returns. WordPress stores term names HTML-encoded: `wp_insert_term()` runs the name through `sanitize_term( …, 'db' )`, which fires the `pre_term_name` filters core registers in `wp-includes/default-filters.php` — `sanitize_text_field`, `wp_filter_kses`, and `_wp_specialchars` at priority 30 — so a folder an admin names "Rods & Reels" is written to `wp_terms.name` as `Rods &amp; Reels`, and `get_term()`/`get_terms()` hand that encoded string straight back because their default filter context is `raw`. Every read site then escaped an already-escaped value. Adds `roci_folder_display_name( $term_or_name )` to `inc/folders/folders.php` as the single decode-on-read chokepoint — `html_entity_decode` with `ENT_QUOTES` and UTF-8, accepting either a `WP_Term` or a bare stored name — and it is now the only `html_entity_decode` call anywhere in `inc/folders/`. `roci_format_folder_option_label()` decodes through it, which repairs its three callers at once: the list-view filter select, the grid-view Backbone localisation, and the option list rebuilt after an AJAX create. Those three deliberately do NOT call the accessor themselves; a second call would decode twice. Five direct `$term->name` reads are routed through it individually — the bulk Move dropdown's term data, the Add Media upload picker's folder list, the sidebar tree, and both move toasts. The two reported symptoms were the first two of those. Decoding happens in PHP rather than in the JS that renders it, for a reason worth recording: `wp_localize_script()` only `html_entity_decode()`s TOP-LEVEL SCALAR members of the array it is given and skips anything non-scalar, so folder arrays nested under `terms` and `folders` were never decoded on the way out, while sibling scalar labels in the same call were. No JavaScript changed — `textContent` and the picker's own `escapeHtml()` are already correct once they receive a decoded value, and moving the decode into JS would have split one rule across two languages. `create.php`'s parent-folder `wp_dropdown_categories()` is replaced by the existing `roci_render_folder_select_dropdown()`: core's `Walker_CategoryDropdown` re-escapes `$category->name` and can only be corrected through a global `list_cats` filter that would have to be attached and detached around this one call, so the last folder select in the system joins the theme's own renderer instead. Ordering is unchanged — that renderer uses `roci_get_folder_order_query_args()`, the same `meta_value_num` sort on `roci_folder_order` the old call passed by hand. Deliberate side effect: the parent dropdown now shows item counts and em-dash depth indentation from page load, which it already did the moment anyone created a folder, since `admin-folders.js` rebuilds it from `roci_build_folder_options_for_select()` and that source has always carried counts — this removes an inconsistency rather than introducing one. Escapes are preserved throughout: decode-then-escape is the required pair, and no `esc_html()` or `esc_attr()` was removed anywhere. In the sidebar the accessor was inserted INSIDE the existing `esc_html()` rather than in place of it, and the one escape that moved rather than stayed is the parent select's, which relocates from core's walker to the theme renderer's own `esc_html()`. The AJAX create response's term name is deliberately left encoded: it is not a display path, and its only consumer reads the parent id and never renders the name. Decoding cannot reintroduce markup, because `sanitize_text_field` runs `wp_strip_all_tags` before insert in both core's `pre_term_name` chain and this theme's own create handler, so only `&lt;` and `&gt;` from bare angle brackets survive as entities. MINOR: adds the public helper `roci_folder_display_name()`; admin-only, with no front-end rendering change on any site.

## [5.6.0] — 2026-07-26
Replace the Design tab's colour pickers with static locked swatches. Each of the seventeen colour fields now renders as a colour swatch, its hex in a monospace `<code>`, and a "Set in code" note where the palette supplies a value, or a dashed hatched swatch reading "Not set" where it does not — no input box, no picker, nothing editable anywhere on the tab. This finishes the direction v5.3.0 opened and v5.5.0 widened: brand is code-owned across the network, so the dashboard's job is to REPORT the brand rather than to own it. The per-field detection those two releases built is removed rather than refined — there is no longer a test asking whether this particular slot is code-supplied, because the answer is now the same for every slot, and a conditional that always resolves one way misrepresents where the decision actually lives. A dashboard-editable mode is a deliberate future per-client build, not a toggle hiding inside this loop. Display reads the palette, not the stored option: `roci_brand_palette()` seeds from `roci_design` and then applies the child filter, so the palette is the value every consumer actually resolves — the Fauxlders highlight, the Brand Colors scheme, both brand readers — and showing anything else would put a number on screen that nothing in the system uses. The two background keys sit outside the canonical fifteen and are absent from the palette entirely, so they fall back to the stored value rather than rendering permanently "not set". The `type="hidden"` input on every field is load-bearing and must not be removed. `roci_sanitize_design()` rebuilds `roci_design` from scratch on every save and writes an empty string for any key absent from the POST, and its return replaces the stored row wholesale. This tab also carries six editable non-colour fields — the two font families, base font size, header style, sticky header and button style — sharing one form and one Save button, so an admin who changes a font and saves triggers a full `roci_design` write while every colour field is static. Without a submitting input for each colour key that save would wipe all seventeen stored colours, silently, and the swatches would keep displaying the filter's colours afterwards so nothing on screen would look wrong. The input is `hidden` rather than the `readonly` text field v5.3.0 used, because a readonly input still renders the empty box this presentation exists to remove, and it carries the STORED value rather than the displayed one — persisting the palette value would freeze a copy into the option that then drifts as the child's filter moves on, which is precisely the two-sources problem the palette resolver exists to prevent. The swatch value is gated through `sanitize_hex_color()` before interpolation, which returns null for anything that is not a bare hex. That gate is display-only and deliberately strict: `esc_attr()` keeps a value inside the style attribute but passes ';' and ':' through, so an unvalidated palette value could inject further CSS declarations. A filter returning `rgb()`, a named colour or a `var()` therefore renders as "not set" on this tab while continuing to work everywhere else — a display limitation accepted deliberately, and never applied to the stored value. The swatch border is unconditional because `color-white` is `#ffffff` against a white admin background and would otherwise render as nothing at all. The `wpColorPicker()` initialisation is removed from `dist/js/theme-settings.js`, where it now matched zero elements since no `.roci-color-picker` input remains. The `wp-color-picker` dependency on the `roci-settings-js` enqueue is deliberately RETAINED: that enqueue is shared by all seven settings tabs, including the Identity tab's media and logo uploader, and dropping a dependency to save a few kilobytes on admin screens alone would risk a working cross-tab feature for no gain. MINOR: presentational for the Design tab only, with no change to stored data and no rendering change on any site.

## [5.5.0] — 2026-07-26
Widen the Design-tab mirror policy to code-owns. A colour field is now a read-only mirror whenever `roci_brand_palette()` supplies a value, not only when the stored value is empty. The narrower test it replaces left a field editable when a stored value AND a code-supplied value both existed, which was a lie: `roci_brand_palette()` applies the child filter last, so the filter value is what every consumer actually reads — the Fauxlders highlight, the Brand Colors scheme, and both brand readers. The dashboard displayed an editable colour that nothing in the system used; an admin could edit it, save it, and see no effect anywhere, silently and with no explanation. Locking the field whenever the palette disagrees with what is stored makes the display honest: if the colour is supplied in code, the dashboard does not own it and no longer pretends to. The test is "differs from, or fills" rather than the simpler "palette is non-empty", and that distinction is load-bearing — `roci_brand_palette()` SEEDS from the same `roci_design` option before applying the filter, so on a site with no filter registered the palette always equals the stored value. Locking on non-empty alone would therefore have made every saved field read-only on an ordinary dashboard-managed site: write once, then never editable again without database surgery. Requiring disagreement keeps those sites fully editable while still catching every code-supplied value, because a filter that supplies a colour necessarily makes the palette differ from what is stored, or fills a slot that was empty. The one case left editable is a stored value the palette exactly equals, which is harmless — it is indistinguishable from an unfiltered site, and if a filter really did assert that same value the next save simply reasserts it. A known cosmetic remains in that case: `data-default-color` carries the same hex as `value`, so wp-color-picker's Default button resets to the colour already shown — a dead control, deliberately left rather than fixed by locking the field. Also corrects the `roci_brand_palette()` docblock, whose `@return` still described an eleven-key map after v5.4.0 made it fifteen. The reference child's own fill of the canonical interface lands in the child repos, not here. MINOR: behavioural for the Design tab only, no rendering change on any site.

## [5.4.0] — 2026-07-26
Standardize a fixed canonical colour interface across the network. Fifteen `$color-*` Sass variables — primary and its four tonal steps, secondary and its two, tertiary and tertiary-accent, accent, eyebrow, white, black and grey — are now declared by every repo whether or not that repo consumes them: the parent ships defaults and a child fills the slots its brand needs from its own palette. The parent gains the ten it was missing, purely additively — the seven unfilled brand slots carry `#333` with an "update on child" note, `$color-grey` carries a real `#999`, and the two that shadow existing consumers carry their current resolved values, `$color-accent` `#000` and `$color-eyebrow` `#777`, so repointing `--color-accent` off `$color-secondary` and `--color-eyebrow` off `$color-grey-dark` in `base/_tokens.scss` is byte-neutral. Compiled `dist/css/style.css` is unchanged at 2,892 bytes, verified byte-for-byte rather than by length. `--color-text` keeps reading `$color-grey-dark` and must continue to: it and `--color-eyebrow` happened to share `#777`, so wiring both to one variable would have compiled identically today and detonated later on any child that filled `$color-eyebrow`, silently recolouring its body text. The Phase 6 retirement note is reframed rather than deleted — `$color-primary-light`, `$color-secondary-light` and `$color-secondary-dark` return not as parent internals but as interface slots, and being unreferenced in the parent is now the expected state for most of the fifteen rather than evidence of dead code; `$default-font-size` stays retired. On the PHP side the Design tab's `roci_design` keys are renamed to the hyphenated canonical spelling so the picker vocabulary and the SCSS interface are one set rather than two needing translation: fifteen canonical keys plus `background` and `background-alt` as parent-only extras the canonical vocabulary does not cover, seventeen pickers in total, with the tab's key list and `roci_sanitize_design()`'s field list kept in sync because the sanitiser rebuilds the option from scratch and blanks anything it does not list. A migration on the `option_roci_design` filter carries legacy underscore keys forward on read — non-destructive, so the stored row is never rewritten and no half-migrated state can exist — with the canonical key winning if both spellings coexist. The old `primary_accent` and `secondary_accent` keys are deliberately dropped rather than mapped: the canonical vocabulary expresses variation tonally and has no unqualified "accent of primary" concept, so there is nowhere truthful to put them, and mapping them onto `-light` would reassign a value chosen for one meaning to a slot that means another. All four brand readers — `roci_admin_brand_accent`, `roci_has_brand_accent`, `roci_brand_palette` and `roci_admin_brand_secondary` — move to the hyphenated keys. MINOR: additive and structural, with no rendering change on any site.

## [5.3.0] — 2026-07-26
Introduce `roci_brand_palette()` as the canonical brand store and route the existing readers through it. The eleven Design-tab colour keys resolve in one place — default source the `roci_design` option, overridable in code through the `roci_brand_palette` filter — and `roci_admin_brand_accent()` and `roci_has_brand_accent()` now read that resolver rather than the option directly, each keeping its own filter as the final say so anything already hooking them is unaffected. This collapses three brand filters toward one source and repairs a real trap shipped at v5.2.0: a child supplying its brand through the accent filter alone had a genuine brand, an empty option row, and a predicate that answered "no brand", so its admin scheme silently never registered and the child had to know to register a second filter as well. The Brand Colors scheme becomes two-coloured. Primary drives the structural surfaces — the current `#adminmenu` item and `#wpadminbar` — through a new `--roci-brand-structural` custom property, and Secondary drives the highlight surfaces — links, `.button-primary` and form-field `:focus` — through `--roci-brand-accent`, which keeps its name while its source moves from Primary to Secondary so every existing consumer in the stylesheet resolves unchanged. The lightened legibility mix moves with the surfaces it protects, from `$accent-light` to `$structural-light`: it exists because a dark brand is illegible on WP's `#1d2327` chrome, so leaving it on the accent property would have silently detached the guard from the colour it guards. Both properties carry their own `#2271b1` fallback, since an unresolved custom property invalidates its entire declaration rather than reverting. A new `roci_offer_brand_scheme` filter separates "a brand exists" from "offer the scheme", so a child can brand its Fauxlders folders in code without a new option appearing in every administrator's profile; it defaults to `roci_has_brand_accent()` so the common case stays zero-config. The Design tab's eleven colour pickers now mirror the palette read-only for any slot supplied in code: the mirrored value is written to `data-default-color` and never to `value`, the field is `readonly` rather than `disabled`, and wp-color-picker initialisation is skipped for those fields because it would otherwise rebuild live controls around the input regardless of the attribute. That combination is load-bearing rather than stylistic — `roci_sanitize_design()` rebuilds the option from scratch on every save and writes an empty string for any key absent from the POST, so a disabled or omitted field would have wiped all eleven stored colours the next time anyone saved the tab, including a save that touched only the font settings. The sanitiser is deliberately unmodified. The menu icon `current` slot stays `#fff` rather than taking Primary, because it sits on a Primary-coloured background and would otherwise vanish into it. MINOR: additive, backward-compatible in both directions, and no existing behaviour changes.

## [5.2.0] — 2026-07-26
Add a light-touch "Brand Colors" admin colour scheme, registered via `wp_admin_css_color()` from the new `inc/admin/brand-scheme.php`. It recolours only the brand-bearing admin surfaces — links, `.button-primary` and its hover/focus/active states, form-field `:focus` border and ring, the current `#adminmenu` item, and `#wpadminbar` hover — and leaves WordPress's neutral chrome alone. That restraint is structural rather than stylistic: WordPress resolves a single `colors` style handle per request from the user's `admin_color` option (`wp_style_loader_src`), so a registered scheme's stylesheet REPLACES the default rather than layering over it, and `dist/css/admin-brand-scheme.css` is written against the unaided `wp-admin.css` baseline for that reason. Registration is gated on a new `roci_has_brand_accent()` — a raw non-empty test on `roci_setting('design','primary')` — so the scheme is suppressed from Users → Profile entirely until a brand primary is configured, rather than offering a choice that paints the admin black. That predicate is deliberately separate from `roci_admin_brand_accent()`, which defaults an unset option to `#000` and therefore cannot distinguish "never configured" from "deliberately black"; both are filterable, and a child supplying its brand through the accent filter alone must return true from `roci_has_brand_accent` as well or its scheme will never register. The brand value reaches PHP twice because no single channel serves both consumers: literal hex for `wp_admin_css_color()`'s preview-swatch and icon-colour arrays, which are PHP arrays no custom property can reach, and a `:root` injection of `--roci-brand-accent` for the stylesheet, gated on `get_user_option('admin_color')` so a user who chose Midnight is not recoloured. Every `var()` in the sheet carries a `#2271b1` fallback, because an unresolved custom property invalidates its entire declaration rather than reverting to a prior value. Menu and admin-bar hovers use a lightened `color-mix` rather than the raw accent, so a dark brand stays legible on WP's dark chrome. Gulp's `adminStyles` now maps over an `adminSheets` array so more than one admin bundle can compile. Second consumer of the `roci_admin_brand_accent()` bridge shipped at v5.1.0. MINOR: additive, suppressed by default, and no existing behaviour changes.

## [5.1.0] — 2026-07-26
Bridge the child brand accent into the wp-admin Fauxlders UI. `dist/css/style.css` is enqueued on `wp_enqueue_scripts` only, so the promoted `--color-*` token layer it carries is absent from every admin screen: a child fills `--color-action` for its site and Fauxlders never sees it. `--folders-highlight` is declared in the admin sheet at `Build/scss/admin/_folder-tokens.scss:19` as the compile-time placeholder `#000` and is read by 33 rules, eleven of them inside `color-mix()`, where an unresolved `var()` is invalid at computed-value time rather than merely defaulted — so the naive repoint to `var(--color-action)` would have blanked every interactive state instead of falling back. CSS cannot cross the front-end/admin boundary, so this release crosses it in PHP. Adds `roci_admin_brand_accent()` to `inc/theme-settings/settings-register.php`, beside the `roci_setting()` it wraps: it reads Theme Settings → Design → Primary, falls back to `#000`, and returns through the `roci_admin_brand_accent` filter so a child overrides it with one `add_filter` line and no build. Adds `inc/folders/branding.php`, which appends a `:root{--folders-highlight}` block to the already-enqueued admin-folders stylesheet via `wp_add_inline_style` on `admin_enqueue_scripts` priority 20, guarded by `wp_style_is('roci-admin-folders','enqueued')` so it inherits the screen detection of both existing enqueue call sites (`filters.php:417`, `sidebar.php:435`) rather than adding a third copy that could drift. Identical specificity to the compiled `:root` and printed after it, so it wins on source order and needs no `!important`. The value is escaped with `esc_attr()` rather than `sanitize_hex_color()`, which returns null for anything that is not a bare hex and would blank the UI if the filter yields `rgb()`, a named colour or a `var()`. PHP-only: no SCSS touched, no rebuild, `dist/` and the Build repo unchanged. The six chrome tokens — `bg-primary`, `bg-offset`, `border`, `text`, `text-on-highlight`, `destructive` — are deliberately NOT bridged; they are fixed neutrals sitting beside roughly 50 hardcoded WP-admin hexes in the same partials, and pointing them at a child's site neutrals would leak site design into admin chrome. MINOR rather than MAJOR because `roci_design` is unpopulated on every existing install, so the fallback resolves to the same `#000` the sheet already compiles: rendering is byte-identical until a child opts in.

## [5.0.0] — 2026-07-25
Parent promotion: the theme moves from an inert skeleton to the network's architectural foundation. The parent now carries and consumes the full token architecture that the reference child originally authored, so a child inherits the structure and supplies only its brand. `abstracts/_variables.scss` gains the `type-clamp()` generator — `clamp(0.8V rem, (8V/15) rem + (25V/54) vw, 1.2V rem)`, every middle term carrying a rem component so user font-size preference governs inside the fluid band as well as at the ends. New `base/_tokens.scss` emits 51 tokens on `:root`: twelve semantic colour slots named by role, two universal rgb triplets, two font-family slots, both type tiers (six display rungs derived from the theme's own h-ladder, seven text steps), and twenty-two metrics covering layout, radii, space, transitions and z-index. `base/_base.scss`, `base/_typography.scss` and `base/_utilities.scss` now read `var()` throughout; every repoint resolves to the value its hardcode produced, with one intended change — `h1`–`h6` move from fixed rems to the display-tier clamps, restoring the fluidity lost when the root flattened at v4.0.0. `body` and `p` font-size stay pinned at the literal `1.6rem`: the text tier's `--fs-4` is a clamp carrying the reference child's 1.7rem body copy, not a corrected parent value, and repointing them would change what every inheriting child renders. Colour is a fillable slot rather than a value — the parent ships neutral defaults chosen to preserve its own prior rendering, and a child fills a slot by redeclaring the semantic token, its sheet loading second through the `el-rocinante-style` dependency. Four unreferenced pre-conversion placeholders retired (`$color-primary-light`, `$color-secondary-light`, `$color-secondary-dark`, `$default-font-size`); the compiled output was byte-identical before and after their removal. The reference child has stripped 32 token declarations and 18 duplicated rules to inherit these instead, rendering unchanged. Another child required no change and renders unchanged on update. Major bump: the Sass API changed and the base layer's mechanism moved from compile-time substitution to runtime custom properties.

## [4.0.0] — 2026-07-24
Flatten the root font-size ladder to a single non-responsive 62.5%. Removed the three `respond()` blocks from `Build/scss/base/_base.scss` — 56.25% at `tab-land`, 50% at `tab-port`, 75% at `big-desktop` — leaving `html { font-size: 62.5% }` unconditional, so 1rem = 10px at default browser settings at every viewport. Compiled `dist/css/style.css` falls from 1,393 to 1,258 bytes; the only `@media` rules left in it are the four `-md` utility resets from `_utilities.scss`. Added a house-convention docblock to `base/_base.scss`, which had none. MAJOR bump for exactly the reason v3.0.0 records: the parent's compiled stylesheet is a contract surface children inherit, and one child takes its entire root ladder from it — this release removes the responsive half of that same inheritance. Unlike v3.0.0 it also produces a confirmed visible break on a live child. Below 48em every rem endpoint on that child grows 25%, and its nav row overflows a 320px viewport by roughly 49px because the wordmark and the Book Now CTA are both nowrap and cannot reflow; the break is measured, accepted, and scheduled — that nav collapses to a hamburger in a follow-up, matching the pattern the reference child already uses. Note the exposure is narrower than it looks: That child's headings are unaffected in themselves, because all fifteen carry classes declaring their own clamped font-size and win over the parent's `h1`–`h6` on specificity, and it uses zero `u-` utilities, so what moves there is its own rem endpoints rather than any value this theme declares. The reference child is unaffected by this release on its own — it carried a local copy of the same ladder that shadowed the parent's, and that copy is deleted in the child's own repo as the other half of this change, so it now inherits. Flattening is step one of moving type to `clamp()`: once every size is a clamp with pixel-derived endpoints, a stepping root does nothing the clamp is not already doing.

## [3.0.2] — 2026-07-23
Remove the dead Bootstrap navwalker and prune nav menu registrations (both edit `functions.php`, so one commit). Deleted `inc/class-wp-bootstrap-navwalker.php` — the last vendored Bootstrap artifact, still emitting `data-bs-toggle` — along with its `require_once` and the `BOOTSTRAP NAVWALKER` banner in `functions.php`; it was never instantiated (no `wp_nav_menu` call in any theme passes a walker). Pruned `register_nav_menus` from five locations (`primary`, `secondary`, `footer`, `mobile`, `offcanvas`) to just `footer`, the only location consumed — parent `footer.php` renders it via `has_nav_menu('footer')`. The four dropped locations had no consumer anywhere in the network.

## [3.0.1] — 2026-07-23
Harden the three Fauxlders taxonomies (`roci_media_folder`, `roci_page_folder`, `roci_post_folder`) to admin-only by adding `public => false` to each `register_taxonomy` call in `inc/folders/taxonomies.php`. They previously relied on WordPress's `register_taxonomy` default of `public => true` which, combined with the explicit `query_var => true`, exposed a front-end taxonomy archive via the `?roci_page_folder=` query variable that the parent's archive suppression does not cover. `show_ui` and `show_in_rest` remain explicitly true, so the admin folder UI and REST exposure are unaffected.

## [3.0.0] — 2026-07-22
Bootstrap removed from the parent theme, step 2 of 2 (step 1 was v2.22.0). Dropped the `@use` of `bootstrap/scss/bootstrap` from `Build/scss/main.scss`, deleted the `bootstrap-js` `wp_enqueue_script` block from `functions.php`, deleted `dist/js/bootstrap.bundle.min.js` (80,420 bytes), and removed the `bootstrap` dependency from `package.json` in all three Build repos (the parent and two children — it was the only entry under `dependencies` in each, so the object is gone entirely; `devDependencies` untouched, and neither child ever imported it). Compiled `dist/css/style.css` falls from 194,295 to 1,393 bytes, a 99.28% reduction — Bootstrap was effectively the whole stylesheet. MAJOR bump because the parent's compiled stylesheet is a contract surface children inherit (one child takes its entire 62.5% rem ladder from it), and this release removes 99% of that surface — upgraders must check their markup. It is NOT a bump because anything broke: a pre-flight audit across all three live-network themes found zero Bootstrap classes in any class attribute or `menu_class` string, zero `data-bs-*` attributes outside the dead navwalker, zero Bootstrap JS API calls, and zero Bootstrap Sass variables, `--bs-*` properties, `media-breakpoint-*` mixins or `map-get` calls in any Build repo. Both live children were verified to lose nothing: One child's bare `.btn` is its own (`components/_buttons.scss`), not Bootstrap's, and the 62.5% ladder is theme-authored in `base/_base.scss`, not Reboot. The sole exception in the workspace is one unbuilt child, which does still reference Bootstrap classes and expects the parent to compile them — it is unbuilt, uninstalled, has no compiled stylesheet and no commits, and will be rebuilt from scratch after the parent stabilises. The dependency was considered and consciously accepted, not missed. Bootstrap 5.2.3 remains vendored in `inc/class-wp-bootstrap-navwalker.php`, which still emits `data-bs-toggle` but is never instantiated (no `wp_nav_menu` call in any theme passes a walker); removing it is a separate decision.

## [2.22.0] — 2026-07-22
Bootstrap decoupling, step 1 of 2: added seven theme-owned layout utilities to `Build/scss/base/_utilities.scss` (`.u-container`, `.u-row`, `.u-col-half`, `.u-flex`, `.u-gap-medium`, `.u-justify-end-md`, `.u-text-right-md`) and swapped every Bootstrap layout class out of the parent's own templates — `404.php`, `archive.php`, `search.php`, and `footer.php`, including the footer nav's `menu_class` string. `.u-container` uses the existing `$grid-width` (114rem); `.u-gap-medium` is 1rem, matching what Bootstrap's `.gap-3` actually renders under the 62.5% root rather than its nominal 16px; the two md-and-above utilities are written desktop-first against the `respond()` mixin, which has no min-width tier at 48em. Also dropped `.btn`/`.btn-primary` from `404.php` — the parent ships no button styles of its own and should not depend on Bootstrap's. Bootstrap is deliberately untouched (still imported in `main.scss`, still enqueued, bundle still shipped) until the swap is verified on staging; removing it is step 2. Added house-convention docblocks to `404.php`, `footer.php`, and `search.php`, which had none.

## [2.21.0] — 2026-07-13
Added parent-level SVG upload support (`inc/media/svg-support.php`): admins (`manage_options`) can upload SVGs to the Media Library, inherited by every child site. Registers the `image/svg+xml` mime via `upload_mimes` and corrects WP's mime-sniffing via `wp_check_filetype_and_ext` (both required). Gated behind the `roci_allow_svg_uploads` filter (default true) so a child can opt out with `add_filter('roci_allow_svg_uploads', '__return_false')`.

## [2.20.0] — 2026-07-09
New "layout bundles" architecture: per-vertical parent feature bundles gated by `add_theme_support`. First bundle `roci-tour-layout` (`inc/layout-bundles/`) adds a dedicated Hero Display meta box (`roci_hero_focus` select + `roci_hero_focus_custom` conditional text) on the SEO post types, plus helpers `roci_sanitize_object_position()` (strict CSS `object-position` whitelist) and `roci_get_hero_focus()` (sanitized resolver for templates). Fully inert until a child opts in; child wiring lands separately.

## [2.19.2] — 2026-07-08
Fix the root cause of the slug-meta corruption: added an `rwmb_roci_slug_value` save-time value filter. DB inspection confirmed MB Pro serializes the `roci_slug` field's config array into the `roci_slug` postmeta on REST/Gutenberg saves where the input is absent — the stored value was the `autocomplete…datalist…` config cruft. The v2.19.1 `is_string()` guard in `roci_save_slug_field()` only protected the `$_POST` read that syncs `post_name`; it could not stop the meta write, which happens inside MB Pro's own save pipeline before our `save_post` handler runs. The new filter fires at MB Pro's write point (`rwmb_{$field_id}_value`, before save) and rejects the non-string config-array fallback — returning the prior value, or empty — so the serialized config can never persist to meta. Filter signature verified against the Meta Box documentation. The display-time filter and the `is_string()` guard remain in place as defense in depth. See CLAUDE.md.

## [2.19.1] — 2026-07-08
Fix `roci_save_slug_field()`: the handler only guarded against `$_POST['roci_slug']` being unset, but on REST/Gutenberg/no-input save paths MB Pro substitutes the field's config array as the value — which passed the `isset()` check, was flattened by `sanitize_title()`, and wrote garbage (`autocompletefalsedatalist…`) into `post_name`. The guard now also requires `is_string()`, rejecting the config-array fallback before it can reach `sanitize_title()`. An empty string submission is treated as "no override intended" and leaves the existing `post_name` untouched. See CLAUDE.md.

## [2.19.0] — 2026-06-27
LocalBusiness schema: added two global Business-tab Theme Settings fields — Schema Image (a media upload storing a URL, mirroring the SEO Default OG Image pattern and wired by the generic `theme-settings.js`) and Price Range (text). Both are emitted into the site-level LocalBusiness JSON-LD as `image` / `priceRange` via conditional-assign guards, omitted when blank. A blank Schema Image intentionally leaves Google's optional "missing image" warning in place as a reminder.

## [2.18.0] — 2026-06-27
Head/schema upgrades: replaced the single free-text business address with five discrete PostalAddress fields (street, locality, region, postal code, country), emitted via `array_filter` so empty properties — and the whole `address` node when all are blank — are dropped. Added a per-page `og:image:alt` Meta Box field (auto-fills from the winning image's attachment alt → meta description → meta title). Raised the meta-title admin entry cap from 60 to 80 (preview/health panels renumbered; no front-end truncation). Added `@id` (`#organization`) to the site-level LocalBusiness JSON-LD node.

## [2.14.1] — 2026-06-14
Move `CONVENTIONS.md` from theme repo root to workspace root (sibling of `CLAUDE.md`). File is documentation only — no PHP, no CSS, no WP hooks affected. Removal from the theme repo keeps deployed files clean; content is preserved outside the repo.

## [2.14.0] — 2026-06-14
Add `inc/blog-shortcodes.php`: seven reusable blog body-module shortcodes (`roci_image`, `roci_pair`, `roci_quote`, `roci_expect`, `roci_notes`, `roci_stats`, `roci_related`). Icon helper `roci_blog_icon()` ships five inline SVGs (anchor, helm-wheel, external-link, wave, info). Both `roci_expect` and `roci_notes` accept a `title=""` attribute for per-instance heading override. Child themes opt in via `roci_register_blog_shortcodes()` and customise labels and icons via `roci_blog_config()`. No SCSS this pass — child themes own all output styling.

## [2.13.3] — 2026-06-09
Add `CONVENTIONS.md`: documents how El Rocinante diverges from standard WordPress — template naming convention, meta/schema architecture, read wrappers, helpers, Fauxlders, archive suppression, and versioning. Companion to `CHANGELOG.md`.

## [2.13.2] — 2026-06-09
Fix `jw_link_atts()`: `mailto:` and `tel:` now return `''` instead of new-tab attributes. These are protocol links that open the mail client or phone dialer — `target="_blank"` is meaningless and can flash an orphan blank tab. They fall through to the existing `return ''` at the end of the function. `wa.me` and cross-host `http(s)` links are unchanged.

## [2.13.1] — 2026-06-09
Changelog migrated from style.css rolling block to CHANGELOG.md. style.css now carries only its Version header field.

## [2.13.0]
Add `jw_link_atts()` to `helpers.php`: returns `target="_blank" rel="noopener noreferrer"` for external links (mailto/tel/wa.me/cross-host http), empty string for internal/same-host. Host comparison via `home_url()` so it works per-client across all child themes with no config.

## [2.12.15]
Doc-hygiene pass: `functions.php` + `settings-page.php` docblock version sync; `roci_settings_page()` filter declaration added.

## [2.12.14]
Archive suppression: author, date, and default taxonomy archives now 404 by default (filterable per type for child theme opt-out).

## [2.12.13]
CLAUDE.md convention blocks added (version tracking, Fauxlders, audit verification); root `style.css` changelog wiped and reset for rolling-6 convention.
