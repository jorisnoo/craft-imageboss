<?php

use Noo\CraftImageboss\builders\NullImageBossBuilder;
use Noo\CraftImageboss\builders\TransformResult;
use Noo\CraftImageboss\builders\TransformResultItem;
use Noo\CraftImageboss\Tests\Fixtures\InterfacePreset;
use Noo\CraftImageboss\Tests\Fixtures\TestPreset;

// --- URL generation ---

it('generates imageboss url with width operation', function () {
    $builder = createBuilder()->width(800);

    $url = $builder->url();

    expect($url)->toContain('https://img.imageboss.me')
        ->and($url)->toContain('test-source')
        ->and($url)->toContain('width/800')
        ->and($url)->toContain('format:auto');
});

it('generates imageboss url with cover operation when height is set', function () {
    $builder = createBuilder()->width(800)->height(600);

    $url = $builder->url();

    expect($url)->toContain('cover/800x600');
});

it('calculates height from ratio', function () {
    $builder = createBuilder()->width(800)->ratio(16 / 9);

    $url = $builder->url();

    expect($url)->toContain('cover/800x450');
});

it('uses default width from config when no width specified', function () {
    $settings = createSettings(['defaultWidth' => 500]);
    $builder = createBuilder(settings: $settings);

    $url = $builder->url();

    expect($url)->toContain('width/500');
});

it('includes format override in url', function () {
    $builder = createBuilder()->width(800)->format('jpg');

    $url = $builder->url();

    expect($url)->toContain('format:jpg')
        ->and($url)->not->toContain('format:auto');
});

it('includes quality in url when set', function () {
    $builder = createBuilder()->width(800)->quality(90);

    $url = $builder->url();

    expect($url)->toContain('quality:90');
});

it('omits quality from url by default', function () {
    $builder = createBuilder()->width(800);

    $url = $builder->url();

    expect($url)->not->toContain('quality:');
});

// --- Animation ---

it('includes animation:true in url when animation() is enabled', function () {
    $url = createBuilder()->width(300)->animation()->url();

    expect($url)->toContain('animation:true');
});

it('includes animation:true in url when animation(true) is passed', function () {
    $url = createBuilder()->width(300)->animation(true)->url();

    expect($url)->toContain('animation:true');
});

it('omits animation from url by default', function () {
    $url = createBuilder()->width(300)->url();

    expect($url)->not->toContain('animation:');
});

it('omits animation from url when animation is false or null', function () {
    $urlFalse = createBuilder()->width(300)->animation(false)->url();
    $urlNull = createBuilder()->width(300)->animation(null)->url();

    expect($urlFalse)->not->toContain('animation:')
        ->and($urlNull)->not->toContain('animation:');
});

it('combines animation with mp4 format conversion in url', function () {
    $url = createBuilder()->width(300)->height(300)->animation()->format('mp4')->url();

    expect($url)->toContain('cover/300x300')
        ->and($url)->toContain('animation:true')
        ->and($url)->toContain('format:mp4');
});

it('applies animation from preset configuration', function () {
    $settings = createSettings([
        'presets' => ['gif' => ['min' => 300, 'max' => 300, 'animation' => true]],
    ]);

    $url = createBuilder(settings: $settings)->preset('gif')->width(300)->url();

    expect($url)->toContain('animation:true');
});

// --- Focal points ---

it('includes focal point in url', function () {
    $asset = createMockAsset(hasFocalPoint: true, focalPoint: ['x' => 0.25, 'y' => 0.75]);

    $builder = createBuilder($asset)->width(800);

    $url = $builder->url();

    expect($url)->toContain('fp-x:0.25,fp-y:0.75');
});

it('defaults to center when asset has no focal point', function () {
    $asset = createMockAsset(hasFocalPoint: false);

    $builder = createBuilder($asset)->width(800);

    $url = $builder->url();

    expect($url)->toContain('fp-x:0.5,fp-y:0.5');
});

// --- Signing ---

it('signs url when token is configured', function () {
    $settings = createSettings(['token' => 'test-secret']);
    $builder = createBuilder(settings: $settings)->width(800);

    $url = $builder->url();

    expect($url)->toContain('?bossToken=');
});

it('does not sign url when no token', function () {
    $builder = createBuilder()->width(800);

    $url = $builder->url();

    expect($url)->not->toContain('bossToken');
});

it('generates correct hmac signature', function () {
    $settings = createSettings(['token' => 'test-secret']);
    $builder = createBuilder(settings: $settings)->width(800);

    $url = $builder->url();

    // Extract the path and verify the token
    $parsedUrl = parse_url($url);
    $path = $parsedUrl['path'];
    parse_str($parsedUrl['query'] ?? '', $query);

    $expectedToken = hash_hmac('sha256', $path, 'test-secret');

    expect($query['bossToken'])->toBe($expectedToken);
});

// --- Presets ---

it('loads preset configuration', function () {
    $builder = createBuilder()->preset('card');

    $srcset = $builder->srcset();

    expect($srcset)->toBeArray()
        ->and($srcset[0]['width'])->toBe(300)
        ->and(end($srcset)['width'])->toBe(800);
});

it('applies ratio from preset', function () {
    $builder = createBuilder()->preset('thumbnail')->width(400);

    $url = $builder->url();

    expect($url)->toContain('cover/400x400');
});

it('applies interval from preset', function () {
    $builder = createBuilder()->preset('thumbnail');

    $srcset = $builder->srcset();
    $widths = array_column($srcset, 'width');

    expect($widths)->toBe([200, 450, 700]);
});

it('applies format from preset', function () {
    $builder = createBuilder()->preset('shareImage');

    $url = $builder->url();

    expect($url)->toContain('format:jpg')
        ->and($url)->not->toContain('format:auto');
});

it('applies quality from preset', function () {
    $settings = createSettings(['presets' => ['hd' => ['min' => 800, 'max' => 800, 'quality' => 90]]]);
    $builder = createBuilder(settings: $settings)->preset('hd');

    $url = $builder->url();

    expect($url)->toContain('quality:90');
});

it('ignores unknown preset', function () {
    $builder = createBuilder()->preset('nonexistent')->width(800);

    $url = $builder->url();

    expect($url)->toContain('width/800');
});

it('accepts backed enum for preset selection', function () {
    $builder = createBuilder()->preset(TestPreset::Card);

    $srcset = $builder->srcset();

    expect($srcset)->toBeArray()
        ->and($srcset[0]['width'])->toBe(300)
        ->and(end($srcset)['width'])->toBe(800);
});

it('accepts interface-based preset without config lookup', function () {
    $builder = createBuilder()->preset(InterfacePreset::Custom);

    $srcset = $builder->srcset();

    expect($srcset)->toBeArray()
        ->and($srcset[0]['width'])->toBe(100)
        ->and(end($srcset)['width'])->toBe(500);
});

it('applies ratio from interface-based preset', function () {
    $builder = createBuilder()->preset(InterfacePreset::WithRatio)->width(400);

    $url = $builder->url();

    expect($url)->toContain('cover/400x200');
});

it('applies interval from interface-based preset', function () {
    $builder = createBuilder()->preset(InterfacePreset::WithInterval);

    $srcset = $builder->srcset();
    $widths = array_column($srcset, 'width');

    expect($widths)->toBe([150, 300, 450]);
});

it('interface preset takes precedence over config lookup', function () {
    $settings = createSettings(['presets' => ['custom' => ['min' => 999, 'max' => 9999]]]);
    $builder = createBuilder(settings: $settings)->preset(InterfacePreset::Custom);

    $srcset = $builder->srcset();

    expect($srcset[0]['width'])->toBe(100)
        ->and(end($srcset)['width'])->toBe(500);
});

// --- Width generation ---

it('generates correct widths with default interval', function () {
    $builder = createBuilder()->min(300)->max(900);

    $srcset = $builder->srcset();
    $widths = array_column($srcset, 'width');

    expect($widths)->toBe([300, 620, 900]);
});

it('generates correct widths with custom interval', function () {
    $builder = createBuilder()->min(200)->max(600)->interval(200);

    $srcset = $builder->srcset();
    $widths = array_column($srcset, 'width');

    expect($widths)->toBe([200, 400, 600]);
});

it('limits responsive widths to the raster source and keeps the final width', function (?int $width, string $path, array $expected) {
    $asset = createMockAsset(width: $width, path: $path);
    $candidates = createBuilder($asset)->min(400)->max(1000)->interval(200)->srcset();

    expect(array_column($candidates, 'width'))->toBe($expected);
})->with([
    'below minimum' => [267, 'photo.jpg', [267]],
    'at minimum' => [400, 'photo.jpg', [400]],
    'between steps' => [705, 'photo.webp', [400, 600, 705]],
    'on a step' => [800, 'photo.png', [400, 600, 800]],
    'above maximum' => [1200, 'photo.jpg', [400, 600, 800, 1000]],
    'unknown' => [null, 'photo.jpg', [400, 600, 800, 1000]],
    'invalid' => [0, 'photo.jpg', [400, 600, 800, 1000]],
    'vector' => [120, 'logo.SVG', [400, 600, 800, 1000]],
]);

it('scales a small preset crop without changing the placeholder or single URL', function () {
    $builder = createBuilder(createMockAsset(width: 160, height: 120))->preset('card');
    $result = $builder->transform();

    expect($result->srcset())->toContain('/cover/160x200/')->toEndWith(' 160w')
        ->and($result->last()->height)->toBe(200)
        ->and($builder->url())->toContain('/cover/800x1000/')
        ->and(rawurldecode($builder->placeholder()))->toContain("width='300' height='375'");
});

it('limits native Craft transform requests before generating URLs', function () {
    $asset = createMockAsset(width: 400, height: 267);
    $asset->shouldReceive('getUrl')->once()->with(['width' => 400])->andReturn('/small.jpg');
    $builder = createBuilder($asset, createSettings(['source' => null]));

    expect($builder->preset('hero')->srcsetString())->toBe('/small.jpg 400w');
});

it('always includes max width in srcset', function () {
    $builder = createBuilder()->min(300)->max(700)->interval(200);

    $srcset = $builder->srcset();
    $widths = array_column($srcset, 'width');

    expect($widths)->toBe([300, 500, 700]);
});

it('ignores invalid preset dimensions and bounds a misconfigured default range', function () {
    $settings = createSettings([
        'defaultInterval' => 0, 'defaultWidth' => 0,
        'presets' => ['broken' => ['min' => 0, 'max' => 150, 'ratio' => -2, 'interval' => -1]],
    ]);
    $builder = createBuilder(settings: $settings);
    expect($settings->validate())->toBeFalse()
        ->and($settings->getErrors())->toHaveKeys(['defaultInterval', 'defaultWidth'])
        ->and($builder->url())->toContain('/width/1/');

    $candidates = $builder->preset('broken')->srcset();
    expect(count($candidates))->toBeLessThanOrEqual(50)
        ->and($candidates[0]['width'])->toBe(1)
        ->and($candidates[0]['height'])->toBeNull()
        ->and(end($candidates)['width'])->toBe(150);
});

it('resolves preset widths and scales explicit dimensions for each candidate', function () {
    expect(createBuilder()->preset('shareImage')->url())->toContain('/cover/1200x630/')
        ->and(createBuilder()->min(240)->url())->toContain('/width/240/');

    $builder = createBuilder()->width(800)->height(600);
    expect($builder->transform()->last()->url)->toContain('/cover/800x600/');
    $candidates = $builder->min(400)->interval(200)->srcset();
    expect(array_column($candidates, 'width'))->toBe([400, 600, 800])
        ->and(array_column($candidates, 'height'))->toBe([300, 450, 600])
        ->and($candidates[1]['url'])->toContain('/cover/600x450/');
});

// --- Srcset string ---

it('generates srcset string format', function () {
    $builder = createBuilder()->min(300)->max(500)->interval(200);

    $srcsetString = $builder->srcsetString();

    expect($srcsetString)->toContain('300w')
        ->and($srcsetString)->toContain('500w')
        ->and($srcsetString)->toContain(', ');
});

// --- Aspect ratio ---

it('returns explicit ratio from aspectRatio()', function () {
    $builder = createBuilder()->ratio(16 / 9);

    expect($builder->aspectRatio())->toBe(16 / 9);
});

it('calculates aspectRatio() from width and height', function () {
    $builder = createBuilder()->width(800)->height(600);

    expect($builder->aspectRatio())->toBe(800 / 600);
});

it('returns null from aspectRatio() when insufficient data', function () {
    $builder = createBuilder();

    expect($builder->aspectRatio())->toBeNull();

    $builderWithWidth = createBuilder()->width(800);

    expect($builderWithWidth->aspectRatio())->toBeNull();
});

it('prefers explicit ratio over calculated ratio in aspectRatio()', function () {
    $builder = createBuilder()->width(800)->height(600)->ratio(16 / 9);

    expect($builder->aspectRatio())->toBe(16 / 9);
});

// --- Placeholder ---

it('generates placeholder with explicit width and height', function () {
    $placeholder = createBuilder()->width(800)->height(600)->placeholder();

    expect($placeholder)->toBe('data:image/svg+xml;charset=utf-8,%3Csvg%20xmlns%3D%27http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%27%20width%3D%27800%27%20height%3D%27600%27%2F%3E');
});

it('generates placeholder with width and ratio', function () {
    $placeholder = createBuilder()->width(800)->ratio(16 / 9)->placeholder();

    expect($placeholder)->toBe('data:image/svg+xml;charset=utf-8,%3Csvg%20xmlns%3D%27http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%27%20width%3D%27800%27%20height%3D%27450%27%2F%3E');
});

it('generates placeholder from asset native dimensions', function () {
    $asset = createMockAsset(width: 1920, height: 1080);

    $placeholder = createBuilder($asset)->placeholder();

    expect($placeholder)->toBe('data:image/svg+xml;charset=utf-8,%3Csvg%20xmlns%3D%27http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%27%20width%3D%271920%27%20height%3D%271080%27%2F%3E');
});

it('generates placeholder from preset min width and ratio', function () {
    $placeholder = createBuilder()->preset('card')->placeholder();

    expect($placeholder)->toStartWith('data:image/svg+xml;charset=utf-8,')
        ->and(rawurldecode($placeholder))->toContain("width='300'");
});

it('returns empty string for placeholder when dimensions are unresolvable', function () {
    $asset = createMockAsset();

    $placeholder = createBuilder($asset)->placeholder();

    expect($placeholder)->toBe('');
});

it('generates placeholder starting with data uri prefix', function () {
    $asset = createMockAsset(width: 400, height: 300);

    $placeholder = createBuilder($asset)->placeholder();

    expect($placeholder)->toStartWith('data:image/svg+xml;charset=utf-8,');
});

it('generates a placeholder free of whitespace so it survives in a srcset', function () {
    $placeholder = createBuilder()->width(800)->height(600)->placeholder('#f0f0f0');

    // srcset splits candidates on whitespace, so a single space here would make the
    // whole candidate list unparseable and send the browser back to the src.
    expect($placeholder)->not->toMatch('/\s/');
});

// --- Null builder ---

it('returns empty values from null builder', function () {
    $builder = new NullImageBossBuilder();

    expect($builder->url())->toBe('')
        ->and($builder->srcset())->toBe([])
        ->and($builder->srcsetString())->toBe('')
        ->and($builder->placeholder())->toBe('')
        ->and($builder->aspectRatio())->toBeNull();
});

it('allows chaining on null builder', function () {
    $builder = new NullImageBossBuilder();

    $result = $builder->width(800)->height(600)->ratio(16 / 9)->min(320)->max(2560)->interval(320)->quality(90)->url();

    expect($result)->toBe('');
});

it('returns empty string for placeholder from null builder', function () {
    $builder = new NullImageBossBuilder();

    expect($builder->placeholder())->toBe('');
});

// --- Null safety ---

it('ignores null values passed to setter methods', function () {
    $builder = createBuilder()
        ->width(800)
        ->height(null)
        ->ratio(null)
        ->min(300)
        ->max(null)
        ->interval(null)
        ->format(null)
        ->quality(null);

    $url = $builder->url();

    expect($url)->toContain('width/800')
        ->and($url)->not->toContain('cover/');

    $srcset = $builder->srcset();

    expect($srcset[0]['width'])->toBe(300);
});

// --- Trait helpers ---

it('provides helper methods via trait', function () {
    expect(InterfacePreset::Custom->min())->toBe(100)
        ->and(InterfacePreset::Custom->max())->toBe(500)
        ->and(InterfacePreset::Custom->ratio())->toBeNull()
        ->and(InterfacePreset::Custom->interval())->toBeNull()
        ->and(InterfacePreset::WithRatio->ratio())->toBe(2.0)
        ->and(InterfacePreset::WithInterval->interval())->toBe(150);
});

// --- Fallback mode ---

it('falls back to craft transform url when no source configured', function () {
    $settings = createSettings(['source' => null]);
    $asset = createMockAsset();
    $asset->shouldReceive('getUrl')->with(['width' => 800])->andReturn('/transforms/test_800.jpg');

    $builder = createBuilder($asset, $settings)->width(800);

    $url = $builder->url();

    expect($url)->toBe('/transforms/test_800.jpg');
});

it('passes height and crop mode in fallback', function () {
    $settings = createSettings(['source' => null]);
    $asset = createMockAsset();
    $asset->shouldReceive('getUrl')
        ->with(['width' => 800, 'height' => 450, 'mode' => 'crop'])
        ->andReturn('/transforms/test_800x450.jpg');

    $builder = createBuilder($asset, $settings)->width(800)->ratio(16 / 9);

    $url = $builder->url();

    expect($url)->toBe('/transforms/test_800x450.jpg');
});

it('passes format in fallback', function () {
    $settings = createSettings(['source' => null]);
    $asset = createMockAsset();
    $asset->shouldReceive('getUrl')
        ->with(['width' => 800, 'format' => 'webp'])
        ->andReturn('/transforms/test_800.webp');

    $builder = createBuilder($asset, $settings)->width(800)->format('webp');

    $url = $builder->url();

    expect($url)->toBe('/transforms/test_800.webp');
});

it('passes quality in fallback', function () {
    $settings = createSettings(['source' => null]);
    $asset = createMockAsset();
    $asset->shouldReceive('getUrl')
        ->with(['width' => 800, 'quality' => 90])
        ->andReturn('/transforms/test_800.jpg');

    $builder = createBuilder($asset, $settings)->width(800)->quality(90);

    $url = $builder->url();

    expect($url)->toBe('/transforms/test_800.jpg');
});

it('generates srcset in fallback mode', function () {
    $settings = createSettings(['source' => null]);
    $asset = createMockAsset();
    $asset->shouldReceive('getUrl')->andReturnUsing(function (array $params) {
        $w = $params['width'];
        return "/transforms/test_{$w}.jpg";
    });

    $builder = createBuilder($asset, $settings)->min(300)->max(500)->interval(200);

    $srcset = $builder->srcset();

    expect($srcset)->toHaveCount(2)
        ->and($srcset[0]['url'])->toBe('/transforms/test_300.jpg')
        ->and($srcset[0]['width'])->toBe(300)
        ->and($srcset[1]['url'])->toBe('/transforms/test_500.jpg')
        ->and($srcset[1]['width'])->toBe(500);
});

// --- Asset path in URL ---

it('includes asset path in imageboss url', function () {
    $asset = createMockAsset(path: 'photos/hero.jpg');
    $builder = createBuilder($asset)->width(800);

    $url = $builder->url();

    expect($url)->toContain('photos/hero.jpg');
});

it('sanitizes path with backslashes', function () {
    $asset = createMockAsset(path: 'photos\\sub\\test.jpg');
    $builder = createBuilder($asset)->width(800);

    $url = $builder->url();

    expect($url)->toContain('photos/sub/test.jpg')
        ->and($url)->not->toContain('\\');
});

it('sanitizes path with double dots', function () {
    $asset = createMockAsset(path: '../secret/test.jpg');
    $builder = createBuilder($asset)->width(800);

    $url = $builder->url();

    expect($url)->not->toContain('..')
        ->and($url)->toContain('secret/test.jpg');
});

// --- CDN operation ---

it('generates cdn url with source and asset path', function () {
    $asset = createMockAsset(path: 'logos/brand.svg');
    $url = createBuilder($asset)->cdn();

    expect($url)->toContain('https://img.imageboss.me')
        ->and($url)->toContain('test-source')
        ->and($url)->toContain('/cdn/')
        ->and($url)->toEndWith('logos/brand.svg');
});

it('cdn url omits transform options', function () {
    $asset = createMockAsset(path: 'logos/brand.svg');
    $url = createBuilder($asset)->width(800)->format('webp')->quality(90)->cdn();

    expect($url)->not->toContain('width/')
        ->and($url)->not->toContain('cover/')
        ->and($url)->not->toContain('format:')
        ->and($url)->not->toContain('quality:')
        ->and($url)->not->toContain('fp-x:');
});

it('signs cdn url when token is configured', function () {
    $settings = createSettings(['token' => 'test-secret']);
    $url = createBuilder(settings: $settings)->cdn();

    $parsed = parse_url($url);
    parse_str($parsed['query'] ?? '', $query);

    expect($query['bossToken'])->toBe(hash_hmac('sha256', $parsed['path'], 'test-secret'));
});

it('falls back to asset getUrl when no source configured', function () {
    $settings = createSettings(['source' => null]);
    $asset = createMockAsset();
    $asset->shouldReceive('getUrl')->withNoArgs()->andReturn('/uploads/logo.svg');

    $url = createBuilder($asset, $settings)->cdn();

    expect($url)->toBe('/uploads/logo.svg');
});

it('returns empty string from null builder cdn', function () {
    $builder = new NullImageBossBuilder();

    expect($builder->cdn())->toBe('');
});

it('includes compression:false in cdn url when option is set', function () {
    $asset = createMockAsset(path: 'logos/brand.svg');
    $url = createBuilder($asset)->cdn(['compression' => false]);

    expect($url)->toContain('/cdn/compression:false/')
        ->and($url)->toEndWith('logos/brand.svg');
});

it('includes compression:true in cdn url when option is set', function () {
    $asset = createMockAsset(path: 'logos/brand.svg');
    $url = createBuilder($asset)->cdn(['compression' => true]);

    expect($url)->toContain('/cdn/compression:true/');
});

it('omits options segment from cdn url when no options are provided', function () {
    $asset = createMockAsset(path: 'logos/brand.svg');
    $url = createBuilder($asset)->cdn();

    expect($url)->toContain('/cdn/logos/brand.svg')
        ->and($url)->not->toContain('compression:')
        ->and($url)->not->toContain('download:');
});

it('includes download:1 in url when download(true) is set', function () {
    $url = createBuilder()->width(800)->download(true)->url();

    expect($url)->toContain('download:1');
});

it('includes custom filename in url when download is a string', function () {
    $url = createBuilder()->width(800)->download('annual-report.pdf')->url();

    expect($url)->toContain('download:annual-report.pdf');
});

it('omits download from url when download is false or null', function () {
    $urlFalse = createBuilder()->width(800)->download(false)->url();
    $urlNull = createBuilder()->width(800)->download(null)->url();
    $urlNone = createBuilder()->width(800)->url();

    expect($urlFalse)->not->toContain('download:')
        ->and($urlNull)->not->toContain('download:')
        ->and($urlNone)->not->toContain('download:');
});

it('generates cdn download url when only download is set', function () {
    $asset = createMockAsset(path: 'docs/report.pdf');
    $url = createBuilder($asset)->download(true)->url();

    expect($url)->toBe('https://img.imageboss.me/test-source/cdn/download:1/docs/report.pdf');
});

it('generates cdn download url with custom filename', function () {
    $asset = createMockAsset(path: 'docs/report.pdf');
    $url = createBuilder($asset)->download('annual-report.pdf')->url();

    expect($url)->toBe('https://img.imageboss.me/test-source/cdn/download:annual-report.pdf/docs/report.pdf');
});

it('keeps custom download names inside one options segment', function () {
    $builder = createBuilder()->download('report, final/v2.pdf');
    expect($builder->cdn())->toContain('/download:report%2C%20final-v2.pdf/')
        ->and($builder->width(400)->url())->toContain(',download:report%2C%20final-v2.pdf/')
        ->and(createBuilder()->download(' / ')->url())->not->toContain('download:');
});

it('falls back to asset url for cdn download when no source is configured', function () {
    $asset = createMockAsset(path: 'docs/report.pdf');
    $asset->shouldReceive('getUrl')->andReturn('/uploads/docs/report.pdf');

    $url = createBuilder($asset, createSettings(['source' => null]))->download(true)->url();

    expect($url)->toBe('/uploads/docs/report.pdf');
});

it('keeps plain downloads on the CDN until a transform is requested', function () {
    $settings = createSettings(['presets' => ['jpeg' => ['format' => 'jpg']]]);
    $builder = createBuilder(createMockAsset(path: 'photo.png'), $settings)->download(true);

    expect($builder->animation(false)->quality(0)->format(null)->url())->toContain('/cdn/download:1/photo.png')
        ->and($builder->preset('jpeg')->url())->toContain('/width/1000/', 'format:jpg,download:1/photo.png')
        ->and($builder->cdn())->toContain('/cdn/download:1/photo.png');
});

it('uses the default width for a Craft download transform without dimensions', function () {
    $asset = createMockAsset(path: 'photo.png');
    $asset->shouldReceive('getUrl')
        ->with(['width' => 900, 'format' => 'jpg', 'quality' => 80])
        ->andReturn('/transformed/photo.jpg');
    $builder = createBuilder($asset, createSettings(['source' => null, 'defaultWidth' => 900]));

    expect($builder->format('jpg')->quality(80)->download('photo.jpg')->url())->toBe('/transformed/photo.jpg');
});

it('signs cdn download url when token is set', function () {
    $asset = createMockAsset(path: 'docs/report.pdf');
    $url = createBuilder($asset, createSettings(['token' => 'secret']))->download(true)->url();

    expect($url)->toContain('/test-source/cdn/download:1/docs/report.pdf?bossToken=');
});

it('still applies width transform when download is combined with width', function () {
    $url = createBuilder()->width(800)->download(true)->url();

    expect($url)->toContain('width/800')
        ->and($url)->toContain('download:1');
});

it('includes download in cdn url when chained on builder', function () {
    $asset = createMockAsset(path: 'docs/report.pdf');
    $url = createBuilder($asset)->download(true)->cdn();

    expect($url)->toContain('/cdn/download:1/')
        ->and($url)->toEndWith('docs/report.pdf');
});

it('combines compression option and download builder method in cdn url', function () {
    $asset = createMockAsset(path: 'logos/brand.svg');
    $url = createBuilder($asset)->download(true)->cdn(['compression' => false]);

    expect($url)->toContain('/cdn/compression:false,download:1/');
});

// --- TransformResult ---

it('returns TransformResult from transform()', function () {
    $result = createBuilder()->min(300)->max(500)->interval(200)->transform();

    expect($result)->toBeInstanceOf(TransformResult::class);
});

it('provides first and last items from TransformResult', function () {
    $result = createBuilder()->min(300)->max(700)->interval(200)->transform();

    $first = $result->first();
    $last = $result->last();

    expect($first)->toBeInstanceOf(TransformResultItem::class)
        ->and($first->width)->toBe(300)
        ->and($last)->toBeInstanceOf(TransformResultItem::class)
        ->and($last->width)->toBe(700);
});

it('provides all items from TransformResult', function () {
    $result = createBuilder()->min(300)->max(700)->interval(200)->transform();

    $all = $result->all();

    expect($all)->toHaveCount(3)
        ->and($all[0])->toBeInstanceOf(TransformResultItem::class)
        ->and($all[0]->width)->toBe(300)
        ->and($all[1]->width)->toBe(500)
        ->and($all[2]->width)->toBe(700);
});

it('casts TransformResultItem to url string', function () {
    $result = createBuilder()->min(800)->max(800)->transform();

    $last = $result->last();

    expect((string) $last)->toContain('width/800');
});

it('casts TransformResult to srcset string', function () {
    $result = createBuilder()->min(300)->max(500)->interval(200)->transform();

    expect((string) $result)->toContain('300w')
        ->and((string) $result)->toContain('500w');
});

it('returns srcset string from TransformResult', function () {
    $result = createBuilder()->min(300)->max(500)->interval(200)->transform();

    expect($result->srcset())->toContain('300w')
        ->and($result->srcset())->toContain('500w');
});

it('includes height in TransformResultItem when ratio is set', function () {
    $result = createBuilder()->min(300)->max(500)->interval(200)->ratio(16 / 9)->transform();

    $first = $result->first();

    expect($first->height)->toBe(169);
});

it('has null height in TransformResultItem when no ratio', function () {
    $result = createBuilder()->min(300)->max(500)->interval(200)->transform();

    $first = $result->first();

    expect($first->height)->toBeNull();
});

it('returns null first and last from empty TransformResult', function () {
    $builder = new NullImageBossBuilder();
    $result = $builder->transform();

    expect($result->first())->toBeNull()
        ->and($result->last())->toBeNull()
        ->and($result->all())->toBe([])
        ->and($result->srcset())->toBe('')
        ->and((string) $result)->toBe('');
});

// --- Placeholder with color ---

it('generates placeholder with color', function () {
    $placeholder = createBuilder()->width(800)->height(600)->placeholder('transparent');

    expect(rawurldecode($placeholder))->toContain("style='background:transparent'")
        ->and(rawurldecode($placeholder))->toContain("width='800'")
        ->and(rawurldecode($placeholder))->toContain("height='600'");
});

it('generates placeholder without color by default', function () {
    $placeholder = createBuilder()->width(800)->height(600)->placeholder();

    expect(rawurldecode($placeholder))->not->toContain('style')
        ->and(rawurldecode($placeholder))->not->toContain('background');
});

it('generates placeholder with hex color', function () {
    $placeholder = createBuilder()->width(400)->height(300)->placeholder('#f0f0f0');

    // The `#` must stay percent-encoded, or the data URI ends at the fragment and the SVG is cut off.
    expect($placeholder)->toContain('%23f0f0f0')
        ->and($placeholder)->not->toContain('#')
        ->and(rawurldecode($placeholder))->toContain("style='background:#f0f0f0'");
});

it('omits invalid placeholder colors without changing the SVG structure', function () {
    $svg = rawurldecode(explode(',', createBuilder()->width(40)->height(30)->placeholder("artist's blue"), 2)[1]);
    $document = simplexml_load_string($svg);
    expect((string) $document['width'])->toBe('40')
        ->and(isset($document['style']))->toBeFalse();
});
