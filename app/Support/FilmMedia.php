<?php

namespace App\Support;

/**
 * The pictures and the recording of a film from the sample catalogue.
 *
 * database/data/films.json is the one list of what each film has, who made it and under which licence; the seeder, the
 * film pages, the player, the credits page and CREDITS.md all follow it (tests/Feature/FilmMediaTest.php). The pictures
 * lie in public/storage/films/<slug>/. The recordings lie outside the public folder, in storage/app/films/, because only
 * a customer who has rented the film may play them (App\Http\Controllers\UsersController::recording).
 *
 * @phpstan-type Picture array{file: string, alt: string, source: string, author: string, licence: string}
 */
final class FilmMedia
{
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $films = null;

    /** @param  array<string, mixed>  $entry */
    private function __construct(public readonly string $slug, private readonly array $entry) {}

    public static function find(?string $slug): ?self
    {
        $entry = $slug === null ? null : (self::films()[$slug] ?? null);

        return $entry === null ? null : new self($slug, $entry);
    }

    /** @return array<string, array<string, mixed>> every film of the sample catalogue, by slug */
    public static function films(): array
    {
        return self::$films ??= array_column(
            json_decode((string) file_get_contents(database_path('data/films.json')), true, flags: JSON_THROW_ON_ERROR)['films'], null, 'slug'
        );
    }

    public function still(bool $small = false): string
    {
        return $this->url($small ? 'still-small.webp' : 'still.webp');
    }

    public function poster(bool $small = false): string
    {
        return $this->url($small ? 'poster-small.webp' : 'poster.webp');
    }

    /** The part of the still that has to stay in view when it is cut, as a CSS object-position. */
    public function focus(): string
    {
        return $this->entry['focus'] ?? '50% 30%';
    }

    /** @return list<array{url: string, small: string, alt: string}> the still first, then the other frames */
    public function gallery(): array
    {
        $pictures = array_filter($this->entry['pictures'], fn ($picture) => $picture['file'] !== 'poster');

        return array_values(array_map(fn ($picture) => [
            'url' => $this->url($picture['file'].'.webp'),
            'small' => $this->url($picture['file'].'-small.webp'),
            'alt' => $picture['alt'],
        ], $pictures));
    }

    public function posterAlt(): string
    {
        return collect($this->entry['pictures'])->firstWhere('file', 'poster')['alt'];
    }

    /** @return array{seconds: int, whole: bool, sound: string, source: string, author: string, licence: string, captions: bool}|null */
    public function recording(): ?array
    {
        return $this->entry['recording'] ?? null;
    }

    public function recordingPath(): ?string
    {
        return $this->recording() ? storage_path('app/films/'.$this->slug.'.mp4') : null;
    }

    public function captionsPath(): ?string
    {
        return ($this->recording()['captions'] ?? false) ? storage_path('app/films/'.$this->slug.'.pl.vtt') : null;
    }

    /** The text of a Creative Commons licence; null for the public domain. */
    public static function licenceUrl(string $licence): ?string
    {
        return match (true) {
            $licence === 'CC0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
            preg_match('/^CC (BY(?:-SA)?) (\d\.\d)$/', $licence, $part) === 1 => 'https://creativecommons.org/licenses/'.strtolower($part[1]).'/'.$part[2].'/',
            default => null,
        };
    }

    private function url(string $file): string
    {
        return asset('storage/films/'.$this->slug.'/'.$file);
    }
}
