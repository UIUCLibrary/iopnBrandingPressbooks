=== IOPN Branding ===
Contributors:      UIUCLibrary
Tags:              pressbooks, branding, illinois, theme, network
Requires at least: 7.1.5
Tested up to:      7.1.5
Requires PHP:      8.3
Requires Plugins:  pressbooks
Stable tag:        3.5.0.0
License:           GPL-3.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-3.0.html

Adds the University of Illinois header and footer to every public book site, whatever theme the book uses, with one set of settings for the whole network.

== Description ==

This plugin puts the University of Illinois campus header and footer on public
Pressbooks book sites. It works with any theme, because the pressbooks-book and
Aldine themes never call `wp_body_open()` and `wp_head` fires before `<body>`, so
there is no template hook to attach to. The page is buffered and the header is
spliced in after `<body>` and the footer before `</body>`.

Branding is added to public pages only. A book the author has not made public
keeps its own theme, unadorned, and requests carrying `?content_only=1` — which
Pressbooks uses for exports and embedded viewing — are never altered.

== Installation ==

Pressbooks is not distributed through WordPress.org. `wp plugin install
pressbooks` returns a 404; use the GitHub release instead.

1. Pressbooks must already be installed, network-activated, and running at
   `wp-content/plugins/pressbooks/pressbooks.php`.
2. Unpack this plugin so that its main file is reachable as
   `wp-content/plugins/iopn-branding-pressbooks/iopn-branding-pressbooks.php`.
3. Network-activate it.
4. Set the options under **Network Admin → Settings → IOPN Branding**.

The plugin requires the same environment Pressbooks does: PHP 8.3 or newer,
WordPress 7.1.5 or newer, and a multisite install. Pressbooks' own
`compatibility.php` rejects anything less.

== Configuration ==

All settings apply to the entire network.

* **Header and footer mode** — the campus Toolkit markup, hand-coded markup for
  themes whose root font size shrinks the Toolkit's rem-based sizes, or nothing.
* **Static themes** — the theme directories that get hand-coded markup, listed by
  directory name.
* **Site name and link** — shown in the footer identity block, unless "use the
  site title" or the Library contact option is selected.
* **Contact details** — either the standard University Library contact block
  (Main Library Information, address, phone) or custom details entered here.
* **Favicon** — the Illinois mark, the IOPN mark, or none.
* **Footer link groups and social links** — one link per line, which is parsed
  with the same parser the footer renders with, so a malformed line is rejected
  at save time rather than silently dropped.

An option set to an invalid value keeps its previous setting rather than
resetting, so a bad save never blanks the live footer.

== Frequently Asked Questions ==

= Does it work with themes other than pressbooks-book and Aldine? =

Yes. Nothing in the injection depends on the theme.

= Why not add the markup in the theme? =

It would have to be repeated in every theme, and it would not survive switching
themes, which is the point of this plugin.

= How do I update it? =

By git tag. Pin the deployment to a release tag rather than a branch, so a
network upgrade does not pull in unreleased work.

== Changelog ==

= 3.5.0.0 =
* First release.
