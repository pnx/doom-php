<?php

declare(strict_types=1);

namespace Doom\Render;

use Doom\Graphics\DoomPalette;
use Doom\Graphics\Patch;
use Doom\Graphics\Sprite;
use GdImage;
use InvalidArgumentException;
use RuntimeException;
use function is_array, is_int, strlen, count, array_key_exists;

class SpriteGifRenderer
{
    /** @var array<int, array{0: int, 1: int, 2: int}> */
    private readonly array $palette;

    /**
     * @param array<int, array{0: int, 1: int, 2: int}>|null $palette
     */
    public function __construct(?array $palette = null)
    {
        $this->palette = $palette === null
            ? DoomPalette::default()->toArray()
            : self::normalizePalette($palette);
    }

    /**
     * @param Sprite[] $sprites
     */
    public function toGif(
        array $sprites,
        int $delayCentiseconds = 50,
        ?int $targetWidth = null,
        ?int $targetHeight = null,
    ): string
    {
        self::assertGdAvailable();

        $frames = $this->orderedFrames($sprites);
        $framesWithOrigins = self::applyFrameOrigins($frames);
        $gdFrames = [];

        foreach ($framesWithOrigins as $frame) {
            $rendered = $this->renderFrame($frame, $frame['canvas_width'], $frame['canvas_height']);
            $gdFrames[] = FixedDimensionScaler::scale($rendered, $targetWidth, $targetHeight, 'sprite GIF');
        }

        return AnimatedGifBuilder::fromFrames($gdFrames, $delayCentiseconds, 0);
    }

    /**
     * @param Sprite[] $sprites
     * @return array<int, array{
     *   sprite:string,
     *   frame:string,
     *   rotation:int,
     *   mirrored:bool,
     *   patch:Patch,
     *   source_index:int,
     *   left_offset:int,
     *   top_offset:int
     * }>
     */
    public function orderedFrames(array $sprites): array
    {
        $frames = self::expandFrames($sprites);

        usort($frames, static function (array $a, array $b): int {
            $spriteCompare = strcmp($a['sprite'], $b['sprite']);
            if ($spriteCompare !== 0) {
                return $spriteCompare;
            }

            $rotationCompare = $a['rotation'] <=> $b['rotation'];
            if ($rotationCompare !== 0) {
                return $rotationCompare;
            }

            $frameCompare = strcmp($a['frame'], $b['frame']);
            if ($frameCompare !== 0) {
                return $frameCompare;
            }

            $mirrorCompare = (int) $a['mirrored'] <=> (int) $b['mirrored'];
            if ($mirrorCompare !== 0) {
                return $mirrorCompare;
            }

            return $a['source_index'] <=> $b['source_index'];
        });

        return $frames;
    }

    /**
     * @param array<int, array{
     *   sprite:string,
     *   frame:string,
     *   rotation:int,
     *   mirrored:bool,
     *   patch:Patch,
     *   source_index:int,
     *   left_offset:int,
     *   top_offset:int,
     *   origin_x:int,
     *   origin_y:int,
     *   canvas_width:int,
     *   canvas_height:int
     * }> $frame
     */
    private function renderFrame(array $frame, int $canvasWidth, int $canvasHeight): GdImage
    {
        $canvas = imagecreatetruecolor($canvasWidth, $canvasHeight);

        if ($canvas === false) {
            throw new RuntimeException('Unable to create GD image resource for sprite frame.');
        }

        $background = imagecolorallocate($canvas, 0, 0, 0);
        if ($background === false) {
            throw new RuntimeException('Unable to allocate sprite frame background color.');
        }

        if (imagefilledrectangle($canvas, 0, 0, $canvasWidth - 1, $canvasHeight - 1, $background) !== true) {
            throw new RuntimeException('Unable to fill sprite frame background.');
        }

        $patchImage = $this->renderPatchSurface($frame['patch']);

        if ($frame['mirrored'] && imageflip($patchImage, IMG_FLIP_HORIZONTAL) !== true) {
            throw new RuntimeException('Unable to mirror sprite frame image.');
        }

        if (imagecopy(
            $canvas,
            $patchImage,
            $frame['origin_x'],
            $frame['origin_y'],
            0,
            0,
            $frame['patch']->width,
            $frame['patch']->height,
        ) !== true) {
            throw new RuntimeException('Unable to composite sprite patch onto frame canvas.');
        }

        return $canvas;
    }

    private function renderPatchSurface(Patch $patch): GdImage
    {
        $surface = imagecreatetruecolor($patch->width, $patch->height);

        if ($surface === false) {
            throw new RuntimeException('Unable to create patch surface image.');
        }

        $background = imagecolorallocate($surface, 0, 0, 0);
        if ($background === false) {
            throw new RuntimeException('Unable to allocate patch surface background color.');
        }

        if (imagefilledrectangle($surface, 0, 0, $patch->width - 1, $patch->height - 1, $background) !== true) {
            throw new RuntimeException('Unable to fill patch surface background.');
        }

        PatchRasterizer::drawPatch(
            image: $surface,
            patch: $patch,
            originX: 0,
            originY: 0,
            clipWidth: $patch->width,
            clipHeight: $patch->height,
            palette: $this->palette,
            targetName: 'sprite',
        );

        return $surface;
    }

    /**
     * @param Sprite[] $sprites
     * @return array<int, array{
     *   sprite:string,
     *   frame:string,
     *   rotation:int,
     *   mirrored:bool,
     *   patch:Patch,
     *   source_index:int,
     *   left_offset:int,
     *   top_offset:int
     * }>
     */
    private static function expandFrames(array $sprites): array
    {
        if ($sprites === []) {
            throw new InvalidArgumentException('Sprite GIF rendering requires at least one sprite lump.');
        }

        $frames = [];
        $expectedSprite = null;

        foreach ($sprites as $index => $sprite) {
            if (! $sprite instanceof Sprite) {
                throw new InvalidArgumentException('Sprite GIF renderer expects Sprite instances only.');
            }

            $expectedSprite ??= $sprite->sprite;

            if ($sprite->sprite !== $expectedSprite) {
                throw new InvalidArgumentException('Sprite GIF renderer expects all sprites to share one 4-char base name.');
            }

            self::assertFrameAndRotation($sprite->frame, $sprite->rotation, $sprite->name);

            $frames[] = [
                'sprite' => $sprite->sprite,
                'frame' => $sprite->frame,
                'rotation' => $sprite->rotation,
                'mirrored' => false,
                'patch' => $sprite->patch,
                'source_index' => $index,
                'left_offset' => $sprite->patch->left_offset,
                'top_offset' => $sprite->patch->top_offset,
            ];

            if ($sprite->mirror_frame === null && $sprite->mirror_rotation === null) {
                continue;
            }

            if ($sprite->mirror_frame === null || $sprite->mirror_rotation === null) {
                throw new InvalidArgumentException("Sprite {$sprite->name} has incomplete mirrored frame metadata.");
            }

            self::assertFrameAndRotation($sprite->mirror_frame, $sprite->mirror_rotation, $sprite->name);

            $frames[] = [
                'sprite' => $sprite->sprite,
                'frame' => $sprite->mirror_frame,
                'rotation' => $sprite->mirror_rotation,
                'mirrored' => true,
                'patch' => $sprite->patch,
                'source_index' => $index,
                'left_offset' => $sprite->patch->width - $sprite->patch->left_offset,
                'top_offset' => $sprite->patch->top_offset,
            ];
        }

        return $frames;
    }

    /**
     * @param array<int, array{
     *   sprite:string,
     *   frame:string,
     *   rotation:int,
     *   mirrored:bool,
     *   patch:Patch,
     *   source_index:int,
     *   left_offset:int,
     *   top_offset:int
     * }> $frames
     * @return array<int, array{
     *   sprite:string,
     *   frame:string,
     *   rotation:int,
     *   mirrored:bool,
     *   patch:Patch,
     *   source_index:int,
     *   left_offset:int,
     *   top_offset:int,
     *   origin_x:int,
     *   origin_y:int,
     *   canvas_width:int,
     *   canvas_height:int
     * }>
     */
    private static function applyFrameOrigins(array $frames): array
    {
        $anchorLeft = max(array_column($frames, 'left_offset'));
        $anchorTop = max(array_column($frames, 'top_offset'));

        $canvasWidth = 0;
        $canvasHeight = 0;

        foreach ($frames as $frame) {
            $originX = $anchorLeft - $frame['left_offset'];
            $originY = $anchorTop - $frame['top_offset'];

            $canvasWidth = max($canvasWidth, $originX + $frame['patch']->width);
            $canvasHeight = max($canvasHeight, $originY + $frame['patch']->height);
        }

        if ($canvasWidth <= 0 || $canvasHeight <= 0) {
            throw new InvalidArgumentException('Sprite GIF canvas dimensions must be greater than zero.');
        }

        $result = [];

        foreach ($frames as $frame) {
            $result[] = [
                ...$frame,
                'origin_x' => $anchorLeft - $frame['left_offset'],
                'origin_y' => $anchorTop - $frame['top_offset'],
                'canvas_width' => $canvasWidth,
                'canvas_height' => $canvasHeight,
            ];
        }

        return $result;
    }

    private static function assertFrameAndRotation(string $frame, int $rotation, string $spriteName): void
    {
        if (strlen($frame) !== 1) {
            throw new InvalidArgumentException("Sprite {$spriteName} has invalid frame value.");
        }

        if ($rotation < 0 || $rotation > 8) {
            throw new InvalidArgumentException("Sprite {$spriteName} has invalid rotation value {$rotation}.");
        }
    }

    private static function assertGdAvailable(): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('GD extension is required to render sprite GIFs.');
        }
    }

    /**
     * @param array<int, mixed> $palette
     * @return array<int, array{0: int, 1: int, 2: int}>
     */
    private static function normalizePalette(array $palette): array
    {
        if (count($palette) !== 256) {
            throw new InvalidArgumentException('Palette must contain exactly 256 colors.');
        }

        $normalized = [];

        for ($index = 0; $index < 256; $index++) {
            if (! array_key_exists($index, $palette)) {
                throw new InvalidArgumentException('Palette must have contiguous indexes from 0 to 255.');
            }

            $normalized[$index] = self::normalizeColor($palette[$index], "palette color {$index}");
        }

        return $normalized;
    }

    /**
     * @param mixed $color
     * @return array{0: int, 1: int, 2: int}
     */
    private static function normalizeColor(mixed $color, string $name): array
    {
        if (! is_array($color) || count($color) !== 3) {
            throw new InvalidArgumentException("{$name} must be an RGB triplet.");
        }

        $channels = array_values($color);

        return [
            self::normalizeChannel($channels[0], $name, 0),
            self::normalizeChannel($channels[1], $name, 1),
            self::normalizeChannel($channels[2], $name, 2),
        ];
    }

    private static function normalizeChannel(mixed $channel, string $name, int $channelIndex): int
    {
        if (! is_int($channel) || $channel < 0 || $channel > 255) {
            throw new InvalidArgumentException(
                "{$name} channel {$channelIndex} must be an int between 0 and 255.",
            );
        }

        return $channel;
    }
}
