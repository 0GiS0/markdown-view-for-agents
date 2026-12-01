# Releasing

Follow the [repository release checklist](../AGENTS.md#releases) for validation,
versioning, labels, tags, and marketplace checks.

## WordPress.org layout

The [plugin listing](https://wordpress.org/plugins/returngis-markdown-view-for-ai-agents/)
is published from the [SVN repository](https://plugins.svn.wordpress.org/returngis-markdown-view-for-ai-agents):

- `trunk/`: plugin files built by `package-plugin.sh`
- `tags/X.Y.Z/`: one copy per released version, without the `v` prefix
- `assets/`: listing images from the top level of `.wordpress-org/`

The original banner is `.wordpress-org/source/wp-markdown-for-agents-banner.png`.
The listing uses `banner-772x250.png` and `banner-1544x500.png`; both are
proportionally resized and center-cropped from that source. The icons
`icon-128x128.png` and `icon-256x256.png` are resized from the square
`.wordpress-org/source/wp-markdown-for-agents-icon.png`. Files in
`.wordpress-org/source/` are not uploaded.

## Publishing workflows

The `🖼️ Update WordPress.org readme and assets` workflow runs when a push to
`main` changes `readme.txt` or a top-level `.wordpress-org/*.png` file. It
publishes **both** `readme.txt` and all top-level PNG assets, even without a
release tag. Do not merge or run it without authorization to publish.

WordPress.org reads the released version from the `readme.txt` `Stable tag`,
which must name an existing SVN `tags/X.Y.Z/` directory. Otherwise the
directory warns and falls back to `trunk/`. Between releases, keep the
`Stable tag`, plugin header and `MD_FOR_AGENTS_VERSION` at the latest released
version, so Plugin Check passes. The `readme.txt` changelog and upgrade notice
list only released versions; pending changes are tracked by their merged pull
requests and changelog labels. Bump all three and add the new version's
changelog entry and upgrade notice only in the release-preparation pull
request, then push the matching `vX.Y.Z` tag right after merging.

The readme sync first checks that SVN `tags/<Stable tag>/` exists. If it does
not (HTTP 404), the sync is skipped with a warning, so merging a release
pull request never publishes a `Stable tag` ahead of its SVN tag, whatever
order the two workflows run in. The `🌐 Deploy to WordPress.org` workflow then
requires the tag, plugin header, `MD_FOR_AGENTS_VERSION` and `Stable tag` to
match, and publishes the plugin files (including `readme.txt`), the assets and
the SVN tag together. Any other HTTP status fails the sync.

The sync also skips a stale run: if SVN `trunk/readme.txt` already declares a
newer `Stable tag` whose SVN tag exists, a delayed run for an older commit
would revert the published release, so it stops with a warning. A newer
`Stable tag` without an SVN tag, like the earlier unreleased 1.0.9, does not
block the sync. A failure to read the trunk readme fails the sync. An
intentional rollback (for example, pointing `Stable tag` back to 1.0.8 after a
broken 1.0.9) looks the same as a stale run and is skipped on push. After
authorization, publish it by running `🖼️ Update WordPress.org readme and
assets` manually with `allow_downgrade` enabled:

```bash
gh workflow run wporg-assets.yml -f allow_downgrade=true
```

A narrow race remains: a deploy that commits between this check and the
action's SVN checkout. If that happens, check the trunk `Stable tag` and re-run
the deploy for the latest tag.

When the SVN tag exists, the sync updates both `trunk/readme.txt` and
`tags/<Stable tag>/readme.txt`. Readme edits merged into `main`, such as a new
display name, therefore appear on the listing of the latest released version.

The deployment workflows require the GitHub Actions secrets `SVN_USERNAME` and
`SVN_PASSWORD`. The latter is generated in the WordPress.org profile's "Account
& Security" section.

After authorization, an existing GitHub tag can be deployed manually if its
version is not already present under SVN `tags/`. The deployment action exits
without updating files when the SVN tag already exists. Set `TAG` to the
authorized GitHub tag before running:

```bash
gh workflow run deploy-wporg.yml -f "tag=$TAG"
```
