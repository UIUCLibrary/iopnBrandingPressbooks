<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Run with: php tests/run.php
 */

require __DIR__ . '/bootstrap.php';

use IopnBrandingPressbooks\Http\CampusFooter;
use IopnBrandingPressbooks\LinkListParser;
use IopnBrandingPressbooks\Render\Branding;
use IopnBrandingPressbooks\Render\OutputBuffer;
use IopnBrandingPressbooks\Render\Template;
use IopnBrandingPressbooks\Settings;

// -------------------------------------------------------------------------
// Link list parsing
// -------------------------------------------------------------------------

$sections = LinkListParser::parse_sections( "# About\nAbout IOPN | https://iopn.library.illinois.edu/about/\nContact | https://iopn.library.illinois.edu/contact/\n# Catalog\nBooks | https://iopn.library.illinois.edu/books/" );
assertSame( 2, count( $sections ), 'Two footer columns are parsed.' );
assertSame( 'About', $sections[0]['label'], 'First column keeps its heading.' );
assertSame( 2, count( $sections[0]['links'] ), 'First column keeps both links.' );
assertSame( 'https://iopn.library.illinois.edu/books/', $sections[1]['links'][0]['url'], 'Second column keeps its link URL.' );

$section_errors = [];
$sections = LinkListParser::parse_sections( "# Empty\n# Filled\nOk | https://example.edu/", $section_errors );
assertSame( 1, count( $sections ), 'A heading with no links is dropped.' );
assertSame( 'Filled', $sections[0]['label'], 'The column with links survives.' );

$link_errors = [];
LinkListParser::parse_links( "GitHub | https://github.com/UIUCLibrary\nnot a link\n", $link_errors );
assertSame( 1, count( $link_errors ), 'A line without a pipe is reported as an error.' );

assertSame( 'mailto:lib@illinois.edu', LinkListParser::parse_link( 'Email | mailto:lib@illinois.edu' )['url'], 'mailto links are accepted.' );
assertSame( null, LinkListParser::parse_link( 'Evil | javascript:alert(1)' ), 'javascript: URLs are rejected.' );
assertSame( null, LinkListParser::parse_link( 'Evil | JaVaScRiPt:alert(1)' ), 'Scheme matching is case-insensitive.' );
assertSame( null, LinkListParser::parse_link( 'Relative | /about/' ), 'Relative URLs are rejected.' );
assertSame( null, LinkListParser::parse_link( 'Bad email | mailto:not-an-email' ), 'A malformed mailto address is rejected.' );
assertSame( null, LinkListParser::parse_link( '| https://example.edu/' ), 'A link with no label is rejected.' );

// Lines before the first heading have no column to belong to.
assertSame( [], LinkListParser::parse_sections( "Stray | https://example.edu/" ), 'A link before any heading is dropped.' );

// -------------------------------------------------------------------------
// Campus footer normalising
// -------------------------------------------------------------------------

$footer = CampusFooter::normalise( null );
assertSame( 0, count( $footer['sections'] ), 'No feed means no campus sections.' );
assertSame( 'Privacy', $footer['legal']['privacy']['label'], 'The fallback keeps the required Privacy link.' );
assertTrue( isset( $footer['legal']['accessibility'] ), 'The fallback keeps the Accessibility link.' );

$footer = CampusFooter::normalise(
	[
		'illinois' => [
			'privacy'  => [
				'label' => 'Privacy notice',
				'href'  => 'https://example.edu/privacy',
			],
			'sections' => [
				[
					'label' => 'University of Illinois',
					'links' => [
						[
							'label' => 'Illinois home',
							'href'  => 'https://illinois.edu/',
						],
						[
							'label' => 'Bad',
							'href'  => 'javascript:alert(1)',
						],
					],
				],
				[
					'label' => '',
					'links' => [],
				],
			],
		],
	]
);
assertSame( 'Privacy notice', $footer['legal']['privacy']['label'], 'A feed value replaces the fallback.' );
assertSame( 'Copyright', $footer['legal']['copyright']['label'], 'A missing feed value keeps its fallback.' );
assertSame( 1, count( $footer['sections'] ), 'A section with no valid links is dropped.' );
assertSame( 1, count( $footer['sections'][0]['links'] ), 'An unsafe feed link is dropped.' );

$url = CampusFooter::with_utm( 'https://illinois.edu/', 'IOPN', 'header' );
assertContains( 'utm_source=IOPN', $url, 'The UTM source is appended.' );
assertContains( 'utm_campaign=header', $url, 'The UTM campaign is appended.' );

// -------------------------------------------------------------------------
// Settings
// -------------------------------------------------------------------------

$defaults = Settings::defaults();
assertSame( Settings::MODE_TOOLKIT, $defaults['brandMode'], 'The default mode is the Toolkit one.' );
assertSame( Settings::CONTACT_LIBRARY, $defaults['contactSource'], 'The default contact source is the Library.' );

$clean = Settings::sanitize(
	[
		'brandMode'     => 'nonsense',
		'contactSource' => Settings::CONTACT_CUSTOM,
		'siteUrl'       => 'javascript:alert(1)',
		'contactEmail'  => 'not-an-email',
		'footerLinks'   => "# Column\nGood | https://example.edu/\nBroken line",
		'useSiteTitle'  => '1',
		'unknownKey'    => 'value',
	]
);
assertSame( Settings::MODE_TOOLKIT, $clean['brandMode'], 'An unknown mode falls back to the default.' );
assertSame( Settings::CONTACT_CUSTOM, $clean['contactSource'], 'A valid enum is kept.' );
assertSame( $defaults['siteUrl'], $clean['siteUrl'], 'An unsafe URL falls back to the default.' );
assertSame( '', $clean['contactEmail'], 'An invalid email is emptied.' );
assertSame( $defaults['footerLinks'], $clean['footerLinks'], 'A malformed link list is rejected wholesale.' );
assertSame( true, $clean['useSiteTitle'], 'A checked checkbox is true.' );
assertSame( false, $clean['showSiteMark'], 'An absent checkbox is false.' );
assertTrue( ! array_key_exists( 'unknownKey', $clean ), 'Unknown keys are dropped.' );

$clean = Settings::sanitize( [ 'socialLinks' => "GitHub | https://github.com/UIUCLibrary\n" ] );
assertSame( "GitHub | https://github.com/UIUCLibrary", $clean['socialLinks'], 'A valid social list is stored trimmed.' );

// A rejected value keeps what was already stored.
update_site_option( Settings::OPTION, [ 'siteName' => 'Saved Name' ] );
$clean = Settings::sanitize( [ 'siteUrl' => 'not a url' ] );
assertSame( 'Saved Name', $clean['siteName'], 'The previous site name survives an unrelated save.' );
assertSame( false, $clean['showSiteMark'], 'An absent checkbox is false, even when a default was true.' );

// Theme lists and per-theme mode.
assertSame( [ 'centerrow', 'minimal' ], Settings::parse_theme_list( 'centerrow,  minimal ' ), 'A comma list is split and trimmed.' );
assertSame( [ 'a', 'b' ], Settings::parse_theme_list( "a\nb" ), 'A newline-separated theme list also works.' );

update_site_option(
	Settings::OPTION,
	[
		'brandMode'    => Settings::MODE_TOOLKIT,
		'staticThemes' => 'minimal',
	]
);
assertSame( Settings::MODE_TOOLKIT, Settings::mode_for_theme( 'pressbooks-book' ), 'A normal theme keeps the Toolkit mode.' );
assertSame( Settings::MODE_STATIC, Settings::mode_for_theme( 'minimal' ), 'A listed theme falls back to plain markup.' );
assertSame( true, Settings::get( 'useLibraryContact' ), 'The Library source reads as useLibraryContact.' );

update_site_option( Settings::OPTION, [ 'brandMode' => Settings::MODE_NONE ] );
assertSame( Settings::MODE_NONE, Settings::mode_for_theme( 'pressbooks-book' ), 'Turning the branding off is honoured.' );

// -------------------------------------------------------------------------
// Page rewriting
// -------------------------------------------------------------------------

$page = "<!DOCTYPE html><html><head><title>t</title></head><body class=\"home x\"><div>Content</div><script>var a = '</body>';</script></body></html>";
$out  = OutputBuffer::inject( $page, '<HEADER>', '<FOOTER>' );
assertContains( '<body class="home x"><HEADER><div>Content</div>', $out, 'The header follows the opening body tag.' );
assertContains( '</script><FOOTER></body>', $out, 'The footer precedes the closing body tag.' );
assertSame( 1, substr_count( $out, '<body' ), 'The body tag is not duplicated.' );

// A body string inside a head script must not be mistaken for the document tag.
$page = "<html><head><script>document.write('<body>');</script></head><body><p>x</p></body></html>";
$out  = OutputBuffer::inject( $page, '<H>', '<F>' );
assertContains( '</head><body><H><p>x</p>', $out, 'A body tag inside a head script is ignored.' );

// No body tag at all: the page is returned untouched.
$page = '<div>fragment</div>';
assertSame( $page, OutputBuffer::inject( $page, '<H>', '<F>' ), 'A page with no body tag is left alone.' );
assertSame( $page, OutputBuffer::inject( $page, '', '' ), 'With no fragments the page is left alone.' );

// -------------------------------------------------------------------------
// Templates
// -------------------------------------------------------------------------

// Built through the real settings path, so the fixture cannot drift from
// what a live site actually renders.
update_site_option( Settings::OPTION, [] );
$brand = Branding::build();
assertSame( 'Main Library Information', $brand['siteName'], 'Library mode names the Library in the footer.' );
assertSame( Settings::LIBRARY_SITE_URL, $brand['siteUrl'], 'Library mode links to the Library.' );
assertSame( Settings::MODE_TOOLKIT, $brand['mode'], 'The default theme and mode render with the Toolkit.' );

$campus = CampusFooter::normalise( null );

// Static mode: the hand-coded footer on its own.
update_site_option( Settings::OPTION, [ 'brandMode' => Settings::MODE_STATIC ] );
$brandStatic           = Branding::build();
$brandStatic['mode']   = Settings::MODE_STATIC;
$static = Template::render( 'footer', [ 'brand' => $brandStatic, 'campus' => $campus ] );
assertContains( 'iopn-brand__footer', $static, 'Static mode renders the hand-coded footer.' );
assertContains( '1408 W. Gregory Dr.', $static, 'The footer shows the Library address.' );
assertContains( 'Privacy', $static, 'The footer carries the campus legal row.' );
assertNotContains( '<ilw-footer', $static, 'Static mode does not use the Toolkit element.' );
assertNotContains( 'Ask a Librarian', $static, 'The Ask a Librarian line stays off, as requested.' );

// Toolkit mode: the element plus a no-script copy.
update_site_option( Settings::OPTION, [ 'brandMode' => Settings::MODE_TOOLKIT ] );
$toolkit = Template::render( 'footer', [ 'brand' => Branding::build(), 'campus' => $campus ] );
assertContains( '<ilw-footer', $toolkit, 'Toolkit mode renders the Toolkit footer element.' );
assertContains( '<noscript>', $toolkit, 'The footer carries a no-script copy.' );
assertContains( 'slot="site-name"', $toolkit, 'The site name goes to the element slot.' );

// Social icons: any service the Toolkit knows gets its data-service hook.
$brandMastodon                 = $brandStatic;
$brandMastodon['socialLinks']  = LinkListParser::parse_links( "Mastodon | https://mastodon.social/@illinois\n" );
$mastodon                      = Template::render( 'footer', [ 'brand' => $brandMastodon, 'campus' => $campus ] );
assertContains( 'data-service="mastodon"', $mastodon, 'A Mastodon link renders with its icon hook.' );

// Library contact mode names the Library; custom mode names the site.
assertContains( 'Main Library Information', $static, 'Library contact mode names the Library.' );

update_site_option(
	Settings::OPTION,
	[
		'contactSource'  => Settings::CONTACT_CUSTOM,
		'siteName'       => 'My Press',
		'siteUrl'        => 'https://press.example.edu/',
		'contactAddress' => "1 Main St.\nTown",
		'contactPhone'   => '555-0100',
	]
);
$brandCustom = Branding::build();
$footerCustom                     = Template::render( 'footer', [ 'brand' => $brandCustom, 'campus' => $campus ] );
assertContains( 'My Press', $footerCustom, 'Custom contact mode uses the site name.' );
assertContains( '1 Main St.', $footerCustom, 'Custom contact mode uses the entered address.' );
assertNotContains( 'Main Library Information', $footerCustom, 'Custom contact mode does not name the Library.' );
assertNotContains( '1408 W. Gregory Dr.', $footerCustom, 'Custom contact mode does not use the Library address.' );

finish();
