---
title: Application Configuration
section: Configuration
order: 1
tags:
    - config
    - environment
    - customizing
---

# Application Configuration

You configure **stry** with environment variables. In development they live in `.env`. In production you store them as the `stry-env` Podman secret with `lpod stry secrets` (see [Podman Quadlet](podman.md)).

:::tip
Use environment variables instead of editing the `config/*.php` files. That keeps your changes in one place and makes deployments easier to repeat.
:::

## Where settings come from

1. **The `stry-env` secret** (production), mounted as `/app/.env` when the container starts.
2. **Your local `.env`** (development), read from the repository folder.
3. **The PHP config files** in `config/*.php`, for fine-grained changes. You rarely need these.

## Admin-managed settings

A few settings are stored in the database instead of `.env`. Admins change them in the app under **Admin → Application / Storage / Snapshots / Playback / Chapters / Processing / Reels**, which needs an `admin` or `super-admin` account. They're stored with [spatie/laravel-settings](https://github.com/spatie/laravel-settings), so a change applies to every request right away, without a restart or redeploy. Storage is the exception: its disks are loaded when the app starts (see [Storage](#storage)).

| Settings class       | Admin tab   | What it covers                                                                       |
| -------------------- | ----------- | ------------------------------------------------------------------------------------ |
| `GeneralSettings`    | Application | Site name, timezone, default locale, registration, profiles per user, logging        |
| `PlaybackSettings`   | Playback    | Subtitle language, stream encryption, URL refresh, completion threshold, renditions  |
| `ChapterSettings`    | Chapters    | Patterns and the default type used to classify chapters automatically                |
| `ProcessingSettings` | Processing  | Extracting captions, chapters and storyboards on import, and creating renditions     |
| `ReelSettings`       | Reels       | Creating reels, their size, fit, frame rate, codec, quality, length, cuts and scenes |
| `SnapshotSettings`   | Snapshots   | How often database snapshots are made, how many are kept and whether they're gzipped |

Logging, under Application, picks what Stry writes to its log, which production sends to the journal: errors, errors and warnings, or everything (each job, and the mails `MAIL_MAILER=log` writes, password reset links among them). It applies at once to the web server, Horizon, Reverb and the scheduler, and replaces `LOG_LEVEL`, which only sets the choice it starts with.

### Shipping new defaults

Changing the default values in a settings class, such as `ChapterSettings::$patterns`, only affects new installs. An existing database already has a stored value for every setting, and it won't pick up changes in the code. To change a value on existing installs, add a new file to `database/settings/` that uses `SettingsMigrator::update()`, instead of editing the old migration:

```php
$blueprint->update('patterns', fn ($patterns): array => array_merge((array) $patterns, [
    'sponsor' => '/\bsponsor(ed|s)?\b/i',
]));
```

Settings migrations run with the normal Laravel migrations, so in production you run `lpod stry artisan migrate --force` as usual (see [Production Setup](production.md#install-and-start-the-services)).

### Cache

```env
SETTINGS_CACHE_ENABLED=true   # cache settings after loading or saving them
SETTINGS_CACHE_MEMO=true      # also keep them in memory for the rest of the request
```

Both are on by default. Saving from the admin pages refreshes the cache automatically. A settings migration writes directly to the database and skips that refresh, so run `settings:clear-cache` after deploying one (see [CLI Interaction](interaction.md#strys-artisan-commands)).

## Essential configuration

Every install needs these settings.

### Application

```env
APP_NAME=stry
APP_ENV=production          # production, local or testing
APP_DEBUG=false             # always false in production
APP_KEY=base64:...          # generate with: php artisan key:generate
APP_URL=https://stry.example.com
APP_TIMEZONE=UTC
APP_LOCALE=en
```

### Database

```env
DB_CONNECTION=pgsql
DB_HOST=systemd-stry-pgsql
DB_PORT=5432
DB_DATABASE=stry
DB_USERNAME=user
DB_PASSWORD=<strong-password>
```

### Cache, sessions and queues

```env
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis      # Horizon only processes Redis queues
```

These use the `stry-valkey` service, a Redis-compatible server.

### Mail

```env
MAIL_MAILER=smtp            # or 'log' to write mail to the log instead
MAIL_FROM_ADDRESS=info@stry.example.com
MAIL_FROM_NAME="Stry"
```

## Advanced configuration

Fine-tune streaming, playback and encoding.

### Direct play

**stry** plays videos directly from their stored file. There are no playlists to generate first: when a player asks for a video, [laravel-media](https://github.com/foxws/laravel-media) builds the DASH manifest and HLS playlist from the file and cuts CMAF (fragmented MP4) segments as they're requested. DASH and HLS share the same segments, so serving both formats doesn't mean packaging twice. A new video can be watched as soon as it's imported.

Along with the video and its audio tracks, each stream carries the video's captions as subtitle tracks (or the subtitles embedded in the file, when it has no captions), seek preview thumbnails, I-frame playlists for trick play and its chapters as markers.

```env
# Length of each segment, in seconds. Shorter segments make seeking faster
# (a seek waits for the segment that contains the target time), but mean
# more HTTP requests.
MEDIA_DELIVERY_SEGMENT_DURATION=6

# Disk and folder where packaged segments are cached
MEDIA_DELIVERY_CACHE_DISK=cache
MEDIA_DELIVERY_CACHE_PATH=media-segments

# Seconds the signed stream URLs stay valid (default: 4 hours)
MEDIA_DELIVERY_URL_LIFETIME=14400

# Number of segments to package ahead of the player
MEDIA_DELIVERY_LOOK_AHEAD=3
```

Segments are cached on the local `/cache` volume, so the app serves them without going through S3. The scheduler runs `media:prune` daily to delete segments older than a week; they're packaged again when they're requested.

Stream URLs are signed and only work for users who can view the video. The player fetches new URLs before they expire, `refresh_before` seconds ahead of time (**Admin → Playback**).

:::note
The segments after the one being watched are packaged ahead of time by jobs on the `media` queue. A Horizon supervisor works that queue, so make sure `stry-horizon` is running, or playback waits for every segment to be packaged on request.
:::

#### Encryption

Turn on **Encryption** under **Admin → Playback** to encrypt the streams: AES-128 for HLS and ClearKey (CENC) for DASH. The segments are encrypted per request with a key derived from `APP_KEY` and the video, so no keys are stored. Changing `APP_KEY` changes every key.

#### Renditions

A stream always offers the original file. To also offer smaller renditions, for slower connections, turn on **Create renditions** under **Admin → Processing** and pick their heights, such as 720 and 480, under **Admin → Playback**. Renditions are encoded while they're watched, at the bitrates of laravel-media's standard ladder.

```env
# Encode renditions on the GPU: none, vaapi, nvenc or qsv
MEDIA_DELIVERY_HARDWARE=vaapi
```

#### Codecs browsers can play

Direct play only works when the browser can decode the file's codecs. These are the codecs that are played as they are:

```env
# Remove hevc if your users watch in Firefox, which only decodes it experimentally
MEDIA_PLAYBACK_VIDEO_CODECS=hevc,h264,av1,vp9
MEDIA_PLAYBACK_AUDIO_CODECS=aac,mp3,opus,flac
```

To play a video in another codec, or to make it smaller, transcode it to AV1 with ab-av1 (see below).

### Storage

Disks are managed under **Admin → Storage**. Each disk is a local folder or an S3 bucket, and holds one or more kinds of content: videos, captions, conversions, thumbnails, reels, transcodes, imports, exports or database snapshots (see [Database Snapshots](backups.md)). One disk is the default for each kind, and new files are written there. Existing files stay on their disk; move a video's clips and captions to another disk from **Move** in its edit dialog, for example to a disk that's backed up.

- Local disks are created in one of the folders of `Domain\Shared\Enums\DiskRoot`: `/media`, `/import`, `/exports`, `/mnt`, `/storage`, `/downloads`, `/vault`, `/videos`, `/movies`, `/tv`, `/shows`, `/library`, `/nas`, `/volumes` or `/srv/media`, or a subfolder of one. The folder must be mounted in the `app`, `horizon` and `schedule` containers; folders that aren't are shown but can't be picked. The app's own `/app`, `/data`, `/config` and `/cache` are never allowed. Turn on **Serve files** for disks that hold conversions, thumbnails or reels, because the browser loads those through temporary URLs.
- S3 disks use the `s3` disk from `config/filesystems.php` (the `AWS_*` variables) for anything they leave empty, including the credentials. A key and secret set on a disk are stored encrypted with `APP_KEY` and are never shown again. Create the bucket and its CORS policy with `php artisan app:s3-setup`.
- A disk can't be removed while media are still stored on it.
- The app and its queue workers load the disks when they start, so restart them after changing a disk: `php artisan octane:reload` and `php artisan horizon:terminate`, or restart the `app` and `horizon` services.
- Transcodes stay on the static `cache` disk unless a disk is made their default. ffmpeg writes to it, so keep it local.

The number of files an import picks up at once is set under **Admin → Processing**.

### Reels

A reel is a short vertical highlight video, shown in the **Reels** feed. To make one, stry finds where the picture changes the most and joins short cuts of those scenes. It skips the first and last 5% of the video and chapters you can skip, such as intros, credits and sponsors. Videos up to one and a half times the reel duration are used whole. Videos of another shape, such as landscape ones, fill the full height of the frame and have their sides cut off, like YouTube Shorts. Set **Fit** to blur to zoom them in on a blurred, darkened copy of themselves instead, where **Zoom** sets how much of the frame they fill: 100 fills it, 0 shows the whole picture, and the default 50 shows about half the width of a 16:9 video. **Fit** can also letterbox them. The result is encoded as H.264 by default, which plays everywhere. HEVC (H.265) is about a third smaller but doesn't play in most versions of Firefox, and AV1 is also available. Reels are encoded on the CPU. Turn on **Encode on GPU** to use the GPU in `MEDIA_LADDER_HARDWARE` instead: it's faster, but gives larger files at the same quality, and some GPUs, such as AMD with VAAPI, write corrupted HEVC.

Turn on **Create reels** under **Admin → Reels** to make a reel for each video as it's processed. The same tab sets the size (1080 × 1920 by default), fit, zoom, frame rate, quality (a CRF on the CPU, or the matching quality setting on a GPU; 26 by default), length, number of cuts, cut duration and scene sensitivity. Cuts may run past a scene change, and move closer together when they're too far apart to fill most of the reel. Changes only apply to new reels. Run `php artisan videos:reels --force` to regenerate the existing ones, or `videos:reels --missing` to make reels for videos that don't have one yet. Reels are encoded on the `processing` queue.

Reels are stored on the default disk for reels under **Admin → Storage**.

```env
# Encode reels on the GPU: none, vaapi, nvenc or qsv. Decoding and cropping stay
# on the CPU, and reels fall back to the CPU when the GPU can't be opened.
MEDIA_LADDER_HARDWARE=vaapi
```

### AV1 transcoding (ab-av1)

Transcodes re-encode a video to AV1 at a target quality with [ab-av1](https://github.com/alexheretic/ab-av1). Start one from the **Conversions** tab of a video, or with `transcodes:create`. Once it's imported (from the Transcodes page or with `transcodes:import`), the AV1 file is added to the video's clips, and direct play streams the best clip.

```env
# Encoding preset (0-13 for svt-av1; lower is slower but gives smaller files)
AB_AV1_PRESET=6

# AV1 encoder. Leave it unset to use ab-av1's software default (libsvtav1).
# Options: libsvtav1 (CPU), av1_qsv (Intel QuickSync), av1_vaapi (AMD/Intel VA-API)
AB_AV1_ENCODER=av1_vaapi

# FFmpeg input options for hardware acceleration
# Intel QSV:       "hwaccel=qsv qsv_device=/dev/dri/renderD128"
# AMD/Intel VA-API: "hwaccel=vaapi hwaccel_output_format=vaapi"
AB_AV1_FFMPEG_INPUT_OPTIONS="hwaccel=vaapi hwaccel_output_format=vaapi"

# VMAF quality score to aim for (0-100, default: 94)
AB_AV1_MIN_VMAF=94

# Seconds one encode may run (default: 4 hours)
AB_AV1_TIMEOUT=14400
```

### Web server

The `app` container serves stry with Laravel Octane on FrankenPHP. Each Octane worker keeps a booted copy of the app in memory and handles one request at a time, so the number of workers sets both how much memory the web server uses and how many requests it handles at once. FrankenPHP's own default starts two workers per CPU core, which is more than most installs need, so stry starts 4 in production and 2 in development.

```env
# Number of workers, or "auto" for two per CPU core. Raise it when many people
# stream at the same time and pages or segments start to wait.
OCTANE_WORKERS=4

# Requests a worker handles before it restarts, which frees memory it has grown
OCTANE_MAX_REQUESTS=500

# PHP memory limit, 512M by default. Use -1 for no limit.
PHP_MEMORY_LIMIT=512M
```

Restart the `app` service after changing them.

`PHP_MEMORY_LIMIT` applies to every container that runs PHP. The `stry-horizon` and `stry-schedule` units set it to 4096M with `Environment=PHP_MEMORY_LIMIT=4096M`, for jobs that need more memory, and a unit's own setting comes before `.env`. To change it for one of them, add a drop-in (see [Changing a unit](podman.md#changing-a-unit)). Artisan commands you run in the `app` container, such as with `lpod stry artisan`, get 512M.

## Config file reference

| Config file         | What it configures     | Main settings                                                      |
| ------------------- | ---------------------- | ------------------------------------------------------------------ |
| `config/media.php`  | Direct play and FFmpeg | Segments, segment cache, look-ahead, playable codecs, FFmpeg paths |
| `config/videos.php` | Importing and playback | Import, transcode and thumbnail disks, batch size                  |
| `config/ab-av1.php` | AV1 encoder            | Preset, encoder, VMAF, timeout, FFmpeg options                     |

The `config/*.php` files are part of the repository, so you can read every option there. Run `php artisan media:doctor` to check that FFmpeg, FFprobe and ab-av1 are found and run, and that the temporary files directory is usable. Add `--encoder=libsvtav1` or `--hwaccel=vaapi` to also check what FFmpeg was built with.

## See also

- [Production Setup](production.md): the security checklist
- [Development Setup](development.md): local configuration
- [S3 Object Storage](s3.md): media storage
- [Laravel configuration basics](https://laravel.com/docs/configuration)
- The video pipeline packages: [laravel-media](https://github.com/foxws/laravel-media) and [laravel-ab-av1](https://github.com/foxws/laravel-ab-av1)
