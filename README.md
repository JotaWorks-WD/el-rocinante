# El Rocinante

The Jota Works parent theme. Child themes build on it; it ships the head / SEO layer, schema, Theme Settings, the FAQ and forms modules, and (since 8.1.0) authenticated mail. Changes are in `CHANGELOG.md`; the network rules are in the workspace `CONVENTIONS.md`.

---

## Setting up mail on a site

Since **8.1.0** every `wp_mail()` on an El Rocinante site — form notifications included — can go through an authenticated SMTP provider, with no plugin. The steps below use **Brevo**; any SMTP provider works the same way (host, port, login, key).

**If a mail plugin is active** (Post SMTP, WP Mail SMTP, FluentSMTP), El Rocinante's mail stays off and Theme Settings → Mail says which plugin is handling it. Deactivate that plugin first if El Rocinante should send.

### 1. Verify the sending domain in Brevo (SPF / DKIM)

The From address must be on a domain you have verified, or providers will send it to spam or reject it.

1. In Brevo, open **Senders, Domains & Dedicated IPs → Domains** and add the site's domain (for example `example.com`).
2. Brevo shows the DNS records to add: a Brevo verification code, **DKIM** and **DMARC**, plus **SPF**. Add each one at the domain's DNS host **exactly as Brevo shows it** — copy the values, do not retype them. If the domain already has an SPF record, add Brevo's `include:` to it; a domain must have only one SPF record.
3. Back in Brevo, verify the domain. DNS can take a while to propagate.
4. Under **Senders**, add the From address you will use (for example `bookings@example.com`).

### 2. Create the SMTP key

1. In Brevo, open **SMTP & API → SMTP**.
2. Note the **SMTP server**, **port** and **login** shown there.
3. **Generate a new SMTP key** and copy it once — it is the password. Never put it in a repo, an email or a ticket.

### 3. Add the constants to wp-config.php

Above the line `/* That's all, stop editing! */`, on the server only:

```php
define( 'ROCI_SMTP_HOST',   'smtp-relay.brevo.com' );   // the SMTP server Brevo shows
define( 'ROCI_SMTP_PORT',   587 );
define( 'ROCI_SMTP_USER',   'your-login@smtp-brevo.com' ); // the SMTP login Brevo shows
define( 'ROCI_SMTP_PASS',   'the-smtp-key' );
define( 'ROCI_SMTP_SECURE', 'tls' );                     // 'tls' for 587, 'ssl' for 465
```

- The module turns on only when `ROCI_SMTP_HOST`, `ROCI_SMTP_USER` and `ROCI_SMTP_PASS` are all defined. Otherwise WordPress's default mail runs, unchanged.
- `define( 'ROCI_SMTP_DISABLED', true );` turns it off again without removing the others (for example on a staging copy).
- The key is never stored in the database and never shown in the admin, the CLI or an error message.

### 4. Theme Settings → Mail

1. **From Name** — the business name people see (for example "Your Business").
2. **From Email** — the address on the domain verified in step 1. A warning appears if its domain is not the site's: that is fine only if that domain is verified too.
3. **Form Notifications To** — where form submissions are emailed (for example `you@gmail.com`). It can be any inbox; it is separate from the From address. Empty → the site admin email (after any older Forms or Business setting).
4. Save. The **Status** line should read "SMTP active: host:port (TLS), user ab•••@…".

The From settings replace only WordPress's default `wordpress@…` sender; mail that sets its own From keeps it. Form notifications always come From the site, with Reply-To set to the visitor.

### 5. Send a test

- In Theme Settings → Mail, **Send test email** (to the notification address, or type another). It shows "Test email sent to …" or the provider's error.
- Or on the server: `wp roci mail-test` (or `wp roci mail-test you@example.com`), and `wp roci mail-status` for the status line.
- Then submit a real form and check **Forms → Submissions**, the Mail column: each submission shows **Sent** or **Failed** with the error. A submission is stored either way.

**Common errors:** "Could not authenticate" → wrong login or key; "Could not connect to SMTP host" → wrong host / port, or the server blocks outgoing SMTP on that port (try 465 with `ssl`, or ask the host); mail sent but in spam → the From domain is not verified (step 1).

### Mail failures

Since **8.32.0**, WordPress reports every message it could not hand over, whichever plugin or form sent it. Administrators see a notice in wp-admin and a dashboard widget; the next failure brings them back. **Theme Settings → Mail → Mail failures** shows the last five.

- **Dismiss until the next failure** (on the notice) hides the notice for you only. The widget stays.
- **Mark all as seen** clears the notice and the widget for the whole site, and Systems Check goes back to Ready. It deletes nothing. Since **8.44.2** it is on the notice, the widget and Forms → Mail log, as well as in Theme Settings → Mail.

On the server: `wp roci mail-failures` (`--clear` marks them as seen).

A message the provider accepted and then bounced is in the list only with delivery reports on (below). Without them, check the provider's own log.

### Delivery reports from Brevo

Since **8.44.1**, Brevo can tell the site what became of each message: delivered, delayed, bounced, blocked or marked as spam. It is off until you set it up, once per site:

1. **Make a secret,** on the server or any computer: `openssl rand -hex 32`.
2. **Add it to `wp-config.php`,** above `/* That's all, stop editing! */`, on the server only. It needs 32 characters or more, and each site its own:

   ```php
   define( 'ROCI_MAIL_WEBHOOK_SECRET', 'the-secret' );
   ```

3. **Create the webhook in Brevo:** account name → Integrations → Webhooks → Outbound → Add webhook → Event category: Transactional.
   - Address: `https://your-domain/wp-json/roci/v1/mail-events`. Theme Settings → Integrations shows it.
   - Authentication: token / Bearer, with the secret as the token.
   - Events, as Brevo names them: Sent, Delivered, Soft bounce, Hard bounce, Invalid email, Deferred, Complaint (its word for spam), Blocked, Error.
4. **Send a test:** `wp roci mail-test you@example.com`.
5. **Check** that the Mail log says **Delivered** after a minute or so. `wp roci mail-status` shows when the last report arrived, and the Integrations row turns to "Set".

- **Each site needs its own secret and its own webhook,** also when several share one Brevo account. Every webhook gets all the sites' events; a site ignores the ones that aren't its own and stores nothing of them.
- **If Brevo cannot send the header,** `…/mail-events?key=the-secret` works too. It is weaker: web servers write addresses, secret included, to their logs.
- **A 401 in Brevo's log:** the secret differs, or something in front of WordPress drops the Authorization header. **A 404:** the constant is missing or too short.
- **Turning it off:** delete the webhook in Brevo, then the constant.

### Mail log

Since **8.44.0**, every email the site sends is listed in **Forms → Mail log** (Theme Settings → Mail log on a site without forms): time, type, recipient, subject and result, one line per recipient. Filter by type, result or date, or search by address or subject. The text of an email is never stored.

- **Sent** means the mail server accepted it; it can still bounce later. With delivery reports it becomes **Delivered**, **Delayed**, **Bounced**, **Invalid address**, **Blocked**, **Spam complaint** or **Error**. **Failed** shows the server's answer. **Unfinished** means the send stopped half way, and may not have arrived.
- Kept 90 days, failures included, and at most 20,000 lines (`roci_mail_log_retention_days` changes the days).
- On the server: `wp roci mail-log`, e.g. `wp roci mail-log --result=problem --since="7 days ago"` (also `--type`, `--search`, `--format=json`); totals in `wp roci mail-status`.
- While an SMTP plugin sends the mail, the log may not be complete. The screen says so.
- WordPress's Export and Erase Personal Data tools cover it.
- **Rows per page** (8.46.2): Screen Options, at the top of the screen. 50 to start with, 200 at most, for you only.

### Switching from an SMTP plugin (Post SMTP, WP Mail SMTP, FluentSMTP)

**Before**

1. Write down the plugin's sender name and address, whether it **forces** them on all mail, any reply-to or extra recipients, and its alert settings. Export its log if you want to keep it.
2. If it sends through the provider's API, create an **SMTP key** (step 2): an API key does not work here. Check whether the provider limits sending to authorized IP addresses.
3. Confirm the From domain is verified (step 1).
4. **Check every form notification's From address.** El Rocinante replaces only WordPress's default `wordpress@…` sender. A form plugin usually sets its own, and if the SMTP plugin was forcing the sender, that stops now. Use the verified address as From and the visitor's email as Reply-To.

**Switch**

1. Add the constants (step 3) and fill in Theme Settings → Mail (step 4). Nothing changes while the plugin is active.
2. **Deactivate the plugin; don't delete it yet.** El Rocinante's mail takes over at once.
3. `wp roci mail-status` should say "SMTP active". Then send a test (step 5). A test sent before this point still goes through the plugin.
4. Submit **every** form on the site. Check the inbox, the From, the Reply-To and the provider's log.

**Rollback:** reactivate the plugin. Delete it after a week or so with no mail failures.

## SEO Health

The last tab of the SEO Settings box on every edit screen with it, and `wp roci seo-health <id>... | --type=<post_type> | --all [--status=<status>|any] [--format=table|json]` for saved pages (8.40.0, read-only). `--type` and `--all` take published content unless `--status` says otherwise.

| Check | Pass | Note | Fail |
|---|---|---|---|
| Query in Meta Title | the phrase | every word, another order | a word is missing |
| Query in Meta Description | every word | half or more | fewer |
| Query in Slug | half the words or more | | fewer |
| Meta Title length | 50–60 | under 50 | over 60 |
| Meta Description length | 120–160 | under 120 | over 160 |
| Featured Image dimensions | 1200 px wide or more | narrower | |
| OG Image dimensions | 1200×630 or more | | smaller |
| OG Image format | JPEG, PNG; WebP with a caution | | anything else |
| Featured Image missing | | on pages | on posts and listed custom types |

- Capitals, accents and punctuation don't matter when the query is matched.
- An empty title, description or OG image is a note naming what prints instead, and a fail when nothing does.
- A page that prints "noindex" gets a warning in the first row, and needs no featured image.
- A custom type is listed when it has an archive or a published page at its own address; the filter `roci_seo_featured_required( $required, $post )` decides otherwise.

## Forms

A child theme that declares `add_theme_support( 'roci-forms' )` has forms. **Forms are made in wp-admin under Forms → All forms (8.37.0; the menu since 8.38.2), or in code; code wins on a shared id.** **Duplicate** (8.38.3), on every form, makes a separate draft with the same fields and settings; its id starts empty, and someone has to type one before it can be published. An id that a form in code uses can't be given to a form made in wp-admin. Place one with `[roci_form id="…"]`.

In code, a form is listed on the `roci_forms` filter. The full contract is in `inc/forms/forms-registry.php`. Field types (the ones below `select` since **8.33.0**):

| Type | Extra keys | Notes |
|---|---|---|
| `text`, `email`, `url`, `textarea` | `maxlength` | |
| `select` | `options` (value => label) | |
| `tel` | | 7 to 15 digits, `+ ( ) - .` and spaces |
| `date` | `min`, `max` | a `YYYY-MM-DD` date or `'today'` (the site's timezone) |
| `number` | `min`, `max`, `step` | whole numbers by default; `step` `'any'` allows any decimal |
| `radio` | `options` | one choice |
| `checkbox` | `options`, or none | several choices, or one box (a consent) when there are no options; no comma in an option value |
| `hidden` | `source`: `'page_title'` or `'page_url'` | filled by the server, never by the browser |

Every field takes `id`, `type`, `label`, `required`, `help` and `width` (`full`, `half` or `third`; one column on phones). Roles: give the email field `'role' => 'email'` and make it required, so replies go to the visitor; use `name`, or `first_name` and `last_name` on two fields.

```php
add_filter( 'roci_forms', function ( $forms ) {
    $forms['request'] = array(
        'label'  => 'Request',
        'fields' => array(
            array( 'id' => 'first', 'type' => 'text', 'label' => 'First name', 'required' => true, 'role' => 'first_name', 'width' => 'half' ),
            array( 'id' => 'last', 'type' => 'text', 'label' => 'Last name', 'required' => true, 'role' => 'last_name', 'width' => 'half' ),
            array( 'id' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true, 'role' => 'email' ),
            array( 'id' => 'date', 'type' => 'date', 'label' => 'Preferred date', 'min' => 'today' ),
            array( 'id' => 'page', 'type' => 'hidden', 'label' => 'Sent from', 'source' => 'page_title' ),
        ),
    );
    return $forms;
} );
```

The same form can be on a page more than once, for instance in the page and in a popup.

**Options in the form editor (8.38.0)** are one box each, with the text visitors see. You can reword an option at any time and it stays the same answer. For a different answer, remove the option and add a new one. In code, `options` stays `value => label`.

### Showing a field only when it's needed (8.39.0)

In the form editor, open **Show this field only when…** in the field's panel, choose the field that decides and tick its answers. In code:

```php
array( 'id' => 'transport', 'type' => 'radio', 'label' => 'Transport', 'options' => array( 'yes' => 'Yes', 'no' => 'No' ) ),
array( 'id' => 'hotel', 'type' => 'text', 'label' => 'Hotel or area', 'required' => true,
       'show_if' => array( 'field' => 'transport', 'is' => array( 'yes' ) ) ),
```

- `is` or `is_not`, with option names (the keys of `options`); a ticked single box is `'1'`. `is_not` also holds before anything is answered.
- The field that decides comes earlier in the form and is a `select`, `radio` or `checkbox`. One rule per field; a `hidden` field takes none.
- A field that was not shown is not required, not stored and not in the emails. `{field:id}` reads "—" for it.
- Without JavaScript every field shows, with a note saying when it is meant.
- A rule that can't be used leaves its field always shown and optional; Systems Check says so.

### Moving a form from code to wp-admin (8.38.4)

For a developer, on the server. The form keeps its id, so its shortcode, submissions and limits stay the same.

```bash
wp roci forms import-code --all --dry-run        # every setting; writes nothing
wp roci forms import-code --all --user=<login>   # copies them, published but not in use
```

1. Run the dry run and read it. Texts the code translates or works out are copied as they read now.
2. Run the import with `--user`. It refuses, and lists why, when the id is taken or the copy would not be exactly the form in code.
3. Under Forms, check that each copy says **Not in use**. Systems Check counts the forms waiting to take over.
4. Remove the form from the child theme's code and deploy. Keep `add_theme_support( 'roci-forms' )` and any `roci_form_classes` filter.
5. Check that it now says **Live**, and send a test.

⚠ **Between steps 2 and 4, don't switch a copy to draft or put it in the trash.** Nothing would take over, and the page would have no form.

### Importing from Gravity Forms (8.38.2)

**Forms → Import from Gravity Forms** shows what each form would become and imports the ones you tick, as drafts. The menu entry is there while the site has Gravity Forms data; the plugin itself may be off. On the server:

```bash
wp roci forms import-gf --all --dry-run          # the report only; writes nothing
wp roci forms import-gf 3 --user=<login>         # one form, as a draft of that user
```

- **Read the report first.** "Check" is a decision for you: the part was imported in the safest form, or left out. "Left out" is something our forms don't have.
- **Conditional logic (8.39.0)** becomes a rule when it is one question about one earlier choice. Any other logic is written out in the report, and that field is always shown and optional.
- **Fix ids and options in the draft, then publish.** Publishing fixes them.
- A form is imported once. `--force` makes another draft; nothing is ever overwritten.
- A real run needs `--user`, because a form needs an author.
- Gravity Forms is only read, and its entries are never read. Popups that hold a form are named, not changed.
- The text of the business email isn't imported: ours always lists every answer and has no text of its own. The report shows it.

### Submissions (8.38.0)

Under **Forms → Submissions** since 8.38.2, with the unread number on the menu.

The **Forms** box on the dashboard (administrators) shows unread and total submissions per form, without spam and trash. In the Submissions list, unread rows are bold; opening one marks it as read. "Mark as unread" and "Mark all as read" are there too. Each submission keeps the answers as they read on the day it was sent.

**On a submission (8.41.0):**

- **Send again:** your email, to the form's own addresses or to one you type (it replaces them all, copies too). The subject starts with "[Resent]". From the list, "Resend email" does up to 20 at a time and asks first. The visitor's auto-reply can go again from the submission's own screen, as the form words it today, also within the 24 hours. Held, spam and trashed submissions are refused; release a held one first.
- **Notes:** private, with author and time. They can be included if the customer asks for their data.
- **Handled:** a mark of its own, also in bulk, with a "Not handled" view. It changes nothing about unread or held.

A submission of a form that was deleted has no address to go to: type one under "Send again".

A note can be deleted by its author or an administrator, not edited. The submission then says who did it, and when.

**Finding and downloading (8.42.0):**

- **Search** finds names, emails, the text of any answer, notes, and phone numbers however they are typed. It does not search the questions.
- **From / To** work together with the form filter, the views and the search.
- **Download CSV** gives exactly what is listed, on every page. Spam only from the Spam view, nothing from the trash. A value that starts with `=`, `+`, `-` or `@` has an apostrophe in front, so a spreadsheet does not run it as a formula.

Submissions from before 8.42.0 join the search 200 a day. To add them all at once:

```bash
wp roci forms index-submissions --dry-run   # counts only
wp roci forms index-submissions
```

**Restoring from the trash (8.42.1)** brings a submission back as it was. Ones restored before 8.42.1 came back incomplete (missing from the counts); the daily cleanup repairs them, or at once:

```bash
wp roci forms repair-restored --dry-run     # counts only
wp roci forms repair-restored
```

### Emails (8.35.0)

All optional, per form:

| Key | What it does |
|---|---|
| `recipient` | Where the notification goes: one address, several separated by commas, or an array. Empty: Theme Settings → Mail → Form notifications to |
| `cc`, `bcc` | Copies of the notification, the same shape |
| `subject` | The notification's subject; may use the tags below |
| `autoreply_entries` | `true`: the customer email lists the visitor's answers |
| `autoreply_booked_from` | `true`: that list includes the page's title (needs a hidden `page_title` field) |
| `held_alert` | `true`: a short email when a message is held for review, at most one per form every 15 minutes |

**Tags:** `{field:id}` is one answer and `{booked_from}` the page's title, in `subject`, `autoreply_subject` and `autoreply_body`. The customer email also has `{name}`, `{site_name}`, `{form_title}` and `{reply_window}`.

**What the list and the tags may show:** choices, dates, numbers and phone as entered; single-line text without links, at most 100 characters. Multi-line messages and web addresses are never shown; the notification still has them in full.

```php
'recipient'             => 'office@example.com, bookings@example.com',
'subject'               => 'Request: {booked_from} on {field:date}',
'autoreply_enabled'     => true,
'autoreply_subject'     => 'We got your request, {name}',
'autoreply_body'        => "Hi {name},\n\nThanks. We'll reply within {reply_window}.",
'autoreply_entries'     => true,
'autoreply_booked_from' => true,
'held_alert'            => true,
```

The held alert's 15-minute summary uses WP-Cron; without it, the next held message brings the earlier ones along. To send by answer, use the `roci_form_recipient` filter: `( $emails, $form_id, $values )`.

## Popups

Since **8.34.0**, a child theme that declares `add_theme_support( 'roci-popups' )` gets a **Popups** screen in wp-admin. A popup is edited like a page and opens when a visitor clicks something.

1. **Add a popup:** a title, and any blocks. For a form, use the Shortcode block with `[roci_form id="…"]`.
2. **Link to it:** the Popup link box shows its link, `#popup-{name}`. Use that as the address of any button or text link.
3. **Check it:** Preview opens it on the home page, for logged-in editors only.

In a template, let the helper print the button. It prints nothing when the popup is missing or not published:

```php
echo roci_popup_link( $popup_id_or_slug, array( 'label' => 'Book now', 'class' => 'btn' ) );
```

- **A select of popups** for a field: `roci_popup_options()` (it stores the popup's ID).
- **A link you write yourself** in a template: also call `roci_popup_needed( 'name' )` before the footer, so the page prints the popup. Editors see a yellow note beside a link whose popup is missing.
- **A popup in code:** the `roci_popups` filter; see `inc/popups/popups.php`.
- **Look:** the parent ships the structure. Style `.roci-popup`, `__bar`, `__title`, `__close` and `__body` in the child.
- **Without JavaScript** the link shows the popup as a section of the page, and its form still works.

### Moving from Popup Maker

1. Build each new popup and fill in **Old Popup Maker ID**. Nothing changes for visitors while Popup Maker is active.
2. In the child, print `roci_popup_link( roci_popup_from_old_id( $saved_id ), … )` when that ID resolves, and the old button when it is 0.
3. Preview every popup and send a test from each form.
4. Deactivate Popup Maker and purge the cache. Old `popmake-{id}` buttons in the content open the new popups too.
5. **To go back:** activate Popup Maker and purge the cache.

## Form conversion events (GA4 / GTM)

Since **8.32.0**, a child theme that declares `add_theme_support( 'roci-form-events' )` sends one `generate_lead` event for each sent form, from roci-forms and Gravity Forms. It needs a GA or GTM ID in Theme Settings → Integrations; with GTM set, the event goes to GTM only.

- **Parameters:** `form_id`, `form_name`, `form_system` (`roci` or `gravity`), `page_path`. No personal data.
- **GTM:** add a **Custom Event** trigger named `generate_lead` and a GA4 event tag that uses it. The parameters are Data Layer variables.
- **GA4:** mark `generate_lead` as a key event (Admin → Events). To report on `form_name`, add it as a custom dimension.
- **Check it:** submit a form with GTM's Preview, or watch GA4 → Realtime.
- **Not counted:** spam, a blocked, held or flagged submission (since 8.32.1), and a Gravity Forms confirmation that redirects to another site.
- **Consent:** El Rocinante has no consent handling. The event is sent wherever the Google tag loads.

---

## Missing pages and redirects

With `add_theme_support( 'roci-404-log' )`, **Insights → 404 log** lists the addresses visitors asked for that do not exist. Each one ends in **Redirect** or **Mark as okay** (checked, and not a problem).

Since **8.46.0**, **Redirect** opens on the row:

- **New address:** choose a suggestion, type a title (every published page and post is searched), or type a path. Suggestions only fill in the field.
- **The check:** before saving, the site asks for the new address. **404:** refused. **It redirects** (also when it is one of this site's own redirects, 8.46.2): use the address it ends at. **It could not be checked** (no answer, an error, a bot check): open it yourself, then tick "I understand the new address couldn't be checked; save anyway" and save.
- **Undo:** the Redirected view has **Delete redirect** on each row. The address returns to To check, unless an "Always okay" rule covers it.

**Columns:** untick the ones you don't need in Screen Options, for you only. They stay hidden since **8.46.3**, here and in Insights → Redirects.

Many rows at once, since **8.46.2**:

- **Rows per page:** Screen Options, at the top of the screen. 50 to start with, 200 at most, for you only.
- **The whole view:** tick the box in the table's header, choose **Select all … in this view**, then the action and Apply. It asks first, with the number, and takes only the rows of that view and its filters. **Mark as okay** can be undone right after; **Delete** (All view) cannot.

Every redirect is in **Insights → Redirects**, with its hits. `wp roci redirect add <old> <new>` runs the same guards, but does not check the new address.

---

## Refresh update check

Since **8.46.1**, the El Rocinante block on the Dashboard has **Refresh update check** beside the parent's version. It presses Git Updater's own **Refresh Cache** (Settings → Git Updater) and comes back to the Dashboard. Git Updater then asks GitHub in the background, so reload the page after a few minutes; where the server runs WordPress's scheduled tasks, it waits for their next run.

It shows only for people who can update themes, and only while Git Updater is active. On a multisite, use Git Updater's own screen.

---

## Integrations overview

Since **8.43.0**, Theme Settings → Integrations opens with every outside service in one table: **✓ Set**, **✗ Missing**, **! Check** (set, but wrong or incomplete) or **— Not used**, where it is set, and a link to the one place to change it. Passwords and secret keys stay in `wp-config.php`; the table names each constant and says whether it is set, never its value.

| Row id | Edited in |
|---|---|
| `ga4` `gtm` `fb-pixel` `custom-scripts` | Integrations tab |
| `bot-check` `smtp` `mail-webhook` (8.44.1) | `wp-config.php` |
| `from-address` `form-recipient` | Mail tab |
| `indexnow` | automatic; `ROCI_INDEXNOW_KEY` overrides it |
| `google-business` `bing-places` | Social tab |
| `maps` | Business tab |

"Check now" on the IndexNow row asks for the key file. Nothing else on the page makes a web request.

A child theme adds a service of its own:

```php
add_filter( 'roci_integrations_rows', function ( $rows ) {
	$rows['tides'] = array(
		'label'     => 'Tide checker',
		'constants' => array( 'CHILD_TIDE_API_KEY' ), // The name, never the value.
		'required'  => true,
	);
	$rows['weather'] = array( 'label' => 'Weather', 'no_key' => true, 'note' => 'Free source.' );
	return $rows;
} );
```

Also `url` (for "Set up") and `status`, a callable that returns `array( state, text )` with the state `set`, `missing`, `check` or `unused`, without a web request. The rows count in Systems Check.

---

## Systems Check

Since **8.36.0**, one list shows which theme features are **ready**, which **need attention**, and which are **off**:

- **Site Health → Info → Systems Check**, a row per feature, grouped by deck, with what is set up or missing;
- the **Dashboard**, one line in the El Rocinante block; the line and **Open Systems Check →** under it open the list;
- `wp roci systems`, or `--format=json` for scripts (code keys and states).

A parent update that is waiting shows in the **Pre-flight Checklist** row as "Update available" with the version. Since **8.46.3** the Dashboard and Site Health count it the same. "Latest version not checked yet" is information, not a fault: Site Health repeats what Git Updater last said on the Dashboard or another screen where it runs.

Since **8.46.4** the Dashboard block, Site Health and `wp roci catch-up` say in the same words whether the child theme needs changes:

- **✓ No child changes needed. 4 newer parent releases since Tested 8.46.0** (green): nothing to do.
- **3 child changes to do (8.27.0, 8.30.0, 8.32.0)** (amber): those releases ask for a change in the child theme. "View changes" on the Dashboard shows which.

A coloured dot stands beside each state word: green ready, amber needs attention, grey off. In a terminal the WP-CLI list is coloured too; into a pipe or a file it is plain.

It never shows a key, password, login, ID or address, only present, missing or valid, and makes no web request.

### Ship names

Each feature has a display name, shown beside its plain one:

| Deck | Ship name | Key | Feature |
|---|---|---|---|
| Bridge | Systems Check | `systems` | the list itself |
| Bridge | Pre-flight Checklist | `catch-up` | catch-up, versions, Meta Box requirements |
| Bridge | Masthead | `topbar` | top bar (`roci-topbar`) |
| Comms | Tightbeam | `forms` | forms (`roci-forms`) |
| Comms | Comms Array | `mail` | SMTP |
| Comms | Damage Report | `mail-failures` | the mail failure log, a sub-line of Comms Array |
| Comms | Point Defense | `antispam` | bot check, honeypot, rate limit, content checks, Akismet |
| Comms | Uplink | `integrations` | GA4, GTM and Facebook Pixel IDs, custom scripts loading a tag twice, a child theme's services |
| Engine Room | Transponder | `seo` | SEO meta and schema; sub-line llms.txt |
| Engine Room | Beacon | `indexnow` | IndexNow (`roci-indexnow`) |
| Engine Room | Course Correction | `redirects` | redirect rules (`roci-404-log`) and the canonical redirect |
| Engine Room | Hull Plating | `hardening` | security headers, file editor lock |
| Crew Quarters | Airlock | `popups` | popups (`roci-popups`) |
| Crew Quarters | Running Lights | `dark-mode` | light and dark mode (`roci-dark-mode`) |
| Crew Quarters | Optics | `text-size` | text size (`roci-text-size`) |
| Crew Quarters | Bearing | `directions` | directions link |
| Crew Quarters | Insignia | `icons` | icons |
| Crew Quarters | Registry | `footer-credit` | footer credit setting |
| Cargo Hold | Cargo Hold | `folders` | media folders |
| Sensor Deck | Telemetry | `insights` | visitor stats, 404 log, form events, as sub-lines |
| Dry Dock | Dry Dock | `maintenance` | maintenance mode |
| Dry Dock | Escape Pod | `standby` | the roci-standby theme |

**Display only.** Code names, slugs, option keys, hooks, WP-CLI commands and CSS classes never use a ship name. For plain names on a site:

```php
add_filter( 'roci_display_names_plain', '__return_true' ); // plain names everywhere
```

`roci_display_names` changes single names (`deck`, `ship`, `plain` per key).
