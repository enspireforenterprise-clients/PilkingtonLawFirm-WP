# Broadcast hero staging pilot

`pilkington-broadcast-hero-pilot.php` protects the Divi hero section of the
corporate About Us page's linked Barrie and London children on
`stg-pilkington.globenetix.com`. It does not apply to production, other sites,
other pages, or new unlinked pages. It preserves the entire existing child hero
section, including its image, settings, and contents; corporate changes inside
that section will not be broadcast. The rest of the page is still broadcast.
Page metadata, SEO fields, theme settings, and external CSS are not protected.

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
   The earlier image-only pilot already replaced other Barrie hero settings.
   This version preserves the hero as it currently exists; if necessary,
   recover the desired local section from a pre-broadcast revision or backup
   before testing. Avoid restoring unrelated page content unintentionally.
2. Deploy the PHP file directly to the staging installation's
   `wp-content/mu-plugins` directory. Confirm it appears under **Plugins →
   Must-Use**. Do not copy the repository's entire `plugins` directory.
   Pilot activity and failures are appended to
   `wp-content/themes/divi-child/efe-logs/broadcast-hero.log` and the PHP
   error log. The plugin creates the directory if needed; the PHP process must
   have permission to create it and append to the file. **Before deploying,
   configure and verify server-level denial of HTTP access to this directory**:
   it is inside the web root, and the plugin does not restrict web access.
   Arrange log rotation and restrict filesystem access.

   To override the default with an absolute path, preferably outside the web
   root, define `PILKINGTON_BROADCAST_HERO_LOG` in `wp-config.php`, for example:

   ```php
   define( 'PILKINGTON_BROADCAST_HERO_LOG', '/var/log/pilkington/broadcast-hero.log' );
   ```

   Use a path appropriate to the server. If directory creation or writing
   fails, the plugin reports that in the PHP error log.
   Entries identify the parent site and page and child site; successful
   preflight and parsing entries also identify the child page. They record
   changes prepared by the pilot, not confirmation that Broadcast saved the
   final page. Image URLs and page content are not logged.
3. Ensure Broadcast is configured to keep child attachments. The plugin skips
   the pilot destinations if attachment deletion is enabled. Confirm the
   setting's network-wide effects before changing it.
4. As a network administrator, open **Network Admin → Settings → Broadcast
   Hero Pilot Links**. Review the corporate, Barrie, and London page IDs, then
   select **Link Barrie and London About Us pages**. The tool links the two
   existing pages only; it does not broadcast them. It requires staging site
   IDs 7 for Barrie and 22 for London, as well as their expected URLs. It
   checks both sides of each link and does not repeat links already established.
   After submitting, use the verification link and confirm both statuses show
   **already linked**. It stops on
   conflicting or incomplete links without intentionally replacing them.
   If verification fails, some links may already have changed: inspect both
   sides before retrying.

   This action does not remove other existing links. Verify the full linked
   destination list before publishing; other linked locations are outside this
   pilot and are not protected by it. The tool is available only on the staging
   network while this MU-plugin is installed and requires an explicit action;
   it does not link pages automatically on page load.
5. Record each child's hero section and appearance before broadcasting.
   Broadcast a clearly identifiable, reversible roster change to those two
   children only. Confirm each retains its hero section and appearance
   (including parallax, positioning, text, and image), while the roster updates.
   Check URLs, SEO fields, and page layout separately. Check for preflight and
   parsed-content activity entries for both children; verify the saved pages
   separately, accounting for page and Divi caches. Test another update and a
   different location's page to confirm the scope.
6. Exercise a failure on a disposable test copy: a missing/ambiguous hero or
   disabled keep-attachments setting must skip the child before its content
   changes. Check the dedicated log and the PHP/server error log for
   `Pilkington Broadcast hero pilot`. Confirm unauthenticated HTTP requests
   cannot read the dedicated log.
7. Remove the MU-plugin file to disable the pilot. Restore the staging backup
   when finished and return any changed Broadcast setting to its prior value.

The tests in `tests/pilkington-broadcast-hero-pilot-test.php` are standalone
PHP tests with WordPress/Broadcast mocks. They do not replace testing against a
running WordPress multisite and the installed Broadcast and Divi versions.
