# Broadcast hero staging pilot

`pilkington-broadcast-hero-pilot.php` protects the background image of the
corporate About Us page's linked Barrie and London children on
`stg-pilkington.globenetix.com`. It does not apply to production, other sites,
other pages, or new unlinked pages. It preserves only the image URL; corporate
hero text, design, and the rest of the page are still broadcast.

The pilot requires exactly one Divi fullwidth section containing a fullwidth
header and a literal `background_image` URL in both the corporate and child
pages. No CSS class or page modification is needed. Ambiguous, missing, nested,
or dynamic hero layouts are not supported. The destination is skipped and
logged if the existing linked child cannot be safely identified or if Broadcast
would delete attachments. A later content-parsing failure stops the request and
is logged; the first child update has already occurred at that point.

## Staging test

1. Back up the staging database, uploads, and the three About Us pages. Confirm
   the active Broadcast version and that the original images are accessible.
2. Deploy the PHP file directly to the staging installation's
   `wp-content/mu-plugins` directory. Confirm it appears under **Plugins →
   Must-Use**. Do not copy the repository's entire `plugins` directory.
3. Ensure Broadcast is configured to keep child attachments. The plugin skips
   the pilot destinations if attachment deletion is enabled. Confirm the
   setting's network-wide effects before changing it.
4. Link only the intended existing Barrie and London About Us pages. Do not use
   a bulk action that links additional locations. Verify the linked destination
   list before publishing; other linked locations are outside this pilot and
   are not protected by it.
5. Broadcast a clearly identifiable, reversible roster change to those two
   children only. Confirm their distinct hero images, the updated roster, the
   URLs, SEO fields, and page layout. Test another update and a different
   location's page to confirm the scope.
6. Exercise a failure on a disposable test copy: a missing/ambiguous hero or
   disabled keep-attachments setting must skip the child before its content
   changes. Check the PHP/server error log for `Pilkington Broadcast hero
   pilot`.
7. Remove the MU-plugin file to disable the pilot. Restore the staging backup
   when finished and return any changed Broadcast setting to its prior value.

The tests in `tests/pilkington-broadcast-hero-pilot-test.php` are standalone
PHP tests with WordPress/Broadcast mocks. They do not replace testing against a
running WordPress multisite and the installed Broadcast and Divi versions.
