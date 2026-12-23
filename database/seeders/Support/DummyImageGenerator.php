<?php

namespace Database\Seeders\Support;

use GdImage;
use RuntimeException;

/**
 * Membuat ilustrasi datar untuk data dummy: logo sekolah dan gambar kartu 16:9.
 * Semua gambar digambar dengan GD dan tidak bergantung pada berkas eksternal.
 */
class DummyImageGenerator
{
    /**
     * @var array<string, array{top: string, bottom: string, accent: string}>
     */
    private const THEMES = [
        'sky' => ['top' => '#dceeff', 'bottom' => '#f8fbff', 'accent' => '#8ec5f5'],
        'sun' => ['top' => '#fff0c2', 'bottom' => '#fffaf0', 'accent' => '#f7c948'],
        'mint' => ['top' => '#dff5e6', 'bottom' => '#f7fcf9', 'accent' => '#7ccf8b'],
        'peach' => ['top' => '#ffe3d8', 'bottom' => '#fff8f4', 'accent' => '#ff8a65'],
        'lavender' => ['top' => '#e8e2ff', 'bottom' => '#f9f7ff', 'accent' => '#9b8afb'],
        'aqua' => ['top' => '#d8f4f2', 'bottom' => '#f4fdfc', 'accent' => '#4db6ac'],
    ];

    public function card(string $icon, string $theme = 'sky'): string
    {
        $this->ensureGd();

        $width = 1600;
        $height = 900;
        $canvas = imagecreatetruecolor($width, $height);

        if (! $canvas instanceof GdImage) {
            throw new RuntimeException('Gagal membuat kanvas gambar dummy.');
        }

        imagealphablending($canvas, true);

        $theme = self::THEMES[$theme] ?? self::THEMES['sky'];
        $this->fillGradient($canvas, $width, $height, $theme['top'], $theme['bottom']);

        // Bentuk latar lembut di dua sudut.
        imagefilledellipse($canvas, 1480, 60, 700, 700, $this->color($canvas, $theme['accent'], 72));
        imagefilledellipse($canvas, 70, 880, 620, 620, $this->color($canvas, '#ffffff', 58));
        imagefilledellipse($canvas, 1520, 890, 420, 420, $this->color($canvas, '#ffffff', 62));

        // Kartu putih bundar sebagai panggung ikon.
        imagefilledellipse($canvas, 807, 449, 598, 598, $this->color($canvas, '#173b67', 104));
        imagefilledellipse($canvas, 800, 430, 580, 580, $this->color($canvas, '#ffffff'));

        // Aksen cincin tipis di dalam kartu.
        imagesetthickness($canvas, 8);
        imageellipse($canvas, 800, 430, 548, 548, $this->color($canvas, $theme['accent'], 86));

        $this->drawIcon($canvas, $icon, 800, 430);

        // Konfeti kecil di luar kartu.
        $decorations = [
            [205, 180, 18], [315, 112, 11], [1320, 145, 16], [1420, 250, 10],
            [235, 700, 12], [330, 802, 16], [1295, 790, 12], [1430, 682, 15],
            [470, 118, 8], [1130, 126, 9], [500, 805, 7], [1110, 808, 8],
        ];

        foreach ($decorations as $index => [$x, $y, $size]) {
            $fill = $index % 3 === 0
                ? $this->color($canvas, '#173b67', 38)
                : $this->color($canvas, '#ffffff', 105);

            if ($index % 4 === 0) {
                $this->sparkle($canvas, $x, $y, (int) round($size * 1.7), $this->color($canvas, '#f7c948', 35));
            } else {
                imagefilledellipse($canvas, $x, $y, $size * 2, $size * 2, $fill);
            }
        }

        return $this->downsample($canvas, 800, 450);
    }

    public function logo(): string
    {
        $this->ensureGd();

        $size = 800;
        $canvas = imagecreatetruecolor($size, $size);
        if (! $canvas instanceof GdImage) {
            throw new RuntimeException('Gagal membuat kanvas logo dummy.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefilledrectangle($canvas, 0, 0, $size, $size, imagecolorallocatealpha($canvas, 0, 0, 0, 127));

        imagealphablending($canvas, true);

        $navy = $this->color($canvas, '#173b67');
        $yellow = $this->color($canvas, '#f7c948');
        $white = $this->color($canvas, '#ffffff');
        $sky = $this->color($canvas, '#dceeff');
        $skyLine = $this->color($canvas, '#8db8df');

        // Lencana bundar: navy, cincin kuning, tengah putih.
        imagefilledellipse($canvas, 400, 400, 744, 744, $navy);
        imagefilledellipse($canvas, 400, 400, 664, 664, $yellow);
        imagefilledellipse($canvas, 400, 400, 604, 604, $white);

        // Matahari pagi.
        $sunX = 400;
        $sunY = 305;
        for ($angle = 0; $angle < 360; $angle += 45) {
            $radians = deg2rad($angle);
            $x1 = (int) round($sunX + cos($radians) * 112);
            $y1 = (int) round($sunY + sin($radians) * 112);
            $x2 = (int) round($sunX + cos($radians) * 152);
            $y2 = (int) round($sunY + sin($radians) * 152);
            $this->thickLine($canvas, $x1, $y1, $x2, $y2, 18, $yellow);
        }
        imagefilledellipse($canvas, $sunX, $sunY, 174, 174, $yellow);
        imagefilledellipse($canvas, $sunX - 34, $sunY - 30, 46, 40, $this->color($canvas, '#ffffff', 75));

        // Buku terbuka di bagian bawah.
        $leftCover = $this->points(165, 455, 390, 428, 394, 622, 178, 660);
        $rightCover = $this->points(607, 455, 410, 428, 410, 622, 594, 660);
        $this->polygon($canvas, $leftCover, $navy);
        $this->polygon($canvas, $rightCover, $navy);

        $leftPage = $this->points(192, 440, 390, 412, 393, 578, 212, 610);
        $rightPage = $this->points(612, 440, 410, 412, 410, 578, 588, 610);
        $this->polygon($canvas, $leftPage, $sky);
        $this->polygon($canvas, $rightPage, $sky);

        $this->thickLine($canvas, 400, 405, 400, 594, 14, $navy);

        foreach ([456, 500, 544] as $offset => $y) {
            $shift = $offset * 15;
            $this->thickLine($canvas, 242, $y + 6 + $shift, 360, $y - 12 + $shift, 9, $skyLine);
            $this->thickLine($canvas, 438, $y - 12 + $shift, 558, $y + 6 + $shift, 9, $skyLine);
        }

        // Pita penanda buku kuning.
        $ribbon = $this->points(454, 414, 496, 408, 496, 520, 475, 503, 454, 524);
        $this->polygon($canvas, $ribbon, $yellow);

        return $this->downsample($canvas, 400, 400, true);
    }

    private function drawIcon(GdImage $img, string $icon, int $cx, int $cy): void
    {
        $ink = $this->color($img, '#173b67');
        $yellow = $this->color($img, '#f7c948');
        $yellowDark = $this->color($img, '#e0b13a');
        $coral = $this->color($img, '#ff8a65');
        $teal = $this->color($img, '#4db6ac');
        $green = $this->color($img, '#7ccf8b');
        $greenDark = $this->color($img, '#4ca66b');
        $sky = $this->color($img, '#8ec5f5');
        $paleSky = $this->color($img, '#dceeff');
        $cream = $this->color($img, '#fff4dc');
        $white = $this->color($img, '#ffffff');
        $muted = $this->color($img, '#bcd6ee');
        $peach = $this->color($img, '#ffdcbd');
        $pink = $this->color($img, '#ffb4a2');
        $brown = $this->color($img, '#9b6b43');

        switch ($icon) {
            case 'pencil':
                $dx = 0.7071;
                $dy = -0.7071;
                $px = 0.7071;
                $py = 0.7071;
                $point = static function (float $t, float $w) use ($cx, $cy, $dx, $dy, $px, $py): array {
                    return [
                        (int) round($cx + $dx * $t + $px * $w),
                        (int) round($cy + $dy * $t + $py * $w),
                    ];
                };
                $quad = static function (float $t1, float $t2, float $w1, float $w2, callable $point): array {
                    return [
                        ...$point($t1, $w1), ...$point($t2, $w1), ...$point($t2, $w2), ...$point($t1, $w2),
                    ];
                };

                $this->polygon($img, $quad(-200, -155, -40, 40, $point), $pink);
                $this->polygon($img, $quad(-158, -140, -43, 43, $point), $sky);
                $this->polygon($img, $quad(-150, 150, -42, 42, $point), $yellow);
                $this->polygon($img, $quad(150, 212, -42, 42, $point), $cream);
                $this->polygon($img, $quad(194, 212, -13, 13, $point), $ink);
                $highlightStart = $point(-125, -18);
                $highlightEnd = $point(120, -18);
                $this->thickLine($img, $highlightStart[0], $highlightStart[1], $highlightEnd[0], $highlightEnd[1], 11, $this->color($img, '#ffffff', 75));
                $this->sparkle($img, $cx - 155, $cy - 120, 26, $coral);
                $this->sparkle($img, $cx + 155, $cy + 95, 20, $teal);
                break;

            case 'palette':
                imagefilledellipse($img, $cx + 4, $cy + 8, 404, 320, $this->color($img, '#173b67', 35));
                imagefilledellipse($img, $cx, $cy, 400, 316, $ink);
                imagefilledellipse($img, $cx, $cy, 378, 294, $cream);
                imagefilledellipse($img, $cx + 108, $cy + 55, 82, 62, $white);
                foreach ([[-105, -68, 52, $coral], [-12, -104, 43, $yellow], [80, -72, 47, $teal], [132, 2, 37, $sky]] as [$x, $y, $r, $color]) {
                    imagefilledellipse($img, $cx + $x, $cy + $y, $r * 2, $r * 2, $color);
                    imagefilledellipse($img, $cx + $x - 12, $cy + $y - 12, 16, 16, $this->color($img, '#ffffff', 70));
                }
                $this->thickLine($img, $cx + 52, $cy + 178, $cx + 158, $cy + 62, 20, $yellowDark);
                $this->thickLine($img, $cx + 140, $cy + 82, $cx + 178, $cy + 40, 24, $ink);
                imagefilledellipse($img, $cx + 184, $cy + 27, 50, 34, $coral);
                $this->sparkle($img, $cx - 158, $cy + 70, 23, $teal);
                break;

            case 'friends':
                $bodyY = $cy - 25;
                $positions = [[-150, $coral, $ink], [0, $yellow, $brown], [150, $teal, $ink]];
                // Tangan saling terhubung.
                $this->thickLine($img, $cx - 112, $cy + 34, $cx - 42, $cy + 34, 14, $peach);
                $this->thickLine($img, $cx + 42, $cy + 34, $cx + 112, $cy + 34, 14, $peach);
                foreach ($positions as [$offset, $bodyColor, $hair]) {
                    $x = $cx + $offset;
                    $headY = $cy - 108;
                    $this->fillRoundedRect($img, $x - 54, $bodyY, $x + 54, $bodyY + 185, 46, $bodyColor);
                    imagefilledellipse($img, $x, $headY - 8, 100, 100, $hair);
                    imagefilledellipse($img, $x, $headY + 12, 88, 88, $peach);
                    imagefilledellipse($img, $x - 16, $headY + 6, 10, 12, $ink);
                    imagefilledellipse($img, $x + 16, $headY + 6, 10, 12, $ink);
                    imagefilledellipse($img, $x, $headY + 26, 28, 14, $pink);
                }
                $this->heart($img, $cx, $cy - 198, 30, $coral);
                $this->sparkle($img, $cx - 175, $cy - 145, 22, $teal);
                $this->sparkle($img, $cx + 178, $cy - 125, 20, $yellow);
                break;

            case 'star':
                $this->star($img, $cx + 12, $cy + 17, 178, 79, 5, -M_PI / 2, $yellowDark);
                $this->star($img, $cx, $cy, 178, 79, 5, -M_PI / 2, $yellow);
                $this->star($img, $cx - 165, $cy - 125, 42, 18, 5, -M_PI / 2, $coral);
                $this->star($img, $cx + 160, $cy + 132, 36, 16, 5, -M_PI / 2, $teal);
                $this->star($img, $cx + 148, $cy - 130, 28, 12, 5, -M_PI / 2, $sky);
                imagefilledellipse($img, $cx - 150, $cy + 135, 22, 22, $ink);
                break;

            case 'magnifier':
                $this->thickLine($img, $cx + 50, $cy + 52, $cx + 172, $cy + 174, 58, $ink);
                $this->thickLine($img, $cx + 68, $cy + 72, $cx + 152, $cy + 156, 14, $sky);
                imagefilledellipse($img, $cx - 35, $cy - 40, 282, 282, $ink);
                imagefilledellipse($img, $cx - 35, $cy - 40, 236, 236, $paleSky);
                imagefilledellipse($img, $cx - 95, $cy - 100, 46, 46, $white);
                imagefilledellipse($img, $cx - 62, $cy - 124, 20, 20, $white);
                $this->thickLine($img, $cx - 35, $cy + 45, $cx - 35, $cy - 48, 14, $greenDark);
                imagefilledellipse($img, $cx - 77, $cy - 28, 84, 46, $green);
                imagefilledellipse($img, $cx + 7, $cy - 62, 84, 46, $greenDark);
                $this->sparkle($img, $cx + 150, $cy - 140, 24, $yellow);
                $this->sparkle($img, $cx - 160, $cy + 130, 20, $coral);
                break;

            case 'ball':
                imagefilledellipse($img, $cx, $cy, 366, 366, $ink);
                $wedges = [$coral, $white, $yellow, $white, $teal, $white];
                foreach ($wedges as $index => $color) {
                    $start = -90 + $index * 60;
                    imagefilledarc($img, $cx, $cy, 340, 340, $start, $start + 60, $color, IMG_ARC_PIE);
                }
                imagefilledellipse($img, $cx, $cy, 86, 86, $white);
                imagefilledellipse($img, $cx - 62, $cy - 72, 58, 40, $this->color($img, '#ffffff', 65));
                $this->sparkle($img, $cx - 170, $cy - 120, 24, $yellow);
                $this->sparkle($img, $cx + 165, $cy + 115, 22, $teal);
                $this->sparkle($img, $cx + 150, $cy - 130, 17, $coral);
                break;

            case 'book':
                $leftCover = $this->points($cx - 232, $cy - 92, $cx - 6, $cy - 120, $cx - 6, $cy + 170, $cx - 248, $cy + 196);
                $rightCover = $this->points($cx + 232, $cy - 92, $cx + 6, $cy - 120, $cx + 6, $cy + 170, $cx + 248, $cy + 196);
                $this->polygon($img, $leftCover, $ink);
                $this->polygon($img, $rightCover, $ink);
                $leftPage = $this->points($cx - 210, $cy - 96, $cx - 8, $cy - 122, $cx - 8, $cy + 120, $cx - 224, $cy + 146);
                $rightPage = $this->points($cx + 210, $cy - 96, $cx + 8, $cy - 122, $cx + 8, $cy + 120, $cx + 224, $cy + 146);
                $this->polygon($img, $leftPage, $paleSky);
                $this->polygon($img, $rightPage, $paleSky);
                $this->thickLine($img, $cx, $cy - 125, $cx, $cy + 138, 17, $ink);
                foreach ([0, 1, 2, 3] as $index) {
                    $leftY = $cy - 48 + $index * 43;
                    $this->thickLine($img, $cx - 180, $leftY, $cx - 42, $leftY - 24, 9, $muted);
                    $this->thickLine($img, $cx + 42, $leftY - 24, $cx + 180, $leftY, 9, $muted);
                }
                $ribbon = $this->points($cx + 52, $cy - 112, $cx + 108, $cy - 104, $cx + 108, $cy + 32, $cx + 80, $cy + 10, $cx + 52, $cy + 38);
                $this->polygon($img, $ribbon, $yellow);
                $this->sparkle($img, $cx - 155, $cy - 135, 22, $yellow);
                $this->sparkle($img, $cx + 160, $cy - 125, 18, $teal);
                break;

            case 'sprout':
                imagefilledellipse($img, $cx + 20, $cy + 178, 470, 112, $this->color($img, '#dff5e6'));
                $pot = $this->points($cx - 130, $cy + 70, $cx + 130, $cy + 70, $cx + 92, $cy + 192, $cx - 92, $cy + 192);
                $this->polygon($img, $pot, $coral);
                $this->fillRoundedRect($img, $cx - 152, $cy + 34, $cx + 152, $cy + 80, 18, $this->color($img, '#ff7550'));
                $this->thickLine($img, $cx, $cy + 46, $cx, $cy - 95, 16, $greenDark);
                imagefilledellipse($img, $cx - 84, $cy - 76, 166, 74, $green);
                imagefilledellipse($img, $cx + 86, $cy - 108, 152, 70, $teal);
                $this->thickLine($img, $cx - 142, $cy - 72, $cx - 30, $cy - 82, 7, $greenDark);
                $this->thickLine($img, $cx + 30, $cy - 106, $cx + 138, $cy - 112, 7, $this->color($img, '#2f7f78'));
                imagefilledellipse($img, $cx + 148, $cy - 162, 66, 66, $yellow);
                $this->sparkle($img, $cx - 155, $cy - 145, 22, $teal);
                break;

            case 'slide':
                imagefilledellipse($img, $cx + 25, $cy + 186, 500, 130, $this->color($img, '#dff5e6'));
                // Tangga.
                $this->thickLine($img, $cx - 132, $cy - 168, $cx - 132, $cy + 165, 18, $ink);
                $this->thickLine($img, $cx - 42, $cy - 168, $cx - 42, $cy + 165, 18, $ink);
                foreach ([-100, -40, 20, 80] as $offset) {
                    $this->thickLine($img, $cx - 132, $cy + $offset, $cx - 42, $cy + $offset, 14, $yellowDark);
                }
                $this->fillRoundedRect($img, $cx - 152, $cy - 205, $cx + 50, $cy - 166, 16, $ink);
                // Bidang perosotan.
                $slide = $this->points($cx - 18, $cy - 176, $cx + 56, $cy - 176, $cx + 240, $cy + 116, $cx + 168, $cy + 142);
                $this->polygon($img, $slide, $yellow);
                $this->thickLine($img, $cx - 10, $cy - 160, $cx + 182, $cy + 126, 12, $yellowDark);
                $this->thickLine($img, $cx + 190, $cy + 138, $cx + 240, $cy + 124, 14, $ink);
                imagefilledellipse($img, $cx - 170, $cy - 155, 68, 68, $coral);
                $this->sparkle($img, $cx + 160, $cy - 135, 22, $teal);
                break;

            case 'blocks':
                $this->fillRoundedRect($img, $cx - 193, $cy + 29, $cx - 33, $cy + 195, 18, $this->color($img, '#173b67', 35));
                $this->fillRoundedRect($img, $cx - 200, $cy + 20, $cx - 40, $cy + 185, 18, $coral);
                $this->fillRoundedRect($img, $cx + 8, $cy + 55, $cx + 172, $cy + 195, 18, $this->color($img, '#173b67', 30));
                $this->fillRoundedRect($img, $cx + 15, $cy + 45, $cx + 180, $cy + 185, 18, $teal);
                $this->fillRoundedRect($img, $cx - 93, $cy - 152, $cx + 80, $cy + 15, 18, $this->color($img, '#173b67', 30));
                $this->fillRoundedRect($img, $cx - 100, $cy - 160, $cx + 74, $cy + 8, 18, $yellow);
                $this->star($img, $cx - 120, $cy + 102, 42, 18, 5, -M_PI / 2, $white);
                imagefilledellipse($img, $cx + 98, $cy + 115, 70, 70, $white);
                $triangle = $this->points($cx - 13, $cy - 120, $cx + 40, $cy - 28, $cx - 66, $cy - 28);
                $this->polygon($img, $triangle, $ink);
                $this->sparkle($img, $cx + 150, $cy - 125, 22, $coral);
                break;

            case 'note':
                $this->thickLine($img, $cx - 46, $cy + 92, $cx - 46, $cy - 142, 18, $ink);
                $this->thickLine($img, $cx + 132, $cy + 52, $cx + 132, $cy - 182, 18, $ink);
                $beam = $this->points($cx - 55, $cy - 146, $cx + 140, $cy - 191, $cx + 140, $cy - 128, $cx - 55, $cy - 83);
                $this->polygon($img, $beam, $ink);
                imagefilledellipse($img, $cx - 108, $cy + 112, 124, 86, $coral);
                imagefilledellipse($img, $cx + 74, $cy + 70, 124, 86, $yellow);
                $this->sparkle($img, $cx - 160, $cy - 100, 25, $teal);
                $this->sparkle($img, $cx + 160, $cy + 115, 21, $pink);
                imagefilledellipse($img, $cx - 135, $cy + 92, 24, 15, $this->color($img, '#ffffff', 60));
                break;

            case 'bubbles':
                $bubbles = [
                    [$cx - 20, $cy + 20, 118, '#dff3ff', $sky],
                    [$cx + 125, $cy - 82, 75, '#e8fbf8', $teal],
                    [$cx - 145, $cy - 108, 55, '#fff7d6', $yellowDark],
                    [$cx + 82, $cy + 125, 45, '#ffe8df', $coral],
                    [$cx - 145, $cy + 108, 32, '#eaf4ff', $sky],
                ];
                foreach ($bubbles as [$x, $y, $radius, $fill, $ring]) {
                    imagefilledellipse($img, $x, $y, $radius * 2, $radius * 2, $this->color($img, $fill));
                    imagesetthickness($img, 8);
                    imageellipse($img, $x, $y, $radius * 2, $radius * 2, $ring);
                    imagefilledellipse($img, $x - (int) round($radius * 0.38), $y - (int) round($radius * 0.38), (int) round($radius * 0.5), (int) round($radius * 0.5), $white);
                }
                $this->sparkle($img, $cx + 150, $cy + 30, 20, $yellow);
                break;

            case 'apple':
                imagefilledellipse($img, $cx - 58, $cy + 22, 238, 252, $coral);
                imagefilledellipse($img, $cx + 58, $cy + 22, 238, 252, $coral);
                imagefilledellipse($img, $cx, $cy + 74, 252, 196, $coral);
                imagefilledellipse($img, $cx - 10, $cy + 105, 100, 76, $this->color($img, '#ff9f7f'));
                imagefilledellipse($img, $cx - 74, $cy - 25, 42, 68, $this->color($img, '#ffffff', 65));
                $this->thickLine($img, $cx, $cy - 92, $cx + 25, $cy - 158, 18, $brown);
                imagefilledellipse($img, $cx + 80, $cy - 144, 132, 62, $green);
                $this->thickLine($img, $cx + 34, $cy - 142, $cx + 122, $cy - 152, 7, $greenDark);
                $this->star($img, $cx - 155, $cy - 118, 34, 15, 5, -M_PI / 2, $yellow);
                $this->star($img, $cx + 155, $cy + 115, 26, 12, 5, -M_PI / 2, $teal);
                break;

            case 'paw':
                imagefilledellipse($img, $cx + 10, $cy + 96, 260, 206, $this->color($img, '#173b67', 28));
                imagefilledellipse($img, $cx, $cy + 80, 258, 208, $teal);
                foreach ([[-138, -34, 106], [-51, -104, 114], [51, -104, 114], [138, -34, 106]] as [$x, $y, $d]) {
                    imagefilledellipse($img, $cx + $x, $cy + $y, $d, $d, $teal);
                }
                imagefilledellipse($img, $cx - 70, $cy + 42, 52, 34, $this->color($img, '#ffffff', 35));
                $this->sparkle($img, $cx - 155, $cy - 125, 22, $yellow);
                $this->sparkle($img, $cx + 160, $cy + 120, 20, $coral);
                break;

            case 'megaphone':
                $this->fillRoundedRect($img, $cx - 112, $cy + 88, $cx - 58, $cy + 196, 16, $ink);
                $horn = $this->points($cx - 182, $cy - 40, $cx - 182, $cy + 40, $cx + 96, $cy + 142, $cx + 96, $cy - 142);
                $this->polygon($img, $horn, $coral);
                $this->fillRoundedRect($img, $cx - 208, $cy - 54, $cx - 174, $cy + 54, 14, $ink);
                $this->fillRoundedRect($img, $cx + 78, $cy - 164, $cx + 138, $cy + 164, 18, $yellow);
                $this->thickLine($img, $cx - 132, $cy + 10, $cx + 62, $cy + 100, 10, $this->color($img, '#ffffff', 55));
                imagesetthickness($img, 12);
                imagearc($img, $cx + 132, $cy, 132, 132, -45, 45, $ink);
                imagearc($img, $cx + 132, $cy, 220, 220, -42, 42, $teal);
                imagearc($img, $cx + 132, $cy, 308, 308, -38, 38, $sky);
                $this->sparkle($img, $cx - 150, $cy - 140, 22, $yellow);
                break;

            default:
                $this->star($img, $cx, $cy, 170, 75, 5, -M_PI / 2, $yellow);
                break;
        }
    }

    private function fillGradient(GdImage $img, int $width, int $height, string $top, string $bottom): void
    {
        [$tr, $tg, $tb] = $this->rgb($top);
        [$br, $bg, $bb] = $this->rgb($bottom);

        for ($y = 0; $y < $height; $y += 4) {
            $ratio = $y / max(1, $height - 1);
            $color = imagecolorallocate(
                $img,
                (int) round($tr + ($br - $tr) * $ratio),
                (int) round($tg + ($bg - $tg) * $ratio),
                (int) round($tb + ($bb - $tb) * $ratio),
            );
            imagefilledrectangle($img, 0, $y, $width - 1, min($height - 1, $y + 3), $color);
        }
    }

    private function downsample(GdImage $source, int $width, int $height, bool $transparent = false): string
    {
        $target = imagecreatetruecolor($width, $height);
        if (! $target instanceof GdImage) {
            throw new RuntimeException('Gagal memperkecil gambar dummy.');
        }

        imagealphablending($target, false);
        imagesavealpha($target, $transparent);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        imagedestroy($source);

        ob_start();
        imagepng($target, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($target);

        if ($binary === '') {
            throw new RuntimeException('Gagal menyandikan gambar dummy.');
        }

        return $binary;
    }

    private function fillRoundedRect(GdImage $img, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        imagefilledrectangle($img, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
        imagefilledrectangle($img, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);
        imagefilledellipse($img, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
    }

    private function thickLine(GdImage $img, int $x1, int $y1, int $x2, int $y2, int $thickness, int $color): void
    {
        imagesetthickness($img, $thickness);
        imageline($img, $x1, $y1, $x2, $y2, $color);
        $radius = (int) floor($thickness / 2);
        if ($radius > 0) {
            imagefilledellipse($img, $x1, $y1, $radius * 2, $radius * 2, $color);
            imagefilledellipse($img, $x2, $y2, $radius * 2, $radius * 2, $color);
        }
    }

    /**
     * @param  array<int, int>  $points
     */
    private function polygon(GdImage $img, array $points, int $color): void
    {
        imagefilledpolygon($img, $points, $color);
    }

    private function star(GdImage $img, int $cx, int $cy, int $outer, int $inner, int $points, float $rotation, int $color): void
    {
        $coords = [];
        for ($i = 0; $i < $points * 2; $i++) {
            $radius = $i % 2 === 0 ? $outer : $inner;
            $angle = $rotation + $i * M_PI / $points;
            $coords[] = (int) round($cx + cos($angle) * $radius);
            $coords[] = (int) round($cy + sin($angle) * $radius);
        }
        imagefilledpolygon($img, $coords, $color);
    }

    private function sparkle(GdImage $img, int $cx, int $cy, int $size, int $color): void
    {
        $this->star($img, $cx, $cy, $size, (int) round($size * 0.32), 4, -M_PI / 2, $color);
    }

    private function heart(GdImage $img, int $cx, int $cy, int $size, int $color): void
    {
        $half = (int) round($size / 2);
        $offset = (int) round($half / 2);
        imagefilledellipse($img, $cx - $half, $cy - $offset, $half * 2, $half * 2, $color);
        imagefilledellipse($img, $cx + $half, $cy - $offset, $half * 2, $half * 2, $color);
        imagefilledpolygon($img, [
            $cx - $size, $cy - 2,
            $cx + $size, $cy - 2,
            $cx, $cy + $size,
        ], $color);
    }

    /**
     * @return array<int, int>
     */
    private function points(int ...$coordinates): array
    {
        return $coordinates;
    }

    private function color(GdImage $img, string $hex, int $alpha = 0): int
    {
        [$r, $g, $b] = $this->rgb($hex);

        return imagecolorallocatealpha($img, $r, $g, $b, $alpha);
    }

    /**
     * @return array{int, int, int}
     */
    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    private function ensureGd(): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD diperlukan untuk membuat gambar dummy.');
        }
    }
}
