# Icons for Magento 2

One place for the icons every module draws. The package holds the whole of Material Symbols (outlined and filled)
and Lucide as generated data, and serves them three ways: as inline SVG for a server-rendered page, as the glyphs an
admin page prints once for its browser code, and as a catalogue a person searches for an icon. A module draws an icon
by name; it never copies an SVG.

## What it holds

| Set code | Source | Icons | Drawn with |
|---|---|---|---|
| `material-symbols-outlined` | Material Symbols, outlined, weight 400, the 20 px drawing, at commit `10ecc147` of [google/material-design-icons](https://github.com/google/material-design-icons) | 4,157 | `fill="currentColor"`, view box `0 -960 960 960` |
| `material-symbols-filled` | the same, filled | 4,157 | as above |
| `lucide` | lucide-static 1.94.0 | 2,199 | a 2-unit stroke in `currentColor`, view box `0 0 24 24` |

Material Symbols draws an icon for its size on the screen. The 20 px drawing has the lines for icons of about 16 to
24 px, the size of an icon in a button, a list or a menu. A single glyph may come from another size of the same source:
`label` is the 24 px drawing in both Material sets, because its 20 px drawing is visibly smaller than its neighbours.

A set also answers **aliases**: names it keeps for a glyph its source draws under another one. `local_offer` draws
`sell` in both Material sets and `tag` in `lucide`, which answers several Material names, so that a design drawn with
one set can be drawn with the other. The aliases are listed in `generator/manifest.json`.

The data of a set is `data/<set code>/`: a file for each first character of a glyph's name (`s.json` holds `sell`), and
`names.json`, the names with the words they are found by. A set reads only the files of the names it is asked for.

## Requirements

- Magento Open Source or Adobe Commerce, PHP 8.1 to 8.5 (the range `composer.json` allows).
- `magento/framework` and `psr/log`.
- To change the glyph data only: Node.js 22.18 or later (the generator runs its TypeScript directly).

## Installation

Run from the Magento root.

```bash
composer require hryvinskyi/magento2-icons
bin/magento module:enable Hryvinskyi_Icons
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

The module has no settings and creates no table.

## Drawing an icon in a server-rendered page

Inject `Hryvinskyi\Icons\Api\SvgIconRendererInterface` into the view model and render a glyph by set and name:

```php
$this->icons->render('material-symbols-outlined', 'sell', 'my-icon');             // decorative
$this->icons->render('material-symbols-outlined', 'sell', 'my-icon', (string) __('On sale')); // an image named "On sale"
```

The result is one `<svg>` with the set's view box and attributes and a `width`/`height` of 24, so size it in CSS.
Without a label it is hidden from assistive technology (`aria-hidden="true"`); with one it is announced
(`role="img"`, `aria-label`). It is never focusable. The class and the label are escaped. A name the set does not
hold renders an empty string; a set code nobody pooled throws `UnknownIconSetException`. A module that renders
glyphs declares `hryvinskyi/magento2-icons` in `composer.json` and `Hryvinskyi_Icons` in its `module.xml` sequence.

## Glyphs for an admin page's browser code

`Hryvinskyi\Icons\Api\PageGlyphsInterface::getGlyphs()` gives the glyphs an area's pages print, by set and name:

```json
{"material-symbols-outlined": {"viewBox": "0 -960 960 960", "glyphs": {"sell": ["M…"]}}}
```

A page never receives a whole set, only the names modules declare for its area. Declare them in the area's
`di.xml` (`etc/adminhtml/di.xml` for admin pages); an area's array argument replaces the global one, so a global
declaration would be lost:

```xml
<type name="Hryvinskyi\Icons\Model\PageGlyphs">
    <arguments>
        <argument name="names" xsi:type="array">
            <item name="material-symbols-outlined" xsi:type="array">
                <item name="sell" xsi:type="string">sell</item>
            </item>
        </argument>
    </arguments>
</type>
```

Names known only at run time (an icon a merchant picks from a list other modules extend) come from an
`Api\GlyphNamesProviderInterface`, added as an item of the `providers` argument in the same file. A declared name
its set does not hold is left out and logged as a warning, and the page draws its fallback.

## Letting a person choose an icon

`Hryvinskyi\Icons\Api\IconCatalogueInterface` answers a screen where somebody picks an icon:

```php
$this->catalogue->sets();                             // ['material-symbols-outlined' => 'Material Symbols', …]
$found = $this->catalogue->search('lucide', 'arrow left', 0, 60);
$found->getNames();                                   // the first 60 names, in order
$found->getTotal();                                   // how many were found in all
```

Every word has to be found in the icon's name or its tags; without a word every icon is found. Names that start with
the words come first, then names that hold them, then icons that have them in their tags. Lucide's icons come with
tags; Material Symbols has none, so its icons are found by their names and aliases. A set that is not offered throws
`UnknownIconSetException`. Draw a found name with the set of the same code: `SvgIconRendererInterface`, or
`IconSetPoolInterface::get($code)->getPaths($name)` for its path data.

## Adding glyphs and sets

- **Glyphs from another module.** A module can ship its own glyph data file and add it to a set with an item of its own
  in the set's `files` argument, for example on `Hryvinskyi\Icons\Model\Set\MaterialSymbolsOutlined`:

  ```json
  {"glyphs": {"my_glyph": ["M…"]}, "aliases": {"my_alias": "my_glyph"}}
  ```

  With `{initial}` in the file id (`My_Module::data/{initial}.json`) the data is split as the package's own is: the set
  reads the file of the first character of the name it is asked for. There must be a file for each of `0` to `9` and `a`
  to `z`, with an empty `glyphs` object when no name starts with that character. A glyph or an alias that two files
  define differently fails when its name is asked for.
- **Making them findable.** A file `{"names": {"my_glyph": ["a tag", "another"]}}` in the `files` argument of the offered
  set, for example `Hryvinskyi\Icons\Model\Offered\MaterialSymbolsOutlined`, adds the names to the search. Name only
  glyphs the set draws.
- **Another set.** Add a virtual type of `Hryvinskyi\Icons\Model\IconSet` with its `code`, `viewBox`, `attributes` and
  `files`, and an item for it in the `sets` argument of `Hryvinskyi\Icons\Model\IconSetPool`. To offer it to a person,
  add a virtual type of `Hryvinskyi\Icons\Model\OfferedIconSet` with its `label` and `files`, and an item under the
  same code in the `sets` argument of `Hryvinskyi\Icons\Model\IconCatalogue`. A set without that item is not offered.

## Changing the packaged data

`generator/manifest.json` names the source of each set, pinned to a commit or a version, and its aliases. Run in
`generator/`:

```bash
npm ci
npm run generate
npm run verify-data
```

`npm run generate` writes `data/`; `npm run verify-data` proves that the committed data is what the manifest generates.

- **Another version of a source.** Change the `commit` or the `version` in the manifest, set the set's `sha256` to `""`
  and run `npm run pin`, which writes the digest of the set's files into the manifest. Then generate and verify. When the
  source renamed a glyph, add its old name to the set's `aliases`; an alias of a name the source draws itself is refused.
- **A glyph from another size.** Name its file in the `files` member of a `github-directory` source; the other glyphs keep
  the common `file`:

  ```json
  "files": {"label": "{name}/materialsymbolsoutlined/{name}_24px.svg"}
  ```

  The path is inside the source's `directory` at the same commit, and `{name}` stands for the glyph's name. A name the
  directory does not hold fails the run. The digest changes, so set the set's `sha256` to `""`, pin, generate and verify.
- **An alias.** Add it to the set's `aliases`, generate and verify. The digest stays the same.

The first run downloads about 8,300 small files from raw.githubusercontent.com, one listing from api.github.com and two
files from unpkg.com. No account or token is needed. The files are kept in `node_modules/.cache/icons-sources` (or
`--cache <dir>`), so a run that broke off goes on where it stopped: `npm run generate -- --cache <dir>`.

A set's files are refused as a whole when their digest differs from the manifest. Of each drawing only the geometry is
kept: path data, and circles, ellipses, rectangles, lines, polylines and polygons turned into path data. A drawing made
in another of the view boxes the manifest lists for its source is moved into the set's. Anything else in a file (a group,
a transform, a style, a script) fails the run and names the glyph, and nothing is written. The generator's own checks are
`npm test` and `npm run check`.

## Licences

The module's code is MIT (`LICENSE`). The glyph data keeps its sources' licences: Material Symbols under
Apache-2.0, Lucide under ISC (with MIT for the glyphs it derives from Feather). See `NOTICE` and `licenses/`.
