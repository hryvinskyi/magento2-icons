# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Dictionaries for 25 locales besides `en_US`, machine-translated.
- The whole of each source instead of a selection: 4,157 glyphs in `material-symbols-outlined`, 4,157 in
  `material-symbols-filled` and 2,199 in `lucide`.
- `Api\IconCatalogueInterface` (`@api`): the sets a person may choose an icon from, and the icons of a set found by words
  in their names, tags and aliases, a page at a time (`Api\Data\IconSearchResultInterface`). A set is offered with an
  `Api\OfferedIconSetInterface` item in the catalogue's `sets` argument.
- `{initial}` in a file id of a set's `files`: a set split by the first character of the names, of which only the files
  of the names asked for are read. A name may consist of digits only (`123`).

### Changed
- The Material sets draw the 20 px drawings of Material Symbols (google/material-design-icons at commit `10ecc147`)
  instead of the 48 px ones, so the lines of a small icon are thicker; `auto_awesome` is three sparkles. `label` is the
  24 px drawing, because its 20 px one is visibly smaller.
- `lucide` is made from lucide-static 1.94.0. `bolt` and `person` draw Lucide's own glyphs of those names, a hardware bolt
  and a standing figure, instead of `zap` and `user`; ask for `zap` and `user` to keep the earlier drawings.
- `expand_less`, `expand_more`, `new_releases`, `phonelink_off` and `smartphone` are glyphs of
  `material-symbols-outlined` itself, no longer aliases, and draw what the source draws under those names.
- The data files are `data/<set code>/<first character>.json` and `data/<set code>/names.json` instead of
  `data/<set code>.json`. A glyph or an alias that two files of a set define differently fails when its name is asked for,
  not when any glyph of the set is.
- The generator's manifest pins a source by its commit or version and one digest of all its files, not each glyph. The
  `files` member of a `github-directory` source draws single glyphs from another size of the same source.

## [1.0.0] - 2026-12-10

### Added
- Three icon sets, generated from pinned upstream drawings into `data/*.json`: `material-symbols-outlined` and
  `material-symbols-filled` (Material Symbols 0.40.2, Apache-2.0) and `lucide` (lucide-static 1.89.0, ISC). Each
  holds a selection of glyphs, not the whole catalogue, and answers names renamed upstream through aliases
  (`local_offer` draws `sell`, `expand_more` draws `keyboard_arrow_down`).
- `Api\IconSetPoolInterface` (`@api`): the sets by code. A set is a virtual type of `Model\IconSet` in `di.xml`
  with its view box, presentation attributes and glyph data files; another module adds a set with an item in the
  pool's `sets` argument, or glyphs to a set with an item in that set's `files` argument. Two files of one set that
  draw the same glyph, an alias that hides a glyph and an alias for a glyph the set lacks fail when the set is read.
- `Api\SvgIconRendererInterface` (`@api`): a glyph as inline SVG for a server-rendered page, decorative unless
  labelled; a name the set lacks renders an empty string.
- `Api\PageGlyphsInterface` (`@api`): the glyphs an area's pages print once for their browser code, declared per
  set in the area's `di.xml` (`names`) and by `Api\GlyphNamesProviderInterface` items (`providers`) for names known
  only at run time. A declared name its set lacks is left out and logged.
- The generator (`generator/`, Node 22.18 or later): `npm run generate` downloads each listed file, refuses one
  whose integrity differs from the manifest, keeps only the drawing's geometry as path data and writes `data/`;
  `npm run verify-data` proves the committed data is what the manifest generates; `npm run pin` fills in the
  integrity of glyphs added to the manifest.
