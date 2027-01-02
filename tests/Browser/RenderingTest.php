<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

// Starts with digits: the case a right-to-left page reorders.
const EMAIL = '2027.first+tag@sub-domain.example.com';

beforeEach(function () {
    Route::get('/fixture/{direction}/{level}', function (string $direction, string $level): string {
        $css = (string) file_get_contents(__DIR__.'/../../resources/css/email-cloak.css');

        return '<!doctype html><html lang="en" dir="'.$direction.'"><head><title>Fixture</title><style>'.$css.'</style></head>'
            .'<body><main><h1>Fixture</h1><p>'
            .Blade::render('@cloakedEmail($email, $level, $label)', [
                'email' => EMAIL,
                'level' => $level,
                'label' => request()->query('label'),
            ])
            .'</p></main></body></html>';
    });
});

/**
 * Text as a visitor sees it: laid out characters, sorted by line then by column.
 */
const PAINTED_TEXT = <<<'JS'
(() => {
    const link = document.querySelector('a.email-cloak');
    const walker = document.createTreeWalker(link, NodeFilter.SHOW_TEXT);
    const glyphs = [];

    while (walker.nextNode()) {
        for (let i = 0; i < walker.currentNode.length; i++) {
            const range = document.createRange();
            range.setStart(walker.currentNode, i);
            range.setEnd(walker.currentNode, i + 1);
            const box = range.getBoundingClientRect();

            if (box.width > 0) {
                glyphs.push({ char: range.toString(), x: box.left, y: Math.round(box.top) });
            }
        }
    }

    return glyphs.sort((a, b) => a.y - b.y || a.x - b.x).map((glyph) => glyph.char).join('');
})()
JS;

it('paints the exact address', function (string $level) {
    visit("/fixture/ltr/{$level}")->assertScript(PAINTED_TEXT, EMAIL);
})->with(['light', 'balanced', 'paranoid']);

it('paints the exact address on a screen too narrow for one line', function (string $level) {
    visit("/fixture/ltr/{$level}")->resize(160, 600)->assertScript(PAINTED_TEXT, EMAIL);
})->with(['light', 'balanced', 'paranoid']);

it('copies the exact address', function (string $level) {
    visit("/fixture/ltr/{$level}")->assertScript(<<<'JS'
        (() => {
            getSelection().selectAllChildren(document.querySelector('a.email-cloak'));

            return getSelection().toString();
        })()
        JS, EMAIL);
})->with(['light', 'balanced']);

it('paints the exact address on a right-to-left page', function (string $level) {
    visit("/fixture/rtl/{$level}")->assertScript(PAINTED_TEXT, EMAIL);
})->with(['light', 'balanced', 'paranoid']);

it('wraps a label between words', function () {
    visit('/fixture/ltr/light?label=Contacter+le+service+administratif+et+juridique')
        ->resize(200, 600)
        ->assertScript(<<<'JS'
            (() => {
                const text = document.querySelector('a.email-cloak').firstChild;

                return [...text.data.matchAll(/\S+/g)].filter((word) => {
                    const range = document.createRange();
                    range.setStart(text, word.index);
                    range.setEnd(text, word.index + word[0].length);

                    return range.getClientRects().length > 1;
                }).length;
            })()
            JS, 0);
});
